<?php

if (PHP_SAPI !== 'cli' || getenv('ZRNO_DB_NAME') !== 'zrno_test') {
    exit(1);
}
require_once __DIR__ . '/../web/model/CustomerDB.php';

function verifyProfileApi($ok, $message) {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "OK  $message\n";
}

function requestApi($method, $path, $fields = [], $https = true) {
    http_response_code(200);
    $_SERVER['CONTENT_TYPE'] = $method === 'GET' ? '' : 'application/json';
    ob_start();
    CustomerApiController::handle($method, $path, $https, $method === 'GET' ? '' : json_encode($fields));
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
$original = [
    'first_name' => 'Neža', 'last_name' => 'Kos', 'email' => 'api-profil@example.test',
    'street' => 'Testna ulica', 'house_number' => '1a', 'postal_code' => '1000'
];
$old = 'Test profila 42';
$id = CustomerDB::insert($original + ['password' => $old]);
$other = $original;
$other['email'] = 'drugi-api@example.test';
$otherId = CustomerDB::insert($other + ['password' => $old]);
$otherHash = CustomerDB::getPasswordHash($otherId);

ob_start();
$_SERVER['SCRIPT_NAME'] = '/trgovina/index.php';
$_SERVER['PATH_INFO'] = '/api/profile';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTPS'] = 'on';
$_GET['id'] = $otherId;
ob_start();
require __DIR__ . '/../web/public/index.php';
$result = json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
session_write_close();
verifyProfileApi(http_response_code() === 401 && $result['code'] === 'not_logged_in',
    'GET profila brez prijave vrne napako JSON.');
verifyProfileApi(requestApi('GET', 'api/profile', [], false)['code'] === 'https_required'
    && requestApi('GET', 'api/profile/password')['code'] === 'method_not_allowed',
    'Profil zahteva HTTPS, gesla ni mogoče brati z GET.');

$login = requestApi('POST', 'api/login', ['email' => $original['email'], 'password' => $old]);
$profile = requestApi('GET', 'api/profile');
verifyProfileApi($profile['id'] === (int) $id && $profile['firstName'] === 'Neža'
    && $profile['email'] === $original['email'] && $profile['houseNumber'] === '1a'
    && $profile['city'] === 'Ljubljana' && $profile['postalCodes'] === PostalCodeDB::getAll(),
    'API uporabi ID iz seje in vrne podatke lastnega profila ter pošte.');
verifyProfileApi(!array_intersect(['password', 'password_hash', 'passwordHash'], array_keys($profile))
    && count(array_unique([$profile['profileToken'], $profile['passwordToken'], $login['logoutToken']])) === 3,
    'Geslo in njegova zgoščena vrednost ostaneta skrita. Vsako dejanje ima svoj žeton.');

$token = ['profileToken' => $profile['profileToken']];
$badToken = ['profileToken' => $login['logoutToken'], 'firstName' => 'Ana'];
verifyProfileApi(requestApi('PATCH', 'api/profile', $badToken)['code'] === 'invalid_token'
    && http_response_code() === 403, 'Žeton za odjavo ne omogoča spremembe profila.');
foreach ([[], ['id' => $otherId], ['role' => 'admin'], ['password' => 'sprememba'],
          ['email' => null], ['houseNumber' => 12], ['street' => []]] as $invalid) {
    $result = requestApi('PATCH', 'api/profile', $token + $invalid);
    if (http_response_code() !== 400 || $result['code'] !== 'invalid_fields') {
        throw new RuntimeException('Neveljavna polja morajo biti zavrnjena.');
    }
}
verifyProfileApi(CustomerDB::getProfile($id) === $original, 'Prazna, nedovoljena in napačno tipizirana polja ne spremenijo profila.');
$result = requestApi('PATCH', 'api/profile', $token + ['street' => 'Drug naslov', 'postalCode' => '9998']);
verifyProfileApi(http_response_code() === 422 && $result['code'] === 'invalid_profile'
    && CustomerDB::getProfile($id) === $original, 'Neveljavna pošta prepreči tudi spremembo ulice.');
$result = requestApi('PATCH', 'api/profile', $token + ['street' => 'Drug naslov', 'email' => $other['email']]);
verifyProfileApi(http_response_code() === 409 && $result['code'] === 'email_taken'
    && CustomerDB::getProfile($id) === $original, 'Zasedena e-pošta prepreči spremembo naslova prek API-ja.');
$result = requestApi('PATCH', 'api/profile', $token + ['houseNumber' => ' 12b ']);
$expected = $original;
$expected['house_number'] = '12b';
verifyProfileApi($result['houseNumber'] === '12b' && CustomerDB::getProfile($id) === $expected,
    'Delna sprememba ohrani vsa izpuščena polja.');
$newEmail = 'nov-api-profil@example.test';
$result = requestApi('PATCH', 'api/profile', $token + [
    'firstName' => 'Živa', 'lastName' => 'Čuk', 'email' => $newEmail, 'street' => 'Glavna ulica',
    'houseNumber' => '4', 'postalCode' => '2000'
]);
verifyProfileApi($result['city'] === 'Maribor' && $result === requestApi('GET', 'api/profile')
    && CustomerDB::getProfile($id) === [
        'first_name' => 'Živa', 'last_name' => 'Čuk', 'email' => $newEmail,
        'street' => 'Glavna ulica', 'house_number' => '4', 'postal_code' => '2000'
    ], 'PATCH vrne shranjene podatke vseh šestih polj in nov kraj.');

$new = ' Novo geslo čšž ';
$password = ['passwordToken' => $profile['passwordToken'], 'currentPassword' => $old,
    'newPassword' => $new, 'passwordConfirmation' => $new];
$path = 'api/profile/password';
verifyProfileApi(requestApi('POST', $path, ['passwordToken' => $profile['profileToken']] + $password)['code'] === 'invalid_token',
    'Žeton za profil ne velja za geslo.');
verifyProfileApi(requestApi('POST', $path, ['currentPassword' => 'napaka'] + $password)['code'] === 'invalid_password'
    && requestApi('POST', $path, ['passwordConfirmation' => trim($new)] + $password)['code'] === 'invalid_password'
    && password_verify($old, CustomerDB::getPasswordHash($id)), 'Napačno trenutno geslo ali ponovitev prepreči spremembo.');
$oldSession = session_id();
verifyProfileApi(requestApi('POST', $path, $password) === ['passwordChanged' => true]
    && session_id() !== $oldSession && password_verify($new, CustomerDB::getPasswordHash($id)),
    'Sprememba gesla zamenja ID seje in ohrani presledke v geslu.');
verifyProfileApi(requestApi('POST', $path, $password)['code'] === 'invalid_token'
    && requestApi('GET', 'api/profile')['passwordToken'] !== $profile['passwordToken'],
    'Porabljenega žetona za geslo ni mogoče ponovno uporabiti.');
verifyProfileApi(CustomerDB::getProfile($otherId) === $other && CustomerDB::getPasswordHash($otherId) === $otherHash,
    'Podatki in geslo druge stranke ostanejo enaki.');
requestApi('POST', 'api/logout', ['logoutToken' => $login['logoutToken']]);
verifyProfileApi(requestApi('POST', 'api/login', ['email' => $newEmail, 'password' => $old])['code'] === 'invalid_credentials'
    && requestApi('POST', 'api/login', ['email' => $newEmail, 'password' => $new])['id'] === (int) $id,
    'Po odjavi delujeta novi e-poštni naslov in geslo.');
$db->prepare('UPDATE users SET active = 0 WHERE id = ?')->execute([$id]);
verifyProfileApi(requestApi('PATCH', 'api/profile', $token + ['firstName' => 'Ana'])['code'] === 'not_logged_in'
    && requestApi('GET', 'api/profile')['code'] === 'not_logged_in',
    'Deaktivacija prepreči urejanje in branje profila v odprti seji.');
ob_end_flush();
