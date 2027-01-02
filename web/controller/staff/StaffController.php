<?php

require_once __DIR__ . '/../../model/CertificateDB.php';
require_once __DIR__ . '/../../ViewHelper.php';

class StaffController {

    // Prvi korak še ne daje pravic. Na druga vrata pošljemo samo enkratni žeton.
    public static function begin($email, $password) {
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $account = CertificateDB::byEmail($email);
        if (!$account || !CustomerController::matchesPassword($password, $account['password_hash'])) {
            return false;
        }
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Menjava ID-ja seje ni uspela.');
        }
        $token = bin2hex(random_bytes(32));
        $_SESSION = ['pending_staff' => [
            'id' => $account['id'], 'role' => $account['role'],
            'version' => hash('sha256', $account['password_hash']),
            'token' => $token, 'expires' => time() + 120
        ]];
        $origin = getenv('ZRNO_CERT_ORIGIN') ?: 'https://zrno.local:8443';
        echo ViewHelper::render('view/staff/confirm.php', [
            'action' => $origin . STAFF_URL, 'token' => $token
        ]);
        return true;
    }

    // Apache preveri potrdilo na vratih 8443. Oba koraka morata pripadati istemu računu.
    public static function login($publicOrigin) {
        $pending = $_SESSION['pending_staff'] ?? null;
        $token = filter_input(INPUT_POST, 'csrf_token');
        if (!$pending || !is_string($token) || !hash_equals($pending['token'], $token)) {
            ViewHelper::redirect($publicOrigin . LOGIN_URL);
        }
        unset($_SESSION['pending_staff']);
        $certificate = $_SERVER['SSL_CLIENT_CERT'] ?? '';
        $fingerprint = false;
        if (($_SERVER['SSL_CLIENT_VERIFY'] ?? '') === 'SUCCESS' && $certificate !== '') {
            $fingerprint = openssl_x509_fingerprint($certificate, 'sha256', true);
        }
        $user = $fingerprint === false ? null : CertificateDB::getUser($fingerprint);
        if ($pending['expires'] <= time() || !$user || $user['id'] !== $pending['id']
            || $user['role'] !== $pending['role'] || $user['password_version'] !== $pending['version']) {
            $_SESSION['staff_login_error'] = 'Prijava ni uspela. Prijavi se znova in izberi veljavno osebno potrdilo za ta račun.';
            ViewHelper::redirect($publicOrigin . LOGIN_URL);
        }
        $certificateInfo = openssl_x509_parse($certificate);
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Menjava ID-ja seje ni uspela.');
        }
        $_SESSION = [
            'staff_id' => $user['id'], 'staff_role' => $user['role'],
            'staff_fingerprint' => $fingerprint,
            'staff_version' => $user['password_version'],
            'staff_certificate_expires' => $certificateInfo['validTo_time_t'],
            'csrf_token' => bin2hex(random_bytes(32)),
            'logout_token' => bin2hex(random_bytes(32)),
            'session_changed' => true
        ];
        ViewHelper::redirect($publicOrigin . ($user['role'] === 'admin' ? ADMIN_URL : SELLER_URL));
    }

    public static function currentUser() {
        if (!isset($_SESSION['staff_id'])) {
            return null;
        }
        // Na običajnih vratih hranimo identiteto v strežniški seji in
        // pri vsaki zahtevi preverimo aktivnost, vlogo ter preklic potrdila.
        $user = null;
        if (isset($_SESSION['staff_fingerprint']) && ($_SESSION['staff_certificate_expires'] ?? 0) > time()) {
            $user = CertificateDB::getUser($_SESSION['staff_fingerprint'], $_SESSION['staff_role']);
        }
        if ($user === null || $user['id'] !== $_SESSION['staff_id']
            || $user['password_version'] !== ($_SESSION['staff_version'] ?? null)) {
            $_SESSION = ['staff_signed_out' => true];
            return null;
        }
        unset($user['password_version']);
        $user['logout_token'] = $_SESSION['logout_token'];
        return $user;
    }

    public static function password($staff, $method) {
        $home = $staff['role'] === 'admin' ? ADMIN_URL : SELLER_URL;
        $errors = [];
        if ($method === 'POST') {
            $token = filter_input(INPUT_POST, 'csrf_token');
            if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
                ViewHelper::error(403, 'Obrazec je potekel. Osveži stran in poskusi znova.');
                return;
            }
            $data = [
                'password' => filter_input(INPUT_POST, 'password') ?? '',
                'password_confirmation' => filter_input(INPUT_POST, 'password_confirmation') ?? ''
            ];
            $errors = CustomerController::checkNewPassword($data);
            $current = filter_input(INPUT_POST, 'current_password');
            $account = CertificateDB::byEmail($staff['email']);
            if (!$account || $account['id'] !== $staff['id']
                || !CustomerController::matchesPassword($current, $account['password_hash'])) {
                $errors['current_password'] = 'Trenutno geslo ni pravilno.';
            } elseif ($current === $data['password']) {
                $errors['password'] = 'Novo geslo se mora razlikovati od trenutnega.';
            }
            if (!$errors) {
                $newHash = password_hash($data['password'], PASSWORD_DEFAULT);
                if (!AdminDB::changePassword($staff['id'], $staff['role'], $account['password_hash'], $newHash)) {
                    ViewHelper::error(409, 'Račun se je medtem spremenil. Prijavi se znova.');
                    return;
                }
                if (!session_regenerate_id(true)) {
                    throw new RuntimeException('Menjava ID-ja seje ni uspela.');
                }
                $_SESSION['staff_version'] = hash('sha256', $newHash);
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['saved'] = 'Geslo je spremenjeno. Ob naslednji prijavi uporabi novo geslo.';
                ViewHelper::redirect($home);
            }
            http_response_code(422);
        }
        echo ViewHelper::render('view/shop/password.php', [
            'profileUrl' => $home . '/profile', 'token' => $_SESSION['csrf_token'], 'errors' => $errors
        ]);
    }
}
