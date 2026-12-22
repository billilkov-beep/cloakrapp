<?php

require_once dirname(__DIR__) . '/lib/http.php';

function expectBrandHttp(bool $condition, string $description): void
{
    if (!$condition) {
        throw new RuntimeException($description);
    }
    echo "PASS: $description\n";
}

$root = dirname(__DIR__, 2);
$config = json_decode(file_get_contents($root . '/branding.json'), true, 512, JSON_THROW_ON_ERROR);
$harness = new OrbitraTestHarness($root);
$harness->useProductionRouter();
$harness->start();
try {
    $workingDir = $harness->getWorkingDir();
    $paths = ['/branding.json', '/frontend/dist/index.html', '/frontend/dist/.vite/manifest.json'];
    $assetKeys = ['logo_url', 'logo_dark_url', 'favicon_url', 'icon192_url', 'icon512_url', 'apple_touch_icon_url'];
    foreach (array_merge($paths, array_map(static fn($key) => $config[$key], $assetKeys)) as $relative) {
        $destination = $workingDir . $relative;
        if (!is_dir(dirname($destination))) {
            mkdir(dirname($destination), 0700, true);
        }
        if (!copy($root . $relative, $destination)) {
            throw new RuntimeException('Could not copy the presentation fixture');
        }
    }
    $page = $harness->get('/admin.php');
    expectBrandHttp($page['code'] === 200 && str_contains($page['body'], '<title>Geeks of Cybernet</title>')
        && !str_contains($page['body'], '__APP_BRAND_'), 'Login HTML renders the requested product name');
    preg_match('/<script id="public-branding" type="application\/json">(.*?)<\/script>/s', $page['body'], $match);
    $publicBrand = json_decode($match[1] ?? '', true, 512, JSON_THROW_ON_ERROR);
    expectBrandHttp($publicBrand['logo_url'] === $config['logo_url'] && $publicBrand['logo_dark_url'] === $config['logo_dark_url']
        && $publicBrand['show_vendor_promotions'] === false, 'The login shell provides both approved wordmarks');

    $manifestResponse = $harness->get('/admin.php?orbitra_manifest=1');
    $manifest = json_decode($manifestResponse['body'], true, 512, JSON_THROW_ON_ERROR);
    expectBrandHttp($manifestResponse['code'] === 200 && $manifest['name'] === 'Geeks of Cybernet'
        && $manifest['icons'][0]['src'] === $config['icon192_url'], 'Installed app metadata uses Geeks of Cybernet and its app icon');

    foreach ($assetKeys as $key) {
        $url = $config[$key];
        $asset = $harness->get($url);
        expectBrandHttp($asset['code'] === 200 && $asset['body'] === file_get_contents($root . $url), 'Local brand asset is served intact: ' . $key);
    }
} finally {
    $harness->stop();
}
