<?php

/** Summarize delivery health using only counters and UTC timestamps. */
function orbitraPostbackQueueHealth(PDO $pdo, int $now): array
{
    $stamp = gmdate('Y-m-d H:i:s', $now);
    $query = $pdo->prepare("SELECT
        COUNT(*) AS pending,
        COALESCE(SUM(CASE WHEN status = 'pending' AND next_retry_at <= ? THEN 1 ELSE 0 END), 0) AS due,
        MIN(CASE
            WHEN status = 'in_flight' THEN COALESCE(updated_at, created_at)
            WHEN next_retry_at <= ? THEN next_retry_at
        END) AS oldest
        FROM s2s_postbacks_log WHERE status IN ('pending', 'in_flight')");
    $query->execute([$stamp, $stamp]);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    $settings = $pdo->query("SELECT key, value FROM settings WHERE key IN (
        'postback_queue_enabled', 'postback_queue_last_ping_at', 'postback_queue_last_checked_at'
    )")->fetchAll(PDO::FETCH_KEY_PAIR);
    $time = static function (?string $value) use ($now): ?int {
        if (!$value || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $value)) {
            return null;
        }
        $parsed = strtotime($value . ' UTC');
        return $parsed !== false && $parsed <= $now && gmdate('Y-m-d H:i:s', $parsed) === $value ? $parsed : null;
    };
    $oldest = $time($row['oldest'] ?? null);
    $started = $time($settings['postback_queue_last_ping_at'] ?? null);
    $completed = $time($settings['postback_queue_last_checked_at'] ?? null);
    $enabled = ($settings['postback_queue_enabled'] ?? '1') !== '0';
    $scheduled = $started !== null && $now - $started <= 900;
    $oldestMinutes = $oldest === null ? null : intdiv($now - $oldest, 60);
    $issues = [];
    if ($enabled && $oldest !== null && !$scheduled) {
        $issues[] = ['level' => 'error', 'key' => 'queueWorkerMissing', 'count' => (int) $row['pending'], 'minutes' => $oldestMinutes];
    } elseif ($enabled && $oldest !== null && $now - $oldest > 900) {
        $issues[] = ['level' => 'warning', 'key' => 'queueStalled', 'count' => (int) $row['pending'], 'minutes' => $oldestMinutes];
    }
    return [
        'enabled' => $enabled,
        'scheduled' => $scheduled,
        'pending' => (int) $row['pending'],
        'due' => (int) $row['due'],
        'last_ping_minutes' => $started === null ? null : intdiv($now - $started, 60),
        'oldest_pending_minutes' => $oldestMinutes,
        'last_started_at' => $started === null ? null : gmdate('c', $started),
        'last_completed_at' => $completed === null ? null : gmdate('c', $completed),
        'completion_fresh' => $completed !== null && $now - $completed <= 900,
        'issues' => $issues,
    ];
}
