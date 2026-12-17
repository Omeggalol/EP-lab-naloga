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

    public static function seller() {
        $seller = self::currentUser('seller');
        if ($seller === null) {
            http_response_code(403);
        }
        echo ViewHelper::render('view/staff/seller.php', ['seller' => $seller]);
    }
}
