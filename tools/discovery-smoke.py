"""Read the public site over HTTPS without repository or login credentials."""
import json
import re
import time
from urllib.request import urlopen
from xml.etree import ElementTree as ET

origin = 'https://dnorqobulov.uz'

def read(path):
    if not path.startswith('/') or path.startswith('//'):
        raise ValueError(path)
    for attempt in range(3):
        try:
            with urlopen(origin + path, timeout=20) as res:
                assert res.status == 200 and res.geturl() == origin + path, path
                return res.read().decode('utf-8')
        except OSError:
            if attempt == 2:
                raise
            time.sleep(3)

archive = read('/archive')
items = json.loads(read('/archive.json'))['items']
urls = {i['url'] for i in items}
assert urls and len(urls) == len(items)
sitemap = {el.text for el in ET.fromstring(read('/sitemap.xml')).findall('.//{*}loc')}
assert urls <= sitemap and origin + '/archive' in sitemap
assert urls == {el.text for el in ET.fromstring(read('/rss.xml')).findall('channel/item/link')}
assert urls == {i['url'] for i in json.loads(read('/feed.json'))['items']}
catalog = read('/llms.txt')
md = read('/markdown')
full = read('/llms-full.txt')
for item in items:
    url = item['url']
    assert url in archive and url in full
    assert item['_markdown'] in catalog and item['_markdown'] in md
    assert re.fullmatch(re.escape(origin) + '/blog/[a-z0-9-]+', url)
for item in (items[0], items[len(items)//2], items[-1]):
    path = item['url'][len(origin):]
    assert 'data-article-body' in read(path)
    text = json.loads(read(path + '.json'))['content_text']
    assert text and text in read('/markdown/' + path.split('/')[-1])
print('LIVE_DISCOVERY_OK', len(items), 'articles, 3 cross-format samples')

home = read('/')
assert '<title>dnorqobulov' in home and '"@type":"WebSite"' in home
for url in sitemap:
    if url.startswith((origin + '/blog/', origin + '/coding/', origin + '/project/')):
        assert 'href="' + url[len(origin):] + '"' in home, url
print('BRAND_LINKS_OK', len(urls), 'blog posts linked on home')
