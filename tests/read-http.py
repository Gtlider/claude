#!/usr/bin/env python3
"""Exercise real PHP routes, form CSRF, redirects and private reader access."""
import base64
import http.cookiejar
import html
import json
import os
import re
import socket
import subprocess
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PORT = 28765
BASE = f"http://127.0.0.1:{PORT}"
env = dict(os.environ)
env["READ_ENCRYPTION_KEY"] = base64.b64encode(os.urandom(32)).decode("ascii")
data = json.loads(subprocess.check_output(["php", "tests/read-fixture.php"], cwd=ROOT, env=env))

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, request, fp, code, msg, headers, newurl):
        return None

def browser():
    return urllib.request.build_opener(
        urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()), NoRedirect()
    )

def hit(opener, path, values=None, mobile=False):
    headers = {"User-Agent": "Mozilla/5.0 (Linux; Android 16)" if mobile else "Mozilla/5.0 (X11; Linux x86_64)"}
    body = None
    if values is not None:
        body = urllib.parse.urlencode(values).encode()
        headers["Content-Type"] = "application/x-www-form-urlencoded"
    req = urllib.request.Request(BASE + path, data=body, headers=headers)
    try:
        response = opener.open(req, timeout=7)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        return response.status, response.headers.get("Location", ""), response.read().decode("utf-8", "replace")

def check(ok, reason):
    if not ok:
        raise AssertionError(reason)

server = subprocess.Popen(
    ["php", "-S", f"127.0.0.1:{PORT}", "-t", "public", "public/index.php"],
    cwd=ROOT, env=env, stdout=subprocess.DEVNULL, stderr=subprocess.PIPE
)
try:
    for _ in range(50):
        try:
            with socket.create_connection(("127.0.0.1", PORT), timeout=.15):
                break
        except OSError:
            time.sleep(.1)
    else:
        raise RuntimeError("PHP web server did not start")

    stranger = browser()
    pub = data["public"]
    pri = data["private"]

    code, _, body = hit(stranger, "/read/" + pub["slug"])
    check(code == 403 and pub["content"] not in body, "Direct public URL leaked body")

    user = browser()
    code, _, catalog = hit(user, "/read")
    check(code == 200 and pub["slug"] in catalog and pri["slug"] in catalog, "Catalog inaccessible")
    csrf = html.unescape(re.search(r'name="_csrf" value="([^"]+)"', catalog).group(1))
    code, link, _ = hit(user, "/read/open", {"slug": pub["slug"], "_csrf": csrf})
    check(code == 302 and link.startswith("/read/uid="), "Public one-use link not issued")
    code, target, _ = hit(user, link)
    check(code == 302 and target == "/read/" + pub["slug"], "Public one-use link did not grant")
    code, _, reader = hit(user, target)
    check(code == 200 and pub["content"] in reader, "Authorized public body absent")
    code, _, body = hit(user, link)
    check(code == 403 and pub["content"] not in body, "Public ticket reused")

    privateUser = browser()
    code, _, catalog = hit(privateUser, "/read")
    csrf = html.unescape(re.search(r'name="_csrf" value="([^"]+)"', catalog).group(1))
    code, link, _ = hit(privateUser, "/read/open", {
        "slug": pri["slug"], "code": pri["code"], "_csrf": csrf
    })
    check(code == 302 and link == "/read", "Desktop got private ticket")
    code, _, catalog = hit(privateUser, "/read", mobile=True)
    csrf = html.unescape(re.search(r'name="_csrf" value="([^"]+)"', catalog).group(1))
    code, link, _ = hit(privateUser, "/read/open", {
        "slug": pri["slug"], "code": pri["code"], "_csrf": csrf
    }, mobile=True)
    check(code == 302 and link.startswith("/read/uid="), "Mobile private code denied")
    code, target, _ = hit(privateUser, link, mobile=True)
    check(code == 302 and target == "/read/" + pri["slug"], "Private token not redeemed")
    code, _, body = hit(privateUser, target, mobile=False)
    check(code == 403 and pri["content"] not in body, "Desktop accessed private body")
    code, _, body = hit(privateUser, target, mobile=True)
    check(code == 200 and pri["content"] in body, "Mobile cannot read authorized private body")
    code, _, _ = hit(privateUser, link, mobile=True)
    check(code == 403, "Private ticket reused")
    print("READ HTTP OK — route/CSRF/access/one-time replay/private mobile vs desktop")
finally:
    server.terminate()
    try:
        server.communicate(timeout=3)
    except subprocess.TimeoutExpired:
        server.kill()
        server.communicate()
