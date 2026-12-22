<?php

/**
 * Budget and path rules for landing archives. Check these before extraction
 * so analysis, rebuilds and direct uploads use the same limits.
 */
function orbitraLandingArchiveError(
    ZipArchive $archive,
    int $maxEntries = 6000,
    int $maxFileBytes = 268435456,
    int $maxTotalBytes = 805306368
): ?string {
    if ($archive->numFiles < 1 || $archive->numFiles > $maxEntries) {
        return 'zip_entry_limit';
    }

    $seen = [];
    $total = 0;
    for ($index = 0; $index < $archive->numFiles; $index++) {
        $entry = $archive->statIndex($index);
        if ($entry === false) {
            return 'zip_invalid_entry';
        }
        $name = $entry['name'];
        if (!is_string($name) || $name === '' || strlen($name) > 512
            || preg_match('/[\\\\:\x00-\x1f\x7f]|^\//', $name)) {
            return 'zip_invalid_entry';
        }
        $path = rtrim($name, '/');
        $isDirectory = $path !== $name;
        if ($isDirectory && $path . '/' !== $name) {
            return 'zip_invalid_entry';
        }
        foreach (explode('/', $path) as $component) {
            if ($component === '' || rtrim($component, ' .') !== $component
                || preg_match('/^(?:CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])(?:\.|$)/i', $component)) {
                return 'zip_invalid_entry';
            }
        }
        if (!mb_check_encoding($path, 'UTF-8')) {
            return 'zip_invalid_entry';
        }
        $key = mb_strtolower($path, 'UTF-8');
        if (isset($seen[$key])) {
            return 'zip_invalid_entry';
        }
        $seen[$key] = $isDirectory;
        if ($archive->getExternalAttributesIndex($index, $platform, $attributes) && $platform === ZipArchive::OPSYS_UNIX) {
            $fileType = ($attributes >> 16) & 0170000;
            if ($fileType !== 0 && $fileType !== ($isDirectory ? 0040000 : 0100000)) {
                return 'zip_invalid_entry';
            }
        }

        $size = $entry['size'];
        if (!is_int($size) || $size < 0 || $size > $maxFileBytes || $size > $maxTotalBytes - $total) {
            return 'zip_expanded_size_limit';
        }
        $total += $size;
    }

    foreach (array_keys($seen) as $key) {
        while (($slash = strrpos($key, '/')) !== false) {
            $key = substr($key, 0, $slash);
            if (($seen[$key] ?? true) === false) {
                return 'zip_invalid_entry';
            }
        }
    }
    return null;
}
