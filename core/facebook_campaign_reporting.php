<?php
declare(strict_types=1);

function cloakrReportDate($value): bool
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) return false;
    [$year, $month, $day] = array_map('intval', explode('-', $value));
    return checkdate($month, $day, $year);
}

function cloakrFacebookCampaignReporting(PDO $pdo): void
{
    $method = $_SERVER['REQUEST_METHOD'];
    header('Cache-Control: private, no-store');
    $installed = $pdo->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='cloakr_fb_state'")->fetchColumn();
    if (!$installed && $method === 'GET') {
        echo json_encode(['status' => 'success', 'enabled' => false]);
        return;
    }
    if (!$installed || !in_array($method, ['GET', 'POST'], true)) {
        http_response_code($installed ? 405 : 503);
        echo json_encode(['status' => 'error', 'message' => 'Reporting is unavailable.']);
        return;
    }
    if ($method === 'GET') {
        $state = $pdo->query('SELECT started_at,updated_at,has_token FROM cloakr_fb_state WHERE id=1')->fetch(PDO::FETCH_ASSOC);
        $rows = $pdo->query("SELECT c.id,c.name,c.alias,d.name AS domain_name,
            m.meta_id,m.date_from,m.date_to,m.status,m.error,m.fetched_from,m.fetched_to,m.link_clicks,m.fetched_at
            FROM campaigns c LEFT JOIN domains d ON d.id=c.domain_id
            LEFT JOIN cloakr_fb_import m ON m.campaign_id=c.id WHERE c.is_archived=0 ORDER BY c.name,c.id")->fetchAll(PDO::FETCH_ASSOC);
        $quality = $pdo->query("SELECT q.campaign_id,q.day,q.source,q.assessed,q.suspected FROM cloakr_traffic_quality q
            JOIN (SELECT campaign_id,MAX(day) AS day FROM cloakr_traffic_quality GROUP BY campaign_id) latest
            ON latest.day=q.day AND latest.campaign_id=q.campaign_id")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['status' => 'success', 'enabled' => true, 'state' => $state,
            'rows' => $rows, 'quality' => $quality]);
        return;
    }
    $body = json_decode(orbitraRequestBody(), true);
    $cid = filter_var($body['campaign_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $meta = $body['meta_id'] ?? null;
    $from = $body['date_from'] ?? null;
    $to = $body['date_to'] ?? null;
    if (!$cid || !is_string($meta) || !preg_match('/^[1-9][0-9]{4,29}$/D', $meta)
        || !cloakrReportDate($from) || !cloakrReportDate($to) || $from > $to || $to > gmdate('Y-m-d')) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'message' => 'Enter a numeric Meta campaign ID and a valid date range ending today or earlier.']);
        return;
    }
    $exists = $pdo->prepare('SELECT 1 FROM campaigns WHERE id=? AND is_archived=0');
    $exists->execute([$cid]);
    if (!$exists->fetchColumn()) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Campaign unavailable.']);
        return;
    }
    $exists->closeCursor();
    try {
        $stmt = $pdo->prepare("INSERT INTO cloakr_fb_import(campaign_id,meta_id,date_from,date_to,request_id,status)
            VALUES(?,?,?,?,?,'queued') ON CONFLICT(campaign_id) DO UPDATE SET
            meta_id=excluded.meta_id,date_from=excluded.date_from,date_to=excluded.date_to,
            request_id=excluded.request_id,status='queued',error=NULL,
            fetched_from=CASE WHEN meta_id=excluded.meta_id THEN fetched_from END,
            fetched_to=CASE WHEN meta_id=excluded.meta_id THEN fetched_to END,
            fetched_at=CASE WHEN meta_id=excluded.meta_id THEN fetched_at END,
            link_clicks=CASE WHEN meta_id=excluded.meta_id THEN link_clicks END");
        $stmt->execute([$cid, $meta, $from, $to, bin2hex(random_bytes(16))]);
    } catch (PDOException $e) {
        if ($e->getCode() !== '23000') throw $e;
        http_response_code(409);
        echo json_encode(['status' => 'error', 'message' => 'That Meta campaign already belongs to another Cloakr campaign.']);
        return;
    }
    echo json_encode(['status' => 'success']);
}
