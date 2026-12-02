"""Smoke-test a provisioned local site, including the real browser login route."""
from http.cookiejar import CookieJar
import json
import os
from pathlib import Path
import socket
import subprocess
import sys
import time
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode, urlparse
from urllib.request import build_opener, HTTPCookieProcessor, Request, urlopen

ROOT = Path(__file__).resolve().parents[1]


def main():
    state = json.loads((ROOT / '.cache/local/site.json').read_text())
    if state.get('managed_by') != 'trekpress-local-v1':
        raise RuntimeError('A managed local setup is required.')
    port = int(state['port'])
    with socket.socket() as probe:
        probe.bind(('127.0.0.1', port))
    site = ROOT / '.cache/local/wordpress'
    env = os.environ.copy()
    env['TREKPRESS_WORDPRESS_PATH'] = str(site)
    server = subprocess.Popen(['php', '-S', '127.0.0.1:' + str(port), '-t', str(site),
                               str(ROOT / 'scripts/router.php')], env=env,
                              stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        for attempt in range(50):
            if server.poll() is not None:
                raise RuntimeError('Preview server exited during startup.')
            try:
                urlopen(state['url'], timeout=2).close()
                break
            except URLError:
                time.sleep(0.1)
        else:
            raise RuntimeError('Preview did not start.')
        for route in ('/', '/treks/', '/destinations/', '/booking/'):
            with urlopen(state['url'] + route, timeout=20) as response:
                assert response.status == 200 and 'Fatal error' not in response.read().decode(), route
        try:
            urlopen(state['url'] + '/wp-config.php', timeout=10)
            raise AssertionError('Configuration route should be blocked.')
        except HTTPError as error:
            assert error.code == 404
        opener = build_opener(HTTPCookieProcessor(CookieJar()))
        login = opener.open(state['url'] + '/wp-admin/', timeout=20)
        assert urlparse(login.url).path == '/wp-login.php', 'Admin must reach the login screen.'
        login.read()
        request = Request(state['url'] + '/wp-login.php', data=urlencode({
            'log': state['admin_user'], 'pwd': state['admin_password'], 'wp-submit': 'Log In',
            'redirect_to': state['url'] + '/wp-admin/', 'testcookie': '1',
        }).encode())
        response = opener.open(request, timeout=20)
        assert urlparse(response.url).path == '/wp-admin/', 'Admin login must reach the dashboard.'
        assert 'Dashboard' in response.read().decode(), 'Dashboard did not render.'
        print('Local homepage, pretty links, booking page, private config and generated admin login passed.')
        return 0
    finally:
        server.terminate()
        try:
            server.wait(timeout=5)
        except subprocess.TimeoutExpired:
            server.kill()
            server.wait()


if __name__ == '__main__':
    sys.exit(main())
