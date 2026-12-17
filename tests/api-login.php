<?php

if (PHP_SAPI !== 'cli' || getenv('ZRNO_DB_NAME') !== 'zrno_test') {
    exit(1);
}
require_once __DIR__ . '/../web/model/CustomerDB.php';

function verifyApi($ok, $message) {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "OK  $message\n";
}

// Med klici zapremo sejo. Naslednja zahteva jo odpre z istim ID-jem.
function apiPost($path, $body, $https = true) {
    http_response_code(200);
    ob_start();
    CustomerApiController::handle('POST', $path, $https, $body);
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
$credentials = ['email' => 'api@example.test', 'password' => 'Test za Android 42'];
$id = CustomerDB::insert($credentials + [
    'first_name' => 'Neža', 'last_name' => 'Kos', 'street' => 'Testna ulica',
    'house_number' => '5', 'postal_code' => '1000'
]);
$login = json_encode($credentials);

ob_start();
$_SERVER['SCRIPT_NAME'] = '/trgovina/index.php';
$_SERVER['PATH_INFO'] = '/api/login';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTPS'] = 'on';
ob_start();
require __DIR__ . '/../web/public/index.php';
$result = json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
verifyApi(http_response_code() === 405 && $result['code'] === 'method_not_allowed',
    'Pot za prijavo API zavrne GET in vrne JSON.');

$_SERVER['CONTENT_TYPE'] = 'text/plain';
$result = apiPost('api/login', $login);
verifyApi(http_response_code() === 415 && $result['code'] === 'json_required',
    'Prijava zavrne navadno besedilo.');
$_SERVER['CONTENT_TYPE'] = 'application/json; charset=utf-8';
$result = apiPost('api/login', $login, false);
verifyApi(http_response_code() === 403 && $result['code'] === 'https_required' && session_id() === '',
    'Prijava prek HTTP ne odpre seje.');
$result = apiPost('api/login', '{');
verifyApi(http_response_code() === 400 && $result['code'] === 'invalid_json', 'API zavrne pokvarjen JSON.');
$result = apiPost('api/login', '{"email":[],"password":1}');
verifyApi(http_response_code() === 400 && $result['code'] === 'missing_credentials',
    'E-pošta in geslo morata biti niza.');
$result = apiPost('api/login', '{"email":"api@example.test","password":"napacno"}');
verifyApi(http_response_code() === 401 && $result['code'] === 'invalid_credentials'
    && !isset($_SESSION['customer_id']), 'Napačno geslo ne prijavi stranke.');
$oldId = session_id();
$result = apiPost('api/login', $login);
verifyApi(http_response_code() === 200 && session_id() !== $oldId && session_name() === 'ZRNOSESSID'
    && (int) $_SESSION['customer_id'] === (int) $id, 'Prijava v API zamenja ID seje.');
verifyApi($result === ['id' => (int) $id, 'firstName' => 'Neža', 'logoutToken' => $_SESSION['logout_token']],
    'Odgovor vsebuje samo ID stranke, ime in žeton za odjavo.');
$signedIn = session_id();
$logout = json_encode(['logoutToken' => $result['logoutToken']]);
$result = apiPost('api/login', $login);
verifyApi(http_response_code() === 409 && $result['code'] === 'already_logged_in',
    'Ponovna prijava ne prepiše obstoječe prijave.');
$result = apiPost('api/logout', '{"logoutToken":"napacen"}');
verifyApi(http_response_code() === 403 && $result['code'] === 'invalid_token'
    && session_id() === $signedIn, 'Napačen žeton ne odjavi stranke.');
$result = apiPost('api/logout', $logout);
verifyApi(http_response_code() === 200 && $result === ['loggedOut' => true] && $_SESSION === [],
    'Pravilni žeton odjavi stranko in počisti sejo.');
session_id($signedIn);
$result = apiPost('api/logout', $logout);
verifyApi(http_response_code() === 401 && $result['code'] === 'not_logged_in' && session_id() !== $signedIn,
    'Stari piškotek po odjavi ne obnovi prijave.');
$db->prepare('UPDATE users SET active = 0 WHERE id = ?')->execute([$id]);
$result = apiPost('api/login', $login);
verifyApi(http_response_code() === 401 && $result['code'] === 'invalid_credentials',
    'Deaktivirana stranka se prek API-ja ne more prijaviti.');
ob_end_flush();
