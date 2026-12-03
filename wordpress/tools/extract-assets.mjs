// Copies the compiled styles, fonts and browser scripts from the Astro build (dist/client) into the
// WordPress theme, so the theme renders with exactly the same CSS and behaviour as gamenews.online.
//
//   cd "Game News" && npm run build && node wordpress/tools/extract-assets.mjs
//
// Inline <script type="module"> blocks are saved as files and listed in assets/js/manifest.json,
// keyed by what they do, so templates can enqueue them by name.
import { readFileSync, writeFileSync, mkdirSync, readdirSync, copyFileSync, existsSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const dist = join(root, 'dist', 'client');
const theme = join(root, 'wordpress', 'gamenews-theme');
const out = (p) => { mkdirSync(dirname(join(theme, p)), { recursive: true }); return join(theme, p); };

const pages = {
  home: 'index.html',
  article: 'news/gta-vi-release-watchlist/index.html',
  calendar: 'blog/index.html',
  games: 'games/index.html',
  app: 'apps/cyberpunk-2077/index.html',
  specs: 'pc-requirements/index.html',
  about: 'about/index.html',
  contact: 'contact/index.html',
  privacy: 'privacy/index.html',
  search: 'search/index.html',
  notFound: '404.html',
};

// 1. Stylesheets, in the order pages load them (later files override earlier ones).
const cssOrder = [];
for (const file of Object.values(pages)) {
  const path = join(dist, file);
  if (!existsSync(path)) continue;
  const html = readFileSync(path, 'utf8');
  for (const m of html.matchAll(/<link rel="stylesheet" href="\/_astro\/([^"]+\.css)">/g)) {
    if (!cssOrder.includes(m[1])) cssOrder.push(m[1]);
  }
}
let css = '';
for (const file of cssOrder) {
  css += `/* ${file} */\n` + readFileSync(join(dist, '_astro', file), 'utf8').replace(/url\(\/_astro\//g, 'url(../fonts/') + '\n';
}
writeFileSync(out('assets/css/site.css'), css);

// 2. Fonts referenced by the CSS or preloaded by the layout.
for (const file of readdirSync(join(dist, '_astro'))) {
  if (file.endsWith('.woff2')) copyFileSync(join(dist, '_astro', file), out(`assets/fonts/${file}`));
}

// 3. External module scripts and inline module scripts.
const manifest = {};
const seen = new Map();
for (const [page, file] of Object.entries(pages)) {
  const path = join(dist, file);
  if (!existsSync(path)) continue;
  const html = readFileSync(path, 'utf8');
  for (const m of html.matchAll(/<script type="module" src="\/_astro\/([^"]+)"><\/script>/g)) {
    copyFileSync(join(dist, '_astro', m[1]), out(`assets/js/${m[1]}`));
    (manifest[page] ||= []).push({ src: m[1] });
  }
  let i = 0;
  for (const m of html.matchAll(/<script type="module">([\s\S]*?)<\/script>/g)) {
    const code = m[1];
    if (!seen.has(code)) {
      const name = `inline-${page}-${++i}.js`;
      seen.set(code, name);
      writeFileSync(out(`assets/js/${name}`), code.replace(/from"\/_astro\//g, 'from"./').replace(/import"\/_astro\//g, 'import"./'));
    }
    (manifest[page] ||= []).push({ inline: seen.get(code), preview: code.slice(0, 120) });
  }
}
// Chunks imported by the module scripts.
for (const file of readdirSync(join(theme, 'assets', 'js'))) {
  const code = readFileSync(join(theme, 'assets', 'js', file), 'utf8');
  for (const m of code.matchAll(/(?:from|import)\s*["']\.?\/?(?:_astro\/)?([\w.-]+\.js)["']/g)) {
    const src = join(dist, '_astro', m[1]);
    if (existsSync(src) && !existsSync(join(theme, 'assets', 'js', m[1]))) copyFileSync(src, out(`assets/js/${m[1]}`));
  }
}
writeFileSync(out('assets/js/manifest.json'), JSON.stringify(manifest, null, 2));

// 4. Static files served from the site root.
for (const file of ['favicon.svg', 'favicon.ico', 'gamenews-logo.png']) {
  if (existsSync(join(dist, file))) copyFileSync(join(dist, file), out(`assets/${file}`));
}
console.log(`CSS files: ${cssOrder.join(', ')}`);
console.log(`Scripts: ${JSON.stringify(manifest, null, 1).slice(0, 2000)}`);
