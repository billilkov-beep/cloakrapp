<?php

require_once __DIR__ . '/../core/CrmIntake.php';

function intakeCheck(bool $condition, string $case): void
{
    if (!$condition) {
        throw new RuntimeException($case);
    }
    echo "PASS: $case\n";
}

function intakeFixture(): PDO
{
    $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $schema = file_get_contents(__DIR__ . '/../database.sql');
    if (!preg_match('/CREATE TABLE crm_leads \(.+?\n[ \t]*\);/s', $schema, $match)) {
        throw new RuntimeException('CRM schema not found');
    }
    $pdo->exec($match[0]);
    $pdo->exec("CREATE TABLE settings (key TEXT PRIMARY KEY, value TEXT)");
    $pdo->exec("INSERT INTO settings VALUES ('crm_ingest_secret', 'fixture-secret')");
    $pdo->exec("CREATE TABLE clicks (id TEXT PRIMARY KEY, campaign_id INTEGER, landing_id INTEGER)");
    $pdo->exec("INSERT INTO clicks VALUES ('fixture-click', 3, 0)");
    $pdo->exec("CREATE TABLE conversions (id INTEGER PRIMARY KEY, click_id TEXT, tid TEXT, status TEXT,
        payout REAL, currency TEXT, campaign_id INTEGER, ip TEXT, created_at TEXT, updated_at TEXT)");
    return $pdo;
}

function intakeSubmit(PDO $pdo, array $payload, ?string $signature = null): array
{
    $raw = json_encode($payload, JSON_THROW_ON_ERROR);
    return orbitraCrmReceiveLead($pdo, $raw, $signature ?? hash_hmac('sha256', $raw, 'fixture-secret'), '192.0.2.1', 'CRM fixture');
}

function intakeCount(PDO $pdo, string $table): int
{
    return (int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
}

$pdo = intakeFixture();
$lead = ['click_id' => 'fixture-click', 'event_id' => 'fixture-event', 'payout' => 1.25];
switch ($argv[1] ?? '') {
    case 'authorization':
        intakeCheck(intakeSubmit($pdo, $lead, '')[0] === 401 && intakeSubmit($pdo, $lead, 'invalid')[0] === 401, 'Missing and invalid signatures are rejected');
        intakeCheck(intakeCount($pdo, 'crm_leads') === 0, 'Unauthorized requests write no leads');
        $signed = hash_hmac('sha256', json_encode($lead, JSON_THROW_ON_ERROR), 'fixture-secret');
        intakeCheck(intakeSubmit($pdo, array_replace($lead, ['payout' => 2]), $signed)[0] === 401, 'The existing HMAC authenticates the whole body');
        intakeCheck(intakeSubmit($pdo, $lead, strtoupper($signed))[0] === 200, 'A compatible valid signature stores one lead');
        break;
    case 'retries':
        $first = intakeSubmit($pdo, $lead);
        $again = intakeSubmit($pdo, $lead);
        intakeCheck($first === [200, 'stored', 1] && $again === [200, 'already stored', 1], 'A retry returns the original lead ID');
        intakeCheck(intakeCount($pdo, 'crm_leads') === 1 && intakeCount($pdo, 'conversions') === 1, 'A retry leaves one lead and one conversion');
        intakeCheck(intakeSubmit($pdo, array_replace($lead, ['payout' => 9]))[0] === 409 && (float) $pdo->query('SELECT payout FROM conversions')->fetchColumn() === 1.25, 'Reusing an ID with changed content cannot overwrite payout');
        unset($lead['event_id']);
        intakeCheck(intakeSubmit($pdo, $lead)[2] === intakeSubmit($pdo, $lead)[2] && intakeCount($pdo, 'crm_leads') === 2, 'A signed legacy sender receives exact-body retry protection');
        break;
    case 'validation':
        intakeCheck(intakeSubmit($pdo, array_replace($lead, ['event_id' => 'bad key']))[0] === 400, 'Malformed event IDs are rejected');
        intakeCheck(intakeSubmit($pdo, array_replace($lead, ['click_id' => ['wrong type']]))[0] === 400, 'Structured click IDs are rejected');
        $raw = str_repeat('a', 131073);
        intakeCheck(orbitraCrmReceiveLead($pdo, $raw, '', '192.0.2.1', '')[0] === 413, 'The body size is bounded');
        $qa = array_replace($lead, ['is_qa_test' => true, 'network_request' => ['token' => 'fixture-token'],
            'network_response' => ['http_code' => 200, 'body' => 'fixture-response', 'network_lead_id' => 'external-id']]);
        intakeCheck(intakeSubmit($pdo, $qa)[0] === 200 && intakeCount($pdo, 'conversions') === 0, 'QA leads stay out of conversion totals');
        $record = $pdo->query('SELECT network_request_json, network_response_json, network_lead_id FROM crm_leads')->fetch(PDO::FETCH_ASSOC);
        intakeCheck($record === ['network_request_json' => '{}', 'network_response_json' => '{"http_code":200}', 'network_lead_id' => 'external-id']
            || $record === ['network_request_json' => '[]', 'network_response_json' => '{"http_code":200}', 'network_lead_id' => 'external-id'], 'Raw exchange content is discarded and the status code and reference survive');
        break;
    case 'recovery':
        $pdo->exec("CREATE TRIGGER fail_lead BEFORE INSERT ON crm_leads BEGIN SELECT RAISE(ABORT, 'fixture outage'); END");
        intakeCheck(intakeSubmit($pdo, $lead) === [503, 'CRM intake unavailable', null], 'A storage failure returns a retryable response without database details');
        intakeCheck(intakeCount($pdo, 'crm_intake_receipts') === 0, 'A failed lead write rolls back the event reservation');
        $pdo->exec('DROP TRIGGER fail_lead');
        intakeCheck(intakeSubmit($pdo, $lead)[0] === 200 && intakeCount($pdo, 'crm_leads') === 1, 'Retry succeeds after storage recovers');
        $pdo->exec('DELETE FROM crm_leads');
        intakeCheck(intakeCount($pdo, 'crm_intake_receipts') === 0, 'Removing a lead also removes its receipt');
        $pdo->exec('DROP TABLE settings');
        intakeCheck(intakeSubmit($pdo, $lead)[0] === 503, 'Unavailable settings never switch signed intake into public mode');
        break;
    default:
        throw new InvalidArgumentException('Choose authorization, retries, validation or recovery');
}
