// Tell IndexNow search engines (Bing, Yandex, Seznam, Naver) about new or changed pages.
// The key file public/<key>.txt must already be live on the site, so run this after a deploy.
//   npm run indexnow                      -> every URL in the live sitemap
//   npm run indexnow -- /news/x /blog     -> only these paths
// https://www.indexnow.org/documentation
import { readdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

const SITE = 'https://gamenews.online';
const publicDir = fileURLToPath(new URL('../public', import.meta.url));
const keyFile = readdirSync(publicDir).find((f) => /^[0-9a-f]{32}\.txt$/.test(f));
if (!keyFile) throw new Error('No IndexNow key file (32 hex characters + .txt) in public/.');
const key = keyFile.replace(/\.txt$/, '');

const live = await fetch(`${SITE}/${keyFile}`);
if (!live.ok || (await live.text()).trim() !== key) {
  throw new Error(`${SITE}/${keyFile} is not live yet. Deploy first, then run this again.`);
}

let urls = process.argv.slice(2).map((p) => new URL(p, SITE).toString());
if (urls.length === 0) {
  const index = await (await fetch(`${SITE}/sitemap-index.xml`)).text();
  for (const sitemap of index.match(/<loc>[^<]+<\/loc>/g) ?? []) {
    const xml = await (await fetch(sitemap.slice(5, -6))).text();
    urls.push(...(xml.match(/<loc>[^<]+<\/loc>/g) ?? []).map((loc) => loc.slice(5, -6)));
  }
}
urls = [...new Set(urls)].filter((u) => u.startsWith(SITE));
if (urls.length === 0) throw new Error('No URLs to submit.');

const response = await fetch('https://api.indexnow.org/indexnow', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json; charset=utf-8' },
  body: JSON.stringify({ host: new URL(SITE).host, key, keyLocation: `${SITE}/${keyFile}`, urlList: urls }),
});
// 200 = received, 202 = received and the key is still being validated.
console.log(`IndexNow: HTTP ${response.status} for ${urls.length} URL(s)`);
if (response.status >= 300) {
  console.log(await response.text());
  process.exitCode = 1;
}
