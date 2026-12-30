<?php

if (PHP_SAPI !== 'cli' || getenv('ZRNO_DB_NAME') !== 'zrno_test') {
    exit(1);
}
require_once __DIR__ . '/../web/model/OrderDB.php';
require_once __DIR__ . '/../web/model/CustomerDB.php';
require_once __DIR__ . '/../web/model/CoffeeDB.php';

function verifyOrders($ok, $message) {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "OK  $message\n";
}

$db = OrderDB::getConnection();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'zrno_test') {
    throw new RuntimeException('Pričakovana je ločena testna baza.');
}

$profile = [
    'first_name' => 'Tina', 'last_name' => 'Kos', 'street' => 'Stara ulica',
    'house_number' => '12a', 'postal_code' => '1000', 'password' => 'Test zgodovine 13'
];
$id = CustomerDB::insert($profile + ['email' => 'zgodovina@example.test']);
$other = CustomerDB::insert($profile + ['email' => 'druga-zgodovina@example.test']);
$coffee = CoffeeDB::get('lavazza-qualita-oro-1000');
$second = CoffeeDB::get('bazzara-dolcevivace-1000');

ob_start();
verifyOrders(OrderDB::getAll($id) === [], 'Nov račun ima prazen seznam naročil.');

// V ločeni bazi pripravimo štiri stanja in dva nakupa ob istem času.
$change = $db->prepare('UPDATE orders SET status = ?, created_at = ? WHERE id = ?');
$ids = [];
foreach (['pending', 'confirmed', 'cancelled', 'reversed'] as $status) {
    CartDB::add($id, $coffee['id']);
    CartDB::update($id, $coffee['id'], 2);
    CartDB::add($id, $second['id']);
    $orderId = OrderDB::insert($id, OrderDB::getPreview($id));
    $date = $status === 'pending' ? '2026-12-02 12:00:00' : '2026-12-01 12:00:00';
    $change->execute([$status, $date, $orderId]);
    $ids[$status] = (int) $orderId;
}
CartDB::add($other, $coffee['id']);
$otherOrder = OrderDB::insert($other, OrderDB::getPreview($other));

$orders = OrderDB::getAll($id);
verifyOrders(array_column($orders, 'id') === [
    $ids['pending'], $ids['reversed'], $ids['cancelled'], $ids['confirmed']
], 'Na seznamu so samo lastna naročila, najprej najnovejša, pri enakem času odloča ID.');
verifyOrders(OrderDB::get($id, $otherOrder) === null && OrderDB::get($other, $ids['pending']) === null
    && OrderDB::get($id, 999999) === null, 'Tuje in neobstoječe naročilo nimata podrobnosti.');

$db->beginTransaction();
try {
    $db->prepare("UPDATE coffees SET name = 'Novo ime', price_eur = 45.00, active = 0 WHERE id = ?")
        ->execute([$coffee['id']]);
    $db->prepare("UPDATE customers SET street = 'Nova ulica', postal_code = '2000' WHERE user_id = ?")->execute([$id]);
    $order = OrderDB::get($id, $ids['reversed']);
    verifyOrders($order['delivery_street'] === 'Stara ulica' && $order['delivery_city'] === 'Ljubljana'
        && $order['status'] === 'reversed', 'Podrobnosti ohranijo naslov ob nakupu in pokažejo trenutno stanje.');
    $db->exec("UPDATE postal_codes SET city = 'Novo ime pošte' WHERE code = '1000'");
    verifyOrders(OrderDB::get($id, $ids['reversed'])['delivery_city'] === 'Novo ime pošte',
        'Kraj sledi šifrantu za pošto naročila tudi po selitvi stranke.');
    $item = array_column($order['items'], null, 'coffee_name')[$coffee['name']];
    verifyOrders($item['quantity'] === 2 && $item['unit_price_eur'] === '29.90'
        && $item['subtotal_cents'] === 5980, 'Preimenovanje, podražitev ali umik kave ne spremenijo nakupa.');
    verifyOrders(count($order['items']) === 2 && $order['total_cents'] === 9230
        && OrderDB::getAll($id)[0]['total_eur'] === '92.30', 'Seznam in podrobnosti upoštevajo cene ob nakupu.');
} finally {
    $db->rollBack();
}

session_name('ZRNOSESSID');
session_start();
$_SESSION['customer_id'] = $id;
session_write_close();
$_SERVER['SCRIPT_NAME'] = '/trgovina/index.php';
$_SERVER['PATH_INFO'] = '/orders';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTPS'] = 'on';
ob_start();
require __DIR__ . '/../web/public/index.php';
$html = ob_get_clean();
verifyOrders(str_contains($html, 'href="/trgovina/index.php/orders"')
    && !str_contains($html, 'orders?id=' . $otherOrder . '"'), 'Navigacija vodi do lastnih naročil.');
foreach (['pending' => 'Oddano', 'confirmed' => 'Potrjeno', 'cancelled' => 'Preklicano', 'reversed' => 'Stornirano'] as $status => $label) {
    verifyOrders(str_contains($html, 'orders?id=' . $ids[$status] . '"')
        && str_contains($html, '>' . $label . '<'), "Stanje $status ima povezavo in oznako $label.");
}
session_destroy();
ob_end_flush();
