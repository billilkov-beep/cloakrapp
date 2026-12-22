<?php

require_once __DIR__ . '/lib/http.php';

function expectRuntimeHttp(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
    echo "PASS: $label\n";
}

putenv('ORBITRA_STATIC_LANDINGS_ONLY=1');
$harness = new OrbitraTestHarness(dirname(__DIR__));
$harness->useProductionRouter();
$harness->start();
try {
    $pdo = $harness->getPdo();
    $pdo->exec("INSERT OR REPLACE INTO settings (key, value) VALUES ('allow_php_landings', '1')");
    // The development router dispatches /lander paths on registered hosts.
    $pdo->exec("INSERT INTO domains (name, status, admin_access) VALUES ('127.0.0.1', 'OK', 1)");
    $pdo->exec("INSERT INTO landings (name, url, type, state, slug, is_archived)
        VALUES ('Isolated fixture', '', 'local', 'active', 'runtime-fixture', 0)");
    $dir = $harness->getWorkingDir() . '/landings/runtime-fixture';
    mkdir($dir, 0755, true);
    file_put_contents($dir . '/index.html', '<!doctype html><title>Fixture</title><p>Static fixture page</p>');
    file_put_contents($dir . '/render.php', '<?php echo "Dynamic fixture page";');

    $page = $harness->get('/lander/runtime-fixture/');
    expectRuntimeHttp($page['code'] === 200 && str_contains($page['body'], 'Static fixture page'), 'Ordinary static landing routes still render (HTTP ' . $page['code'] . ')');
    $phpPage = $harness->get('/lander/runtime-fixture/render.php');
    expectRuntimeHttp($phpPage['code'] === 503 && !str_contains($phpPage['body'], 'Dynamic fixture page'), 'The host policy prevents in-process execution of a local PHP page');

    $password = 'runtime-fixture-password';
    $pdo->prepare("INSERT INTO users (username, password, role, is_active, permissions_json) VALUES (?, ?, 'admin', 1, '{}')")
        ->execute(['runtime-fixture-admin', password_hash($password, PASSWORD_DEFAULT)]);
    $login = $harness->postWithHeaders('/api.php?action=login',
        json_encode(['username'=>'runtime-fixture-admin','password'=>$password], JSON_THROW_ON_ERROR),
        ['Content-Type: application/json']);
    preg_match('/ORBITRASESSID=([^;]+)/', $login['headers']['Set-Cookie'] ?? '', $cookie);
    $csrf = json_decode($login['body'], true, 512, JSON_THROW_ON_ERROR)['data']['csrf_token'] ?? '';
    if (!$csrf || empty($cookie[1])) {
        throw new RuntimeException('Fixture administrator login failed');
    }
    $headers = ['Cookie: ORBITRASESSID=' . $cookie[1], 'X-CSRF-TOKEN: ' . $csrf, 'Content-Type: application/json'];
    $actual = $harness->getWithHeaders('/api.php?action=global_settings', $headers);
    $settings = json_decode($actual['body'], true, 512, JSON_THROW_ON_ERROR)['data'];
    expectRuntimeHttp($settings['allow_php_landings'] === '0' && $settings['php_landings_host_locked'] === true, 'The panel receives the effective host policy');
    $request = $harness->postWithHeaders('/api.php?action=global_settings', '{"settings":{"allow_php_landings":"1"}}', $headers);
    $response = json_decode($request['body'], true, 512, JSON_THROW_ON_ERROR);
    expectRuntimeHttp($request['code'] === 409 && $response['code'] === 'php_landings_host_locked', 'A panel setting cannot override the host policy');
} finally {
    unset($pdo);
    $harness->stop();
    putenv('ORBITRA_STATIC_LANDINGS_ONLY');
}
