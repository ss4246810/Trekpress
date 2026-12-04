"""Smoke-test a provisioned local site, including the real browser login route."""
import argparse
from html.parser import HTMLParser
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


class SettingsFields(HTMLParser):
    """Read the real Settings API form, including its nonce and saved values."""
    def __init__(self):
        super().__init__()
        self.fields = {}
        self.in_form = False
        self.textarea = None

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'form':
            self.in_form = attrs.get('action', '').endswith('/options.php')
        if self.in_form and attrs.get('name'):
            if tag == 'input':
                self.fields[attrs['name']] = attrs.get('value', '')
            elif tag == 'textarea':
                self.textarea = attrs['name']
                self.fields[self.textarea] = ''

    def handle_data(self, data):
        if self.textarea:
            self.fields[self.textarea] += data

    def handle_endtag(self, tag):
        if tag == 'textarea':
            self.textarea = None
        elif tag == 'form':
            self.in_form = False


def check_company_editing(opener, site_url):
    page_url = site_url + '/wp-admin/options-general.php?page=trekpress-company-details'
    original = SettingsFields()
    original.feed(opener.open(page_url, timeout=20).read().decode())
    assert original.fields.get('option_page') == 'trekking_company', 'Company settings form missing.'
    assert original.fields.get('_wpnonce'), 'Settings nonce missing.'
    edited = dict(original.fields)
    edited.update({'trekking_company_details[email]': 'editing-smoke@example.test',
                   'trekking_company_details[address]': 'Synthetic editing smoke office'})
    try:
        opener.open(Request(site_url + '/wp-admin/options.php', data=urlencode(edited).encode()), timeout=20).read()
        reloaded = SettingsFields()
        reloaded.feed(opener.open(page_url, timeout=20).read().decode())
        assert reloaded.fields['trekking_company_details[email]'] == 'editing-smoke@example.test'
        public = urlopen(site_url + '/', timeout=20).read().decode()
        assert 'editing-smoke@example.test' in public and 'Synthetic editing smoke office' in public, 'Saved details absent from public footer.'
        invalid = dict(edited, _wpnonce='invalid-smoke-nonce')
        invalid['trekking_company_details[email]'] = 'must-not-save@example.test'
        try:
            opener.open(Request(site_url + '/wp-admin/options.php', data=urlencode(invalid).encode()), timeout=20)
            raise AssertionError('Invalid settings nonce was accepted.')
        except HTTPError as error:
            assert error.code == 403
        assert 'must-not-save@example.test' not in urlopen(site_url + '/', timeout=20).read().decode()
        customizer = opener.open(site_url + '/wp-admin/customize.php', timeout=20).read().decode()
        for setting in ('trekpress_header_button_label', 'trekpress_home_treks_count', 'trekpress_footer_links_title', 'trekpress_brand_color'):
            assert setting in customizer, 'Missing Customizer UI setting: ' + setting
        print('Company details HTTP save/reload/public rendering, invalid-nonce refusal and Customizer UI passed.')
    finally:
        opener.open(Request(site_url + '/wp-admin/options.php', data=urlencode(original.fields).encode()), timeout=20).read()


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--editing', action='store_true', help='Also test bundled-theme company editing on a disposable site')
    parser.add_argument('--project', help='Test an independent projects/<slug> site')
    args = parser.parse_args()
    site = ROOT / '.cache/local/wordpress'
    state_path = ROOT / '.cache/local/site.json'
    if args.project:
        sys.path.insert(0, str(ROOT / 'scripts'))
        from setup import project_paths
        site, _, state_path = project_paths(ROOT, args.project)
    state = json.loads(state_path.read_text())
    if state.get('managed_by') != 'trekpress-local-v1' or (args.project and state.get('project') != args.project):
        raise RuntimeError('A managed local setup is required.')
    port = int(state['port'])
    with socket.socket() as probe:
        probe.bind(('127.0.0.1', port))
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
        if args.editing:
            check_company_editing(opener, state['url'])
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
