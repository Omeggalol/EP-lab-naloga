<?php

if (PHP_SAPI !== 'cli' || getenv('ZRNO_DB_NAME') !== 'zrno_test') {
    exit(1);
}
require_once __DIR__ . '/../web/model/CustomerDB.php';
require_once __DIR__ . '/../web/model/CoffeeDB.php';
require_once __DIR__ . '/../web/model/CartDB.php';

function verifyCart($ok, $message) {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "OK  $message\n";
}

$db = CartDB::getConnection();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'zrno_test') {
    throw new RuntimeException('Pričakovana je ločena testna baza.');
}

$profile = [
    'first_name' => 'Tina', 'last_name' => 'Kos', 'street' => 'Testna ulica',
    'house_number' => '10', 'postal_code' => '1000', 'password' => 'Test košarice 42'
];
$id = CustomerDB::insert($profile + ['email' => 'kosarica@example.test']);
$other = CustomerDB::insert($profile + ['email' => 'druga-kosarica@example.test']);
$illy = CoffeeDB::get('illy-classico-espresso-250')['id'];
$lavazza = CoffeeDB::get('lavazza-qualita-oro-1000')['id'];

ob_start();
verifyCart(CartDB::getAll($id) === [], 'Nova stranka ima prazno košarico.');
verifyCart(CartDB::add($id, $illy) && CartDB::add($id, $illy)
    && count(CartDB::getAll($id)) === 1 && CartDB::getAll($id)[0]['quantity'] === 2,
    'Dva klika dodata dva kosa iste kave v eno vrstico.');
verifyCart(!CartDB::add($id, 999999), 'Neobstoječe kave ni mogoče dodati.');
CartDB::add($id, $lavazza);
CartDB::add($other, $illy);
verifyCart(!CartDB::update($other, $lavazza, 8) && count(CartDB::getAll($other)) === 1,
    'Sprememba količine ne ustvari manjkajoče postavke.');

// ID druge stranke v URL-ju ne sme vplivati na prikaz.
session_name('ZRNOSESSID');
session_start();
$_SESSION['customer_id'] = $id;
session_write_close();
$_SERVER['SCRIPT_NAME'] = '/trgovina/index.php';
$_SERVER['PATH_INFO'] = '/cart';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTPS'] = 'on';
$_GET['customer_id'] = $other;
ob_start();
require __DIR__ . '/../web/public/index.php';
$html = ob_get_clean();
verifyCart(str_contains($html, '19,80 €') && str_contains($html, 'Skupaj 49,70 €'),
    'Prikaz sešteje dva kosa po 9,90 € in enega po 29,90 € za prijavljeno stranko.');
verifyCart(!empty($_SESSION['cart_token']) && $_SESSION['cart_token'] !== $_SESSION['logout_token']
    && str_contains($html, 'name="csrf_token" value="' . $_SESSION['cart_token'] . '"')
    && str_contains($html, 'action="/trgovina/index.php/cart" method="post"'),
    'Obrazci košarice uporabljajo POST in svoj žeton.');

verifyCart(CartDB::update($id, $illy, 3) && CartDB::getAll($other)[0]['quantity'] === 1,
    'Sprememba količine pusti košarico druge stranke pri miru.');
CartDB::update($id, $illy, CartDB::MAX_QUANTITY);
verifyCart(!CartDB::add($id, $illy), 'Ponovni klik pri največji količini ne povzroči prekoračitve.');
CartDB::update($id, $illy, 3);

$db->beginTransaction();
try {
    $db->prepare('UPDATE coffees SET active = 0 WHERE id = ?')->execute([$illy]);
    $db->prepare('UPDATE coffees SET price_eur = 10.01 WHERE id = ?')->execute([$lavazza]);
    verifyCart(!CartDB::add($id, $illy) && !CartDB::update($id, $illy, 5),
        'Umaknjene kave ni mogoče dodati ali spreminjati njene količine.');
    $cart = CartDB::summary($id);
    verifyCart(count($cart['items']) === 2 && $cart['totalCents'] === 1001,
        'Seštevek upošteva trenutno ceno in izpusti umaknjeno kavo.');
    verifyCart(CartDB::remove($id, $illy) && array_column(CartDB::getAll($id), 'coffee_id') === [$lavazza],
        'Umaknjeno kavo je mogoče odstraniti posamezno.');
    verifyCart(!CartDB::remove($id, $illy) && CartDB::getAll($other)[0]['quantity'] === 1,
        'Druga odstranitev vrne false in ne poseže v košarico druge stranke.');
} finally {
    $db->rollBack();
}

CartDB::clear($id);
verifyCart(CartDB::getAll($id) === [] && CartDB::getAll($other)[0]['quantity'] === 1,
    'Praznjenje odstrani samo postavke trenutne stranke.');
verifyCart($db->query('SELECT COUNT(*) FROM orders')->fetchColumn() === 0,
    'Urejanje košarice ne ustvari naročila.');
session_destroy();
ob_end_flush();
