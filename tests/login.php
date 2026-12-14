<?php

if (PHP_SAPI !== 'cli' || getenv('ZRNO_DB_NAME') !== 'zrno_test') {
    exit(1);
}
require_once __DIR__ . '/../web/model/CustomerDB.php';

function verifyLogin($ok, $message) {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "OK  $message\n";
}

$db = CustomerDB::getConnection();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'zrno_test') {
    throw new RuntimeException('Pričakovana je ločena testna baza.');
}

$email = 'prijava@example.test';
$password = 'Preizkus prijave 42';
$id = CustomerDB::insert([
    'first_name' => 'Neža', 'last_name' => 'Kos', 'email' => $email, 'password' => $password,
    'street' => 'Testna ulica', 'house_number' => '1', 'postal_code' => '1000'
]);

// Izpis testov zadržimo do menjave ID-ja seje.
ob_start();
$_SERVER['SCRIPT_NAME'] = '/trgovina/index.php';
$_SERVER['PATH_INFO'] = '/login';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTPS'] = 'on';
ob_start();
require __DIR__ . '/../web/public/index.php';
$html = ob_get_clean();
$oldSession = session_id();
verifyLogin($oldSession !== '' && !empty($_SESSION['login_token'])
    && str_contains($html, 'action="/trgovina/index.php/login" method="post"')
    && str_contains($html, 'name="csrf_token" value="' . $_SESSION['login_token'] . '"'),
    'Prijavni obrazec vsebuje žeton seje in uporablja POST.');
verifyLogin(!CustomerController::authenticate($email, 'napacno-geslo')
    && !CustomerController::authenticate('neznan@example.test', $password)
    && CustomerController::currentCustomer() === null, 'Napačni podatki ne prijavijo stranke.');

$staff = $db->prepare('INSERT INTO users (first_name, last_name, email, password_hash, role)
                       VALUES ("Oseba", "Test", :email, :hash, :role)');
$hash = password_hash($password, PASSWORD_DEFAULT);
foreach (['seller', 'admin'] as $role) {
    $staffEmail = $role . '@example.test';
    $staff->execute(['email' => $staffEmail, 'hash' => $hash, 'role' => $role]);
    verifyLogin(!CustomerController::authenticate($staffEmail, $password),
        "Vloga $role ne more uporabiti prijave za stranke.");
}

verifyLogin(CustomerController::authenticate($email, $password)
    && session_id() !== $oldSession && (string) $_SESSION['customer_id'] === (string) $id,
    'Prijava zamenja ID seje in si zapomni ID stranke.');
verifyLogin(array_keys($_SESSION) === ['customer_id'], 'Seja vsebuje samo ID stranke.');
session_write_close();
session_start();
$customer = CustomerController::currentCustomer();
verifyLogin($customer['first_name'] === 'Neža' && !isset($customer['password_hash']),
    'Ponovno odprta seja vrne ime brez zgoščenega gesla.');

$token = $customer['logout_token'];
$signedInSession = session_id();
verifyLogin(!CustomerController::endSession(null) && !CustomerController::endSession('napačen')
    && CustomerController::currentCustomer()['logout_token'] === $token,
    'Brez pravilnega žetona se stranka ne odjavi.');
verifyLogin(CustomerController::endSession($token) && $_SESSION === []
    && session_status() === PHP_SESSION_NONE, 'Odjava počisti podatke in uniči sejo.');

// Ponovimo zahtevo s starim ID-jem, kot bi ga ponovno poslal brskalnik.
session_id($signedInSession);
session_start();
verifyLogin(CustomerController::currentCustomer() === null && session_id() !== $signedInSession,
    'Stari ID seje po odjavi ne obnovi prijave.');
verifyLogin(CustomerController::authenticate($email, $password),
    'Po odjavi se je mogoče znova prijaviti v isti račun.');
verifyLogin(CustomerController::currentCustomer()['logout_token'] !== $token
    && !CustomerController::endSession($token) && CustomerController::currentCustomer() !== null,
    'Žeton prejšnje seje ne odjavi nove seje.');

$db->prepare('UPDATE users SET active = 0 WHERE id = :id')->execute(['id' => $id]);
verifyLogin(CustomerController::currentCustomer() === null && !isset($_SESSION['customer_id']),
    'Deaktivacija prekine obstoječo prijavo.');
verifyLogin(!CustomerController::authenticate($email, $password),
    'Deaktivirana stranka se ne more znova prijaviti.');
session_destroy();
ob_end_flush();
