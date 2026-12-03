"""Compare a WordPress page with the Astro build of the same page.

    python3 wordpress/tools/compare.py dist/client/news/x/index.html /tmp/wp.html

Prints differences in visible text and in the element/class structure of <main>, ignoring
scripts, ad tags, whitespace and attribute order.
"""
import re
import sys
import difflib
from html.parser import HTMLParser


class Skeleton(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.tags, self.text, self.skip = [], [], 0

    def handle_starttag(self, tag, attrs):
        if tag in ('script', 'style', 'svg'):
            self.skip += 1
            return
        if self.skip:
            return
        a = dict(attrs)
        cls = ' '.join(sorted((a.get('class') or '').split()))
        keep = {k: a[k] for k in ('href', 'id', 'aria-current') if k in a}
        self.tags.append(f'<{tag} class="{cls}" {keep}>')

    def handle_endtag(self, tag):
        if tag in ('script', 'style', 'svg'):
            self.skip = max(0, self.skip - 1)

    def handle_data(self, data):
        if not self.skip and data.strip():
            self.text.append(re.sub(r'\s+', ' ', data.strip()))


def main_part(path, part):
    html = open(path, encoding='utf-8').read()
    if part == 'main':
        html = html[html.index('<main'):html.index('</main>')]
    elif part == 'header':
        html = html[html.index('<body'):html.index('<main')]
    else:
        html = html[html.index('</main>'):]
    html = re.sub(r'<div class="ad-banner[\s\S]*?</script></div></div></div>', '', html)
    html = re.sub(r'<div class="native-ad[\s\S]*?</div></div>', '', html)
    p = Skeleton()
    p.feed(html)
    return p


part = sys.argv[3] if len(sys.argv) > 3 else 'main'
a, b = main_part(sys.argv[1], part), main_part(sys.argv[2], part)
for label, x, y in (('TEXT', a.text, b.text), ('STRUCTURE', a.tags, b.tags)):
    diff = [d for d in difflib.unified_diff(x, y, 'astro', 'wordpress', n=0, lineterm='') if not d.startswith(('---', '+++'))]
    print(f'== {label}: {len(x)} vs {len(y)} items, {len([d for d in diff if d[:1] in "+-"])} differing lines')
    for line in diff[:40]:
        print('  ', line[:220])
