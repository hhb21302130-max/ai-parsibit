#!/usr/bin/env node
/**
 * کپی assetهای کتابخانه‌های محلی به پوشه public/assets
 * (هیچ فایلی از CDN بارگذاری نمی‌شود)
 */
import { copyFileSync, mkdirSync, existsSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const copies = [
  ['node_modules/flyonui/flyonui.js', 'public/assets/js/flyonui.js'],
  [
    'node_modules/@fontsource-variable/vazirmatn/files/vazirmatn-arabic-wght-normal.woff2',
    'public/assets/fonts/vazirmatn-arabic.woff2',
  ],
  [
    'node_modules/@fontsource-variable/vazirmatn/files/vazirmatn-latin-wght-normal.woff2',
    'public/assets/fonts/vazirmatn-latin.woff2',
  ],
  [
    'node_modules/@fontsource-variable/vazirmatn/files/vazirmatn-latin-ext-wght-normal.woff2',
    'public/assets/fonts/vazirmatn-latin-ext.woff2',
  ],
];

for (const [from, to] of copies) {
  const source = resolve(root, from);
  const target = resolve(root, to);
  mkdirSync(dirname(target), { recursive: true });
  if (!existsSync(source)) {
    console.error(`✗ فایل منبع پیدا نشد: ${from}`);
    process.exitCode = 1;
    continue;
  }
  copyFileSync(source, target);
  console.log(`✓ ${to}`);
}
