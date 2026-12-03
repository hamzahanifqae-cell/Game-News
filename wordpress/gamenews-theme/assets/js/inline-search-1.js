
    const { entries, production } = JSON.parse(document.getElementById('search-data').textContent);
    const form = document.getElementById('search-form');
    const input = document.getElementById('search-input');
    const results = document.getElementById('search-results');
    const status = document.getElementById('search-status');
    const known = new Map(entries.map(entry => [entry.url.replace(/\/$/, ''), entry]));
    let sequence = 0;
    let timer;
    let engine;
    const initialStatus = status.textContent;
    async function search() {
      const request = ++sequence;
      const query = input.value.trim();
      results.replaceChildren();
      if (!query) { status.textContent = initialStatus; return; }
      if (!entries.length) { status.textContent = 'No articles have been published yet. Please check back soon.'; return; }
      status.textContent = 'Searching…';
      const terms = query.toLocaleLowerCase().split(/\s+/);
      let matches = entries.filter(entry => terms.every(term => `${entry.title} ${entry.description} ${entry.type}`.toLocaleLowerCase().includes(term)));
      if (production) {
        try {
          engine ??= import('/pagefind/pagefind.js');
          const pagefind = await engine;
          const response = await pagefind.search(query);
          const data = await Promise.all(response.results.slice(0, 30).map(result => result.data()));
          const fullTextMatches = data.map(item => known.get(new URL(item.url, location.origin).pathname.replace(/\/$/, ''))).filter(Boolean);
          matches = [...new Map([...fullTextMatches, ...matches].map(item => [item.url, item])).values()];
        } catch {
          // Keep the local title/description results if the full-text index is unavailable.
        }
      }
      if (request !== sequence) return;
      results.replaceChildren();
      status.textContent = matches.length ? `${matches.length} result${matches.length === 1 ? '' : 's'} for “${query}”` : `No results for “${query}”. Try a different app name or fewer words.`;
      for (const entry of matches) {
        const row = document.createElement('li'); row.className = 'py-6';
        const label = document.createElement('p'); label.className = 'editorial-kicker text-brand-700'; label.textContent = entry.type;
        const heading = document.createElement('h2'); heading.className = 'mt-2 font-serif text-2xl text-ink';
        const link = document.createElement('a'); link.href = entry.url; link.textContent = entry.title; link.className = 'hover:text-brand-700'; if (entry.url.startsWith('https://')) { link.target = '_blank'; link.rel = 'noopener noreferrer'; } heading.append(link);
        const description = document.createElement('p'); description.className = 'mt-2 text-sm leading-6 text-ink-muted'; description.textContent = entry.description;
        row.append(label, heading, description); results.append(row);
      }
    }
    input.addEventListener('input', () => { ++sequence; clearTimeout(timer); timer = setTimeout(search, 180); });
    form.addEventListener('submit', event => { event.preventDefault(); clearTimeout(timer); search(); });
    input.value = new URLSearchParams(location.search).get('q') || '';
    if (input.value) search();
  