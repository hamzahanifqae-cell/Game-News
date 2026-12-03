
  const root = document.getElementById('header-search');
  const toggle = document.getElementById('header-search-toggle');
  const form = document.getElementById('header-search-form');
  const input = document.getElementById('header-search-input');
  const panel = document.getElementById('header-search-panel');
  const close = document.getElementById('header-search-close');
  const results = document.getElementById('header-search-results');
  const status = document.getElementById('header-search-status');
  const header = root.closest('header');
  const {entries, production} = JSON.parse(document.getElementById('header-search-data').textContent);
  const known = new Map(entries.map(entry => [entry.url, entry]));
  let sequence = 0, timer, engine, newsLoadedAt = 0;
  async function refreshNewsSearch() {
    if (Date.now() - newsLoadedAt < 15 * 60_000) return;
    try {
      const response = await fetch('/wp-json/gamenews/v1/news', {signal: AbortSignal.timeout(10000)});
      if (!response.ok) return;
      const feed = await response.json();
      if (!Array.isArray(feed.items)) return;
      for (const item of feed.items) {
        const [appId,gid] = String(item.id).split(':');
        const stamp = Math.floor(Date.parse(item.publishedAt)/1000);
        if (!/^\d+$/.test(appId) || !/^\d+$/.test(gid) || !Number.isFinite(stamp)) continue;
        const official = new URL(String(item.url));
        if (official.protocol !== 'https:' || !['steamcommunity.com','store.steampowered.com','steamstore-a.akamaihd.net'].includes(official.hostname)) continue;
        const entry = {title:String(item.title), description:String(item.game), url:official.href, type:'update'};
        if (!known.has(entry.url)) entries.push(entry);
        known.set(entry.url,entry);
      }
      newsLoadedAt = Date.now();
      if (!panel.hidden && input.value.trim()) search();
    } catch { /* The saved search index remains available during an outage. */ }
  }
  function setOpen(open, returnFocus = true) {
    if (open) {
      const menuToggle = document.getElementById('menu-toggle');
      if (menuToggle?.getAttribute('aria-expanded') === 'true') menuToggle.click();
    }
    ++sequence; clearTimeout(timer);
    root.classList.toggle('is-open', open);
    header.toggleAttribute('data-search-open', open);
    toggle.hidden = open; form.hidden = !open; panel.hidden = !open;
    toggle.setAttribute('aria-expanded', String(open));
    if (open) {
      input.focus(); search(); void refreshNewsSearch();
    } else if (returnFocus) toggle.focus();
  }
  async function search() {
    const request = ++sequence, query = input.value.trim();
    results.replaceChildren();
    if (!query) { status.textContent = entries.length ? 'Search games and upcoming features.' : 'Our first articles are in preparation.'; return; }
    status.textContent = 'Searching…';
    const terms = query.toLocaleLowerCase().split(/\s+/);
    let matches = entries.filter(entry => terms.every(term => `${entry.title} ${entry.description} ${entry.type}`.toLocaleLowerCase().includes(term)));
    if (production && entries.length) {
      try {
        const response = await fetch('/wp-json/wp/v2/search?per_page=20&search=' + encodeURIComponent(query), {signal: AbortSignal.timeout(8000)});
        const pages = response.ok ? await response.json() : [];
        const found = pages.map(page => known.get(new URL(page.url, location.origin).pathname.replace(/\/$/, ''))).filter(Boolean);
        matches = [...new Map([...found, ...matches].map(item => [item.url, item])).values()];
      } catch { /* Title and description search remains available. */ }
    }
    if (request !== sequence || panel.hidden) return;
    status.textContent = matches.length ? `${matches.length} result${matches.length === 1 ? '' : 's'}${matches.length > 8 ? ' · showing the first 8' : ''}` : 'No matches. Try a different name or fewer words.';
    for (const entry of matches.slice(0, 8)) {
      const li = document.createElement('li'), link = document.createElement('a');
      link.href = entry.url;
      if (entry.url.startsWith('https://')) { link.target = '_blank'; link.rel = 'noopener noreferrer'; }
      const type = document.createElement('small'); type.textContent = entry.type;
      const title = document.createElement('strong'); title.textContent = entry.title;
      link.append(type, title); li.append(link); results.append(li);
    }
  }
  toggle.addEventListener('click', () => setOpen(true));
  close.addEventListener('click', () => setOpen(false));
  form.addEventListener('submit', event => { event.preventDefault(); clearTimeout(timer); search(); });
  input.addEventListener('input', () => { ++sequence; clearTimeout(timer); timer = setTimeout(search, 160); });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && root.classList.contains('is-open')) { event.preventDefault(); setOpen(false); }
    else if (event.key === 'ArrowDown' && document.activeElement === input) { const first = results.querySelector('a'); if (first) {event.preventDefault(); first.focus();} }
  });
  document.addEventListener('click', event => { if (root.classList.contains('is-open') && !root.contains(event.target)) setOpen(false, false); });
  document.addEventListener('focusin', event => { if (root.classList.contains('is-open') && !root.contains(event.target)) setOpen(false, false); });
