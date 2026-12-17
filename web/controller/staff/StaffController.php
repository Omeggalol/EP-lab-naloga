<?php

require_once __DIR__ . '/../../model/CertificateDB.php';
require_once __DIR__ . '/../../ViewHelper.php';

class StaffController {

    // Ob vsaki zahtevi preverimo potrdilo, račun in zahtevano vlogo.
    public static function currentUser($role = null) {
        header('Cache-Control: no-store');
        $certificate = $_SERVER['SSL_CLIENT_CERT'] ?? '';
        if (($_SERVER['SSL_CLIENT_VERIFY'] ?? '') !== 'SUCCESS' || $certificate === '') {
            return null;
        }
        $fingerprint = openssl_x509_fingerprint($certificate, 'sha256', true);
        return $fingerprint === false ? null : CertificateDB::getUser($fingerprint, $role);
    }

    public static function login() {
        $user = self::currentUser();
        if ($user === null) {
            http_response_code(403);
            echo ViewHelper::render('view/staff/login-error.php');
            return;
        }
        ViewHelper::redirect($user['role'] === 'admin' ? ADMIN_URL : SELLER_URL);
    }

    public static function formToken($role, $id) {
        // Seja hrani samo žeton obrazcev in obvestilo po preusmeritvi.
        session_name($role === 'admin' ? 'ZRNOADMIN' : 'ZRNOSELLER');
        if (!session_start([
            'use_strict_mode' => true, 'cookie_path' => BASE_URL . 'index.php/' . $role,
            'cookie_secure' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Strict'
        ])) {
            throw new RuntimeException('Seje ni mogoče odpreti.');
        }
        header('Cache-Control: no-store');
        // Pri menjavi potrdila v istem brskalniku ne prenesemo žetona na drug račun.
        if (($_SESSION['staff_id'] ?? null) !== $id) {
            $_SESSION = ['staff_id' => $id];
        }
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }
}
