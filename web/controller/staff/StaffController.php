<?php

require_once __DIR__ . '/../../model/CertificateDB.php';
require_once __DIR__ . '/../../ViewHelper.php';

class StaffController {

    // Na ločenih vratih Apache preveri potrdilo in dokaže posedovanje ključa.
    public static function login($publicOrigin) {
        $certificate = $_SERVER['SSL_CLIENT_CERT'] ?? '';
        $fingerprint = false;
        if (($_SERVER['SSL_CLIENT_VERIFY'] ?? '') === 'SUCCESS' && $certificate !== '') {
            $fingerprint = openssl_x509_fingerprint($certificate, 'sha256', true);
        }
        $user = $fingerprint === false ? null : CertificateDB::getUser($fingerprint);
        if ($user === null) {
            $_SESSION['staff_login_error'] = 'Za prijavo potrebuješ veljavno osebno potrdilo aktivnega člana osebja.';
            ViewHelper::redirect($publicOrigin . LOGIN_URL);
        }
        $certificateInfo = openssl_x509_parse($certificate);
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Menjava ID-ja seje ni uspela.');
        }
        $_SESSION = [
            'staff_id' => $user['id'], 'staff_role' => $user['role'],
            'staff_fingerprint' => $fingerprint,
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
        if ($user === null || $user['id'] !== $_SESSION['staff_id']) {
            $_SESSION = ['staff_signed_out' => true];
            return null;
        }
        $user['logout_token'] = $_SESSION['logout_token'];
        return $user;
    }
}
