r"""End-to-end checks against an isolated, disposable local CMS instance.

Run: python tests/http_workflows.py --php C:\xampp82\php\php.exe
No third-party Python packages. Never reads the installed application's secrets.
"""
from __future__ import annotations

import argparse
from contextlib import closing, contextmanager
import http.cookiejar
import io
import json
import os
from pathlib import Path
import re
import shutil
import socket
import sqlite3
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
import uuid
import zipfile
from html.parser import HTMLParser


@contextmanager
def fixture_directory(parent):
    # Inherit the workspace ACL on Windows instead of tempfile's restrictive ACL.
    directory = (parent / ('mlt-http-' + uuid.uuid4().hex)).resolve()
    directory.mkdir()
    try:
        yield str(directory)
    finally:
        if directory.parent != parent.resolve() or not directory.name.startswith('mlt-http-'):
            raise RuntimeError('Refusing to remove a directory outside the test workspace')
        shutil.rmtree(directory)


class Forms(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.fields = {}
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'input' and attrs.get('name') and attrs.get('type') == 'hidden':
            self.fields[attrs['name']] = attrs.get('value', '')


class Client:
    def __init__(self, base):
        self.base = base
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))

    def request(self, path, data=None, headers=None, method=None):
        if isinstance(data, dict):
            data = urllib.parse.urlencode({(key + '[]' if isinstance(value, list) and not key.endswith('[]') else key): value for key, value in data.items()}, doseq=True).encode()
        request = urllib.request.Request(self.base + path, data=data, headers=headers or {}, method=method)
        try:
            response = self.opener.open(request, timeout=15)
        except urllib.error.HTTPError as error:
            response = error
        return response.status, response.read(), response.headers, response.url

    def form(self, path):
        status, body, _, _ = self.request(path)
        assert status == 200, (path, status)
        return Forms(body.decode()).fields

    def login(self, email, password):
        fields = self.form('/admin/login')
        fields.update(email=email, password=password)
        return self.request('/admin/login', fields)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--php', default='php')
    args = parser.parse_args()
    source = Path(__file__).resolve().parents[1]
    checks = []

    def check(value, label):
        assert value, label
        checks.append(label)
        print('PASS', label, flush=True)

    # Bind an unused loopback port before creating a fresh fixture.
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        port = sock.getsockname()[1]
    base = f'http://127.0.0.1:{port}'
    scratch = source / 'tests' / '.tmp'
    scratch.mkdir(exist_ok=True)
    with fixture_directory(scratch) as temporary:
        fixture = Path(temporary).resolve() / 'app'
        shutil.copytree(source, fixture, ignore=shutil.ignore_patterns('.env.php', '.local', 'storage', 'vendor', '.git', '.tmp', '__pycache__'))
        (fixture / 'storage').mkdir()
        config = "<?php $c=require __DIR__.'/config.example.php';$c['base_url']='" + base + "';$c['app_key']='isolated-test-key-not-a-production-secret';return $c;"
        (fixture / '.env.php').write_text(config, encoding='utf-8')
        subprocess.run([args.php, 'cli.php', 'install'], cwd=fixture, check=True, capture_output=True)
        access = (fixture / '.local/access.txt').read_text()
        password = re.search(r'^Password: (.+)$', access, re.M)[1]
        log = open(Path(temporary) / 'server.log', 'wb')
        flags = subprocess.CREATE_NO_WINDOW if os.name == 'nt' else 0
        process = subprocess.Popen([args.php, '-S', f'127.0.0.1:{port}', '-t', str(fixture / 'public'), str(fixture / 'router.php')], cwd=fixture, stdout=log, stderr=log, creationflags=flags)
        try:
            public = Client(base)
            for attempt in range(40):
                try:
                    status, home, headers, _ = public.request('/')
                    break
                except urllib.error.URLError:
                    time.sleep(.1)
            check(status == 200 and b'Gute Technik.' in home, 'Homepage renders')
            check("script-src 'self'" in headers['Content-Security-Policy'] and headers['X-Content-Type-Options'] == 'nosniff', 'Security headers present')
            check('HttpOnly' in headers['Set-Cookie'] and 'SameSite=Strict' in headers['Set-Cookie'], 'Session cookie protected')
            check(public.request('/admin')[3].endswith('/admin/login'), 'Unauthenticated admin access redirects to login')
            check(public.request('/admin/login', {'email': 'x', 'password': 'x'})[0] == 419, 'POST without CSRF rejected')
            form = public.form('/kontakt')
            check(public.request('/kontakt', form, {'Origin': 'https://other.invalid'})[0] == 403, 'Cross-origin POST rejected')
            check(public.request('/', headers={'Host': 'other.invalid'})[0] == 400, 'Unknown host rejected')
            for path in ['/.env.php', '/storage/catalog.sqlite', '/cli.php', '/not-a-page', '/%2e%2e/storage/catalog.sqlite']:
                check(public.request(path)[0] in (400, 404), 'Private or invalid path blocked: ' + path)
            check(public.request('/robots.txt')[1] == b'User-agent: *\nDisallow: /\n', 'Local indexation disabled')
            check(b'<urlset' in public.request('/sitemap.xml')[1], 'Sitemap renders')
            check(public.request('/de/')[3] == base + '/', 'Legacy homepage redirect works')
            check(public.request('/media/1')[2]['Content-Type'] == 'image/webp', 'Optimized image served with correct MIME')
            check(b'Stephan UM 80E' in public.request('/maschinen?q=Stephan')[1] and b'HAMBA 2400' not in public.request('/maschinen?q=Stephan')[1], 'Catalog search filters results')
            check(b'HAMBA 2400' in public.request('/maschinen?kategorie=Abf%C3%BClltechnik')[1] and b'Stephan UM 80E' not in public.request('/maschinen?kategorie=Abf%C3%BClltechnik')[1], 'Category filter works')

            owner = Client(base)
            status, body, _, url = owner.login('admin@mlt.local', password)
            check(status == 200 and url == base + '/admin' and 'Обзор'.encode() in body, 'Owner login and dashboard work')
            for path in ['/admin/homepage', '/admin/machines', '/admin/pages', '/admin/media', '/admin/inquiries', '/admin/settings', '/admin/security', '/admin/account']:
                check(owner.request(path)[0] == 200, 'Admin section renders: ' + path)

            database = fixture / 'storage/catalog.sqlite'
            form = owner.form('/admin/homepage')
            with closing(sqlite3.connect(database)) as db:
                settings = dict(db.execute('SELECT key,value FROM settings').fetchall())
                catalog_before = [row[0] for row in db.execute("SELECT id FROM machines WHERE status='published' ORDER BY sort_order,id")]
                for machine_id, order in db.execute('SELECT id,home_order FROM machines'):
                    form[f'home_order[{machine_id}]'] = str(order)
            for key in ['hero_title', 'hero_description', 'hero_media_id', 'hero_image_alt', 'home_product_limit', 'home_video_id']:
                form[key] = settings[key]
            form['show_home_video'] = '1'
            form['featured_ids'] = ['2', '4']
            form['home_order[2]'] = '20'
            form['home_order[4]'] = '10'
            check(owner.request('/admin/homepage', form)[0] == 200, 'Homepage selection and independent ordering can be saved')
            homepage = public.request('/')[1]
            check(b'/maschinen/stephan-um-80e' not in homepage and homepage.find(b'/maschinen/trepko-xpg-40') < homepage.find(b'/maschinen/hamba-2400'), 'Only chosen machines appear in selected homepage order')
            check(f'/media/{settings["hero_media_id"]}'.encode() in homepage, 'Hero image remains independent of featured products')
            with closing(sqlite3.connect(database)) as db:
                check(catalog_before == [row[0] for row in db.execute("SELECT id FROM machines WHERE status='published' ORDER BY sort_order,id")], 'Homepage order preserves full catalog ordering')
            check(owner.request('/admin/homepage', form)[0] == 409, 'Stale homepage settings cannot overwrite a newer selection')
            check(b'/video/1' in public.request('/maschinen/trepko-xpg-40')[1] and b'/video/1' not in public.request('/maschinen/stephan-um-80e')[1], 'Legacy video is attached to the correct machine')
            video_status, video_bytes, video_headers, _ = public.request('/video/1')
            check(video_status == 200 and video_headers['Content-Type'] == 'video/mp4' and len(video_bytes) > 1000, 'Original MP4 is served locally')
            result = public.request('/video/1', headers={'Range': 'bytes=0-1023'})
            check(result[0] == 206 and len(result[1]) == 1024 and result[1] == video_bytes[:1024] and result[2]['Content-Range'].startswith('bytes 0-1023/'), 'Video byte ranges support playback and seeking')
            check(public.request('/video/1', headers={'Range': 'bytes=-512'})[1] == video_bytes[-512:], 'Video suffix range works')
            check(public.request('/video/1', headers={'Range': 'bytes=999999999-'})[0] == 416 and public.request('/video/1', headers={'Range': 'bytes=0-1,5-6'})[0] == 416, 'Invalid and multipart video ranges are rejected')
            check(public.request('/video/1', method='HEAD')[0] == 200 and public.request('/video/999')[0] == 404, 'Video HEAD and missing video responses are correct')

            machine = dict(slug='fixture-machine', title='Fixture <script>alert(1)</script>', manufacturer='MLT', model='Test', reference='TEST', category='Prozesstechnik', year='', availability='available', condition_text='Test', excerpt='Test excerpt', description='<script>alert(1)</script>\n\nDescription', seo_title='Test machine', seo_description='Test description', status='draft', specs='Power | 10 kW', cover_id='1', gallery=['1', '2'], sort_order='0', action='save', version='0')
            machine.update(owner.form('/admin/machines/new'))
            status, response_body, _, url = owner.request('/admin/machines/new', machine)
            machine_path = urllib.parse.urlparse(url).path
            check(status == 200 and re.fullmatch(r'/admin/machines/\d+', machine_path), 'Draft machine created')
            mid = int(machine_path.rsplit('/', 1)[1])
            check(public.request('/maschinen/fixture-machine')[0] == 404, 'Draft machine hidden publicly')
            preview = owner.request(f'/admin/preview/machines/{mid}')
            check(preview[0] == 200 and b'&lt;script&gt;' in preview[1] and b'<script>alert(1)</script>' not in preview[1], 'Private preview escapes HTML')
            machine.update(owner.form(machine_path), status='published')
            check(owner.request(machine_path, machine)[0] == 200 and public.request('/maschinen/fixture-machine')[0] == 200, 'Publishing makes machine public')
            stale = dict(machine)
            check(owner.request(machine_path, stale)[0] == 409, 'Concurrent stale update rejected')
            machine.update(owner.form(machine_path), slug='fixture-renamed')
            owner.request(machine_path, machine)
            check(public.request('/maschinen/fixture-machine')[3].endswith('/maschinen/fixture-renamed'), 'Slug change redirects old URL')
            machine.update(owner.form(machine_path), action='archive')
            owner.request(machine_path, machine)
            check(public.request('/maschinen/fixture-renamed')[0] == 404 and b'Fixture' in owner.request('/admin/machines?status=archived')[1], 'Archive removes machine from public catalog and preserves admin access')
            machine.update(owner.form(machine_path), action='save', status='published')
            owner.request(machine_path, machine)
            check(public.request('/maschinen/fixture-renamed')[0] == 200, 'Archived machine can be restored by publishing')

            page = dict(slug='fixture-page', title='Fixture page', subtitle='Subtitle', body='<img onerror="alert(1)">\n\nPage content', image_id='', status='published', seo_title='Fixture page', seo_description='Description', version='0')
            page.update(owner.form('/admin/pages/new'))
            result = owner.request('/admin/pages/new', page)
            page_path = urllib.parse.urlparse(result[3]).path
            check(result[0] == 200 and b'&lt;img' in public.request('/fixture-page')[1], 'Page creation and safe text rendering work')
            page.update(owner.form(page_path), slug='fixture-page-renamed')
            owner.request(page_path, page)
            check(public.request('/fixture-page')[3].endswith('/fixture-page-renamed'), 'Page URL redirect works')
            page.update(owner.form(page_path), status='archived')
            owner.request(page_path, page)
            check(public.request('/fixture-page-renamed')[0] == 404 and b'Fixture page' in owner.request('/admin/pages?status=archived')[1], 'Page archive is accessible to admin')

            request = public.form('/kontakt?maschine=1')
            request.update(name='Integration Test', email='test@example.invalid', phone='', message='Please send details for this machine.', privacy='1', website='')
            time.sleep(2.1)
            result = public.request('/kontakt', request)
            database = fixture / 'storage/catalog.sqlite'
            with closing(sqlite3.connect(database)) as db:
                row = db.execute('SELECT id,machine_id,machine_title FROM inquiries').fetchone()
            check(result[3].endswith('/anfrage-erhalten') and row[1:] == (1, 'Stephan UM 80E'), 'Inquiry preserves machine context and reaches inbox')
            path = f'/admin/inquiries/{row[0]}'
            data = owner.form(path)
            data.update(status='processing', notes='Contacted customer')
            check(owner.request(path, data)[0] == 200, 'Inquiry status and notes can be saved')
            request = public.form('/kontakt')
            request.update(name='Bot Test', email='bot@example.invalid', phone='', message='Bot honeypot test message.', privacy='1', website='spam.invalid')
            time.sleep(2.1)
            public.request('/kontakt', request)
            with closing(sqlite3.connect(database)) as db:
                check(db.execute('SELECT COUNT(*) FROM inquiries').fetchone()[0] == 1, 'Honeypot submission silently discarded')

            # Multipart upload with valid PNG and disguised executable.
            png = subprocess.check_output([args.php, '-r', '$i=imagecreatetruecolor(20,20);imagepng($i);'])
            def upload(content, filename, mime):
                token = owner.form('/admin/media')['_csrf']
                boundary = 'mlt-' + uuid.uuid4().hex
                body = (f'--{boundary}\r\nContent-Disposition: form-data; name="_csrf"\r\n\r\n{token}\r\n--{boundary}\r\nContent-Disposition: form-data; name="alt"\r\n\r\nTest upload\r\n--{boundary}\r\nContent-Disposition: form-data; name="image"; filename="{filename}"\r\nContent-Type: {mime}\r\n\r\n').encode() + content + f'\r\n--{boundary}--\r\n'.encode()
                return owner.request('/admin/media', body, {'Content-Type': 'multipart/form-data; boundary=' + boundary})
            check(upload(png, 'fixture.png', 'image/png')[0] == 200, 'Valid image upload is accepted and transcoded')
            check(upload(b'<?php echo "unsafe";', 'disguised.jpg', 'image/jpeg')[0] == 422, 'Disguised executable upload rejected')
            with closing(sqlite3.connect(database)) as db:
                media = db.execute('SELECT filename FROM media ORDER BY id DESC LIMIT 1').fetchone()[0]
            check(re.fullmatch('[a-f0-9]{32}\\.webp', media) and (fixture / 'storage/media' / media).read_bytes()[:4] == b'RIFF', 'Uploaded media has random WebP name outside public root')
            backup = owner.request('/admin/backup', {'_csrf': owner.form('/admin/security')['_csrf']})
            with zipfile.ZipFile(io.BytesIO(backup[1])) as archive:
                check('catalog.sqlite' in archive.namelist() and any(name.startswith('media/') for name in archive.namelist()) and any(name.startswith('videos/') for name in archive.namelist()), 'Backup includes database snapshot, images and videos')

            data = owner.form('/admin/security')
            data.update(action='create_editor', name='Fixture editor', email='editor@example.invalid', password='isolated-editor-password')
            check(owner.request('/admin/security', data)[0] == 200, 'Owner can add editor')
            editor = Client(base)
            check(editor.login('editor@example.invalid', 'isolated-editor-password')[3].endswith('/admin'), 'Editor can sign in')
            check(editor.request('/admin/machines')[0] == 200 and editor.request('/admin/settings')[0] == 403 and editor.request('/admin/security')[0] == 403 and editor.request('/admin/backup', {'_csrf': editor.form('/admin/machines')['_csrf']})[0] == 403, 'Editor role enforced on server')
            with closing(sqlite3.connect(database)) as db:
                editor_id = db.execute("SELECT id FROM users WHERE email='editor@example.invalid'").fetchone()[0]
            data = {'_csrf': owner.form('/admin/security')['_csrf'], 'action': 'toggle_user', 'user_id': str(editor_id)}
            check(owner.request('/admin/security', data)[0] == 200 and editor.request('/admin')[3].endswith('/admin/login'), 'Disabling editor revokes active session')
            check(owner.request('/admin/logout', {'_csrf': owner.form('/admin/account')['_csrf']})[3].endswith('/admin/login'), 'Logout invalidates admin session')
            with closing(sqlite3.connect(database)) as db:
                check(db.execute('PRAGMA integrity_check').fetchone()[0] == 'ok', 'Database remains valid after full workflow')
            application_log = fixture / 'storage/application.log'
            check(not application_log.exists() or not application_log.read_text().strip(), 'No application warnings or errors during workflows')
            print(f'Completed {len(checks)} HTTP workflow checks against an isolated fixture.', flush=True)
        except Exception:
            errors = fixture / 'storage/application.log'
            if errors.exists():
                print(errors.read_text(encoding='utf-8'), flush=True)
            raise
        finally:
            process.terminate()
            process.wait(timeout=10)
            log.close()


if __name__ == '__main__':
    main()
