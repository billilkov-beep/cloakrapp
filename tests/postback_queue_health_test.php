<?php

require_once __DIR__ . '/../core/PostbackQueueHealth.php';

function healthCheck(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
    echo "PASS: $label\n";
}

$now = strtotime('2026-04-15T12:00:00Z');
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE TABLE settings (key TEXT PRIMARY KEY, value TEXT)');
$pdo->exec('CREATE TABLE s2s_postbacks_log (status TEXT, created_at TEXT, updated_at TEXT, next_retry_at TEXT, url TEXT)');
$pdo->exec("INSERT INTO settings VALUES ('postback_queue_last_ping_at', '2026-04-15 11:59:10'),
    ('postback_queue_last_checked_at', '2026-04-15 11:58:40'), ('postback_queue_enabled', '1')");
$insert = $pdo->prepare('INSERT INTO s2s_postbacks_log VALUES (?, ?, ?, ?, ?)');
$nowUtc = gmdate('Y-m-d H:i:s', $now);
$oldUtc = gmdate('Y-m-d H:i:s', $now - 1200);

switch ($argv[1] ?? '') {
    case 'fresh':
        $insert->execute(['pending', $oldUtc, null, $nowUtc, 'https://example.test/fixture']);
        $report = orbitraPostbackQueueHealth($pdo, $now);
        healthCheck($report['scheduled'] && $report['completion_fresh'] && $report['due'] === 1, 'Recent startup and a completed check are distinguishable');
        healthCheck($report['last_completed_at'] === '2026-04-15T11:58:40+00:00' && $report['issues'] === [], 'Current due work is not flagged as stalled');
        break;
    case 'backoff':
        $pdo->exec("UPDATE settings SET value = '2026-04-15 11:00:00' WHERE key = 'postback_queue_last_ping_at'");
        $insert->execute(['pending', $oldUtc, null, '2026-04-15 12:30:00', 'https://example.test/fixture']);
        $report = orbitraPostbackQueueHealth($pdo, $now);
        healthCheck($report['pending'] === 1 && $report['due'] === 0 && $report['issues'] === [], 'Future retries do not create an overdue alert');
        break;
    case 'stalled':
        $insert->execute(['in_flight', $oldUtc, $oldUtc, $nowUtc, 'https://example.test/fixture']);
        $pdo->exec("UPDATE settings SET value = '2026-04-15 11:00:00' WHERE key = 'postback_queue_last_checked_at'");
        $report = orbitraPostbackQueueHealth($pdo, $now);
        healthCheck($report['scheduled'] && !$report['completion_fresh'] && $report['issues'][0]['key'] === 'queueStalled', 'A fresh start cannot hide stuck delivery');
        $pdo->exec("UPDATE settings SET value = '2026-04-15 11:00:00' WHERE key = 'postback_queue_last_ping_at'");
        $report = orbitraPostbackQueueHealth($pdo, $now);
        healthCheck(!$report['scheduled'] && $report['issues'][0]['key'] === 'queueWorkerMissing', 'Stopped worker is reported with overdue work');
        break;
    case 'disabled':
        $pdo->exec("UPDATE settings SET value = '0' WHERE key = 'postback_queue_enabled'");
        $pdo->exec("UPDATE settings SET value = '2026-04-16 00:00:00' WHERE key = 'postback_queue_last_ping_at'");
        $insert->execute(['pending', $oldUtc, null, $oldUtc, 'https://example.test/fixture?token=fixture-not-for-output']);
        $report = orbitraPostbackQueueHealth($pdo, $now);
        healthCheck(!$report['enabled'] && !$report['scheduled'] && $report['issues'] === [], 'Disabled workers and future clock values are handled explicitly');
        healthCheck(!str_contains(json_encode($report, JSON_THROW_ON_ERROR), 'fixture-not-for-output'), 'Health data contains no destination URLs or tokens');
        break;
    default:
        throw new InvalidArgumentException('Choose fresh, backoff, stalled or disabled');
}
