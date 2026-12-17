<?php

if (PHP_SAPI !== 'cli' || getenv('ZRNO_DB_NAME') !== 'zrno_test') {
    exit(1);
}
require_once __DIR__ . '/../web/model/CustomerDB.php';
require_once __DIR__ . '/../web/model/CoffeeDB.php';

function verifyOrderApi($ok, $message) {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "OK  $message\n";
}

function orderRequest($path, $method = 'GET', $https = true) {
    http_response_code(200);
    ob_start();
    CartApiController::handle($method, $path, $https, '');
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
    'first_name' => 'Neža', 'last_name' => 'Kos', 'street' => 'Stara ulica',
    'house_number' => '7b', 'postal_code' => '1000', 'password' => 'Zgodovina API 42'
];
$id = CustomerDB::insert($profile + ['email' => 'api-zgodovina@example.test']);
$other = CustomerDB::insert($profile + ['email' => 'druga-api-zgodovina@example.test']);
$coffee = CoffeeDB::get('lavazza-qualita-oro-1000');
$second = CoffeeDB::get('bazzara-dolcevivace-1000');

ob_start();
$_SERVER['SCRIPT_NAME'] = '/trgovina/index.php';
$_SERVER['PATH_INFO'] = '/api/orders';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTPS'] = 'on';
$_GET['customerId'] = $other;
ob_start();
require __DIR__ . '/../web/public/index.php';
$result = json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
session_write_close();
verifyOrderApi(http_response_code() === 401 && $result['code'] === 'not_logged_in'
    && orderRequest('api/orders/1')['code'] === 'not_logged_in', 'Zgodovina in podrobnosti zahtevajo prijavo.');
verifyOrderApi(orderRequest('api/orders', 'GET', false)['code'] === 'https_required'
    && orderRequest('api/orders/1', 'GET', false)['code'] === 'https_required',
    'Obe poti za zgodovino zahtevata HTTPS.');
verifyOrderApi(orderRequest('api/orders', 'DELETE')['code'] === 'method_not_allowed'
    && orderRequest('api/orders/1', 'POST')['code'] === 'method_not_allowed',
    'Stranka ne more izbrisati zgodovine ali oddati naročila na poti za podrobnosti.');

CustomerController::startSession();
$_SESSION['customer_id'] = $id;
session_write_close();
CartDB::add($other, $coffee['id']);
$foreignId = OrderDB::insert($other, OrderDB::getPreview($other));
verifyOrderApi(orderRequest('api/orders') === [] && http_response_code() === 200,
    'Nov račun ima prazen seznam, čeprav je druga stranka že naročila.');
$missing = orderRequest('api/orders/999999');
verifyOrderApi(http_response_code() === 404 && $missing['code'] === 'order_not_found'
    && orderRequest('api/orders/' . $foreignId) === $missing && http_response_code() === 404,
    'Tuje in neobstoječe naročilo imata enak odgovor 404.');
foreach (['0', '-1', '1.2', '1/2', 'abc', '99999999999999999999999'] as $badId) {
    verifyOrderApi(orderRequest('api/orders/' . $badId) === $missing && http_response_code() === 404,
        "Neveljavna številka naročila $badId je zavrnjena.");
}

// Pri treh naročilih je čas enak, zato mora vrstni red določiti številka naročila.
$change = $db->prepare('UPDATE orders SET status = ?, created_at = ? WHERE id = ?');
$ids = [];
foreach (['pending', 'confirmed', 'cancelled', 'reversed'] as $status) {
    CartDB::setQuantity($id, $coffee['id'], 2);
    CartDB::add($id, $second['id']);
    $orderId = OrderDB::insert($id, OrderDB::getPreview($id));
    $date = $status === 'pending' ? '2026-12-02 12:00:00' : '2026-12-01 12:00:00';
    $change->execute([$status, $date, $orderId]);
    $ids[$status] = (int) $orderId;
}
$list = orderRequest('api/orders');
verifyOrderApi(array_column($list, 'id') === [
    $ids['pending'], $ids['reversed'], $ids['cancelled'], $ids['confirmed']
], 'Na seznamu API so samo lastni nakupi, najnovejši je prvi.');
verifyOrderApi(array_column($list, 'statusLabel') === ['Oddano', 'Stornirano', 'Preklicano', 'Potrjeno']
    && $list[0]['createdAt'] === '2026-12-02 12:00:00' && $list[0]['totalEur'] === '92.30'
    && !isset($list[0]['items']) && !isset($list[0]['delivery']),
    'Seznam vsebuje čas, oznake vseh štirih stanj in znesek, naslov pa šele podrobnosti.');

$db->beginTransaction();
try {
    $db->prepare("UPDATE coffees SET name = 'Novo ime', price_eur = 50.00, active = 0 WHERE id = ?")
        ->execute([$coffee['id']]);
    $db->prepare("UPDATE customers SET street = 'Nova ulica' WHERE user_id = ?")->execute([$id]);
    $path = 'api/orders/' . $ids['pending'];
    $detail = orderRequest($path);
    verifyOrderApi(array_intersect_key($detail, $list[0]) === $list[0] && orderRequest('api/orders') === $list,
        'Znesek v podrobnostih in na seznamu ostane enak po spremembi ponudbe.');
    verifyOrderApi($detail['delivery'] === [
        'name' => 'Neža Kos', 'street' => 'Stara ulica', 'houseNumber' => '7b',
        'postalCode' => '1000', 'city' => 'Ljubljana'
    ], 'Podrobnosti vrnejo naslov ob nakupu.');
    $item = array_column($detail['items'], null, 'coffeeId')[$coffee['id']];
    verifyOrderApi(count($detail['items']) === 2 && $item['name'] === $coffee['name']
        && $item['quantity'] === 2 && $item['priceEur'] === '29.90' && $item['subtotalEur'] === '59.80',
        'Umaknjena kava ohrani prvotno ime, ceno, količino in znesek postavke.');
    $db->prepare("UPDATE orders SET status = 'confirmed' WHERE id = ?")->execute([$ids['pending']]);
    verifyOrderApi(orderRequest($path)['status'] === 'confirmed' && orderRequest('api/orders')[0]['statusLabel'] === 'Potrjeno',
        'Po prodajalčevi potrditvi je na obeh poteh vidno novo stanje.');
    $db->prepare('UPDATE users SET active = 0 WHERE id = ?')->execute([$id]);
    verifyOrderApi(orderRequest($path)['code'] === 'not_logged_in' && orderRequest('api/orders')['code'] === 'not_logged_in',
        'Deaktivirana stranka z odprto sejo izgubi dostop do zgodovine.');
} finally {
    $db->rollBack();
}
ob_end_flush();
