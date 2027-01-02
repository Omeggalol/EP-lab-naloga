<?php

require_once __DIR__ . '/../../model/PostalCodeDB.php';
require_once __DIR__ . '/../../model/CustomerDB.php';
require_once __DIR__ . '/../../service/Captcha.php';
require_once __DIR__ . '/../../service/PersonalData.php';
require_once __DIR__ . '/../../ViewHelper.php';

class CustomerController {

    private const PROFILE_FIELDS = ['first_name', 'last_name', 'street', 'house_number', 'postal_code', 'email'];

    // Spletna trgovina in API uporabljata enake nastavitve seje.
    public static function startSession() {
        session_name('ZRNOSESSID');
        $started = session_start([
            'use_strict_mode' => true,
            'cookie_path' => BASE_URL,
            'cookie_secure' => true,
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax'
        ]);
        if (!$started) {
            throw new RuntimeException('Seje ni mogoče odpreti.');
        }
        header('Cache-Control: no-store');
    }

    public static function loginForm($email = '', $error = '') {
        $_SESSION['login_token'] ??= bin2hex(random_bytes(32));
        $error = $error ?: ($_SESSION['staff_login_error'] ?? '');
        unset($_SESSION['staff_login_error'], $_SESSION['pending_staff']);
        echo ViewHelper::render('view/shop/login.php', [
            'token' => $_SESSION['login_token'],
            'email' => $email,
            'error' => $error
        ]);
    }

    public static function login() {
        $token = filter_input(INPUT_POST, 'csrf_token');
        if (!is_string($token) || !isset($_SESSION['login_token'])
            || !hash_equals($_SESSION['login_token'], $token)) {
            http_response_code(403);
            self::loginForm('', 'Obrazec ni več veljaven. Prijavi se znova.');
            return;
        }

        $data = filter_input_array(INPUT_POST, [
            'email' => FILTER_DEFAULT,
            'password' => FILTER_DEFAULT
        ]);
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';

        unset($_SESSION['pending_staff']);
        if (self::authenticate($email, $password)) {
            $_SESSION['session_changed'] = true;
            ViewHelper::redirect(BASE_URL);
        }

        if (StaffController::begin($email, $password)) {
            return;
        }
        http_response_code(422);
        self::loginForm($email, 'E-poštni naslov ali geslo ni pravilno.');
    }

    public static function matchesPassword($password, $hash) {
        return is_string($password) && $password !== '' && strlen($password) <= 72
            && !str_contains($password, "\0") && password_verify($password, $hash);
    }

    public static function authenticate($email, $password) {
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $customer = CustomerDB::getByEmail($email);
        if ($customer === null || !self::matchesPassword($password, $customer['password_hash'])) {
            return false;
        }

        // Po prijavi zamenjamo ID seje in odstranimo žetone anonimnih obrazcev.
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Menjava ID-ja seje ni uspela.');
        }
        $_SESSION = ['customer_id' => $customer['id']];
        return true;
    }

    public static function currentCustomer() {
        if (!isset($_SESSION['customer_id'])) {
            return null;
        }
        $customer = CustomerDB::get($_SESSION['customer_id']);
        if ($customer === null) {
            // Prodajalec je lahko medtem deaktiviral račun.
            unset($_SESSION['customer_id'], $_SESSION['logout_token'],
                $_SESSION['profile_token'], $_SESSION['profile_saved'], $_SESSION['password_token'],
                $_SESSION['cart_token'], $_SESSION['cart_notice'], $_SESSION['checkout'],
                $_SESSION['rating_token'], $_SESSION['rated_coffee']);
            return null;
        }
        $_SESSION['logout_token'] ??= bin2hex(random_bytes(32));
        $_SESSION['cart_token'] ??= bin2hex(random_bytes(32));
        $customer['logout_token'] = $_SESSION['logout_token'];
        $customer['cart_token'] = $_SESSION['cart_token'];
        return $customer;
    }

    // Spletna odjava velja za vse vloge. API še naprej uporablja endSession().
    public static function logout() {
        $token = filter_input(INPUT_POST, 'csrf_token');
        if (!is_string($token) || !isset($_SESSION['logout_token'])
            || !hash_equals($_SESSION['logout_token'], $token)) {
            return false;
        }
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Menjava ID-ja seje ni uspela.');
        }
        // Brskalnik lahko potrdilo pošilja tudi po odjavi.
        $_SESSION = ['staff_signed_out' => true, 'session_changed' => true];
        return true;
    }

    public static function endSession($token) {
        if (!is_string($token) || !isset($_SESSION['customer_id'], $_SESSION['logout_token'])
            || !hash_equals($_SESSION['logout_token'], $token)) {
            return false;
        }

        // Piškotek moramo odstraniti na isti poti, na kateri je bil nastavljen.
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite']
        ]);
        $_SESSION = [];
        return session_destroy();
    }

    public static function editForm($customer, $values = null, $errors = []) {
        if ($values === null) {
            $values = CustomerDB::getProfile($customer['id']);
            if ($values === null) {
                ViewHelper::redirect(LOGIN_URL);
            }
        }

        $_SESSION['profile_token'] ??= bin2hex(random_bytes(32));
        echo ViewHelper::render('view/shop/profile.php', [
            'customer' => $customer,
            'token' => $_SESSION['profile_token'],
            'postalCodes' => PostalCodeDB::getAll(),
            'values' => $values,
            'errors' => $errors,
            'saved' => $_SESSION['profile_saved'] ?? ''
        ]);
        unset($_SESSION['profile_saved']);
    }

    public static function edit($customer) {
        $token = filter_input(INPUT_POST, 'csrf_token');
        if (!is_string($token) || !isset($_SESSION['profile_token'])
            || !hash_equals($_SESSION['profile_token'], $token)) {
            http_response_code(403);
            self::editForm($customer, null, ['form' => 'Obrazec ni več veljaven. Poskusi znova.']);
            return;
        }

        $data = self::readFields();
        $errors = self::checkProfileValues($data);
        if (!$errors) {
            // ID je iz prijavljene seje, tudi če uporabnik v obrazec doda svoj id.
            if (CustomerDB::update($customer['id'], $data)) {
                $_SESSION['profile_saved'] = 'Spremembe so shranjene.';
                ViewHelper::redirect(PROFILE_URL);
            }
            $errors['email'] = 'Ta e-poštni naslov je že v uporabi.';
        }

        http_response_code(422);
        self::editForm($customer, $data, $errors);
    }

    public static function passwordForm($customer, $errors = []) {
        $_SESSION['password_token'] ??= bin2hex(random_bytes(32));
        echo ViewHelper::render('view/shop/password.php', [
            'customer' => $customer,
            'token' => $_SESSION['password_token'],
            'errors' => $errors
        ]);
    }

    public static function changePassword($customer) {
        $token = filter_input(INPUT_POST, 'csrf_token');
        if (!is_string($token) || !isset($_SESSION['password_token'])
            || !hash_equals($_SESSION['password_token'], $token)) {
            http_response_code(403);
            self::passwordForm($customer, ['form' => 'Obrazec ni več veljaven. Poskusi znova.']);
            return;
        }

        $data = self::readFields(['current_password', 'password', 'password_confirmation']);
        $errors = self::updatePassword($customer['id'], $data);
        if ($errors) {
            http_response_code(422);
            self::passwordForm($customer, $errors);
            return;
        }

        $_SESSION['profile_saved'] = 'Geslo je spremenjeno. Ob naslednji prijavi uporabi novo geslo.';
        ViewHelper::redirect(PROFILE_URL);
    }

    public static function updatePassword($id, array $data) {
        $errors = self::checkNewPassword($data);
        $hash = CustomerDB::getPasswordHash($id);
        if ($hash === null || !self::matchesPassword($data['current_password'], $hash)) {
            $errors['current_password'] = 'Trenutno geslo ni pravilno.';
        } elseif ($data['current_password'] === $data['password']) {
            $errors['password'] = 'Novo geslo se mora razlikovati od trenutnega.';
        }

        if ($errors) {
            return $errors;
        }
        if (!CustomerDB::updatePassword($id, $hash, $data['password'])) {
            return ['form' => 'Račun se je medtem spremenil. Poskusi znova.'];
        }

        // Po spremembi gesla tudi Android dobi nov ID seje.
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Menjava ID-ja seje ni uspela.');
        }
        unset($_SESSION['password_token']);
        return [];
    }

    public static function registerForm($values = [], $errors = []) {
        if (!$errors && !empty($_SESSION['registration_done'])) {
            unset($_SESSION['registration_done']);
            echo ViewHelper::render('view/shop/registered.php');
            return;
        }

        $_SESSION['registration_token'] ??= bin2hex(random_bytes(32));
        echo ViewHelper::render('view/shop/register.php', [
            'token' => $_SESSION['registration_token'],
            'captcha' => Captcha::issue(),
            'postalCodes' => PostalCodeDB::getAll(),
            'values' => $values,
            'errors' => $errors
        ]);
    }

    public static function register() {
        $token = filter_input(INPUT_POST, 'csrf_token');
        if (!is_string($token) || !isset($_SESSION['registration_token'])
            || !hash_equals($_SESSION['registration_token'], $token)) {
            http_response_code(403);
            self::registerForm([], ['form' => 'Obrazec ni več veljaven. Izpolni ga znova.']);
            return;
        }

        $captchaId = filter_input(INPUT_POST, 'captcha_id');
        if (filter_input(INPUT_POST, 'refresh_captcha') === '1') {
            Captcha::discard($captchaId);
            self::registerForm(self::readFields());
            return;
        }

        $data = self::readFields(array_merge(self::PROFILE_FIELDS, ['password', 'password_confirmation']));
        $errors = self::checkValues($data);
        if (!Captcha::verify($captchaId, filter_input(INPUT_POST, 'captcha'))) {
            $errors['captcha'] = 'Koda je napačna ali je potekla. Prepiši številke z nove slike.';
        }
        if (!$errors) {
            $id = CustomerDB::insert($data);
            if ($id !== null) {
                unset($_SESSION['registration_token'], $_SESSION['captchas']);
                $_SESSION['registration_done'] = true;
                ViewHelper::redirect(REGISTER_URL);
            }
            $errors['email'] = 'Ta e-poštni naslov je že v uporabi.';
        }

        // Gesel nikoli ne pošljemo nazaj v pogled.
        http_response_code(422);
        unset($data['password'], $data['password_confirmation']);
        self::registerForm($data, $errors);
    }

    private static function readFields($fields = self::PROFILE_FIELDS) {
        $rules = array_fill_keys($fields, FILTER_DEFAULT);
        $data = filter_input_array(INPUT_POST, $rules) ?: [];

        foreach ($fields as $field) {
            // Manjkajoča polja in polja, poslana kot tabele, obravnavamo kot prazna.
            $value = $data[$field] ?? '';
            $data[$field] = is_string($value) ? $value : '';
            if (in_array($field, self::PROFILE_FIELDS, true)) {
                $data[$field] = trim($data[$field]);
            }
        }

        return $data;
    }

    public static function checkProfileValues(array $data) {
        $errors = PersonalData::checkValues($data);
        if (!preg_match('/\A[^<>\p{Cc}]{1,180}\z/u', $data['street'])
            || !preg_match('/[\p{L}0-9]/u', $data['street'])) {
            $errors['street'] = 'Vpiši ulico z največ 180 znaki.';
        }
        if (!preg_match('/\A[0-9][0-9\p{L} \/-]{0,19}\z/u', $data['house_number'])) {
            $errors['house_number'] = 'Vpiši hišno številko, na primer 12a.';
        }
        $code = $data['postal_code'];
        if (!preg_match('/\A[0-9]{1,10}\z/', $code) || PostalCodeDB::get($code) === null) {
            $errors['postal_code'] = 'Izberi pošto s seznama.';
        }
        return $errors;
    }

    public static function checkValues(array $data) {
        return self::checkProfileValues($data) + self::checkNewPassword($data);
    }

    public static function checkNewPassword(array $data) {
        $errors = [];
        $password = $data['password'];
        if (strlen($password) > 72) {
            $errors['password'] = 'Geslo lahko obsega največ 72 bajtov. Šumniki zasedejo več bajtov.';
        } elseif (trim($password) === '' || !preg_match('/\A[^\p{Cc}]{8,}\z/u', $password)) {
            $errors['password'] = 'Vpiši vsaj 8 znakov. Samo presledki ne zadoščajo.';
        }
        if ($data['password_confirmation'] === '') {
            $errors['password_confirmation'] = 'Ponovi geslo.';
        } elseif ($data['password_confirmation'] !== $password) {
            $errors['password_confirmation'] = 'Gesli se ne ujemata.';
        }
        return $errors;
    }
}
