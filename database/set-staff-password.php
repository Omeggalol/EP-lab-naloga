<?php
// Enkratna priprava obstoječega lokalnega testnega računa po javnem potrdilu.
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../web/model/CertificateDB.php';
require_once __DIR__ . '/../web/model/AdminDB.php';

if ($argc !== 2 || !is_readable($argv[1])) {
    fwrite(STDERR, "Uporaba: php database/set-staff-password.php pot/do/osebnega.crt\n");
    exit(1);
}
$fingerprint = openssl_x509_fingerprint(file_get_contents($argv[1]), 'sha256', true);
$user = $fingerprint === false ? null : CertificateDB::getUser($fingerprint);
if (!$user) {
    fwrite(STDERR, "Potrdilo ni povezano z aktivnim računom osebja.\n");
    exit(1);
}
$account = CertificateDB::byEmail($user['email']);
$password = bin2hex(random_bytes(10));
if (!$account || $account['id'] !== $user['id'] ||
    !AdminDB::changePassword($user['id'], $user['role'], $account['password_hash'],
        password_hash($password, PASSWORD_DEFAULT))) {
    fwrite(STDERR, "Geslo ni bilo spremenjeno. Preveri račun.\n");
    exit(1);
}
echo $user['role'] . "  " . $user['email'] . "  " . $password . PHP_EOL;
