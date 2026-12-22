<?php

require_once __DIR__ . '/../core/landing_path.php';

function expectArchive(bool $condition, string $description): void
{
    if (!$condition) {
        throw new RuntimeException($description);
    }
    echo "PASS: $description\n";
}

function fixtureArchive(string $file, array $entries): ZipArchive
{
    $zip = new ZipArchive();
    if ($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Could not open archive fixture');
    }
    foreach ($entries as $path => $payload) {
        if (!$zip->addFromString($path, $payload)) {
            throw new RuntimeException('Could not write archive fixture');
        }
    }
    $zip->close();
    if ($zip->open($file) !== true) {
        throw new RuntimeException('Could not reopen archive fixture');
    }
    return $zip;
}

$scratch = sys_get_temp_dir() . '/orbitra-archive-policy-' . bin2hex(random_bytes(8));
mkdir($scratch, 0700);
$zip = null;
try {
    $file = $scratch . '/fixture.zip';
    switch ($argv[1] ?? '') {
        case 'static':
            $zip = fixtureArchive($file, ['fixture/index.html' => '<p>Static fixture</p>', 'fixture/css/main.css' => 'body{margin:0}']);
            $dest = $scratch . '/landing';
            $result = orbitraExtractArchiveSwap($zip, $dest, new PDO('sqlite::memory:'));
            $zip = null; // the upload handler owns and closes it
            expectArchive($result['ok'] && file_get_contents($dest . '/index.html') === '<p>Static fixture</p>', 'A valid static archive is installed by the normal upload handler');
            expectArchive(is_file($dest . '/css/main.css'), 'The nested assets survive the normal upload');
            break;
        case 'entry_budget':
            $zip = fixtureArchive($file, ['index.html' => '<p>Fixture</p>', 'style.css' => 'body{}']);
            expectArchive(orbitraLandingArchiveError($zip, maxEntries: 1) === 'zip_entry_limit', 'An archive beyond the entry budget is declined');
            expectArchive(orbitraLandingArchiveError($zip, maxEntries: 2) === null, 'The boundary itself is allowed');
            break;
        case 'expanded_budget':
            $zip = fixtureArchive($file, ['index.html' => '123456', 'style.css' => '12345']);
            expectArchive(orbitraLandingArchiveError($zip, maxFileBytes: 5) === 'zip_expanded_size_limit', 'The per-file expanded limit applies');
            expectArchive(orbitraLandingArchiveError($zip, maxTotalBytes: 10) === 'zip_expanded_size_limit', 'The combined expanded limit applies');
            expectArchive(orbitraLandingArchiveError($zip, maxTotalBytes: 11) === null, 'A fixture at the expanded limit is accepted');
            break;
        case 'portable_names':
            $zip = fixtureArchive($file, ['INDEX.html' => '<p>A</p>', 'index.html' => '<p>B</p>']);
            $dest = $scratch . '/landing';
            mkdir($dest);
            file_put_contents($dest . '/index.html', '<p>Existing landing</p>');
            $result = orbitraExtractArchiveSwap($zip, $dest, new PDO('sqlite::memory:'));
            $zip = null;
            expectArchive(!$result['ok'] && $result['error']['message'] === 'zip_invalid_entry', 'Names that collide on case-insensitive hosts are declined');
            expectArchive(file_get_contents($dest . '/index.html') === '<p>Existing landing</p>', 'A rejected archive leaves the installed landing intact');
            break;
        default:
            throw new InvalidArgumentException('Choose static, entry_budget, expanded_budget or portable_names');
    }
} finally {
    if ($zip !== null) {
        $zip->close();
    }
    orbitraRmdirTree($scratch);
}
