"""Compare every page of the WordPress test copy with the Astro build.

    python3 wordpress/tools/sweep.py http://127.0.0.1:9400 cookie-file

Checks, per page: <main> text and structure (via compare.py), Astro scope attributes, and the
search/social tags in <head>. Prints only pages that differ, then a summary.
"""
import collections
import glob
import os
import re
import subprocess
import sys
import urllib.parse

base, jar = sys.argv[1], sys.argv[2]
root = os.path.join(os.path.dirname(__file__), '..', '..', 'dist', 'client')
pages = ['/', '/blog', '/games', '/pc-requirements', '/about', '/contact', '/privacy', '/terms']
pages += ['/news/' + os.path.basename(os.path.dirname(p)) for p in glob.glob(f'{root}/news/*/index.html') if not p.endswith(' 2/index.html')]
pages += ['/apps/' + os.path.basename(os.path.dirname(p)) for p in glob.glob(f'{root}/apps/*/index.html') if not p.endswith(' 2/index.html')]

HEAD_TAGS = [
    r'<title>([^<]*)',
    r'<meta name="description" content="([^"]*)"',
    r'<link rel="canonical" href="([^"]*)"',
    r'<meta property="og:type" content="([^"]*)"',
    r'<meta property="og:title" content="([^"]*)"',
    r'<meta property="og:description" content="([^"]*)"',
    r'<meta property="og:image" content="([^"]*)"',
    r'<meta property="article:published_time" content="([^"]*)"',
    r'<meta property="article:modified_time" content="([^"]*)"',
    r'<meta name="twitter:card" content="([^"]*)"',
]


def head(html):
    import html as h
    out = {}
    for pattern in HEAD_TAGS:
        m = re.search(pattern.replace('"', '["\']'), html)
        out[pattern.split('"')[1] if '"' in pattern else 'title'] = h.unescape(m.group(1)).replace('&#8211;', '–') if m else None
    if out.get('canonical'):
        out['canonical'] = urllib.parse.urlparse(out['canonical']).path
    return out


def cids(html):
    return collections.Counter(re.findall(r'data-astro-cid-([a-z0-9]+)', html[html.index('<a href="#main-content"'):]))


problems = 0
for path in sorted(pages):
    built = os.path.join(root, path.strip('/'), 'index.html') if path != '/' else os.path.join(root, 'index.html')
    out = '/tmp/gn-sweep.html'
    subprocess.run(['curl', '-s', '-b', jar, '--max-time', '60', '-o', out, base + path], check=True)
    wp, astro = open(out, encoding='utf-8').read(), open(built, encoding='utf-8').read()
    notes = []
    cmp = subprocess.run(['python3', os.path.join(os.path.dirname(__file__), 'compare.py'), built, out, 'main'], capture_output=True, text=True).stdout
    counts = re.findall(r'(\d+) differing', cmp)
    if counts != ['0', '0']:
        notes.append(f'main differs {counts}')
    if cids(wp) != cids(astro):
        notes.append('scope attributes differ')
    ha, hw = head(astro), head(wp)
    for key in ha:
        if ha[key] != hw[key]:
            notes.append(f'{key}: astro={ha[key]!r} wp={hw[key]!r}')
    if notes:
        problems += 1
        print(path)
        for n in notes:
            print('   ', n[:300])
print(f'\n{len(pages)} pages checked, {problems} with differences')
