<?php

if (PHP_SAPI !== 'cli' || getenv('ZRNO_DB_NAME') !== 'zrno_test') {
    exit(1);
}
require_once __DIR__ . '/../web/controller/shop/CustomerController.php';

function verifyProfile($ok, $message) {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "OK  $message\n";
}

$db = CustomerDB::getConnection();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'zrno_test') {
    throw new RuntimeException('Pričakovana je ločena testna baza.');
}

$original = [
    'first_name' => 'Živa', 'last_name' => "O'Novak", 'email' => 'profil@example.test',
    'street' => 'Ulica A & B', 'house_number' => '12a', 'postal_code' => '1000'
];
$password = 'Test profila 42';
$id = CustomerDB::insert($original + ['password' => $password]);
$other = $original;
$other['email'] = 'drugi-profil@example.test';
$otherId = CustomerDB::insert($other + ['password' => $password]);

// Ponazorimo obisk profila z obstoječo sejo.
session_name('ZRNOSESSID');
session_start();
$_SESSION['customer_id'] = $id;
session_write_close();
$_SERVER['SCRIPT_NAME'] = '/trgovina/index.php';
$_SERVER['PATH_INFO'] = '/profile';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTPS'] = 'on';
$_GET['id'] = $otherId;
ob_start();
require __DIR__ . '/../web/public/index.php';
$html = ob_get_clean();
verifyProfile(str_contains($html, 'value="profil@example.test"')
    && !str_contains($html, $other['email']) && !str_contains($html, 'type="password"')
    && str_contains($html, 'Ulica A &amp; B') && str_contains($html, 'O&#039;Novak'),
    'Profil prikaže podatke iz seje in varno izpiše posebne znake.');
verifyProfile(str_contains($html, 'href="/trgovina/index.php/profile/password"'),
    'Profil ima povezavo do ločenega obrazca za spremembo gesla.');
verifyProfile(!empty($_SESSION['profile_token']) && $_SESSION['profile_token'] !== $_SESSION['logout_token']
    && str_contains($html, 'name="csrf_token" value="' . $_SESSION['profile_token'] . '"'),
    'Obrazec za urejanje ima svoj žeton.');

$new = [
    'first_name' => 'Ana', 'last_name' => 'Čuk', 'email' => 'nov-profil@example.test',
    'street' => 'Prešernova cesta', 'house_number' => '5', 'postal_code' => '2000'
];
verifyProfile(!CustomerController::checkProfileValues($new)
    && CustomerDB::update($id, $new + ['id' => $otherId, 'role' => 'admin', 'password' => 'sprememba'])
    && CustomerDB::getProfile($id) === $new && CustomerDB::getProfile($otherId) === $other,
    'Spremenjenih je vseh šest polj samo pri izbrani stranki.');
verifyProfile(CustomerDB::getByEmail($original['email']) === null
    && password_verify($password, CustomerDB::getByEmail($new['email'])['password_hash'])
    && CustomerController::currentCustomer()['first_name'] === 'Ana',
    'Nova e-pošta velja za prijavo, geslo ostane enako in pozdrav se osveži.');
verifyProfile(CustomerDB::update($id, $new), 'Shranjevanje lastnega e-poštnega naslova je dovoljeno.');
verifyProfile(!CustomerDB::update($id, $other) && CustomerDB::getProfile($id) === $new,
    'Zasedena e-pošta prepreči tudi spremembo naslova.');

$bad = $original;
$bad['postal_code'] = '9998';
verifyProfile(isset(CustomerController::checkProfileValues($bad)['postal_code']),
    'Krmilnik zavrne neobstoječo pošto.');
try {
    CustomerDB::update($id, $bad);
    throw new RuntimeException('Pričakovana je napaka tujega ključa.');
} catch (PDOException $error) {
    if ($error->errorInfo[1] !== 1452) {
        throw $error;
    }
}
verifyProfile(CustomerDB::getProfile($id) === $new, 'Napaka pri naslovu ne spremeni osebnih podatkov.');
session_destroy();
