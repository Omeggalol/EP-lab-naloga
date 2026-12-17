<?php

require_once __DIR__ . '/../shop/CustomerController.php';

class CustomerApiController {

    public static function handle($method, $path, $https, $body) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');

        if ($method !== 'POST') {
            header('Allow: POST');
            self::error(405, 'method_not_allowed', 'Uporabi metodo POST.');
            return;
        }
        if (!$https) {
            self::error(403, 'https_required', 'Uporabi HTTPS.');
            return;
        }

        $type = explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0];
        if (strtolower(trim($type)) !== 'application/json') {
            self::error(415, 'json_required', 'Pošlji podatke v obliki application/json.');
            return;
        }
        $data = json_decode($body);
        if (!is_object($data)) {
            self::error(400, 'invalid_json', 'Pričakovan je objekt JSON.');
            return;
        }

        try {
            CustomerController::startSession();
            if ($path === 'api/login') {
                self::login($data);
            } else {
                self::logout($data);
            }
        } catch (RuntimeException $error) {
            error_log('Zrno API: napaka pri dostopu do računa ' . $error->getCode());
            self::error(503, 'account_unavailable', 'Storitev trenutno ni dosegljiva.');
        }
    }

    private static function login($data) {
        if (!is_string($data->email ?? null) || !is_string($data->password ?? null)) {
            self::error(400, 'missing_credentials', 'Pošlji e-poštni naslov in geslo kot niza.');
            return;
        }
        if (CustomerController::currentCustomer() !== null) {
            self::error(409, 'already_logged_in', 'Pred ponovno prijavo se odjavi.');
            return;
        }

        // Začetni piškotek iz session_start() bi imel po prijavi že neveljaven ID.
        // authenticate() ob uspehu pošlje nov piškotek s session_regenerate_id().
        header_remove('Set-Cookie');
        $valid = CustomerController::authenticate(trim($data->email), $data->password);
        $customer = $valid ? CustomerController::currentCustomer() : null;
        if ($customer === null) {
            self::error(401, 'invalid_credentials', 'E-poštni naslov ali geslo ni pravilno.');
            return;
        }

        echo json_encode([
            'id' => (int) $customer['id'],
            'firstName' => $customer['first_name'],
            'logoutToken' => $customer['logout_token']
        ], JSON_UNESCAPED_UNICODE);
    }

    private static function logout($data) {
        // Odjava tako kot na spletu deluje tudi brez povezave z bazo.
        if (!isset($_SESSION['customer_id'])) {
            self::error(401, 'not_logged_in', 'Prijava je potrebna.');
            return;
        }
        if (!CustomerController::endSession($data->logoutToken ?? null)) {
            self::error(403, 'invalid_token', 'Žeton za odjavo ni veljaven.');
            return;
        }
        echo json_encode(['loggedOut' => true]);
    }

    private static function error($status, $code, $message) {
        http_response_code($status);
        echo json_encode(['code' => $code, 'message' => $message], JSON_UNESCAPED_UNICODE);
    }
}
