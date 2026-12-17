<?php

require_once __DIR__ . '/../../model/CertificateDB.php';
require_once __DIR__ . '/../../ViewHelper.php';

class AdminController {

    public static function index() {
        header('Cache-Control: no-store');
        $admin = null;
        // Podatka nastavi mod_ssl po preverjanju osebnega potrdila.
        $certificate = $_SERVER['SSL_CLIENT_CERT'] ?? '';
        if (($_SERVER['SSL_CLIENT_VERIFY'] ?? '') === 'SUCCESS' && $certificate !== '') {
            $fingerprint = openssl_x509_fingerprint($certificate, 'sha256', true);
            if ($fingerprint !== false) {
                $admin = CertificateDB::getAdmin($fingerprint);
            }
        }

        if ($admin === null) {
            http_response_code(403);
        }
        echo ViewHelper::render('view/staff/admin.php', ['admin' => $admin]);
    }
}
