<?php

if (PHP_SAPI !== 'cli') {
    exit;
}

require_once __DIR__ . '/../web/model/DB.php';

$file = $argv[1] ?? __DIR__ . '/../infra/apache/certs/zrno-admin.crt';
$certificate = file_get_contents($file);
$fingerprint = $certificate ? openssl_x509_fingerprint($certificate, 'sha256', true) : false;
if ($fingerprint === false) {
    fwrite(STDERR, "Preveri pot do javnega potrdila administratorja.\n");
    exit(1);
}

try {
    $db = DB::getInstance();
    $db->beginTransaction();
    // Shema zahteva geslo. Za prijavo s potrdilom ga ne potrebujemo.
    $stmt = $db->prepare(
        "INSERT INTO users (email, password_hash, first_name, last_name, role)
         VALUES ('admin@example.test', :hash, 'Zrno', 'Administrator', 'admin')"
    );
    $stmt->execute(['hash' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT)]);
    $id = $db->lastInsertId();
    $stmt = $db->prepare(
        'INSERT INTO certificates (user_id, fingerprint_sha256) VALUES (:id, :fingerprint)'
    );
    $stmt->execute(['id' => $id, 'fingerprint' => $fingerprint]);
    $db->commit();
    echo "Ustvarjen je testni administrator admin@example.test.\n";
} catch (RuntimeException $error) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, $error->getCode() == 23000
        ? "Administrator, e-pošta ali potrdilo že obstaja. Preveri bazo.\n"
        : "Ustvarjanje ni uspelo. Preveri povezavo in shemo baze.\n");
    exit(1);
}
