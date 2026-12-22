<?php
require dirname(__DIR__, 2) . '/core/branding.php';
function expect($condition,$label){if(!$condition)throw new RuntimeException($label);}
$file=tempnam(sys_get_temp_dir(),'brand-contract-');
$legacy=orbitraGetPublicBrand($file.'-missing');
expect($legacy['name']==='Application' && $legacy['show_vendor_promotions']===false,'Missing configuration must remain neutral.');
file_put_contents($file,json_encode(['name'=>'test','tagline'=>'QA','show_vendor_promotions'=>false,'support_url'=>'https://support.example.test/help','api_key'=>'not-public','routing_rules'=>['ignored'=>true]]));
$valid=orbitraGetPublicBrand($file);
expect($valid['name']==='test' && $valid['show_vendor_promotions']===false,'Configured name and promotion choice.');
expect($valid['support_url']==='https://support.example.test/help','Valid HTTPS support.');
expect(!array_key_exists('api_key',$valid) && !array_key_exists('routing_rules',$valid),'Only public presentation fields may leave the helper.');
file_put_contents($file,'{invalid JSON');$bad=orbitraGetPublicBrand($file);
expect($bad['name']==='Application' && !$bad['show_vendor_promotions'] && $bad['support_url']==='','Malformed configuration must have a neutral fallback.');
file_put_contents($file,json_encode(['name'=>'<script>test</script>','logo_url'=>'//outside.example.test/a.svg','support_url'=>'javascript:alert(1)','support_email'=>"test\r\n@example.test",'show_vendor_promotions'=>'true']));
$unsafe=orbitraGetPublicBrand($file);
expect($unsafe['name']==='Application' && $unsafe['logo_url']==='' && $unsafe['support_url']==='' && $unsafe['support_email']==='' && !$unsafe['show_vendor_promotions'],'Invalid public values must be rejected.');
file_put_contents($file,json_encode(['name'=>'test & QA','support_url'=>'https://user:pass@example.test/help','favicon_url'=>'/../../secret.png']));
$escaped=orbitraGetPublicBrand($file);
expect(htmlspecialchars($escaped['name'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')==='test &amp; QA','HTML escaping contract.');
expect($escaped['support_url']==='' && $escaped['favicon_url']==='/frontend/dist/favicon.svg','No credential-bearing URLs or path traversal.');
$configured = orbitraGetPublicBrand();
expect($configured['name'] === 'Geeks of Cybernet' && $configured['logo_url'] !== '' && $configured['logo_dark_url'] !== '', 'Configured wordmarks for the two themes.');
foreach (['logo_url', 'logo_dark_url', 'favicon_url', 'icon192_url', 'icon512_url', 'apple_touch_icon_url'] as $field) {
    expect(is_file(dirname(__DIR__, 2) . $configured[$field]), 'Built asset exists: ' . $field);
}
unlink($file);echo json_encode(['passed'=>true]);
