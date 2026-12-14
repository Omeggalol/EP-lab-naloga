<?php

if (PHP_SAPI !== 'cli' || getenv('ZRNO_DB_NAME') !== 'zrno_test') {
    exit(1);
}
require_once __DIR__ . '/../web/model/PostalCodeDB.php';

$db = PostalCodeDB::getConnection();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'zrno_test') {
    throw new RuntimeException('Pričakovana je ločena testna baza.');
}

// Dodatna pošta preveri, da obrazec možnosti res prebere iz baze.
$db->beginTransaction();
try {
    $db->exec("INSERT INTO postal_codes (code, city) VALUES ('9999', 'Kraj & okolica')");
    $_SERVER['SCRIPT_NAME'] = '/trgovina/index.php';
    $_SERVER['PATH_INFO'] = '/register';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTPS'] = 'on';
    ob_start();
    require __DIR__ . '/../web/public/index.php';
    $html = ob_get_clean();

    if (!str_contains($html, 'action="/trgovina/index.php/register" method="post"')) {
        throw new RuntimeException('Preveri naslov in metodo registracijskega obrazca.');
    }
    echo "OK  GET /register vrne obrazec s potjo do registracije.\n";

    if (empty($_SESSION['registration_token'])
        || !str_contains($html, 'name="csrf_token" value="' . $_SESSION['registration_token'] . '"')) {
        throw new RuntimeException('Manjka žeton za oddajo obrazca.');
    }
    echo "OK  Obrazec vsebuje žeton trenutne seje.\n";

    foreach (['first_name', 'last_name', 'street', 'house_number', 'postal_code',
              'email', 'password', 'password_confirmation'] as $name) {
        if (!str_contains($html, 'name="' . $name . '"')) {
            throw new RuntimeException("Na obrazcu manjka polje $name.");
        }
    }
    echo "OK  Obrazec vsebuje vseh osem polj.\n";

    if (!str_contains($html, 'value="9999"') || !str_contains($html, 'Kraj &amp; okolica')
        || PostalCodeDB::get('1000')['city'] !== 'Ljubljana') {
        throw new RuntimeException('Preveri branje in izpis pošt.');
    }
    echo "OK  Obrazec prebere pošte iz baze in pravilno izpiše posebne znake.\n";

    $valid = [
        'first_name' => 'Živa', 'last_name' => "O'Novak",
        'street' => 'Šolska ulica', 'house_number' => '12a', 'postal_code' => '1000',
        'email' => 'ziva@example.test', 'password' => 'Test-kava-365',
        'password_confirmation' => 'Test-kava-365'
    ];
    if (CustomerController::checkValues($valid) !== []) {
        throw new RuntimeException('Veljavni podatki so bili zavrnjeni.');
    }
    echo "OK  Ime s šumnikom, apostrof v priimku in hišna številka 12a so veljavni.\n";

    $invalid = [
        'first_name' => '', 'last_name' => str_repeat('ž', 81),
        'street' => '', 'house_number' => 'hiša', 'postal_code' => '9998',
        'email' => 'brez-afne', 'password' => 'kratko', 'password_confirmation' => 'drugo'
    ];
    $errors = CustomerController::checkValues($invalid);
    if (array_diff_key($invalid, $errors)) {
        throw new RuntimeException('Za vsako neveljavno polje pričakujemo svojo napako.');
    }
    echo "OK  Vseh osem napak se prikaže hkrati.\n";

    $mismatch = $valid;
    $mismatch['password_confirmation'] .= ' ';
    if (array_keys(CustomerController::checkValues($mismatch)) !== ['password_confirmation']) {
        throw new RuntimeException('Pazi na presledke v geslu.');
    }
    echo "OK  Gesli se morata ujemati do zadnjega znaka.\n";
} finally {
    $db->rollBack();
}

// Model upravlja svojo transakcijo, zato ga preizkusimo po koncu prejšnje.
$valid['role'] = 'admin';
$id = CustomerDB::insert($valid);
$account = $db->prepare('SELECT u.first_name, u.last_name, u.email, u.role, u.active, u.password_hash,
                                c.street, c.house_number, c.postal_code
                         FROM users u JOIN customers c ON c.user_id = u.id WHERE u.id = :id');
$account->execute(['id' => $id]);
$row = $account->fetch();
if (!$row || $db->inTransaction() || $row['role'] !== 'customer' || (int) $row['active'] !== 1) {
    throw new RuntimeException('Registracija mora ustvariti aktivno stranko.');
}
echo "OK  Registracija ustvari stranko tudi pri podtaknjeni vlogi admin.\n";
foreach (['first_name', 'last_name', 'email', 'street', 'house_number', 'postal_code'] as $field) {
    if ($row[$field] !== $valid[$field]) {
        throw new RuntimeException("Napačno shranjen podatek $field.");
    }
}
echo "OK  Naslov je povezan s pravilnim računom.\n";
if ($row['password_hash'] === $valid['password']
    || !password_verify($valid['password'], $row['password_hash'])
    || password_verify('Napačno geslo', $row['password_hash'])) {
    throw new RuntimeException('Preveri zgoščevanje gesla.');
}
echo "OK  Shranjeno zgoščeno geslo ustreza samo pravilnemu vnosu.\n";

$duplicate = $valid;
$duplicate['street'] = 'Druga ulica';
if (CustomerDB::insert($duplicate) !== null || $db->inTransaction()) {
    throw new RuntimeException('Ponovna registracija z istim naslovom mora biti zavrnjena.');
}
$account->execute(['id' => $id]);
if ($account->fetch() !== $row) {
    throw new RuntimeException('Podvojena registracija je spremenila obstoječi račun.');
}
echo "OK  Podvojena e-pošta je zavrnjena in prvi račun ostane nespremenjen.\n";

// Izpustimo krmilnik in namerno sprožimo napako tujega ključa pri drugem INSERT.
$badAddress = $valid;
$badAddress['email'] = 'rollback@example.test';
$badAddress['postal_code'] = '9998';
try {
    CustomerDB::insert($badAddress);
    throw new RuntimeException('Neveljavna pošta mora povzročiti napako.');
} catch (PDOException $error) {
    if ($error->errorInfo[1] !== 1452) {
        throw $error;
    }
}
if ($db->inTransaction() || $db->query('SELECT COUNT(*) FROM users')->fetchColumn() !== 1
    || $db->query('SELECT COUNT(*) FROM customers')->fetchColumn() !== 1) {
    throw new RuntimeException('Neuspešna registracija je pustila delne podatke.');
}
echo "OK  Napaka pri vnosu naslova razveljavi tudi vnos uporabnika.\n";
