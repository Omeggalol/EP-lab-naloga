"""Spletni preizkusi na ločeni instanci iz tests/database.sh --all."""

import base64
import concurrent.futures
import html
import http.client
import json
import os
from pathlib import Path
import re
import ssl
import subprocess
import sys
import urllib.parse

tmp = Path(sys.argv[1])
if not __debug__ or os.getenv('ZRNO_DB_NAME') != 'zrno_http_test' or not tmp.match('/tmp/zrno-test.*'):
    raise SystemExit('Uporabi bash tests/database.sh --all brez izklopa assert.')
tls = ssl.create_default_context(cafile=str(tmp / 'test.crt'))
requests = []
creds = {'email': 'ana@example.test', 'password': 'Test-kava-365'}
other = dict(creds, email='druga@example.test')
personal = dict(first_name='Živa', last_name='Novak', street='Testna ulica',
                house_number='3', postal_code='1000')


def req(path, session=None, method='GET', body=None, status=200, https=True, extra=None, context=tls, certificate=False):
    """Preveri status in obliko odgovora brez samodejnega sledenja preusmeritvam."""
    api = '/api/' in path
    if https:
        con = http.client.HTTPSConnection('127.0.0.1', int(sys.argv[4] if certificate else sys.argv[2]), context=context, timeout=10)
    else:
        con = http.client.HTTPConnection('127.0.0.1', int(sys.argv[3]), timeout=10)
    headers = dict(extra or {})
    if session:
        headers['Cookie'] = session
    if isinstance(body, dict):
        if api:
            body = json.dumps(body).encode()
            headers['Content-Type'] = 'application/json; charset=utf-8'
        else:
            body = urllib.parse.urlencode(body).encode()
            headers['Content-Type'] = 'application/x-www-form-urlencoded'
    try:
        con.request(method, path, headers=headers, body=body)
        response = con.getresponse()
        data = response.read()
    finally:
        con.close()
    if status is not None:
        assert response.status == status, (method, path, response.status, status, data[:70])
    mime = response.getheader('Content-Type', '')
    if api:
        assert 'application/json' in mime, path
        data = json.loads(data)
        if 'coffees' not in path:
            assert 'no-store' in response.getheader('Cache-Control', '')
        if response.status >= 400:
            assert set(data) == {'code', 'message'}
    elif not mime.startswith('image/'):
        data = data.decode()
    requests.append(https)
    return data, response


def page(*args, **kwargs):
    return req(*args, **kwargs)[0]


def cookie(response):
    value = response.headers.get_all('Set-Cookie')[-1]
    assert all(attr in value.lower() for attr in ('secure', 'httponly', 'samesite=lax'))
    assert value.startswith('ZRNOSESSID=')
    return value.split(';')[0]


def field(form, name):
    return re.search('name="' + name + '" value="([^"]+)"', form).group(1)


def token(content, action):
    form = content.split('action="' + action + '"', 1)[1].split('</form>')[0]
    return field(form, 'csrf_token')


def catalog():
    cards = page('/', https=False)
    links = re.findall(r'href="(\?coffee=[^"]+)"', cards)
    coffees = page('/api/coffees')
    assert len(set(links)) == len(coffees) == 30
    assert len({c['id'] for c in coffees}) == 30
    for link, coffee in zip(links, coffees):
        detail = page('/api/coffees/' + str(coffee['id']))
        assert all(detail[key] == value for key, value in coffee.items())
        product = html.unescape(page('/' + link))
        assert '<h1>' + coffee['name'] + '</h1>' in product
        assert detail['description'] and detail['description'] in product
        assert coffee['priceEur'].replace('.', ',') + ' €' in product
        assert detail['images']
        for image in detail['images']:
            assert image['path'] in product and image['alt_text'] in product
            assert page('/' + image['path']).startswith(b'\xff\xd8\xff')
    for roast in ('svetlo', 'srednje', 'temno'):
        filtered = page('/?roast=' + roast)
        assert filtered.count('class="card"') == sum(c['roast'] == roast for c in coffees)
    for sort in ('low', 'high'):
        prices = re.findall(r'<strong>([\d,]+) €', page('/?sort=' + sort))
        cents = [int(p.replace(',', '')) for p in prices]
        assert len(cents) == 30 and cents == sorted(cents, reverse=sort == 'high')
    results = page('/?q=lavazza+-forte&sort=name')
    assert 'Lavazza Qualità Oro' in results and 'Gusto Forte' not in results
    assert 'Ni zadetkov' in page('/?q=neobstojecakava')
    for query in ('sort=test', 'roast=test', 'q=' + 'a' * 101):
        page('/?' + query, status=400)
    for path in ('/?coffee=ni-kave', '/index.php/neznano', '/api/coffees/0', '/api/coffees/999'):
        page(path, status=404)
    assert req('/api/coffees', method='POST', status=405)[1].getheader('Allow') == 'GET'
    print('Katalog, podrobnosti in slike vseh 30 kav ter iskanje in filtri so v redu.')


def captcha_fields(content, session):
    """Le testni odjemalec prebere svojo začasno sejo. Aplikacija rešitve ne izda."""
    cid = field(content, 'captcha_id')
    image = re.search('data:image/png;base64,([^"]+)', content).group(1)
    assert base64.b64decode(image, validate=True).startswith(b'\x89PNG\r\n\x1a\n')
    answer = subprocess.check_output([
        'php', '-d', f'session.save_path={tmp}/sessions', '-r',
        'session_name("ZRNOSESSID"); session_id($argv[1]); session_start(["read_and_close"=>true]); '
        'echo $_SESSION["captchas"][$argv[2]]["code"] ?? "";', session.split('=')[1], cid
    ], text=True)
    assert re.fullmatch('[0-9]{5}', answer)
    return dict(captcha_id=cid, captcha=answer, csrf_token=field(content, 'csrf_token'))


def registration():
    path = '/index.php/register'
    for route in ('register', 'login', 'profile', 'profile/password', 'cart', 'checkout', 'orders?id=123'):
        url = '/index.php/' + route
        redirect = req(url, status=302, https=False)[1]
        assert redirect.getheader('Location') == 'https://localhost:' + sys.argv[2] + url
        if not route.startswith('orders'):
            page(url, method='POST', status=403, https=False)
        if route not in ('register', 'login'):
            assert req(url, status=303)[1].getheader('Location') == '/index.php/login'
    form, response = req(path)
    session = cookie(response)
    assert 'no-store' in response.getheader('Cache-Control')
    assert 'captcha.js' in form and 'refresh_captcha' in page('/assets/js/captcha.js')
    fields = dict(personal, **creds, password_confirmation=creds['password'])
    first = dict(fields, **captcha_fields(form, session))
    page(path, session, 'POST', dict(first, csrf_token=''), 403)
    fresh = page(path, session, 'POST', dict(first, refresh_captcha='1'))
    assert 'Testna ulica' in fresh and creds['password'] not in fresh
    assert field(fresh, 'captcha_id') != first['captcha_id']
    assert 'Koda je napačna' in page(path, session, 'POST', first, 422)
    # Prazna, nepravilna, manjkajoča, dvakrat uporabljena in tuja koda.
    for case in ('blank', 'wrong', 'missing', 'array', 'other'):
        valid = dict(fields, **captcha_fields(page(path, session), session))
        data = valid.copy()
        correct = data.pop('captcha')
        if case == 'blank':
            data['captcha'] = ''
        elif case == 'wrong':
            data['captcha'] = '00000' if correct != '00000' else '11111'
        elif case == 'array':
            data['captcha[]'] = correct
        elif case == 'other':
            second, header = req(path)
            data.update(captcha_fields(second, cookie(header)))
            data['csrf_token'] = valid['csrf_token']
        error = page(path, session, 'POST', data, 422)
        assert 'Koda je napačna' in error and creds['password'] not in error
        if case != 'other':
            assert 'Koda je napačna' in page(path, session, 'POST', valid, 422)
    invalid = dict(fields, **captcha_fields(page(path, session), session))
    error = page(path, session, 'POST', dict(invalid, street='<ulica>'), 422)
    assert '&lt;ulica&gt;' in error and creds['password'] not in error
    page(path, session, 'POST', invalid, 422)
    page('/api/login', None, 'POST', creds, 401)
    for user, duplicate in ((creds, False), (other, False), (creds, True)):
        form, response = req(path)
        session = cookie(response)
        data = dict(fields, **captcha_fields(form, session))
        data.update(user)
        if duplicate:
            assert 'že v uporabi' in page(path, session, 'POST', data, 422)
            break
        page(path, session)  # Drugi zavihek.
        assert req(path, session, 'POST', data, 303)[1].getheader('Location') == path
        assert 'Registracija je uspela' in page(path, session)
        page(path, session, 'POST', data, 403)
    print('HTTPS, dostop, spletna registracija, CAPTCHA in ponovitev obrazca so v redu.')


def login_web(shop, user):
    path = shop + 'login'
    form, response = req(path)
    session = cookie(response)
    data = dict(user, csrf_token=token(form, path))
    page(path, session, 'POST', user, 403)
    page(path, session, 'POST', dict(data, password='nepravilno'), 422)
    logged_in = cookie(req(path, session, 'POST', data, 303)[1])
    assert logged_in != session
    return logged_in


def accounts():
    login, profile, logout = '/api/login', '/api/profile', '/api/logout'
    web_profile = '/index.php/profile'
    for path in (login, profile, profile + '/password', logout):
        page(path, method='OPTIONS', status=405)
    page(login, None, 'POST', other, 403, https=False)
    page(login, None, 'POST', 'ni JSON', 415)
    for malformed in ('{', 'null', '[]'):
        page(login, None, 'POST', malformed, 400, extra={'Content-Type': 'application/json'})
    page(login, None, 'POST', {}, 400)
    page(profile, status=401)
    auth, headers = req(login, None, 'POST', other)
    mobile = cookie(headers)
    web = login_web('/index.php/', other)
    page(login, mobile, 'POST', other, 409)
    data = page(profile, mobile)
    assert data['id'] == auth['id'] and data['city'] == 'Ljubljana'
    assert data['email'] == other['email'] and 'password' not in data and 'password_hash' not in data
    changes = {'profileToken': data['profileToken']}
    page(profile, mobile, 'PATCH', {}, 403)
    page(profile, mobile, 'PATCH', dict(changes, id=1), 400)
    page(profile, mobile, 'PATCH', dict(changes, email=creds['email']), 409)
    page(profile, mobile, 'PATCH', dict(changes, postalCode='0000'), 422)
    updated = page(profile, mobile, 'PATCH', dict(changes, firstName='Špela', postalCode='2000'))
    assert updated['city'] == 'Maribor' and updated['lastName'] == data['lastName']
    form = page(web_profile, web)
    assert 'Špela' in form and re.search(r'value="2000"\s+selected', form)
    fields = dict(personal, email=other['email'], csrf_token=token(form, web_profile))
    page(web_profile, web, 'POST', dict(fields, csrf_token=data['profileToken']), 403)
    page(web_profile, web, 'POST', dict(fields, email=creds['email']), 422)
    page(web_profile, web, 'POST', fields, 303)
    assert 'Spremembe so shranjene' in page(web_profile, web)
    assert page(profile, mobile)['firstName'] == 'Živa'

    new = 'Nova-kava-567'
    change = dict(passwordToken=data['passwordToken'], currentPassword=other['password'],
                  newPassword=new, passwordConfirmation=new)
    endpoint = profile + '/password'
    page(endpoint, mobile, 'POST', dict(change, currentPassword='napacno'), 422)
    changed, headers = req(endpoint, mobile, 'POST', change)
    assert changed['passwordChanged'] and mobile != cookie(headers)
    page(profile, mobile, status=401)
    mobile = cookie(headers)
    page(endpoint, mobile, 'POST', change, 403)
    page(login, None, 'POST', other, 401)
    page(login, None, 'POST', dict(other, password=new))
    password = web_profile + '/password'
    reset = dict(csrf_token=token(page(password, web), password), current_password=new,
                 password=other['password'], password_confirmation=other['password'])
    page(password, web, 'POST', dict(reset, password_confirmation=''), 422)
    resp = req(password, web, 'POST', reset, 303)[1]
    assert cookie(resp) != web
    page(web_profile, web, status=303)
    web = cookie(resp)
    assert 'Geslo je spremenjeno' in page(web_profile, web)
    page(login, None, 'POST', dict(other, password=new), 401)
    page(logout, mobile, 'POST', {}, 403)
    assert page(logout, mobile, 'POST', {'logoutToken': auth['logoutToken']})['loggedOut']
    page(profile, mobile, status=401)
    home = page('/', web)
    assert 'href="/index.php/profile">Profil</a>' in home and '>Odjava</button>' in home
    assert '>Prijava</a>' not in home and '>Registracija</a>' not in home
    for url in ['/index.php/profile', '/index.php/profile/password', '/index.php/cart', '/index.php/orders',
                '/?coffee=illy-classico-espresso-250']:
        assert navigation(page(url, web)) == navigation(home), url
    path = '/index.php/logout'
    page(path, web, status=405)
    assert navigation(page(path, web, 'POST', {}, 403)) == navigation(home)
    signed_out = cookie(req(path, web, 'POST', {'csrf_token': token(home, path)}, 303)[1])
    assert '>Registracija</a>' in page('/', signed_out)
    assert 'name="password"' in page('/index.php/login', signed_out)
    page(web_profile, web, status=303)
    print('Prijava, profil, menjava gesla in odjava na spletu ter prek API-ja so v redu.')


def ratings():
    url = '/?coffee=illy-classico-espresso-250&q=illy&sort=low'
    public = page(url)
    assert 'Brez ocen' in public and 'name="score"' not in public
    page(url, None, 'POST', {'score': 5}, 403)
    page(url, method='PUT', status=405)
    page('/', method='POST', status=405)
    first = login_web('/index.php/', creds)
    second = login_web('/index.php/', other)
    form = page(url, first)
    assert form.count('name="score"') == 5
    key = token(form, html.escape(url))
    data = dict(csrf_token=key, score=4, customer_id=2, coffee_id=2)
    page(url, first, 'POST', data, 403, https=False)
    page(url, first, 'POST', {'score': 5}, 403)
    page(url, second, 'POST', data, 403)
    page('/?coffee=neznana', first, 'POST', data, 404)
    for score in ('', '0', '6', '1.5', '2x', '-2', '05'):
        page(url, first, 'POST', dict(data, score=score), 422)
    page(url, first, 'POST', {'csrf_token': key, 'score[]': 5}, 422)
    page(url, first, 'POST', {'csrf_token': key}, 422)
    assert 'Brez ocen' in page(url)
    for _ in range(2):
        response = req(url, first, 'POST', data, 303)[1]
        assert response.getheader('Location') == url + '#ocena'
    saved = page(url, first)
    assert 'Ocena je shranjena.' in saved and '4,0 / 5 · 1 ocena' in saved
    assert re.search(r'name="score" value="4"[^>]+checked', saved)
    assert 'Ocena je shranjena.' not in page(url, first)
    form = page(url, second)
    assert 'checked' not in form and '4,0 / 5 · 1 ocena' in form
    page(url, second, 'POST', dict(score=5, csrf_token=token(form, html.escape(url))), 303)
    assert '4,5 / 5 · 2 oceni' in page('/?q=illy', https=False)
    page(url, first, 'POST', dict(data, score=1), 303)
    assert '3,0 / 5 · 2 oceni' in page(url)
    assert 'Tvoja ocena · 5 / 5' in page(url, second)
    assert 'Brez ocen' in page('/?coffee=lavazza-qualita-oro-1000')
    print('Ocenjevanje, sprememba glasu, povprečje ter ločitev strank so v redu.')


def purchases(base):
    api = base + '/api/'
    shop = (base or '/index.php') + '/'
    cart = api + 'cart'
    coffee = cart + '/items/1'
    checkout, orders = api + 'checkout', api + 'orders'
    assert page(cart, status=403, https=False)['code'] == 'https_required'
    page(cart, status=401)
    for path in (cart, coffee, orders, checkout):
        assert req(path, method='OPTIONS', status=405)[1].getheader('Allow')
    mobile = cookie(req(api + 'login', None, 'POST', creds)[1])
    web = login_web(shop, creds)
    assert web != mobile
    contents = page(cart, mobile)
    assert contents['items'] == [] and contents['totalEur'] == '0.00'
    page(checkout, mobile, status=409)
    key = contents['cartToken']
    page(coffee, mobile, 'PUT', {'quantity': 3}, 403)
    for quantity in (0, -1, 65536, '1', 1.5, True, None):
        page(coffee, mobile, 'PUT', {'quantity': quantity, 'cartToken': key}, 422)
    put = {'quantity': 2, 'cartToken': key}
    page(coffee, mobile, 'PUT', put, 403, https=False)
    page(coffee, mobile, 'PUT', 'ni JSON', 415)
    for _ in range(2):
        assert page(coffee, mobile, 'PUT', put)['totalEur'] == '19.80'
    webpage = page(shop + 'cart', web)
    assert '19,80 €' in webpage
    webtoken = token(webpage, shop + 'cart')
    assert webtoken != key
    assert page(coffee, mobile, 'DELETE', extra={'X-Cart-Token': key})['items'] == []
    assert 'Košarica je prazna' in page(shop + 'cart', web)
    page(coffee, mobile, 'PUT', put)
    assert navigation(page(shop + 'checkout', web)) == navigation(page(shop, web))
    preview = page(checkout, mobile)
    assert preview['delivery']['name'] == 'Živa Novak' and preview['totalEur'] == '19.80'
    update = dict(id=1, quantity=3, do='update_cart', csrf_token=webtoken)
    page(shop + 'cart', web, 'POST', update, 303)
    assert page(cart, mobile)['totalEur'] == '29.70'
    stale = {'checkoutToken': preview['checkoutToken']}
    assert page(orders, mobile, 'POST', stale, 409)['code'] == 'checkout_changed'
    confirm = {'checkoutToken': page(checkout, mobile)['checkoutToken']}
    saved = page(orders, mobile, 'POST', confirm, 201)
    assert saved['totalEur'] == '29.70' and saved['status'] == 'pending'
    order_id = str(saved['id'])
    order_page = page(shop + 'orders?id=' + order_id, web)
    assert navigation(order_page) == navigation(page(shop, web))
    assert '29,70 €' in order_page
    detail = orders + '/' + order_id
    page(orders, status=401)
    page(detail, status=401)
    page(detail, https=False, status=403)
    assert req(detail, mobile, 'POST', {}, 405)[1].getheader('Allow') == 'GET'
    assert req(orders, mobile, 'DELETE', status=405)[1].getheader('Allow') == 'GET, POST'
    own = page(orders + '?customerId=2', mobile)
    assert own[0]['id'] == saved['id'] and own[0]['statusLabel'] == 'Oddano'
    assert page(orders, web) == own
    line = page(detail, mobile)
    item = line['items'][0]
    assert line['delivery']['name'] == 'Živa Novak' and item['name'] == 'illy Classico Espresso'
    assert item['priceEur'] == '9.90' and item['quantity'] == 3
    assert item['subtotalEur'] == line['totalEur'] == '29.70'
    assert all(own[0][key] == line[key] for key in own[0])
    second = cookie(req(api + 'login', None, 'POST', other)[1])
    assert page(orders + '?customerId=1', second) == []
    page(shop + 'orders?id=' + order_id, second, status=404)
    err = page(detail, second, status=404)
    assert page(orders + '/999999', second, status=404) == err and err['code'] == 'order_not_found'
    for invalid in ('0', 'abc', '123/4', '-1', '900000000000000000000000'):
        assert page(orders + '/' + invalid, mobile, status=404) == err
    assert 'Košarica je prazna' in page(shop + 'cart', web)
    page(orders, mobile, 'POST', confirm, 403)
    page(coffee, mobile, 'PUT', put)
    assert page(cart, mobile, 'DELETE', extra={'X-Cart-Token': key})['items'] == []
    print('Skupna košarica, nakup, zgodovina in ločitev strank so v redu za', api)
    return mobile, web


def two_tabs(mobile, web):
    cart = '/index.php/cart'
    checkout = '/index.php/checkout'
    key = token(page('/', web), cart)
    add = dict(id=1, do='add_into_cart', csrf_token=key)
    page(cart, web, 'POST', dict(add, csrf_token=''), 403)
    page(cart, web, 'POST', dict(add, id=0), 422)
    page(cart, web, 'POST', dict(add, id=9999), 422)
    page(cart, web, 'POST', add, 303)
    page(cart, web, 'POST', dict(add, id=2), 303)
    assert '39,80 €' in page(cart, web)
    remove = dict(add, do='remove_from_cart')
    page(cart, web, 'POST', remove, 303)
    assert 'Kava je odstranjena' in page(cart, web)
    page(cart, web, 'POST', remove, 303)
    result = page(cart, web)
    assert 'Kave ni več v košarici' in result and '29,90 €' in result
    page(cart, web, 'POST', dict(add, do='purge_cart'), 303)
    assert page('/api/cart', mobile)['items'] == []

    # Ob potrditvi starega obrazca mora novejši ostati veljaven.
    page(cart, web, 'POST', add, 303)
    stale = dict(csrf_token=token(page(checkout, web), checkout))
    update = dict(add, quantity=3, do='update_cart')
    page(cart, web, 'POST', dict(update, quantity=0), 422)
    page(cart, web, 'POST', update, 303)
    current = dict(csrf_token=token(page(checkout, web), checkout))
    before = len(page('/api/orders', mobile))
    expired = page(checkout, web, 'POST', stale, 403)
    assert 'href="/index.php/cart">Nazaj v košarico' in expired
    assert '29,70 €' in page(cart, web)
    assert len(page('/api/orders', mobile)) == before
    page(checkout, web, 'POST', current, 303)
    assert 'čaka na obdelavo' in page(cart, web)
    page(checkout, web, 'POST', current, 403)
    orders = page('/api/orders', mobile)
    assert len(orders) == before + 1 and orders[0]['totalEur'] == '29.70'
    assert page('/index.php/orders', web).count('class="order-row"') == len(orders)
    print('Dva zavihka, ponovni izbris, stari predračun in spletna oddaja so v redu.')


def simultaneous(mobile, web):
    # Samostojni seji iste stranke hkrati potrdita isti nakup.
    cart = page('/api/cart', mobile)
    page('/api/cart/items/1', mobile, 'PUT', dict(quantity=2, cartToken=cart['cartToken']))
    api_data = dict(checkoutToken=page('/api/checkout', mobile)['checkoutToken'])
    path = '/index.php/checkout'
    web_data = dict(csrf_token=token(page(path, web), path))
    orders = '/api/orders'
    before = len(page(orders, mobile))
    with concurrent.futures.ThreadPoolExecutor(2) as pool:
        first = pool.submit(req, orders, mobile, 'POST', api_data, None)
        second = pool.submit(req, path, web, 'POST', web_data, None)
        statuses = (first.result()[1].status, second.result()[1].status)
        assert statuses in ((201, 303), (409, 303)), statuses
    after = page(orders, mobile)
    assert len(after) == before + 1 and after[0]['totalEur'] == '19.80'
    assert page('/api/cart', mobile)['items'] == []
    print('Sočasna potrditev v dveh sejah je ustvarila eno naročilo.')


def navigation(content):
    return content.split('<header>')[1].split('</header>')[0]


staff_passwords = {'prodajalec@example.test': 'Prodaja-2027'}


def start_staff(email, session=None, password=None, status=200):
    path = '/index.php/login'
    form, response = req(path, session)
    session = session or cookie(response)
    password = password or staff_passwords[email]
    body = dict(email=email, password=password, csrf_token=token(form, path))
    confirmation, response = req(path, session, 'POST', body, status)
    assert password not in confirmation
    if status != 200:
        assert 'confirm-staff' not in confirmation
        return
    action = f'https://localhost:{sys.argv[4]}/index.php/staff'
    assert 'name="password"' not in confirmation and 'requestSubmit()' in confirmation
    assert cookie(response) != session
    return cookie(response), dict(csrf_token=token(confirmation, action))


def finish_staff(client, session, body):
    return req('/index.php/staff', session, 'POST', body, 303, context=client, certificate=True)[1]


def staff_login(client, session=None):
    session, body = start_staff(getattr(client, 'email', 'admin@example.test'), session)
    return finish_staff(client, session, body), session


def staff_password(client, role):
    email = client.email
    old = staff_passwords[email]
    path = '/index.php/' + role
    url = path + '/profile/password'
    session = staff_session(client)
    other = staff_session(client)
    pending = start_staff(email)
    assert url in page(path + '/profile', session)
    form = page(url, session)
    new = 'Nova-kava-2027'
    fields = dict(current_password=old, password=new, password_confirmation=new,
                  csrf_token=token(form, url), id=9999)
    page(url, session, 'POST', dict(fields, csrf_token=''), 403)
    for invalid in [dict(current_password='napačno'), dict(password_confirmation='različno'),
                    dict(password=old, password_confirmation=old), dict(password='a', password_confirmation='a')]:
        result = page(url, session, 'POST', dict(fields, **invalid), 422)
        assert old not in result and new not in result
    _, response = req(url, session, 'POST', fields, 303)
    assert response.getheader('Location') == path and session != cookie(response)
    assert 'Geslo je spremenjeno' in page(path, cookie(response))
    page(path, session, status=403)
    page(path, other, status=303)
    assert finish_staff(client, *pending).getheader('Location').endswith('/login')
    start_staff(email, password=old, status=422)
    staff_passwords[email] = new
    page(path, staff_session(client))


def staff_session(client):
    return cookie(staff_login(client)[0])


def staff_navigation(client, role):
    path = '/index.php/' + role
    session = staff_session(client)
    home = page('/', session, context=client)
    product = '/?coffee=illy-classico-espresso-250'
    assert 'name="score"' not in page(product, session, context=client)
    page(product, session, 'POST', dict(score=5), 403, context=client)
    assert f'href="{path}/profile">Profil</a>' in home
    assert '>Odjava</button>' in home and '>Prijava</a>' not in home and '>Registracija</a>' not in home
    assert navigation(page('/', session)) == navigation(home)
    paths = ['', '/profile', '/sellers/add'] if role == 'admin' else [
        '', '/profile', '/coffees', '/coffees/add', '/coffees/edit?id=1', '/customers',
        '/customers/add', '/orders', '/orders?status=pending']
    for url in [path + part for part in paths] + ['/?coffee=illy-classico-espresso-250', '/?q=kava']:
        assert navigation(page(url, session, context=client)) == navigation(home), url
    assert navigation(page('/index.php/missing', session, context=client, status=404)) == navigation(home)
    logout = '/index.php/logout'
    assert navigation(page(logout, session, 'POST', {}, 403, context=client)) == navigation(home)
    assert navigation(page('/?roast=bad', session, status=400, context=client)) == navigation(home)
    profile = page(path + '/profile', session, context=client)
    _, response = req(logout, session, 'POST', dict(csrf_token=token(profile, logout)), 303, context=client)
    assert response.getheader('Location') == '/'
    signed_out = cookie(response)
    assert signed_out != session
    home = page('/', signed_out, context=client)
    assert '>Prijava</a>' in home and '>Registracija</a>' in home and '>Odjava</button>' not in home
    for url in [path, path + '/profile', '/index.php/staff']:
        assert req(url, signed_out, status=303, context=client)[1].getheader('Location') == '/index.php/login'
    req(path, session, status=403, context=client)
    req(path + '/profile', signed_out, 'POST', {}, 403, context=client)
    login = page('/index.php/login', signed_out, context=client)
    assert navigation(home) == navigation(login)
    response, _ = staff_login(client, signed_out)
    assert response.getheader('Location') == f'https://localhost:{sys.argv[2]}{path}'
    assert 'Moj profil' in page(path + '/profile', cookie(response), context=client)


def coffee_images(session, coffee):
    base = '/index.php/seller/coffees'
    add = base + '/add'
    form = page(add, session)
    assert 'enctype="multipart/form-data"' in form and 'name="images[]" multiple' in form
    data = dict(coffee, name='Foto espresso', csrf_token=token(form, add))
    assets = tmp / 'web/public/assets/images'
    jpg = (assets / 'coffees/illy-classico-espresso-250.jpg').read_bytes()
    webp = (assets / 'espresso.webp').read_bytes()
    uploads = tmp / 'web/public/uploads'

    def send(url, values, files, status=303):
        boundary = 'ZrnoSlike'
        body = bytearray()
        for key, value in values.items():
            body.extend(f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode())
        for key, content in files:
            # Vse datoteke imajo isto ime in deklarirani tip, odloča dejanska vsebina.
            body.extend(f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"; '
                        'filename="slika.jpg"\r\nContent-Type: image/jpeg\r\n\r\n'.encode())
            body.extend(content + b'\r\n')
        body.extend(f'--{boundary}--\r\n'.encode())
        headers = {'Content-Type': 'multipart/form-data; boundary=' + boundary}
        content, response = req(url, session, 'POST', bytes(body), status, extra=headers)
        if status == 303:
            assert response.getheader('Location') == base
        return content

    files = [('images[]', jpg), ('images[]', webp)]
    send(add, dict(data, csrf_token=''), files, 403)
    send(add, data, [files[0], ('images[]', b'ni slika')], 422)
    send(add, data, [('images[]', jpg.ljust(2 * 1024 * 1024 + 1, b' '))], 422)
    assert all(c['name'] != data['name'] for c in page('/api/coffees'))
    send(add, data, files)
    cid = str(next(c['id'] for c in page('/api/coffees') if c['name'] == data['name']))
    api = '/api/coffees/' + cid
    edit = base + '/edit?id=' + cid
    first, second = [image['path'] for image in page(api)['images']]
    assert first.endswith('.jpg') and second.endswith('.webp')
    assert page('/' + first) == jpg and page('/' + second) == webp
    assert first in page('/?q=foto') and second not in page('/?q=foto')
    form = page(edit, session)
    assert first in form and second in form
    replace, other = re.findall(r'name="(replace\[\d+\])"', form)
    before = set(uploads.iterdir())
    send(add, data, files, 422)
    changed = dict(data, price_eur='15.70')
    send(edit, changed, [(replace, webp), (other, b'napaka')], 422)
    foreign = re.search(r'name="(replace\[\d+\])"', page(base + '/edit?id=1', session)).group(1)
    send(edit, changed, [(replace, webp), (foreign, jpg)], 422)
    assert set(uploads.iterdir()) == before and page(api)['priceEur'] == '12.50'
    assert [i['path'] for i in page(api)['images']] == [first, second]
    send(edit, changed, [(replace, webp), ('images[]', jpg)])
    result = page(api)
    new, kept, last = [image['path'] for image in result['images']]
    assert result['priceEur'] == '15.70' and kept == second and new != kept
    assert page('/' + new) == webp and page('/' + last) == jpg
    assert not (tmp / 'web/public' / first).exists()
    detail = page('/?coffee=foto-espresso-300')
    assert detail.index(new) < detail.index(kept) < detail.index(last)
    assert new in page('/?q=foto')
    send(edit, data, [])
    assert page(api)['images'] == result['images']
    first_id = re.search(r'name="remove_images\[\]" value="(\d+)"', page(edit, session)).group(1)
    foreign_id = re.search(r'\d+', foreign).group()
    send(edit, dict(data, **{'remove_images[]': foreign_id}), [], 422)
    send(edit, dict(data, **{'remove_images[]': first_id}), [(replace, jpg)], 422)
    assert page(api)['images'] == result['images'] and page('/' + new) == webp
    send(edit, dict(data, **{'remove_images[]': first_id}), [])
    assert [image['path'] for image in page(api)['images']] == [kept, last]
    assert kept in page('/?q=foto') and not (tmp / 'web/public' / new).exists()

    # Zamenjava vzorčne slike spremeni pot v bazi, izvorna datoteka ostane v projektu.
    seeded = page('/api/coffees/2')
    original = seeded['images'][0]['path']
    edit_seed = base + '/edit?id=2'
    slot = re.search(r'name="(replace\[\d+\])"', page(edit_seed, session)).group(1)
    png = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
    values = {k: seeded[k] for k in ('name', 'origin', 'description', 'roast')}
    values.update(price_eur=seeded['priceEur'], weight_grams=seeded['weightGrams'], csrf_token=data['csrf_token'])
    send(edit_seed, values, [(slot, png)])
    uploaded = page('/api/coffees/2')['images'][0]['path']
    assert uploaded.endswith('.png') and page('/' + uploaded) == png
    assert (tmp / 'web/public' / original).is_file()
    print('Prodajalec lahko doda več slik in zamenja izbrano sliko. Katalog in API sta usklajena.')


def sales(client, admin):
    base = '/index.php/seller'
    session = staff_session(client)
    form = page(base + '/profile', session, context=client)
    csrf = token(form, base + '/profile')

    def visit(path, status=200):
        return page(base + path, session, context=client, status=status)

    def send(path, data, status=303):
        return req(base + path, session, 'POST', dict(csrf_token=csrf, **data), status, context=client)[1]

    req(base + '/customers', staff_session(admin), status=403, context=admin)
    req(base + '/coffees', status=403)
    req(base + '/coffees/add', session, 'POST', {}, 403, https=False)
    req(base + '/profile', session, 'POST', {}, 403, context=client)
    send('/profile', dict(first_name='Črt', last_name='Kovač', email='admin@example.test'), 422)
    send('/profile', dict(first_name='Žan', last_name='Kovač', email='prodajalec@example.test'))
    assert 'Žan Kovač' in visit('')

    customer = dict(personal, email='nova@example.test', password='Kava-2026',
                    password_confirmation='Kava-2026')
    assert 'password_confirmation' in visit('/customers/add')
    send('/customers/add', dict(customer, postal_code='0000'), 422)
    send('/customers/add', dict(customer, role='admin'))
    send('/customers/add', customer, 422)
    customers = visit('/customers')
    row = next(row for row in customers.split('</article>') if customer['email'] in row)
    uid = re.search(r'/customers/edit\?id=(\d+)', row).group(1)
    edit = '/customers/edit?id=' + uid
    active = '/customers/status?id=' + uid
    assert 'nova@example.test' in visit(edit)
    login = dict(email=customer['email'], password=customer['password'])
    buyer = cookie(req('/api/login', None, 'POST', login)[1])
    visit(active, 405)
    send(active, dict(active=0))
    page('/api/profile', buyer, status=401)
    send(edit, dict(customer, first_name='Tina', password='ignored'))
    send(active, dict(active=1))
    assert 'Tina Novak' in visit('/customers')
    req('/api/login', None, 'POST', login)
    ids = subprocess.check_output(['mysql', '--no-defaults', f'--socket={tmp / "mysql.sock"}',
                                   '-uroot', 'zrno_http_test', '-Nse',
                                   "SELECT id FROM users WHERE role IN ('seller', 'admin')"]).split()
    for staff_id in ids:
        send('/customers/status?id=' + staff_id.decode(), dict(active=0), 404)
        send('/customers/edit?id=' + staff_id.decode(), customer, 404)

    coffee = dict(name='Test espresso', origin='Peru', description='Sadna kava',
                  roast='srednje', weight_grams=300, price_eur='12,50')
    coffee_images(session, coffee)
    assert 'weight_grams' in visit('/coffees/add')
    for error in [dict(price_eur='-1'), dict(price_eur='2.345'), dict(weight_grams=0),
                  dict(roast='abc'), dict(name='<b>')]:
        send('/coffees/add', dict(coffee, **error), 422)
    send('/coffees/add', coffee)
    send('/coffees/add', coffee, 422)
    cid = str(next(c['id'] for c in page('/api/coffees') if c['name'] == coffee['name']))
    detail = '/api/coffees/' + cid
    assert page(detail)['priceEur'] == '12.50'
    assert coffee['name'] in visit('/coffees')
    assert coffee['name'] in visit('/coffees/edit?id=' + cid)
    send('/coffees/status?id=' + cid, dict(active='2'), 400)
    send('/coffees/status?id=' + cid, dict(active=0))
    page(detail, status=404)
    assert coffee['name'] not in page('/')
    send('/coffees/edit?id=' + cid, dict(coffee, name='Novo ime', price_eur='13.00'))
    send('/coffees/status?id=' + cid, dict(active=1))
    assert page(detail)['priceEur'] == '13.00'
    assert 'Novo ime' in page('/?coffee=test-espresso-300')

    orders = page('/api/orders', mobile)
    first, second = [str(o['id']) for o in orders if o['status'] == 'pending'][:2]
    url = '/orders/status?id=' + first
    assert 'Živa Novak' in visit('/orders?status=pending')
    assert 'illy Classico Espresso' in visit('/orders?id=' + first)
    visit('/orders?status=wrong', 400)
    visit('/orders?id=0', 404)
    visit(url, 405)
    send(url, dict(status='pending'), 400)
    send(url, dict(status='reversed'), 409)
    send(url, dict(status='confirmed'))
    send(url, dict(status='cancelled'), 409)
    assert page('/api/orders/' + first, mobile)['status'] == 'confirmed'
    send(url, dict(status='reversed'))
    send(url, dict(status='reversed'), 409)
    assert 'Stornirano' in page('/index.php/orders?id=' + first, web)
    send('/orders/status?id=' + second, dict(status='cancelled'))
    send('/orders/status?id=' + second, dict(status='confirmed'), 409)
    assert page('/api/orders/' + second, mobile)['status'] == 'cancelled'
    print('Prodajalec je uspešno uredil profil, stranke, kave in stanja naročil.')


def administration(client, response):
    base = '/index.php/admin'
    add = base + '/sellers/add'
    profile = base + '/profile'
    seller = '/index.php/seller'
    session = cookie(response)
    form = page(add, session, context=client)
    csrf = token(form, add)
    data = dict(first_name='Črt', last_name='Kovač', email='prodajalec@example.test', csrf_token=csrf)

    def send(url, values, status=303, cert=None):
        headers = {}
        body = values
        if cert:
            boundary = 'ZrnoTest'
            parts = [f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'
                     for k, v in values.items()]
            parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="certificate"; '
                         f'filename="seller.crt"\r\nContent-Type: application/x-x509-ca-cert\r\n\r\n'
                         f'{cert}\r\n--{boundary}--\r\n')
            body = ''.join(parts).encode()
            headers['Content-Type'] = f'multipart/form-data; boundary={boundary}'
        content, result = req(url, session, 'POST', body, status, extra=headers, context=client)
        if status == 303:
            assert result.getheader('Location') == base
        return content

    def identity(name):
        context = ssl.create_default_context(cafile=str(tmp / 'test.crt'))
        context.load_cert_chain(tmp / (name + '.crt'), tmp / (name + '.key'))
        context.email = 'prodajalec@example.test'
        return context

    first = identity('seller')
    second = identity('replacement')
    crt = (tmp / 'seller.crt').read_text()
    replacement = (tmp / 'replacement.crt').read_text()
    req(add, status=403)
    req(profile, session, 'POST', data, 403, https=False)
    req(profile, 'ZRNOSESSID=invalid', 'POST', data, 403, context=first)
    send(profile, dict(data, csrf_token=''), 403)
    send(add, data, 422, crt)
    data.update(password=staff_passwords[first.email], password_confirmation=staff_passwords[first.email])
    send(add, dict(data, password_confirmation='drugo'), 422, crt)
    send(add, data, 422)
    send(add, data, 422, 'invalid')
    send(add, data, 422, crt + crt)
    send(add, data, 422, '-----BEGIN CERTIFICATE-----\nAA==\n-----END CERTIFICATE-----')
    send(add, dict(data, csrf_token='invalid'), 403, crt)
    send(add, data, 422, (tmp / 'test.crt').read_text())
    send(add, dict(data, email='admin@example.test'), 422, crt)
    send(add, dict(data, first_name='<b>'), 422, crt)
    send(add, dict(data, role='admin'), cert=crt)
    # Veljavnega tujega potrdila ne smemo zamenjati za drugi faktor.
    for account, wrong in [(client, first), (first, client)]:
        partial, proof = start_staff(account.email)
        assert finish_staff(wrong, partial, proof).getheader('Location').endswith('/login')
        assert finish_staff(account, partial, proof).getheader('Location').endswith('/login')
        page(seller, partial, status=403)
        page(base, partial, status=403)
    redirect, _ = staff_login(first)
    assert redirect.getheader('Location') == f'https://localhost:{sys.argv[2]}{seller}'
    assert 'name="password"' in page('/index.php/login', context=first)
    assert 'Črt Kovač' in page(seller, staff_session(first), context=first)
    req(base, staff_session(first), status=403, context=first)
    send(add, dict(data, email='duplicate@example.test'), 422, crt)
    listing = page(base, session, context=client)
    assert 'duplicate@example.test' not in listing and 'prodajalec@example.test' in listing
    edit = re.search(r'href="([^"]+/sellers/edit\?id=\d+)"', listing).group(1)
    status = edit.replace('/edit?', '/status?')
    assert 'prodajalec@example.test' in page(edit, session, context=client)
    req(status, session, context=client, status=405)
    send(status, dict(active='0'), 403)
    send(status, dict(active='2', csrf_token=csrf), 400)
    seller_cookie = staff_session(first)
    send(status, dict(active='0', csrf_token=csrf))
    assert '>Prijava</a>' in page('/', seller_cookie)
    req(seller, status=403, context=first)
    start_staff(first.email, status=422)
    send(status, dict(active='1', csrf_token=csrf))
    send(edit, dict(data, first_name='Maja'))
    assert 'Maja Kovač' in page(seller, staff_session(first), context=first)
    send(edit, data, 422, (tmp / 'client.crt').read_text())
    assert 'Maja Kovač' in page(seller, staff_session(first), context=first)
    seller_cookie = staff_session(first)
    send(edit, data, cert=replacement)
    assert '>Prijava</a>' in page('/', seller_cookie)
    req(seller, status=403, context=first)
    assert 'Črt Kovač' in page(seller, staff_session(second), context=second)
    send(edit, data, 422, crt)
    assert 'Črt Kovač' in page(seller, staff_session(second), context=second)
    send(profile, data, 422)
    send(profile, dict(data, email='bad'), 422)
    send(profile, dict(data, email='novo@example.test', id=edit.split('=')[1]))
    assert 'novo@example.test' in page(profile, session, context=client)
    assert 'prodajalec@example.test' in page(seller, staff_session(second), context=second)
    send(profile, dict(data, email='admin@example.test'))
    ids = subprocess.check_output(['mysql', '--no-defaults', f'--socket={tmp / "mysql.sock"}',
                                   '-uroot', 'zrno_http_test', '-Nse',
                                   "SELECT id FROM users WHERE role IN ('customer', 'admin')"]).split()
    assert len(ids) >= 2
    for other in ids:
        send(base + '/sellers/status?id=' + other.decode(), dict(active='0', csrf_token=csrf), 404)
        send(base + '/sellers/edit?id=' + other.decode(), data, 404)
    staff_password(second, 'seller')
    staff_navigation(second, 'seller')
    sales(second, client)
    print('Profil, urejanje, menjava potrdila, deaktivacija in ločitev vlog so preverjeni.')


def certificates():
    for port, expected in ((sys.argv[2], False), (sys.argv[4], True)):
        result = subprocess.run(['openssl', 's_client', '-connect', '127.0.0.1:' + port,
                                 '-servername', 'localhost', '-tls1_3', '-msg'],
                                input=b'', stdout=subprocess.PIPE, stderr=subprocess.STDOUT, timeout=10)
        assert (b'CertificateRequest' in result.stdout) == expected
    path = '/index.php/admin'
    _, redirect = req(path, https=False, status=302)
    assert redirect.getheader('Location') == f'https://localhost:{sys.argv[2]}{path}'
    req(path, method='POST', status=405)
    req(path, status=403, extra={'SSL-Client-Verify': 'SUCCESS', 'SSL-Client-Cert': 'fake'})
    client = ssl.create_default_context(cafile=str(tmp / 'test.crt'))
    client.load_cert_chain(tmp / 'client.crt', tmp / 'client.key')
    req(path, context=client, status=403)  # Veljavno, a še nepovezano potrdilo.
    socket = tmp / 'mysql.sock'
    client.email = 'admin@example.test'
    php = ['php', '-d', f'pdo_mysql.default_socket={socket}']
    created = subprocess.check_output(php + ['database/create-admin.php', tmp / 'client.crt'], text=True)
    staff_passwords[client.email] = created.split()[-1]
    page(path, staff_session(client))
    updated = subprocess.check_output(php + ['database/set-staff-password.php', tmp / 'client.crt'], text=True)
    start_staff(client.email, status=422)
    staff_passwords[client.email] = updated.split()[-1]
    start_staff(client.email, password='Napačno-geslo', status=422)
    page('/api/login', None, 'POST', dict(email=client.email, password=staff_passwords[client.email]), 401)
    assert finish_staff(client, None, {}).getheader('Location').endswith('/login')
    partial, proof = start_staff(client.email)
    page(path, partial, status=403)
    page('/index.php/admin/profile/password', partial, status=403)
    assert finish_staff(client, partial, dict(csrf_token='wrong')).getheader('Location').endswith('/login')
    # Čas poteka izziva spremenimo samo v začasni testni seji.
    session_file = tmp / 'sessions' / ('sess_' + partial.split('=')[1])
    raw = session_file.read_bytes()
    expired = re.sub(rb'"expires";i:[0-9]+;', b'"expires";i:1;', raw)
    assert expired != raw
    session_file.write_bytes(expired)
    assert finish_staff(client, partial, proof).getheader('Location').endswith('/login')
    staff_password(client, 'admin')
    # Tudi odjemalec z naloženim potrdilom na običajnih vratih ostane anonimen.
    assert '>Prijava</a>' in page('/', context=client)
    assert 'name="password"' in page('/index.php/login', context=client)
    req('/index.php/staff', status=303)
    req('/index.php/staff', method='POST', status=403)
    denied, session = staff_login(tls)
    assert denied.getheader('Location').endswith('/index.php/login')
    assert 'veljavno osebno potrdilo' in page('/index.php/login', session)
    response, _ = staff_login(client)
    assert response.getheader('Location') == f'https://localhost:{sys.argv[2]}{path}'
    data = page(path, cookie(response))
    assert 'admin@example.test' in data and '>Odjava</button>' in data
    staff_navigation(client, 'admin')
    administration(client, response)
    req('/index.php/seller', context=client, status=403)
    req('/index.php/seller', status=403)
    req(path, session=web, status=403)

    def change_account(sql):
        subprocess.run(['mysql', '--no-defaults', f'--socket={socket}', '-uroot',
                        'zrno_http_test', '-e', sql], check=True)

    active_session = staff_session(client)
    change_account("UPDATE users SET active=0 WHERE role='admin'")
    assert '>Prijava</a>' in page('/', active_session)
    assert 'name="password"' in page('/index.php/login', context=client)
    req(path, context=client, status=403)
    change_account("UPDATE users SET active=1, role='seller' WHERE role='admin'")
    req(path, context=client, status=403)
    assert 'admin@example.test' in page('/index.php/seller', staff_session(client), context=client)
    active_session = staff_session(client)
    change_account("UPDATE users SET role='admin' WHERE email='admin@example.test'; "
                   "UPDATE certificates SET revoked_at=NOW()")
    assert '>Prijava</a>' in page('/', active_session)
    req(path, context=client, status=403)
    print('Preverjeni so prijava administratorja, vloga, aktivnost in preklic potrdila.')


catalog()
registration()
accounts()
ratings()
for base in ('', '/index.php', '/trgovina/index.php'):
    mobile, web = purchases(base)
two_tabs(mobile, web)
simultaneous(mobile, web)
certificates()
print(f'Preverjenih zahtev {len(requests)} (HTTPS {sum(requests)}, HTTP {requests.count(False)}).')
