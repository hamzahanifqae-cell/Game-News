// Builds a WordPress import file (WXR) from the Astro site: every public article, game/app page
// and site page, with the same slugs, dates and fields, so URLs stay the same after the move.
//
//   cd "Game News" && npm run build && node wordpress/tools/export-wxr.mjs
//   → wordpress/build/gamenews-import.xml  (Tools → Import → WordPress in wp-admin)
//
// Text comes from the built pages in dist/client (already rendered, with the same heading
// anchors), details come from each file's frontmatter. Drafts and samples are skipped, exactly
// as on the live site. Run it again just before the switch to pick up the newest articles.
import { readFileSync, writeFileSync, readdirSync, existsSync, mkdirSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import YAML from 'yaml';

const root = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const dist = join(root, 'dist', 'client');
const content = join(root, 'src', 'content');
const SITE = 'https://gamenews.online';

const cdata = (s) => `<![CDATA[${String(s ?? '').replaceAll(']]>', ']]]]><![CDATA[>')}]]>`;
const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

function frontmatter(file) {
  const raw = readFileSync(file, 'utf8');
  const m = /^---\n([\s\S]*?)\n---\n?/.exec(raw);
  return m ? YAML.parse(m[1]) : {};
}

/** Inner HTML of the first element matching `open` (a literal opening tag), balanced by tag name. */
function innerOf(html, open) {
  const start = html.indexOf(open);
  if (start === -1) return null;
  const tag = /^<(\w+)/.exec(open)[1];
  const re = new RegExp(`<(/?)${tag}\\b[^>]*>`, 'g');
  re.lastIndex = start + open.length;
  let depth = 1, m;
  while ((m = re.exec(html))) {
    depth += m[1] ? -1 : 1;
    if (depth === 0) return html.slice(start + open.length, m.index);
  }
  return null;
}

function stripAds(html) {
  // The in-article Adsterra unit is added by the theme; never store it in the content.
  return html.replace(/<div class="ad-banner in-article-ad[\s\S]*?<\/script><\/div><\/div><\/div>/g, '');
}

const ymd = (d) => (d instanceof Date ? d.toISOString().slice(0, 10) : String(d).slice(0, 10));
// The site runs on UTC+5 (Asia/Karachi); WordPress wants both local and GMT times.
const postDates = (day) => ({ gmt: `${ymd(day)} 00:00:00`, local: `${ymd(day)} 05:00:00` });

let nextId = 1000;
const items = [];
const meta = (key, value) => {
  if (value === undefined || value === null || value === '' || (Array.isArray(value) && !value.length)) return '';
  const v = typeof value === 'object' ? serializePhp(value) : typeof value === 'boolean' ? (value ? '1' : '') : String(value);
  return `\t\t<wp:postmeta><wp:meta_key>${cdata(key)}</wp:meta_key><wp:meta_value>${cdata(v)}</wp:meta_value></wp:postmeta>\n`;
};

// WordPress stores array meta as PHP-serialized strings; the importer writes them back as arrays.
function serializePhp(value) {
  if (value === null || value === undefined) return 'N;';
  if (typeof value === 'boolean') return `b:${value ? 1 : 0};`;
  if (typeof value === 'number') return Number.isInteger(value) ? `i:${value};` : `d:${value};`;
  if (typeof value === 'string') return `s:${Buffer.byteLength(value, 'utf8')}:"${value}";`;
  if (Array.isArray(value)) return `a:${value.length}:{${value.map((v, i) => `i:${i};${serializePhp(v)}`).join('')}}`;
  const entries = Object.entries(value);
  return `a:${entries.length}:{${entries.map(([k, v]) => `${serializePhp(k)}${serializePhp(v)}`).join('')}}`;
}

function item({ title, slug, type, date, excerpt, body, metas, category, menuOrder = 0 }) {
  const id = nextId++;
  // Some importers rewrite in-page links ("#section") to "/#section", which points at the homepage.
  // Give them the page's own path instead; browsers treat both the same on the page itself.
  const path = type === 'post' ? `/news/${slug}` : type === 'gn_app' ? `/apps/${slug}` : `/${slug}`;
  body = body.replace(/href="#([^"]+)"/g, `href="${path}#$1"`);
  const { gmt, local } = postDates(date);
  const cat = category ? `\t\t<category domain="category" nicename="${esc(category.slug)}">${cdata(category.name)}</category>\n` : '';
  items.push(`\t<item>
\t\t<title>${cdata(title)}</title>
\t\t<link>${SITE}/${slug}</link>
\t\t<dc:creator>${cdata('admin')}</dc:creator>
\t\t<guid isPermaLink="false">gamenews-${type}-${slug}</guid>
\t\t<description></description>
\t\t<content:encoded>${cdata(body)}</content:encoded>
\t\t<excerpt:encoded>${cdata(excerpt)}</excerpt:encoded>
\t\t<wp:post_id>${id}</wp:post_id>
\t\t<wp:post_date>${cdata(local)}</wp:post_date>
\t\t<wp:post_date_gmt>${cdata(gmt)}</wp:post_date_gmt>
\t\t<wp:post_modified>${cdata(local)}</wp:post_modified>
\t\t<wp:post_modified_gmt>${cdata(gmt)}</wp:post_modified_gmt>
\t\t<wp:comment_status>${cdata('closed')}</wp:comment_status>
\t\t<wp:ping_status>${cdata('closed')}</wp:ping_status>
\t\t<wp:post_name>${cdata(slug)}</wp:post_name>
\t\t<wp:status>${cdata('publish')}</wp:status>
\t\t<wp:post_parent>0</wp:post_parent>
\t\t<wp:menu_order>${menuOrder}</wp:menu_order>
\t\t<wp:post_type>${cdata(type)}</wp:post_type>
\t\t<wp:post_password>${cdata('')}</wp:post_password>
\t\t<wp:is_sticky>0</wp:is_sticky>
${cat}${metas}\t</item>`);
}

const report = { articles: [], apps: [], pages: [], skipped: [] };

// Articles → posts at /news/{slug}
for (const file of readdirSync(join(content, 'articles')).filter((f) => f.endsWith('.mdoc')).sort()) {
  const slug = file.replace(/\.mdoc$/, '');
  const d = frontmatter(join(content, 'articles', file));
  const built = join(dist, d.type === 'news' ? 'news' : `${d.type}s`, slug, 'index.html');
  if (d.draft || d.sample || !existsSync(built)) {
    report.skipped.push(`article ${slug}${d.draft ? ' (draft)' : d.sample ? ' (sample)' : ' (not in build)'}`);
    continue;
  }
  const html = readFileSync(built, 'utf8');
  const body = innerOf(html, '<div class="prose-article" id="article-body"><article>');
  if (body === null) throw new Error(`No article body found in ${built}`);
  item({
    title: d.title,
    slug,
    type: 'post',
    date: d.publishDate,
    excerpt: d.description,
    body: stripAds(body).trim(),
    category: { slug: 'games', name: 'Games' },
    metas:
      meta('gn_type', d.type) +
      meta('gn_game_name', d.gameName) +
      meta('gn_platforms', d.platforms) +
      meta('gn_release_date', d.releaseDate ? ymd(d.releaseDate) : '') +
      meta('gn_release_date_note', d.releaseDateNote) +
      meta('gn_release_window', d.releaseWindow) +
      meta('gn_released', d.released === true) +
      meta('gn_date_changes', (d.dateChanges || []).map((c) => ({ announced: ymd(c.announced), change: c.change, sourceName: c.sourceName, sourceUrl: c.sourceUrl }))) +
      meta('gn_trailer', d.trailer) +
      meta('gn_steam_app_ids', d.steamAppIds) +
      meta('gn_updated_date', d.updatedDate ? ymd(d.updatedDate) : '') +
      meta('gn_cover_credit', d.coverImageCredit) +
      meta('gn_cover_source', d.coverImageSource) +
      meta('gn_related_app', d.relatedApp) +
      meta('gn_seo_title', d.seoTitle) +
      meta('gn_seo_description', d.seoDescription) +
      meta('rank_math_title', d.seoTitle) +
      meta('rank_math_description', d.seoDescription),
  });
  report.articles.push(slug);
}

// Games/apps → gn_app at /apps/{slug}
for (const file of readdirSync(join(content, 'apps')).filter((f) => f.endsWith('.mdoc')).sort()) {
  const slug = file.replace(/\.mdoc$/, '');
  const d = frontmatter(join(content, 'apps', file));
  const built = join(dist, 'apps', slug, 'index.html');
  if (d.draft || d.sample || !existsSync(built)) {
    report.skipped.push(`app ${slug}${d.draft ? ' (draft)' : d.sample ? ' (sample)' : ' (not in build)'}`);
    continue;
  }
  const html = readFileSync(built, 'utf8');
  const body = innerOf(html, '<div class="prose-article mt-8"><article>');
  if (body === null) throw new Error(`No app body found in ${built}`);
  item({
    title: d.name,
    slug,
    type: 'gn_app',
    date: d.lastUpdated || '2026-11-01',
    excerpt: d.description,
    body: body.trim(),
    metas:
      meta('gn_app_category', d.category) +
      meta('gn_app_developer', d.developer) +
      meta('gn_app_official_link', d.officialLink) +
      meta('gn_app_platforms', d.platforms) +
      meta('gn_app_current_version', d.currentVersion) +
      meta('gn_app_last_updated', d.lastUpdated ? ymd(d.lastUpdated) : '') +
      meta('gn_app_file_size', d.fileSize) +
      meta('gn_seo_title', d.seoTitle) +
      meta('gn_seo_description', d.seoDescription) +
      meta('rank_math_title', d.seoTitle) +
      meta('rank_math_description', d.seoDescription),
  });
  report.apps.push(slug);
}

// Site pages. Text pages carry their rendered text; tool pages (calendar, games, specs) are built
// by their page template, so they import empty and only need the right slug.
const textPages = [
  { slug: 'about', file: 'about/index.html' },
  { slug: 'contact', file: 'contact/index.html' },
  { slug: 'privacy', file: 'privacy/index.html' },
  { slug: 'terms', file: 'terms/index.html' },
];
for (const page of textPages) {
  const html = readFileSync(join(dist, page.file), 'utf8');
  const title = /<h1[^>]*>([\s\S]*?)<\/h1>/.exec(html)[1].replace(/<[^>]+>/g, '');
  // Pages written in Markdoc keep their <article> wrapper, exactly as on the live site.
  const body = innerOf(html, '<div class="prose-article mt-6">');
  const note = /<p class="mt-2 text-sm text-ink-muted">([\s\S]*?)<\/p>/.exec(html.slice(html.indexOf('<h1'), html.indexOf('prose-article')));
  const description = /<meta name="description" content="([^"]*)"/.exec(html)?.[1] ?? '';
  const seoTitle = /<title>([^<]*)<\/title>/.exec(html)?.[1].replace(/ \| GameNews$/, '') ?? title;
  item({
    title,
    slug: page.slug,
    type: 'page',
    date: '2026-11-01',
    excerpt: description.replace(/&#39;/g, "'").replace(/&amp;/g, '&'),
    body: body.trim(),
    metas: meta('gn_page_note', note?.[1]) + meta('gn_seo_title', seoTitle !== title ? seoTitle : '') + meta('gn_seo_description', description.replace(/&#39;/g, "'").replace(/&amp;/g, '&')),
  });
  report.pages.push(page.slug);
}
for (const [slug, title, template] of [
  ['blog', 'Upcoming PC Games: Release Calendar', 'page-blog.php'],
  ['games', 'Popular PC Games', 'page-games.php'],
  ['pc-requirements', 'PC Requirements', 'page-pc-requirements.php'],
]) {
  item({ title, slug, type: 'page', date: '2026-11-01', excerpt: '', body: '', metas: meta('_wp_page_template', template) });
  report.pages.push(slug);
}

const xml = `<?xml version="1.0" encoding="UTF-8" ?>
<rss version="2.0"
\txmlns:excerpt="http://wordpress.org/export/1.2/excerpt/"
\txmlns:content="http://purl.org/rss/1.0/modules/content/"
\txmlns:wfw="http://wellformedweb.org/CommentAPI/"
\txmlns:dc="http://purl.org/dc/elements/1.1/"
\txmlns:wp="http://wordpress.org/export/1.2/">
<channel>
\t<title>GameNews</title>
\t<link>${SITE}</link>
\t<description>Dated game news, upcoming PC games, and official store links.</description>
\t<language>en</language>
\t<wp:wxr_version>1.2</wp:wxr_version>
\t<wp:base_site_url>${SITE}</wp:base_site_url>
\t<wp:base_blog_url>${SITE}</wp:base_blog_url>
\t<wp:author><wp:author_id>1</wp:author_id><wp:author_login>${cdata('admin')}</wp:author_login><wp:author_display_name>${cdata('GameNews')}</wp:author_display_name></wp:author>
\t<wp:category><wp:term_id>2</wp:term_id><wp:category_nicename>${cdata('games')}</wp:category_nicename><wp:category_parent>${cdata('')}</wp:category_parent><wp:cat_name>${cdata('Games')}</wp:cat_name></wp:category>
${items.join('\n')}
</channel>
</rss>
`;
mkdirSync(join(root, 'wordpress', 'build'), { recursive: true });
writeFileSync(join(root, 'wordpress', 'build', 'gamenews-import.xml'), xml);
console.log(`Articles: ${report.articles.length}\nApps: ${report.apps.length} (${report.apps.join(', ')})\nPages: ${report.pages.join(', ')}\nSkipped: ${report.skipped.length}\n  ${report.skipped.join('\n  ')}`);
