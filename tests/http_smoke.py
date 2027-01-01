"""Exercise the local Compose service through actual public/auth HTTP routes.

The development mail transport logs magic links in a private local app file.
No external email is sent. Never print tokens in CI logs.
"""
import json
import quopri
import re
import subprocess
import sys
import time
import urllib.error
import urllib.parse
import urllib.request

BASE = sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8080'


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


opener = urllib.request.build_opener(NoRedirect())


def request(path, method='GET', data=None, token=None, expected=200, raw=False):
    headers = {'Accept': 'application/json'}
    if token:
        headers['Authorization'] = 'Bearer ' + token
    if data is not None:
        headers['Content-Type'] = 'application/json'
        data = json.dumps(data).encode()
    req = urllib.request.Request(BASE + path, data=data, method=method, headers=headers)
    try:
        result = opener.open(req, timeout=30)
    except urllib.error.HTTPError as error:
        result = error
    with result:
        body = result.read()
        assert result.status == expected, (method, urllib.parse.urlsplit(path).path.split('/sdfvsdfdsvfdscfdsvfsdvfdvfvdsfsds/')[0], result.status, expected)
        if raw:
            return body, result.headers
        return json.loads(body) if body else None, result.headers


def magic_keys():
    try:
        logs = subprocess.check_output(['docker', 'compose', 'exec', '-T', 'app', 'cat', 'storage/logs/library-mail.log'], stderr=subprocess.DEVNULL)
    except subprocess.CalledProcessError:
        return []
    pattern = r'/api/sdfvsdfdsvfdscfdsvfsdvfdvfvdsfsds/([A-Za-z0-9]{64})'
    return re.findall(pattern, quopri.decodestring(logs).decode(errors='replace'))


def session_count(email):
    # Query the real database through the running Laravel app. Never print keys
    # or bearer tokens. Check total sessions (including revoked ones) so that
    # replay cannot create a new token and then merely hide/revoke it.
    php = r"""require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo \Illuminate\Support\Facades\DB::table('tokens')
    ->join('users', 'users.id', '=', 'tokens.user_token_id')
    ->where('users.email', $argv[1])->count();"""
    return int(subprocess.check_output(['docker', 'compose', 'exec', '-T', 'app', 'php', '-r', php, '--', email], stderr=subprocess.DEVNULL).strip())


def same_root_redirect(location):
    # Laravel 8 UrlGenerator::format() trims the trailing slash on absolute
    # root URLs. Both forms are equivalent, but no other path/origin is safe.
    expected = urllib.parse.urlsplit(BASE)
    actual = urllib.parse.urlsplit(urllib.parse.urljoin(BASE.rstrip('/') + '/', location))
    return (actual.scheme, actual.netloc) == (expected.scheme, expected.netloc) and actual.path in ('', '/') and not actual.query and not actual.fragment


def registration(email, name, last_name="Test", patronymic="Test"):
    previous_keys = set(magic_keys())
    request('/api/register', 'POST', {
        'email': email, 'first_name': name, 'last_name': last_name, 'patronymic': patronymic,
        # Attempted privilege escalation must never be accepted.
        'role': 'admin', 'verification': True, 'verificationkey': 'controlled-by-caller',
    }, expected=204)
    for _ in range(10):
        keys = [key for key in magic_keys() if key not in previous_keys]
        if keys:
            key = keys[-1]
            break
        time.sleep(1)
    else:
        raise AssertionError('No development mail link in app log')
    url = '/api/sdfvsdfdsvfdscfdsvfsdvfdvfvdsfsds/' + key
    _, headers = request(url, expected=302, raw=True)
    redirect = urllib.parse.urlparse(headers['Location']).path
    token = redirect.rsplit('/', 1)[-1]
    assert redirect.startswith('/authgenreratetoken/') and len(token) == 64, 'Magic link did not produce a valid token'
    assert session_count(email) == 1, 'Expected exactly one session after first verification'
    _, again = request(url, expected=302, raw=True)
    assert same_root_redirect(again['Location']), 'Replayed magic link did not return to same-origin root'
    assert session_count(email) == 1, 'Replayed magic link created a new session'
    assert request('/api/authcheck', token=token)[0]['data'] is True
    request('/api/tokenupdate', 'POST', {'api_token': token, 'browser': 'CI Browser'}, token, expected=204)
    return token


def main():
    assert request('/api/healthz')[0]['status'] == 'ok'
    root, _ = request('/', raw=True)
    assert b'id="app"' in root
    assert request('/js/app.js', raw=True)[0]
    genres = request('/api/getgenres')[0]['data']
    status = request('/api/getstatus')[0]['data']
    books = request('/api/getnewbooks')[0]['data']
    assert len(books) >= 10 and genres and status
    assert len(request('/api/getpopularbooks')[0]['data']) >= 10
    action = request('/api/getaction')[0]['data']
    assert action and action[0]['books']
    book = request('/api/searchbook?query=' + urllib.parse.quote('Тихий берег'))[0]['data'][0]
    assert book['genre'] and book['genrename']
    book_id = book['id']
    assert request('/api/getbookid/' + str(book_id))[0]['data']['title'] == 'Тихий берег'
    assert 'демонстрационный текст' in request('/api/readbook/' + str(book_id))[0]['data']
    assert request('/api/doumlonddook/' + str(book_id), raw=True)[0][:2] == b'PK'
    assert request('/api/searchbook')[0]['data'] == []
    assert request('/api/favourites', 'POST', {'favouritesId': '[]'})[0]['data'] == []
    assert request('/api/favourites', 'POST', {'favouritesId': json.dumps([book_id])})[0]['data'][0]['id'] == book_id
    request('/api/getbookid/999999', expected=404)
    request('/api/readbook/999999', expected=404)
    request('/api/getactionid/999999', expected=404)
    request('/api/favourites', 'POST', {'favouritesId': '{}invalid'}, expected=422)
    request('/api/does-not-exist', expected=404)
    request('/api/getbookparser', 'POST', {'url': 'https://example.test'}, expected=410)
    request('/api/setuser', expected=410)
    request('/api/createaction', 'POST', {}, expected=401)
    _, denied = request('/.env', expected=404, raw=True)
    assert denied.get('X-Content-Type-Options') == 'nosniff'
    reader = registration('reader@example.test', 'Reader')
    request('/api/authadmincheck', token=reader, expected=401)
    request('/api/createbook', 'POST', {}, reader, expected=403)
    request('/api/bookupdate', 'POST', {'id': book_id, 'title': 'No'}, reader, expected=403)
    request('/api/creategenre', 'POST', {}, reader, expected=403)
    request('/api/createaction', 'POST', {}, reader, expected=403)
    request('/api/updateprofile', 'POST', {'first_name': 'Updated', 'email': 'stolen@example.test', 'role': 'admin'}, reader, expected=204)
    profile = request('/api/getprofile', token=reader)[0]['data']
    assert profile['email'] == 'reader@example.test' and profile['first_name'] == 'Updated'
    request('/api/addcoment', 'POST', {'book_comment_id': book_id, 'message': 'Example review'}, reader, expected=204)
    request('/api/addwatchbook/' + str(book_id), token=reader, expected=204)
    admin = registration('admin@example.test', 'Admin')
    request('/api/authadmincheck', token=admin)
    # A query/body token must not authenticate a caller or override a bearer.
    # The target session for logout is data, never an identity credential.
    admin_query = '?api_token=' + urllib.parse.quote(admin, safe='')
    request('/api/authcheck' + admin_query, expected=401)
    request('/api/authadmincheck' + admin_query, token=reader, expected=401)
    profile = request('/api/getprofile' + admin_query, token=reader)[0]['data']
    assert profile['email'] == 'reader@example.test', 'Query token replaced the bearer identity'
    request('/api/createbook', 'POST', {'api_token': admin}, expected=401)
    request('/api/createbook', 'POST', {'api_token': admin}, reader, expected=403)
    request('/api/logout', 'POST', {'api_token': admin}, expected=401)
    request('/api/tokenupdate', 'POST', {'api_token': admin, 'browser': 'Unauthorized'}, expected=401)
    request('/api/tokenupdate', 'POST', {'api_token': admin, 'browser': 'Unauthorized'}, reader, expected=403)
    request('/api/tokenupdate' + admin_query, 'POST', {'api_token': reader, 'browser': 'Unauthorized'}, reader, expected=422)
    # The browser metadata API accepts only the caller's own token.
    assert request('/api/gettokens', token=admin)[0]['data'][0]['browser'] == 'CI Browser'
    assert request('/api/gettokens', token=reader)[0]['data'][0]['browser'] == 'CI Browser'
    request('/api/logout' + admin_query, 'POST', {}, reader, expected=422)
    # Swapping the case of the same token must not work with SQL's default
    # case-insensitive collation.
    request('/api/authcheck', token=admin.swapcase(), expected=401)
    request('/api/creategenre', 'POST', {'genre': 'smoke', 'genrename': 'Smoke'}, admin, expected=204)
    request('/api/createbook', 'POST', {'title': 'Smoke test book', 'author': 'CI', 'genre_book_id': genres[0]['id'], 'book_status_id': status[0]['id']}, admin, expected=204)
    created = request('/api/searchbook?query=Smoke%20test%20book')[0]['data'][0]['id']
    request('/api/bookupdate', 'POST', {'id': created, 'reting': 4.2}, admin, expected=204)
    assert request('/api/getbookid/' + str(created))[0]['data']['reting'] == 4.2
    request('/api/deletebooks/' + str(created), token=admin, expected=204)
    request('/api/logout', 'POST', {'api_token': admin}, reader, expected=204)
    assert request('/api/authcheck', token=admin)[0]['data'] is True, 'Revoked another user session'
    assert request('/api/authcheck', token=reader)[0]['data'] is True, 'Revoked caller instead of ignored foreign target'
    request('/api/logout', 'POST', {'api_token': reader}, reader, expected=204)
    request('/api/authcheck', token=reader, expected=401)
    print('PASS HTTP catalogue, UTF-8 ZIP reader/download, role safety, single-use email links, profile, comments, session revocation')
    # Restart must preserve DB and app key named volumes; no duplicate seeding.
    subprocess.run(['docker', 'compose', 'restart', 'app'], check=True, stdout=subprocess.DEVNULL)
    for _ in range(60):
        try:
            request('/api/healthz')
            break
        except (OSError, AssertionError):
            time.sleep(1)
    else:
        raise AssertionError('Service not ready after restart')
    assert request('/api/authcheck', token=admin)[0]['data'] is True
    assert len(request('/api/getnewbooks')[0]['data']) == len(books)
    print('PASS restart preserves catalogue and live session; demo seed is idempotent')


if __name__ == '__main__':
    main()
