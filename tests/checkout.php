<?php

if (PHP_SAPI !== 'cli' || getenv('ZRNO_DB_NAME') !== 'zrno_test') {
    exit(1);
}
require_once __DIR__ . '/../web/model/OrderDB.php';
require_once __DIR__ . '/../web/model/CustomerDB.php';
require_once __DIR__ . '/../web/model/CoffeeDB.php';

function verifyCheckout($ok, $message) {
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
    'first_name' => 'Živa', 'last_name' => 'Kos', 'street' => 'Ulica A & B',
    'house_number' => '12a', 'postal_code' => '1000', 'password' => 'Test nakupa 42'
];
$id = CustomerDB::insert($profile + ['email' => 'nakup@example.test']);
$other = CustomerDB::insert($profile + ['email' => 'drugi-nakup@example.test']);
$illy = CoffeeDB::get('illy-classico-espresso-250')['id'];
$lavazza = CoffeeDB::get('lavazza-qualita-oro-1000')['id'];

ob_start();
verifyCheckout(OrderDB::getPreview($id) === null, 'Prazna košarica nima predračuna.');
CartDB::add($id, $illy);
CartDB::add($id, $illy);
CartDB::add($id, $lavazza);
CartDB::add($other, $illy);

session_name('ZRNOSESSID');
session_start();
$_SESSION['customer_id'] = $id;
session_write_close();
$_SERVER['SCRIPT_NAME'] = '/trgovina/index.php';
$_SERVER['PATH_INFO'] = '/checkout';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTPS'] = 'on';
$_GET['customer_id'] = $other;
ob_start();
require __DIR__ . '/../web/public/index.php';
$html = ob_get_clean();
$preview = $_SESSION['checkout']['preview'];
verifyCheckout(str_contains($html, 'Živa Kos') && str_contains($html, 'Ulica A &amp; B 12a')
    && str_contains($html, '1000 Ljubljana') && str_contains($html, '2 × 9,90 €')
    && str_contains($html, 'Skupaj 49,70 €'), 'Predračun prikaže naslov in pravilne zneske.');
verifyCheckout(str_contains($html, 'action="/trgovina/index.php/checkout"')
    && str_contains($html, 'value="' . $_SESSION['checkout']['token'] . '"')
    && $_SESSION['checkout']['token'] !== $_SESSION['cart_token'], 'Potrditev ima svoj žeton.');
verifyCheckout($db->query('SELECT COUNT(*) FROM orders')->fetchColumn() === 0,
    'Ogled predračuna še ne ustvari naročila.');
verifyCheckout(OrderDB::insert($other, $preview) === null, 'Druga stranka ne more uporabiti predračuna.');

CartDB::update($id, $illy, 3);
verifyCheckout(OrderDB::insert($id, $preview) === null, 'Spremenjena količina zahteva nov predračun.');
CartDB::update($id, $illy, 2);
$db->prepare('UPDATE coffees SET price_eur = 10.00 WHERE id = ?')->execute([$illy]);
verifyCheckout(OrderDB::insert($id, $preview) === null, 'Spremenjena cena zahteva nov predračun.');
$db->prepare('UPDATE coffees SET price_eur = 9.90, active = 0 WHERE id = ?')->execute([$illy]);
verifyCheckout(OrderDB::getPreview($id) === null && OrderDB::insert($id, $preview) === null,
    'Umaknjena kava prepreči oddajo celotnega naročila.');
$db->prepare('UPDATE coffees SET active = 1 WHERE id = ?')->execute([$illy]);
$db->prepare("UPDATE customers SET house_number = '4' WHERE user_id = ?")->execute([$id]);
verifyCheckout(OrderDB::insert($id, $preview) === null, 'Po spremembi naslova je potreben nov pregled.');
$preview = OrderDB::getPreview($id);

// V testni bazi sprožimo napako po obeh INSERT, tik pred izpraznitvijo košarice.
$db->exec("CREATE TRIGGER stop_checkout BEFORE DELETE ON cart_items
           FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Test prekinitve'");
try {
    OrderDB::insert($id, $preview);
    throw new RuntimeException('Pričakovana je napaka ob praznjenju košarice.');
} catch (PDOException $error) {
    if ($error->getCode() !== '45000') {
        throw $error;
    }
} finally {
    $db->exec('DROP TRIGGER stop_checkout');
}
verifyCheckout(!$db->inTransaction() && $db->query('SELECT COUNT(*) FROM orders')->fetchColumn() === 0
    && $db->query('SELECT COUNT(*) FROM order_items')->fetchColumn() === 0
    && OrderDB::getPreview($id) === $preview, 'Ob napaki se oba vpisa razveljavita, košarica ostane.');

$orderId = OrderDB::insert($id, $preview);
$order = $db->query('SELECT * FROM orders')->fetch();
verifyCheckout($order && $order['id'] == $orderId && $order['customer_id'] == $id
    && $order['status'] === 'pending' && $order['delivery_house_number'] === '4',
    'Potrjeno naročilo ima pravi naslov in začetno stanje pending.');
verifyCheckout(CartDB::getAll($id) === [] && count(CartDB::getAll($other)) === 1,
    'Po uspehu se izprazni samo košarica kupca.');
verifyCheckout(OrderDB::insert($id, $preview) === null
    && $db->query('SELECT COUNT(*) FROM orders')->fetchColumn() === 1,
    'Ponovitev potrditve ne ustvari drugega naročila.');

$db->prepare('UPDATE coffees SET price_eur = 15.00 WHERE id = ?')->execute([$illy]);
$lines = $db->query('SELECT COUNT(*) AS n, SUM(quantity * unit_price_eur) AS total FROM order_items')->fetch();
verifyCheckout($lines['n'] === 2 && $lines['total'] === '49.70',
    'Dve postavki ohranita ceno iz časa nakupa tudi po podražitvi.');
session_destroy();
ob_end_flush();
