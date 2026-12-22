import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';

const dist = path.resolve('dist');
const manifest = JSON.parse(fs.readFileSync(path.join(dist, '.vite/manifest.json'), 'utf8'));
const builtFile = relative => {
  const target = path.resolve(dist, relative);
  assert.ok(target.startsWith(dist + path.sep), relative);
  assert.ok(fs.statSync(target).size > 0, relative);
  return target;
};

test('every compiled entry, lazy import, stylesheet and manifest asset exists', () => {
  assert.ok(manifest['index.html']?.isEntry);
  for (const record of Object.values(manifest)) {
    builtFile(record.file);
    for (const file of [...(record.css ?? []), ...(record.assets ?? [])]) builtFile(file);
    for (const key of [...(record.imports ?? []), ...(record.dynamicImports ?? [])]) assert.ok(manifest[key], key);
  }
});

test('the built shell uses its own coherent entry and local dependencies', () => {
  const shell = fs.readFileSync(builtFile('index.html'), 'utf8');
  assert.ok(shell.includes('/frontend/dist/' + manifest['index.html'].file));
  for (const css of manifest['index.html'].css ?? []) assert.ok(shell.includes('/frontend/dist/' + css));
  assert.ok(shell.includes('id="public-branding"'));
  assert.ok(shell.includes('__APP_BRAND_JSON__'));
  assert.ok(shell.includes('__APP_BRAND_NAME__'));
  assert.ok(shell.includes('/frontend/dist/local/fonts.css'));
  assert.ok(shell.includes('/frontend/dist/local/jszip.min.js'));
  assert.equal(/fonts\.googleapis\.com|fonts\.gstatic\.com|cdn\.jsdelivr\.net/.test(shell), false);
});

test('Geeks of Cybernet logos and app icons agree with the public configuration', () => {
  const brand = JSON.parse(fs.readFileSync('../branding.json', 'utf8'));
  assert.equal(brand.name, 'Geeks of Cybernet');
  assert.equal(brand.show_vendor_promotions, false);
  assert.equal(brand.environment_label, 'Production');
  assert.equal(brand.support_email, '');
  assert.equal(brand.support_url, '');
  for (const [field, size] of [['icon192_url', 192], ['icon512_url', 512], ['apple_touch_icon_url', 180]]) {
    const relative = brand[field].replace(/^\/frontend\/dist\//, '');
    const icon = fs.readFileSync(builtFile(relative));
    assert.equal(icon.subarray(1, 4).toString(), 'PNG');
    assert.equal(icon.readUInt32BE(16), size);
    assert.equal(icon.readUInt32BE(20), size);
    assert.deepEqual(icon, fs.readFileSync(path.join('public', relative)));
  }
  for (const field of ['logo_url', 'logo_dark_url', 'favicon_url']) {
    const relative = brand[field].replace(/^\/frontend\/dist\//, '');
    const asset = fs.readFileSync(builtFile(relative));
    assert.match(asset.toString('utf8'), /<title[^>]*>Geeks of Cybernet/);
    assert.doesNotMatch(asset.toString('utf8'), /<script\b|<foreignObject\b|(?:xlink:)?href="https?:/i);
    assert.deepEqual(asset, fs.readFileSync(path.join('public', relative)));
  }
});

test('local fonts, JSZip and required notices retain their source bytes', () => {
  for (const name of ['fonts.css', 'jszip.min.js', ...Array.from({length: 8}, (_, i) => `fonts/font-${i + 1}.ttf`), 'notices/JetBrains-Mono-OFL.txt', 'notices/Plus-Jakarta-Sans-OFL.txt', 'notices/JSZip-LICENSE.txt', 'notices/index.html']) {
    assert.deepEqual(fs.readFileSync(builtFile('local/' + name)), fs.readFileSync(path.join('public/local', name)));
  }
  const notices = fs.readFileSync(builtFile('local/notices/index.html'), 'utf8');
  assert.ok(notices.includes('MIT'));
  assert.ok(notices.includes('SIL OPEN FONT LICENSE'));
  assert.equal(/<script\b/i.test(notices), false);
});
