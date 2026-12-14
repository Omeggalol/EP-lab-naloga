<?php

if (PHP_SAPI !== 'cli' || getenv('ZRNO_DB_NAME') !== 'zrno_test') {
    exit(1);
}
require_once __DIR__ . '/../web/controller/shop/CustomerController.php';

function verifyPassword($ok, $message) {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "OK  $message\n";
}

$db = CustomerDB::getConnection();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'zrno_test') {
    throw new RuntimeException('Pričakovana je ločena testna baza.');
}

$email = 'geslo@example.test';
$old = 'Staro geslo 23';
$new = ' Novo geslo čšž ';
$profile = [
    'first_name' => 'Tina', 'last_name' => 'Kos', 'street' => 'Testna ulica',
    'house_number' => '10', 'postal_code' => '1000'
];
$id = CustomerDB::insert($profile + ['email' => $email, 'password' => $old]);
$otherId = CustomerDB::insert($profile + ['email' => 'drugo-geslo@example.test', 'password' => $old]);
$oldHash = CustomerDB::getPasswordHash($id);
$otherHash = CustomerDB::getPasswordHash($otherId);

ob_start();
session_name('ZRNOSESSID');
session_start();
$_SESSION['customer_id'] = $id;
session_write_close();
$_SERVER['SCRIPT_NAME'] = '/trgovina/index.php';
$_SERVER['PATH_INFO'] = '/profile/password';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTPS'] = 'on';
ob_start();
require __DIR__ . '/../web/public/index.php';
$html = ob_get_clean();
verifyPassword(str_contains($html, 'action="/trgovina/index.php/profile/password" method="post"')
    && substr_count($html, 'type="password"') === 3 && !str_contains($html, $oldHash)
    && !preg_match('/<input type="password"[^>]*value=/i', $html),
    'Obrazec za spremembo gesla ima tri prazna polja in uporablja POST.');
verifyPassword(!empty($_SESSION['password_token']) && $_SESSION['password_token'] !== $_SESSION['logout_token']
    && str_contains($html, 'name="csrf_token" value="' . $_SESSION['password_token'] . '"'),
    'Obrazec za geslo ima svoj žeton.');

$data = ['current_password' => $old, 'password' => $new, 'password_confirmation' => $new, 'id' => $otherId];
foreach ([
    ['napačno', $new, $new, 'current_password', 'Napačno trenutno geslo'],
    [$old, $old, $old, 'password', 'Ponovna uporaba trenutnega gesla'],
    [$old, 'kratko', 'kratko', 'password', 'Prekratko geslo'],
    [$old, str_repeat('ž', 37), str_repeat('ž', 37), 'password', 'Geslo, daljše od 72 bajtov'],
    [$old, $new, trim($new), 'password_confirmation', 'Različna vnosa novega gesla']
] as [$current, $password, $confirmation, $field, $case]) {
    $errors = CustomerController::updatePassword($id, [
        'current_password' => $current, 'password' => $password, 'password_confirmation' => $confirmation
    ]);
    verifyPassword(isset($errors[$field]) && CustomerDB::getPasswordHash($id) === $oldHash,
        "$case prepreči spremembo.");
}

verifyPassword(CustomerController::updatePassword($id, $data) === []
    && CustomerDB::getPasswordHash($id) !== $new && password_verify($new, CustomerDB::getPasswordHash($id)),
    'Shrani se zgoščena vrednost novega gesla s šumniki in presledki.');
verifyPassword(CustomerDB::getProfile($id) == $profile + ['email' => $email]
    && CustomerDB::getPasswordHash($otherId) === $otherHash,
    'Sprememba ohrani profil in geslo druge stranke.');
verifyPassword(!CustomerDB::updatePassword($id, $oldHash, 'Poznejši vnos'),
    'Sočasna zahteva s prejšnjo zgoščeno vrednostjo ne prepiše novega gesla.');
verifyPassword(CustomerController::endSession($_SESSION['logout_token']), 'Po spremembi se lahko odjavimo.');
session_start();
verifyPassword(!CustomerController::authenticate($email, $old) && CustomerController::authenticate($email, $new),
    'Po odjavi je prijava uspešna samo z novim geslom.');

$db->prepare('UPDATE users SET active = 0 WHERE id = :id')->execute(['id' => $otherId]);
verifyPassword(CustomerDB::getPasswordHash($otherId) === null
    && !CustomerDB::updatePassword($otherId, $otherHash, $new),
    'Deaktivirani stranki ni mogoče spremeniti gesla.');
session_destroy();
ob_end_flush();
