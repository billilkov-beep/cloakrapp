<?php

require_once __DIR__ . '/../core/PhpLanding.php';

function runtimeCheck(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
    echo "PASS: $label\n";
}

$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE TABLE settings (key TEXT PRIMARY KEY, value TEXT)');
putenv('ORBITRA_STATIC_LANDINGS_ONLY');
switch ($argv[1] ?? '') {
    case 'host_override':
        $pdo->exec("INSERT INTO settings VALUES ('allow_php_landings', '1')");
        putenv('ORBITRA_STATIC_LANDINGS_ONLY=1');
        runtimeCheck(!PhpLanding::enabled($pdo), 'A host lock takes precedence over an enabled panel setting');
        break;
    case 'legacy':
        runtimeCheck(PhpLanding::enabled($pdo), 'A legacy installation without an explicit setting keeps its established behavior');
        $pdo->exec("INSERT INTO settings VALUES ('allow_php_landings', '1')");
        runtimeCheck(PhpLanding::enabled($pdo), 'An explicitly enabled unlocked installation keeps its configured mode');
        break;
    case 'panel_disabled':
        $pdo->exec("INSERT INTO settings VALUES ('allow_php_landings', '0')");
        runtimeCheck(!PhpLanding::enabled($pdo), 'An unlocked installation respects the panel setting when PHP is disabled');
        break;
    case 'settings_unavailable':
        $pdo->exec('DROP TABLE settings');
        runtimeCheck(!PhpLanding::enabled($pdo), 'A settings failure cannot switch active execution on');
        break;
    default:
        throw new InvalidArgumentException('Choose host_override, legacy, panel_disabled or settings_unavailable');
}
