<?php

require_once __DIR__ . '/CrmVault.php';

/**
 * Constant-time verification of an /crm-ingest HMAC signature (audit #19).
 *
 * The expected value is the lowercase hex SHA-256 HMAC of the raw request body
 * under the operator's `crm_ingest_secret`; the header is normalized (trimmed,
 * lowercased) so uppercase hex or stray whitespace in a sender's framing does
 * not turn an honest signature into a rejection. Pure function, unit-testable
 * in isolation from the router.
 */
function orbitraCrmIngestSignatureValid(string $rawBody, string $secret, string $headerValue): bool
{
    $headerValue = strtolower(trim($headerValue));
    if ($headerValue === '') {
        return false;
    }
    return hash_equals($headerValue, hash_hmac('sha256', $rawBody, $secret));
}

/** Receive a remote lead without creating a click or calling a provider. */
function orbitraCrmReceiveLead(PDO $pdo, string $raw, string $signature, string $ip, string $userAgent): array
{
    if (strlen($raw) > 131072) {
        return [413, 'Payload too large', null];
    }
    try {
        $setting = $pdo->query("SELECT value FROM settings WHERE key = 'crm_ingest_secret' LIMIT 1");
        $secret = trim((string) $setting->fetchColumn());
    } catch (Throwable) {
        return [503, 'CRM intake unavailable', null];
    }
    if ($secret !== '' && !orbitraCrmIngestSignatureValid($raw, $secret, $signature)) {
        return [401, 'Unauthorized', null];
    }

    $lead = json_decode($raw, true);
    if (!is_array($lead) || array_is_list($lead)) {
        return [400, 'JSON object required', null];
    }
    $event = $lead['event_id'] ?? null;
    if ($event !== null && (!is_string($event) || !preg_match('/^[A-Za-z0-9_.:-]{1,128}$/D', $event))) {
        return [400, 'Invalid event_id', null];
    }
    foreach ($lead as $field => $value) {
        if (is_array($value) && !in_array($field, [
            'sub_data', 'network_request', 'network_request_dump', 'network_response', 'network_response_dump',
        ], true)) {
            return [400, 'Invalid lead field', null];
        }
    }
    $click = orbitraCrmPick($lead, ['click_id', 'subid', 'lf_click_id']);
    if (!is_string($click) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', trim($click))) {
        return [400, 'Valid click_id (subid) required', null];
    }
    $lead['ip'] ??= $ip;
    $lead['user_agent'] ??= $userAgent;

    // Keep a small diagnostic record. Raw exchange dumps may contain
    // provider credentials, URLs or copies of customer contact fields.
    $response = orbitraCrmPick($lead, ['network_response', 'network_response_dump'], []);
    if (is_array($response)) {
        $code = filter_var($response['http_code'] ?? null, FILTER_VALIDATE_INT);
        $lead['network_response'] = $code !== false && $code >= 100 && $code <= 599 ? ['http_code' => $code] : [];
        if (!isset($lead['network_lead_id']) && is_string($response['network_lead_id'] ?? null)) {
            $lead['network_lead_id'] = $response['network_lead_id'];
        }
    } else {
        $lead['network_response'] = [];
    }
    unset($lead['network_request'], $lead['network_request_dump'], $lead['network_response_dump'], $lead['sub_data']);

    try {
        $pdo->exec('CREATE TABLE IF NOT EXISTS rate_limits (key VARCHAR(255) PRIMARY KEY, count INTEGER, expires_at DATETIME)');
        $pdo->exec("DELETE FROM rate_limits WHERE expires_at < datetime('now')");
        $key = 'crm_ingest:' . $ip . ':' . gmdate('YmdHi');
        $limit = $pdo->prepare("INSERT INTO rate_limits (key, count, expires_at) VALUES (?, 1, datetime('now', '+120 seconds'))
            ON CONFLICT(key) DO UPDATE SET count = count + 1 RETURNING count");
        $limit->execute([$key]);
        $count = (int) $limit->fetchColumn();
        $limit->closeCursor();
        if ($count > 60) {
            return [429, 'Too many requests', null];
        }

        if ($secret === '') {
            // Older unsigned integrations keep their existing submission behavior.
            $result = orbitraCrmRecordLead($pdo, $lead);
            return $result['ok'] ? [200, 'stored', $result['lead_id']] : [503, 'CRM intake unavailable', null];
        }

        $pdo->exec('CREATE TABLE IF NOT EXISTS crm_intake_receipts (
            event_key TEXT NOT NULL PRIMARY KEY,
            body_hash TEXT NOT NULL,
            lead_id INTEGER REFERENCES crm_leads(id) ON DELETE CASCADE
        )');
        $bodyHash = hash('sha256', $raw);
        $eventKey = $event === null ? 'body:' . $bodyHash : 'event:' . hash('sha256', $event);
        $pdo->beginTransaction();
        try {
            // Reserve the event before reading it so concurrent retries cannot
            // both create a lead. Keep the receipt and lead in one transaction.
            $reserve = $pdo->prepare('INSERT INTO crm_intake_receipts (event_key, body_hash) VALUES (?, ?)
                ON CONFLICT(event_key) DO NOTHING');
            $reserve->execute([$eventKey, $bodyHash]);
            if ($reserve->rowCount() === 0) {
                $lookup = $pdo->prepare('SELECT body_hash, lead_id FROM crm_intake_receipts WHERE event_key = ?');
                $lookup->execute([$eventKey]);
                $receipt = $lookup->fetch(PDO::FETCH_ASSOC);
                $lookup->closeCursor();
                $pdo->rollBack();
                if (!$receipt || $receipt['lead_id'] === null) {
                    return [503, 'CRM intake unavailable', null];
                }
                return $receipt['body_hash'] === $bodyHash
                    ? [200, 'already stored', (int) $receipt['lead_id']]
                    : [409, 'Event ID already used with a different payload', null];
            }
            $result = orbitraCrmRecordLead($pdo, $lead);
            if (!$result['ok']) {
                $pdo->rollBack();
                return [503, 'CRM intake unavailable', null];
            }
            $pdo->prepare('UPDATE crm_intake_receipts SET lead_id = ? WHERE event_key = ?')->execute([$result['lead_id'], $eventKey]);
            $pdo->commit();
            return [200, 'stored', $result['lead_id']];
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    } catch (Throwable) {
        return [503, 'CRM intake unavailable', null];
    }
}
