import { mkdirSync, writeFileSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const base = process.env.UI_AUDIT_BASE || 'http://127.0.0.1:8000';
const chrome = process.env.UI_AUDIT_CHROME
  || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

const viewports = [
  ['mobile', 320, 568], ['mobile', 360, 800], ['mobile', 375, 812], ['mobile', 390, 844],
  ['mobile', 412, 915], ['mobile', 430, 932],
  ['tablet', 768, 1024], ['tablet', 820, 1180], ['tablet', 1024, 768], ['tablet', 1024, 1366],
  ['desktop', 1280, 720], ['desktop', 1366, 768], ['desktop', 1440, 900], ['desktop', 1536, 864],
  ['desktop', 1680, 1050], ['desktop', 1920, 1080], ['desktop', 2048, 1152], ['desktop', 2560, 1440],
];

const pages = [
  ['cart', '/samples/cart'],
  ['checkout', '/samples/checkout'],
  ['track', '/samples/track'],
  ['product', '/sandstone-agra-red'],
  ['admin-orders', '/admin/sample-orders'],
  ['admin-inquiries', '/admin/inquiries'],
  ['admin-settings', '/admin/sample-settings'],
  ['admin-grades', '/admin/sample-grades'],
];

const report = [];

for (const [group, width, height] of viewports) {
  for (const [name, path] of pages) {
    const folder = name.startsWith('admin-') ? 'admin' : group;
    const dir = join(root, 'ui-audit', folder);
    mkdirSync(dir, { recursive: true });
    const file = join(dir, `${name}-${width}x${height}.png`);
    const result = spawnSync(chrome, [
      '--headless=new',
      '--disable-gpu',
      `--window-size=${width},${height}`,
      `--screenshot=${file}`,
      `${base}${path}`,
    ], { encoding: 'utf8' });
    report.push({
      page: name,
      viewport: `${width}x${height}`,
      file,
      ok: result.status === 0,
      error: result.stderr?.slice(0, 200) || '',
    });
  }
}

writeFileSync(join(root, 'ui-audit', 'report.json'), JSON.stringify(report, null, 2));
const failed = report.filter((row) => !row.ok);
console.log(`Captured ${report.length} screenshots. Failures: ${failed.length}`);
if (failed.length) {
  process.exitCode = 1;
}
