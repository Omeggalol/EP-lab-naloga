<?php

require_once __DIR__ . '/../shop/CustomerController.php';

class CustomerApiController {

    public const METHODS = [
        'api/login' => ['POST'],
        'api/logout' => ['POST'],
        'api/profile' => ['GET', 'PATCH'],
        'api/profile/password' => ['POST']
    ];

    // Imena polj v JSON in v obstoječem modelu PHP.
    private const PROFILE_FIELDS = [
        'firstName' => 'first_name', 'lastName' => 'last_name', 'email' => 'email',
        'street' => 'street', 'houseNumber' => 'house_number', 'postalCode' => 'postal_code'
    ];

    public static function handle($method, $path, $https, $body) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');

        $allowed = self::METHODS[$path];
        if (!in_array($method, $allowed, true)) {
            header('Allow: ' . implode(', ', $allowed));
            self::error(405, 'method_not_allowed', 'Metoda za to pot ni dovoljena.');
            return;
        }
        if (!$https) {
            self::error(403, 'https_required', 'Uporabi HTTPS.');
            return;
        }

        $data = null;
        if ($method !== 'GET') {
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
        }

        try {
            CustomerController::startSession();
            if ($path === 'api/login') {
                self::login($data);
            } elseif ($path === 'api/logout') {
                self::logout($data);
            } else {
                $customer = CustomerController::currentCustomer();
                if ($customer === null) {
                    self::error(401, 'not_logged_in', 'Prijava je potrebna.');
                } elseif ($path === 'api/profile/password') {
                    self::changePassword($customer['id'], $data);
                } elseif ($method === 'PATCH') {
                    self::editProfile($customer['id'], $data);
                } else {
                    self::profile($customer['id']);
                }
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

    private static function profile($id) {
        $profile = CustomerDB::getProfile($id);
        if ($profile === null) {
            self::error(401, 'not_logged_in', 'Prijava je potrebna.');
            return;
        }

        $result = ['id' => (int) $id];
        foreach (self::PROFILE_FIELDS as $name => $field) {
            $result[$name] = $profile[$field];
        }
        $posts = PostalCodeDB::getAll();
        $result['city'] = array_column($posts, 'city', 'code')[$profile['postal_code']];
        $result['postalCodes'] = $posts;
        $_SESSION['profile_token'] ??= bin2hex(random_bytes(32));
        $_SESSION['password_token'] ??= bin2hex(random_bytes(32));
        $result['profileToken'] = $_SESSION['profile_token'];
        $result['passwordToken'] = $_SESSION['password_token'];
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    private static function editProfile($id, $data) {
        if (!is_string($data->profileToken ?? null) || !isset($_SESSION['profile_token'])
            || !hash_equals($_SESSION['profile_token'], $data->profileToken)) {
            self::error(403, 'invalid_token', 'Znova odpri profil.');
            return;
        }

        $changes = [];
        unset($data->profileToken);
        foreach ($data as $name => $value) {
            if (!isset(self::PROFILE_FIELDS[$name]) || !is_string($value)) {
                self::error(400, 'invalid_fields', 'Pošlji samo dovoljena polja profila kot nize.');
                return;
            }
            $changes[self::PROFILE_FIELDS[$name]] = trim($value);
        }
        if (!$changes) {
            self::error(400, 'invalid_fields', 'Pošlji vsaj eno spremembo profila.');
            return;
        }

        // Preverimo celoten profil, v bazo pa zapišemo samo poslana polja.
        $profile = CustomerDB::getProfile($id);
        if ($profile === null) {
            self::error(401, 'not_logged_in', 'Prijava je potrebna.');
            return;
        }
        $errors = CustomerController::checkProfileValues($changes + $profile);
        if ($errors) {
            self::error(422, 'invalid_profile', reset($errors));
            return;
        }
        if (!CustomerDB::update($id, $changes)) {
            self::error(409, 'email_taken', 'Ta e-poštni naslov je že v uporabi.');
            return;
        }
        self::profile($id);
    }

    private static function changePassword($id, $data) {
        if (!is_string($data->passwordToken ?? null) || !isset($_SESSION['password_token'])
            || !hash_equals($_SESSION['password_token'], $data->passwordToken)) {
            self::error(403, 'invalid_token', 'Znova odpri profil.');
            return;
        }
        if (!is_string($data->currentPassword ?? null) || !is_string($data->newPassword ?? null)
            || !is_string($data->passwordConfirmation ?? null)) {
            self::error(400, 'invalid_fields', 'Pošlji trenutno geslo, novo geslo in ponovitev.');
            return;
        }

        $errors = CustomerController::updatePassword($id, [
            'current_password' => $data->currentPassword,
            'password' => $data->newPassword,
            'password_confirmation' => $data->passwordConfirmation
        ]);
        if ($errors) {
            self::error(422, 'invalid_password', reset($errors));
            return;
        }
        echo json_encode(['passwordChanged' => true]);
    }

    private static function error($status, $code, $message) {
        http_response_code($status);
        echo json_encode(['code' => $code, 'message' => $message], JSON_UNESCAPED_UNICODE);
    }
}
