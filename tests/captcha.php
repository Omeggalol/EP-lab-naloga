<?php

if (PHP_SAPI !== 'cli' || getenv('ZRNO_DB_NAME') !== 'zrno_test') {
    exit(1);
}
require_once __DIR__ . '/../web/service/Captcha.php';

function verifyCaptcha($ok, $message) {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "OK  $message\n";
}

$_SESSION = [];
$first = Captcha::issue();
$id = $first['id'];
$answer = $_SESSION['captchas'][$id]['code'];
$png = base64_decode($first['image'], true);
$info = getimagesizefromstring($png);
verifyCaptcha($info['mime'] === 'image/png' && $info[0] === 200 && $info[1] === 60, 'CAPTCHA vrne sliko PNG 200 × 60.');
verifyCaptcha(array_keys($first) === ['id', 'image'] && preg_match('/^[0-9]{5}$/D', $answer),
    'Pogled dobi sliko in oznako. Petmestna rešitev ostane v seji.');
verifyCaptcha(!Captcha::verify('neznan', $answer) && !Captcha::verify([], $answer),
    'Neznana ali napačno oblikovana oznaka ne velja.');
$second = Captcha::issue();
verifyCaptcha($second['id'] !== $id && Captcha::verify($id, $answer), 'Drugi zavihek ne razveljavi prvega.');
verifyCaptcha(!Captcha::verify($id, $answer), 'Pravilno rešene kode ni mogoče uporabiti dvakrat.');
$id = $second['id'];
$answer = $_SESSION['captchas'][$id]['code'];
$_SESSION['captchas'][$id]['expires'] = time();
verifyCaptcha(!Captcha::verify($id, $answer) && !isset($_SESSION['captchas'][$id]),
    'Ob izteku veljavnosti se tudi pravilna rešitev zavrne.');
foreach ([null, '', [], 12345, '1234', '123456', '12a45', ' 12345', '12345 ', "12345\0"] as $invalid) {
    $id = Captcha::issue()['id'];
    $_SESSION['captchas'][$id]['code'] = '12345';
    if (Captcha::verify($id, $invalid) || Captcha::verify($id, '12345')) {
        throw new RuntimeException('Po neveljavnem odgovoru mora biti poskus porabljen.');
    }
}
verifyCaptcha(!$_SESSION['captchas'], 'Manjkajoč, napačen ali nebesedilen odgovor porabi poskus.');
$id = Captcha::issue()['id'];
$_SESSION['captchas'][$id]['code'] = '00123';
verifyCaptcha(Captcha::verify($id, '00123'), 'Vodilni ničli ostaneta del kode.');
$id = Captcha::issue()['id'];
Captcha::discard($id);
verifyCaptcha(!isset($_SESSION['captchas'][$id]), 'Osvežitev odstrani samo izbrani izziv.');
$oldest = Captcha::issue()['id'];
for ($i = 0; $i < 5; $i++) {
    $latest = Captcha::issue()['id'];
}
verifyCaptcha(count($_SESSION['captchas']) === 5 && !isset($_SESSION['captchas'][$oldest])
    && isset($_SESSION['captchas'][$latest]), 'Po šestem obrazcu ostane pet najnovejših slik.');
