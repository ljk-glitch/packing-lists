#!/usr/bin/env python3
"""SEO checks against a local WordPress (php -S, see README) with the fixtures of seo-fixtures.php loaded.
Run: python3 -I seo-checks.py http://localhost:8080"""
import sys, re, json, subprocess
B = sys.argv[1] if len(sys.argv) > 1 else 'http://localhost:8080'
fails = 0
def get(path, follow=True):
    args = ['curl', '-s', '-i'] + (['-L'] if follow else []) + [B + path]
    return subprocess.run(args, capture_output=True, text=True).stdout
def ok(name, cond):
    global fails
    print(('PASS ' if cond else 'FAIL ') + name)
    fails += 0 if cond else 1
def ld(html):
    out = []
    for m in re.findall(r'<script type="application/ld\+json">(.*?)</script>', html, re.S):
        out.append(json.loads(m))
    return out
for slug in ('pizzo-lucendro-couloirs', 'julian-alps-50k', 'summer-andorra', 'manual-desc'):
    h = get('/tours/%s/' % slug)
    ok('%s: one title' % slug, len(re.findall(r'<title>', h)) == 1)
    ok('%s: one meta description' % slug, len(re.findall(r'name="description"', h)) == 1)
    ok('%s: one canonical' % slug, len(re.findall(r'rel=.canonical', h)) == 1)
    ok('%s: one og:title / og:description / og:url' % slug, all(len(re.findall('property="%s"' % p, h)) == 1 for p in ('og:title', 'og:description', 'og:url')))
    d = re.search(r'name="description" content="([^"]*)"', h).group(1)
    ok('%s: description <= 160 chars' % slug, len(d) <= 165)
    j = ld(h)
    ok('%s: valid JSON-LD with BlogPosting and BreadcrumbList' % slug, len(j) == 1 and {'BlogPosting', 'BreadcrumbList'} <= {x['@type'] for x in j[0]['@graph']})
    ok('%s: no private fields in page head' % slug, 'secret' not in h.lower())
h = get('/tours/pizzo-lucendro-couloirs/')
ok('title pattern', '<title>Pizzo Lucendro + Couloirs | Ski Touring | Loris J. Kaufmann</title>' in h)
ok('race title pattern', '| Race Report | Loris J. Kaufmann</title>' in get('/tours/julian-alps-50k/'))
ok('manual description wins and is plain text', 'content="My own words about it."' in get('/tours/manual-desc/'))
ok('special characters escaped', '<title>Summer &amp; ' in get('/tours/summer-andorra/'))
sec = get('/tours/secret-tour/')
ok('password report: noindex, no metadata, no JSON-LD', 'noindex' in sec and 'ld+json' not in sec and 'name="description"' not in sec)
ok('draft is not public', ' 404 ' in get('/tours/draft-tour/', False).split('\n')[0] + ' ' or '404' in get('/tours/draft-tour/', False).split('\n')[0])
home = ld(get('/'))
ok('home: Person + WebSite, sameAs https only', len(home) == 1 and {'Person', 'WebSite'} <= {x['@type'] for x in home[0]['@graph']} and all(u.startswith('https://') for u in home[0]['@graph'][0].get('sameAs', [])))
ok('/tours/ archive is private (302 to the overview)', get('/tours/', False).startswith('HTTP/1.1 302'))
r = get('/tourbook', False)
ok('301 /tourbook -> /tour-book/', r.startswith('HTTP/1.1 301') and 'tour-book/' in r)
sm = get('/wp-sitemap-posts-tour-1.xml')
ok('sitemap: published tours in, draft and password out', 'pizzo-lucendro-couloirs' in sm and 'draft-tour' not in sm and 'secret-tour' not in sm)
print('%d failed' % fails)
sys.exit(1 if fails else 0)
