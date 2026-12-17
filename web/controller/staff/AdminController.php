<?php

require_once __DIR__ . '/StaffController.php';
require_once __DIR__ . '/../../service/PersonalData.php';
require_once __DIR__ . '/../../model/AdminDB.php';

class AdminController {

    public static function handle($path, $method) {
        $admin = StaffController::currentUser('admin');
        if ($admin === null) {
            http_response_code(403);
            echo ViewHelper::render('view/staff/admin.php', ['admin' => null]);
            return;
        }

        $token = self::formToken();
        if ($method === 'POST' && !hash_equals($token, filter_input(INPUT_POST, 'csrf_token') ?: '')) {
            http_response_code(403);
            echo 'Obrazec je potekel. Osveži stran in poskusi znova.';
            return;
        }

        if ($path === 'admin') {
            $saved = $_SESSION['saved'] ?? '';
            unset($_SESSION['saved']);
            echo ViewHelper::render('view/staff/admin.php', [
                'admin' => $admin, 'sellers' => AdminDB::getSellers(), 'token' => $token, 'saved' => $saved
            ]);
            return;
        }

        $seller = null;
        if ($path === 'admin/sellers/edit' || $path === 'admin/sellers/status') {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $seller = $id ? AdminDB::getSeller($id) : null;
            if ($seller === null) {
                ViewHelper::error404();
                return;
            }
        }
        if ($path === 'admin/sellers/status') {
            self::changeStatus($seller['id']);
            return;
        }

        self::form($path, $method, $admin, $seller, $token);
    }

    private static function formToken() {
        // Seja hrani samo žeton obrazcev in obvestilo po preusmeritvi.
        session_name('ZRNOADMIN');
        if (!session_start([
            'use_strict_mode' => true, 'cookie_path' => ADMIN_URL,
            'cookie_secure' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Strict'
        ])) {
            throw new RuntimeException('Seje ni mogoče odpreti.');
        }
        header('Cache-Control: no-store');
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    private static function changeStatus($id) {
        $active = filter_input(INPUT_POST, 'active');
        if (!in_array($active, ['0', '1'], true)) {
            http_response_code(400);
            return;
        }
        AdminDB::setActive($id, $active);
        $_SESSION['saved'] = $active ? 'Prodajalec je aktiviran.' : 'Prodajalec je deaktiviran.';
        ViewHelper::redirect(ADMIN_URL);
    }

    private static function form($path, $method, $admin, $seller, $token) {
        $profile = $path === 'admin/profile';
        $values = $profile ? $admin : $seller;
        $errors = [];
        if ($method === 'POST') {
            $values = [];
            foreach (['first_name', 'last_name', 'email'] as $field) {
                $value = filter_input(INPUT_POST, $field);
                $values[$field] = is_string($value) ? trim($value) : '';
            }
            $errors = PersonalData::checkValues($values);
            $fingerprint = null;
            if (!$profile) {
                $fingerprint = self::readCertificate($seller === null, $errors);
            }
            if (!$errors) {
                try {
                    if ($profile) {
                        AdminDB::updateProfile($admin['id'], 'admin', $values);
                        $_SESSION['saved'] = 'Profil administratorja je posodobljen.';
                    } else {
                        AdminDB::saveSeller($seller['id'] ?? null, $values, $fingerprint);
                        $_SESSION['saved'] = $seller ? 'Spremembe so shranjene.' : 'Prodajalec je dodan.';
                    }
                    ViewHelper::redirect(ADMIN_URL);
                } catch (PDOException $error) {
                    if (($error->errorInfo[1] ?? null) !== 1062) {
                        throw $error;
                    }
                    $errors['form'] = $fingerprint === null ? 'E-poštni naslov je že zaseden.'
                        : 'E-poštni naslov ali potrdilo že pripada računu. Preveri podatke.';
                }
            }
            http_response_code(422);
        }

        echo ViewHelper::render('view/staff/admin-form.php', [
            'profile' => $profile, 'seller' => $seller, 'values' => $values,
            'errors' => $errors, 'token' => $token
        ]);
    }

    private static function readCertificate($required, &$errors) {
        $file = $_FILES['certificate'] ?? null;
        if (!$required && (!$file || $file['error'] === UPLOAD_ERR_NO_FILE)) {
            return null;
        }
        if ($file && $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 16384) {
            $pem = trim(file_get_contents($file['tmp_name']));
            $ca = __DIR__ . '/../../../infra/apache/zrno-ca.crt';
            // Sprejmemo eno javno potrdilo PEM, brez zasebnega ključa.
            if (preg_match('~\A-----BEGIN CERTIFICATE-----[a-zA-Z0-9+/=\s]+-----END CERTIFICATE-----\z~', $pem)
                && openssl_x509_checkpurpose($pem, X509_PURPOSE_SSL_CLIENT, [$ca]) === true) {
                $fingerprint = openssl_x509_fingerprint($pem, 'sha256', true);
                if ($fingerprint !== false) {
                    return $fingerprint;
                }
            }
        }
        $errors['certificate'] = 'Izberi veljavno javno osebno potrdilo Zrno v obliki PEM (do 16 KB).';
        return null;
    }
}
