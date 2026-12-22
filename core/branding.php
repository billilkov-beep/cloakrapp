<?php
/** Public presentation settings only; never return credentials or routing rules. */
function orbitraGetPublicBrand(?string $path = null): array {
    $legacy = [
        'name'=>'Orbitra.link', 'tagline'=>'Traffic Management System',
        'logo_url'=>'', 'logo_dark_url'=>'', 'favicon_url'=>'/frontend/dist/favicon.svg',
        'icon192_url'=>'/frontend/dist/icons/icon-192.png',
        'icon512_url'=>'/frontend/dist/icons/icon-512.png',
        'apple_touch_icon_url'=>'/frontend/dist/icons/apple-touch-icon.png',
        'support_email'=>'info@orbitra.link', 'support_url'=>'https://t.me/fenjo26',
        'show_vendor_promotions'=>true, 'environment_label'=>''
    ];
    $neutral = array_replace($legacy, [
        'name'=>'Application', 'tagline'=>'', 'support_email'=>'',
        'support_url'=>'', 'show_vendor_promotions'=>false
    ]);
    $path = $path ?? (__DIR__ . '/../branding.json');
    if (!is_file($path)) return $neutral;
    $raw = json_decode((string)file_get_contents($path), true);
    if (!is_array($raw) || array_is_list($raw)) return $neutral;
    $brand = $neutral;
    foreach (['name'=>64, 'tagline'=>160, 'environment_label'=>80] as $key=>$limit) {
        if (isset($raw[$key]) && is_string($raw[$key])) {
            $value = trim($raw[$key]);
            if ($value !== '' && mb_strlen($value, 'UTF-8') <= $limit
                && !preg_match('/[\x00-\x1F\x7F<>]/u', $value)) $brand[$key] = $value;
        }
    }
    foreach (['logo_url','logo_dark_url','favicon_url','icon192_url','icon512_url','apple_touch_icon_url'] as $key) {
        $value = $raw[$key] ?? '';
        if (is_string($value) && preg_match('~^/(?!/)(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_.-]+\.(?:svg|png|webp|ico)$~D', $value)) $brand[$key] = $value;
    }
    $email = $raw['support_email'] ?? '';
    if (is_string($email) && strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL)) $brand['support_email'] = $email;
    $url = $raw['support_url'] ?? '';
    if (is_string($url) && strlen($url) <= 2048 && filter_var($url, FILTER_VALIDATE_URL)) {
        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') === 'https' && !empty($parts['host'])
            && !isset($parts['user']) && !isset($parts['pass'])
            && !preg_match('/[\x00-\x20\x7F]/', $url)) $brand['support_url'] = $url;
    }
    $brand['show_vendor_promotions'] = ($raw['show_vendor_promotions'] ?? false) === true;
    return $brand;
}
