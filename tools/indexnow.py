"""Notify IndexNow only about verified public URLs, after live checks."""
import json
import os
import re
from pathlib import Path
from urllib.request import Request, urlopen
from xml.etree import ElementTree as ET

host = os.environ['INDEXNOW_HOST']
origin = 'https://' + host
key = os.environ['INDEXNOW_KEY']
def get(path):
    with urlopen(origin + path, timeout=30) as response:
        assert response.geturl() == origin + path
        return response.read().decode('utf-8')

assert get('/' + key + '.txt').strip() == key
state = Path('.indexnow-state.json')
previous = json.loads(state.read_text()) if state.exists() else {}
current = {}
for entry in ET.fromstring(get('/sitemap.xml')).findall('{*}url'):
    url = entry.findtext('{*}loc')
    if not re.fullmatch(re.escape(origin) + r'/[a-zA-Z0-9_/-]*', url):
        raise ValueError('Unexpected public sitemap entry')
    current[url] = entry.findtext('{*}lastmod', '')
for item in json.loads(get('/archive.json'))['items']:
    assert item['url'] in current
    current[item['url']] = item['date_modified']
assert origin + '/' in current
changed = {url for url in set(previous) | set(current) if previous.get(url) != current.get(url)}
if changed:
    changed.update([origin + '/', origin + '/archive', origin + '/blog'])
    payload = json.dumps(dict(host=host, key=key, urlList=sorted(changed))).encode()
    req = Request('https://api.indexnow.org/indexnow', data=payload, headers={'Content-Type':'application/json; charset=utf-8'})
    with urlopen(req, timeout=30) as reply:
        assert reply.status in (200, 202)
        print('INDEXNOW_HTTP', reply.status, 'URL_COUNT', len(changed))
    state.write_text(json.dumps(current, sort_keys=True))
else:
    print('No changed URLs')
