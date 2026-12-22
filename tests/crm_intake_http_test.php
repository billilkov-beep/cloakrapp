<?php

require_once __DIR__ . '/lib/http.php';

function verifyCrmHttp(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
    echo "PASS: $label\n";
}

$harness = new OrbitraTestHarness(dirname(__DIR__));
$harness->useProductionRouter();
$harness->start();
try {
    $pdo = $harness->getPdo();
    $pdo->exec("INSERT OR REPLACE INTO settings (key, value) VALUES ('crm_ingest_secret', 'http-fixture-secret')");
    $payload = json_encode(['click_id' => 'crm-qa-click', 'event_id' => 'crm-qa-event', 'is_qa_test' => true], JSON_THROW_ON_ERROR);
    $headers = ['Content-Type: application/json', 'X-Orbitra-Signature: ' . hash_hmac('sha256', $payload, 'http-fixture-secret')];

    verifyCrmHttp($harness->get('/crm-ingest')['code'] === 405, 'The production route requires POST');
    $unsigned = $harness->postWithHeaders('/crm-ingest', $payload, ['Content-Type: application/json']);
    verifyCrmHttp($unsigned['code'] === 401 && (int) $pdo->query('SELECT COUNT(*) FROM crm_leads')->fetchColumn() === 0, 'A configured route rejects an unsigned submission');
    $accepted = $harness->postWithHeaders('/crm-ingest', $payload, $headers);
    $acceptedData = json_decode($accepted['body'], true, 512, JSON_THROW_ON_ERROR);
    verifyCrmHttp($accepted['code'] === 200 && $acceptedData['data']['lead_id'] > 0
        && !empty($accepted['headers']['X-Request-Id']), 'The route returns the lead and request references');
    $retry = $harness->postWithHeaders('/crm-ingest', $payload, $headers);
    $retryData = json_decode($retry['body'], true, 512, JSON_THROW_ON_ERROR);
    verifyCrmHttp($retry['code'] === 200 && $retryData['data']['lead_id'] === $acceptedData['data']['lead_id']
        && (int) $pdo->query('SELECT COUNT(*) FROM crm_leads')->fetchColumn() === 1
        && (int) $pdo->query('SELECT COUNT(*) FROM conversions')->fetchColumn() === 0, 'A signed HTTP retry adds neither another lead nor a QA conversion');
} finally {
    unset($pdo);
    $harness->stop();
}
