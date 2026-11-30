// Snapshot of Steam's PC requirements for every published news article with a Steam app ID.
// Writes src/data/pc-requirements.json, which the /pc-requirements page reads at build time,
// so the build itself never calls Steam. Run: npm run pc-requirements
import { readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const root = fileURLToPath(new URL('..', import.meta.url));
const articlesDir = join(root, 'src/content/articles');
const outFile = join(root, 'src/data/pc-requirements.json');

const FIELDS = {
  os: /^os/i,
  processor: /^processor/i,
  memory: /^memory/i,
  graphics: /^graphics/i,
  directx: /^directx/i,
  storage: /^(storage|hard drive|hard disk)/i,
  notes: /^additional notes/i,
};

function text(html) {
  return html
    .replace(/<br\s*\/?>/gi, ' ')
    .replace(/<[^>]+>/g, '')
    .replace(/&amp;/g, '&')
    .replace(/&quot;/g, '"')
    .replace(/&#39;|&apos;/g, "'")
    .replace(/&nbsp;/g, ' ')
    .replace(/[®™]/g, '')
    .replace(/\s+/g, ' ')
    .trim();
}

/** Turn Steam's "<li><strong>Processor:</strong> …</li>" list into named fields. */
export function parseTier(html) {
  if (!html) return null;
  const tier = {};
  for (const item of html.split(/<li>/i).slice(1)) {
    const match = item.match(/<strong>([^<]*?):?\s*<\/strong>:?([\s\S]*)/i);
    if (!match) continue;
    const label = text(match[1]).replace(/:$/, '');
    const value = text(match[2]);
    const key = Object.keys(FIELDS).find((k) => FIELDS[k].test(label));
    if (key && value) tier[key] = value;
  }
  // Steam's placeholder for unpublished specs.
  const published = Object.entries(tier).some(([k, v]) => k !== 'os' && k !== 'notes' && !/^(tbd|tba|n\/a|-+)$/i.test(v));
  return published ? tier : null;
}

function frontmatter(raw) {
  const block = raw.match(/^---\n([\s\S]*?)\n---/)?.[1] ?? '';
  const get = (key) => block.match(new RegExp(`^${key}:\\s*"?([^"\\n]*)"?`, 'm'))?.[1];
  const ids = block.match(/^steamAppIds:\s*\[([^\]]*)\]/m)?.[1];
  return {
    type: get('type'),
    draft: get('draft') === 'true',
    sample: get('sample') === 'true',
    gameName: get('gameName'),
    steamAppId: ids ? Number(ids.split(',')[0]) : undefined,
  };
}

async function main() {
  const games = {};
  for (const file of readdirSync(articlesDir).filter((f) => f.endsWith('.mdoc')).sort()) {
    const fm = frontmatter(readFileSync(join(articlesDir, file), 'utf8'));
    if (fm.type !== 'news' || fm.draft || fm.sample || !fm.steamAppId) continue;
    const url = `https://store.steampowered.com/api/appdetails?appids=${fm.steamAppId}&cc=us&l=english`;
    const response = await fetch(url, { headers: { 'User-Agent': 'Mozilla/5.0 (compatible; GameNews spec snapshot)' } });
    const data = (await response.json())?.[fm.steamAppId]?.data;
    if (!data) {
      console.warn(`skip ${file}: Steam returned no data for ${fm.steamAppId}`);
      continue;
    }
    const req = Array.isArray(data.pc_requirements) ? {} : data.pc_requirements ?? {};
    games[file.replace(/\.mdoc$/, '')] = {
      steamAppId: fm.steamAppId,
      name: fm.gameName ?? data.name,
      minimum: parseTier(req.minimum),
      recommended: parseTier(req.recommended),
    };
    console.log(`${fm.steamAppId} ${fm.gameName ?? data.name}: min ${games[file.replace(/\.mdoc$/, '')].minimum ? 'yes' : 'none'}, rec ${games[file.replace(/\.mdoc$/, '')].recommended ? 'yes' : 'none'}`);
    await new Promise((r) => setTimeout(r, 400));
  }
  const snapshot = { checkedAt: new Date().toISOString().slice(0, 10), source: 'Steam store API (appdetails, US English)', games };
  writeFileSync(outFile, JSON.stringify(snapshot, null, 2) + '\n');
  console.log(`wrote ${Object.keys(games).length} games to src/data/pc-requirements.json`);
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) await main();
