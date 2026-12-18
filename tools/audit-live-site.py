"""Read-only public deployment audit. Does not log in, submit forms or create orders."""
import concurrent.futures
import json
import re
import urllib.error
import urllib.parse
import urllib.request
import xml.etree.ElementTree as ET
from html.parser import HTMLParser
from pathlib import Path

BASE = 'https://clothingstore.in/'

def fetch(url):
    try:
        req = urllib.request.Request(url, headers={'User-Agent': 'clothingstore-Deployment-Check/1.0'})
        with urllib.request.urlopen(req, timeout=30) as r:
            return r.status, r.read(), r.headers.get('Content-Type', ''), r.url
    except urllib.error.HTTPError as e:
        return e.code, e.read(), e.headers.get('Content-Type', ''), url
    except Exception as e:
        return 0, str(e).encode(), '', url

class HeadParser(HTMLParser):
    def __init__(self):
        super().__init__()
        self.meta = {}
        self.assets = set()
        self.canonical = ''
    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == 'meta':
            self.meta[a.get('property', a.get('name', ''))] = a.get('content', '')
        if tag == 'link' and a.get('rel') == 'canonical':
            self.canonical = a.get('href', '')
        if tag in ('img', 'script') and a.get('src'):
            self.assets.add(a['src'])
        if tag == 'link' and a.get('rel') in ('stylesheet', 'icon') and a.get('href'):
            self.assets.add(a['href'])

def audit_page(url):
    status, data, mime, final = fetch(url)
    issues = []
    p = HeadParser()
    html = data.decode('utf-8', 'replace')
    p.feed(html)
    if status != 200:
        issues.append('HTTP ' + str(status))
    if re.search(r'Fatal error|SQLSTATE\[|Warning:|Database connection failed', html, re.I):
        issues.append('PHP/database error text')
    for key in ('description', 'og:title', 'og:description', 'og:image', 'twitter:image'):
        if not p.meta.get(key):
            issues.append('Missing ' + key)
    if not p.canonical.startswith(BASE):
        issues.append('Incorrect canonical: ' + p.canonical)
    for key in ('og:image', 'twitter:image'):
        if p.meta.get(key):
            p.assets.add(p.meta[key])
    for block in re.findall(r'<script[^>]+type="application/ld\+json"[^>]*>(.*?)</script>', html, re.S):
        try:
            json.loads(block)
        except ValueError:
            issues.append('Invalid JSON-LD')
    assets = {urllib.parse.urljoin(final, a) for a in p.assets}
    return {'url': url, 'status': status, 'issues': issues, 'image': p.meta.get('og:image'), 'assets': sorted(a for a in assets if a.startswith(BASE))}

status, data, _, _ = fetch(BASE + 'sitemap.xml')
if status != 200:
    raise SystemExit('Sitemap unavailable: ' + str(status))
root = ET.fromstring(data)
urls = [e.text for e in root.findall('{*}url/{*}loc')]
urls += [BASE + p for p in ('admin/login', 'login', 'cart', 'wishlist')]
with concurrent.futures.ThreadPoolExecutor(max_workers=5) as pool:
    pages = list(pool.map(audit_page, dict.fromkeys(urls)))
assets = sorted({a for p in pages for a in p['assets']})
print('Pages checked:', len(pages), flush=True)
def audit_asset(url):
    status, data, mime, _ = fetch(url)
    valid_mime = mime.startswith(('image/', 'text/css', 'text/javascript', 'application/javascript', 'application/x-javascript'))
    return {'url': url, 'status': status, 'mime': mime} if status != 200 or not valid_mime or not data else None
with concurrent.futures.ThreadPoolExecutor(max_workers=5) as pool:
    failures = [r for r in pool.map(audit_asset, assets) if r]
report = {'pages_checked': len(pages), 'assets_checked': len(assets), 'page_issues': [p for p in pages if p['issues']], 'asset_issues': failures}
out = Path(__file__).resolve().parents[1] / 'scratch' / 'live-site-audit.json'
out.parent.mkdir(exist_ok=True)
out.write_text(json.dumps(report, indent=2), encoding='utf-8')
print(json.dumps(report, indent=2), flush=True)
