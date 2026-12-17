<?php

if (PHP_SAPI !== 'cli' || getenv('ZRNO_DB_NAME') !== 'zrno_test') {
    exit(1);
}
require_once __DIR__ . '/../web/model/CustomerDB.php';

function verifyCartApi($ok, $message) {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "OK  $message\n";
}

function cartRequest($method, $path, $fields = null, $https = true) {
    http_response_code(200);
    $_SERVER['CONTENT_TYPE'] = $fields === null ? '' : 'application/json';
    ob_start();
    CartApiController::handle($method, $path, $https, $fields === null ? '' : json_encode($fields));
    $result = json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    return $result;
}

$db = CustomerDB::getConnection();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'zrno_test') {
    throw new RuntimeException('Pričakovana je ločena testna baza.');
}
$profile = [
    'first_name' => 'Živa', 'last_name' => 'Kos', 'street' => 'Testna ulica',
    'house_number' => '3a', 'postal_code' => '1000', 'password' => 'Nakup na telefonu 42'
];
$id = CustomerDB::insert($profile + ['email' => 'api-nakup@example.test']);
$other = CustomerDB::insert($profile + ['email' => 'drug-nakup@example.test']);
$db->exec("INSERT INTO coffees (slug, name, description, origin, roast, weight_grams, price_eur)
           VALUES ('api-test', 'Kava za API', 'Preizkus', 'Brazilija', 'srednje', 250, 9.90)");
$coffee = (int) $db->lastInsertId();
$db->prepare("INSERT INTO images (coffee_id, path, alt_text, position) VALUES (?, 'prva.jpg', 'Kava', 1)")
    ->execute([$coffee]);
$item = 'api/cart/items/' . $coffee;

ob_start();
$_SERVER['SCRIPT_NAME'] = '/trgovina/index.php';
$_SERVER['PATH_INFO'] = '/api/cart';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTPS'] = 'on';
$_GET['customerId'] = $other;
ob_start();
require __DIR__ . '/../web/public/index.php';
$result = json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
verifyCartApi(http_response_code() === 401 && $result['code'] === 'not_logged_in',
    'Anonimni odjemalec ne more prebrati košarice.');
$_SESSION['customer_id'] = $id;
$mobile = session_id();
session_write_close();
CartDB::add($other, $coffee);
verifyCartApi(cartRequest('GET', 'api/cart', null, false)['code'] === 'https_required'
    && cartRequest('PUT', 'api/checkout')['code'] === 'method_not_allowed',
    'API za nakup preveri HTTPS in dovoljene metode.');
$cart = cartRequest('GET', 'api/cart');
$token = ['cartToken' => $cart['cartToken']];
verifyCartApi($cart['items'] === [] && !$cart['canCheckout'] && $cart['totalEur'] === '0.00'
    && cartRequest('GET', 'api/checkout')['code'] === 'cannot_checkout',
    'Košarica druge stranke ostane skrita. Prazna košarica nima predračuna.');
verifyCartApi(cartRequest('PUT', $item, ['quantity' => 2])['code'] === 'invalid_token'
    && cartRequest('DELETE', 'api/cart', ['cartToken' => 'napaka'])['code'] === 'invalid_token',
    'Za spremembe košarice je potreben njen žeton.');
foreach ([0, -1, 65536, 1.5, '2', true, null, []] as $quantity) {
    $result = cartRequest('PUT', $item, $token + ['quantity' => $quantity]);
    if (http_response_code() !== 422 || $result['code'] !== 'invalid_quantity') {
        throw new RuntimeException('Napačna količina mora biti zavrnjena.');
    }
}
verifyCartApi(CartDB::getAll($id) === [], 'Neveljavne količine ne dodajo kave v košarico.');
verifyCartApi(cartRequest('PUT', 'api/cart/items/0', $token + ['quantity' => 1])['code'] === 'coffee_not_found'
    && cartRequest('PUT', $item . '9999', $token + ['quantity' => 1])['code'] === 'coffee_not_found',
    'Napačen ID in neobstoječa kava sta zavrnjena.');
$cart = cartRequest('PUT', $item, $token + ['quantity' => 2]);
verifyCartApi($cart['canCheckout'] && $cart['totalEur'] === '19.80' && $cart['items'][0]['priceEur'] === '9.90'
    && $cart === cartRequest('PUT', $item, $token + ['quantity' => 2]),
    'Ponovitev PUT ohrani eno vrstico in dva kosa po 9,90 €.');
$cart = cartRequest('PUT', $item, $token + ['quantity' => 65535]);
verifyCartApi($cart['items'][0]['quantity'] === 65535 && $cart['totalEur'] === '648796.50',
    'Največja dovoljena količina ima pravilen znesek.');
$_SERVER['HTTP_X_CART_TOKEN'] = $token['cartToken'];
verifyCartApi(cartRequest('DELETE', $item)['items'] === [] && cartRequest('DELETE', $item)['items'] === [],
    'DELETE z žetonom v glavi odstrani kavo in ga je mogoče ponoviti.');
unset($_SERVER['HTTP_X_CART_TOKEN']);
CartDB::add($id, $coffee);
$db->prepare('UPDATE coffees SET active = 0 WHERE id = ?')->execute([$coffee]);
$cart = cartRequest('GET', 'api/cart');
verifyCartApi(!$cart['canCheckout'] && !$cart['items'][0]['active'] && $cart['totalEur'] === '0.00'
    && cartRequest('PUT', $item, $token + ['quantity' => 2])['code'] === 'coffee_not_found'
    && cartRequest('GET', 'api/checkout')['code'] === 'cannot_checkout',
    'Umaknjena kava se ne všteje v ceno in prepreči nakup.');
verifyCartApi(cartRequest('DELETE', $item, $token)['items'] === [], 'Umaknjeno kavo je mogoče odstraniti.');
$db->prepare('UPDATE coffees SET active = 1 WHERE id = ?')->execute([$coffee]);
CartDB::add($id, $coffee);
verifyCartApi(cartRequest('DELETE', 'api/cart', $token)['items'] === [] && count(CartDB::getAll($other)) === 1,
    'Praznjenje košarice ne vpliva na drugo stranko.');

// Dve seji iste stranke uporabljata iste vrstice v cart_items.
cartRequest('PUT', $item, $token + ['quantity' => 2]);
$preview = cartRequest('GET', 'api/checkout');
verifyCartApi($preview['totalEur'] === '19.80' && $preview['delivery']['name'] === 'Živa Kos'
    && $preview['delivery']['city'] === 'Ljubljana' && OrderDB::getAll($id) === [],
    'Predračun vsebuje naslov in znesek. Naročilo še ni oddano.');
session_id('');
CustomerController::startSession();
$_SESSION['customer_id'] = $id;
$web = CustomerController::currentCustomer();
ob_start();
CartController::index($web);
$html = ob_get_clean();
verifyCartApi(session_id() !== $mobile && str_contains($html, '19,80 €') && str_contains($html, 'Kava za API'),
    'Spletni pogled v drugi seji vidi količino, ki jo je nastavil API.');
CartDB::update($id, $coffee, 3);
session_write_close();
session_id($mobile);
verifyCartApi(cartRequest('GET', 'api/cart')['items'][0]['quantity'] === 3
    && cartRequest('DELETE', $item, ['cartToken' => $web['cart_token']])['code'] === 'invalid_token',
    'Osvežitev vrne spletno spremembo. Žetona obeh sej sta ločena.');
$result = cartRequest('POST', 'api/orders', ['checkoutToken' => $preview['checkoutToken']]);
verifyCartApi(http_response_code() === 409 && $result['code'] === 'checkout_changed' && !OrderDB::getAll($id),
    'Sprememba količine na spletu prepreči potrditev starega predračuna v aplikaciji.');
$preview = cartRequest('GET', 'api/checkout');
$db->prepare('UPDATE coffees SET price_eur = 10.01 WHERE id = ?')->execute([$coffee]);
verifyCartApi(cartRequest('POST', 'api/orders', ['checkoutToken' => $preview['checkoutToken']])['code'] === 'checkout_changed',
    'Sprememba cene zahteva nov predračun.');
$preview = cartRequest('GET', 'api/checkout');
$db->prepare("UPDATE customers SET house_number = '4' WHERE user_id = ?")->execute([$id]);
verifyCartApi(cartRequest('POST', 'api/orders', ['checkoutToken' => $preview['checkoutToken']])['code'] === 'checkout_changed',
    'Sprememba naslova zahteva nov predračun.');
$preview = cartRequest('GET', 'api/checkout');
$confirm = ['checkoutToken' => $preview['checkoutToken']];
verifyCartApi(cartRequest('POST', 'api/orders', ['checkoutToken' => $token['cartToken']])['code'] === 'invalid_token'
    && OrderDB::getAll($id) === [], 'Žeton košarice ne potrdi naročila.');
$db->prepare("UPDATE images SET path = 'druga.jpg' WHERE coffee_id = ?")->execute([$coffee]);
$result = cartRequest('POST', 'api/orders', $confirm + ['customerId' => $other, 'totalEur' => '0.01']);
verifyCartApi(http_response_code() === 201 && $result['status'] === 'pending' && $result['totalEur'] === '30.03',
    'Zamenjava fotografije ne prekine nakupa. Ceno in stranko določi strežnik.');
$order = OrderDB::get($id, $result['id']);
verifyCartApi($order['delivery_house_number'] === '4' && $order['items'][0]['quantity'] === 3
    && $order['total_cents'] === 3003 && !OrderDB::getAll($other),
    'Spletna zgodovina vsebuje pravo naročilo in postavke.');
verifyCartApi(cartRequest('GET', 'api/cart')['items'] === [] && count(CartDB::getAll($other)) === 1
    && cartRequest('POST', 'api/orders', $confirm)['code'] === 'invalid_token' && count(OrderDB::getAll($id)) === 1,
    'Oddaja izprazni samo lastno košarico. Ponovna potrditev ne ustvari drugega naročila.');
$db->prepare('UPDATE users SET active = 0 WHERE id = ?')->execute([$id]);
verifyCartApi(cartRequest('PUT', $item, $token + ['quantity' => 1])['code'] === 'not_logged_in'
    && CartDB::getAll($id) === [], 'Deaktivirana stranka z odprto sejo ne more urejati košarice.');
ob_end_flush();
