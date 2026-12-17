<?php

class Captcha {
    // Vsaka odprta registracija ima svojo sliko. V seji hranimo največ pet izzivov.
    public static function issue() {
        $id = bin2hex(random_bytes(16));
        $code = sprintf('%05d', random_int(0, 99999));
        $_SESSION['captchas'][$id] = ['code' => $code, 'expires' => time() + 600];
        if (count($_SESSION['captchas']) > 5) {
            array_shift($_SESSION['captchas']);
        }
        return ['id' => $id, 'image' => base64_encode(self::image($code))];
    }

    public static function discard($id) {
        if (is_string($id)) {
            unset($_SESSION['captchas'][$id]);
        }
    }

    public static function verify($id, $answer) {
        if (!is_string($id) || !isset($_SESSION['captchas'][$id])) {
            return false;
        }
        $challenge = $_SESSION['captchas'][$id];
        // Tudi napačen ali manjkajoč odgovor porabi poskus.
        self::discard($id);
        return time() < $challenge['expires'] && is_string($answer)
            && hash_equals($challenge['code'], $answer);
    }

    // Mreža 5 × 7 za vsako številko. Za sliko PNG zadošča vgrajeni zlib.
    private const DIGITS = [
        ['01110','10001','10001','10001','10001','10001','01110'],
        ['00100','01100','10100','00100','00100','00100','11111'],
        ['01110','10001','00001','00010','00100','01000','11111'],
        ['11110','00001','00001','01110','00001','00001','11110'],
        ['00010','00110','01010','10010','11111','00010','00010'],
        ['11111','10000','10000','11110','00001','00001','11110'],
        ['01110','10000','10000','11110','10001','10001','01110'],
        ['11111','00001','00010','00010','00100','00100','00100'],
        ['01110','10001','10001','01110','10001','10001','01110'],
        ['01110','10001','10001','01111','00001','00001','01110']
    ];

    private static function image($code) {
        $rows = array_fill(0, 60, str_repeat("\x00", 200));
        for ($i = 0; $i < 700; $i++) {
            $rows[random_int(0, 59)][random_int(0, 199)] = "\x01";
        }
        foreach (str_split($code) as $position => $digit) {
            $left = 11 + 38 * $position + random_int(-2, 2);
            $top = random_int(6, 18);
            $tilt = random_int(-6, 6);
            for ($y = 0; $y < 35; $y++) {
                $line = self::DIGITS[$digit][intdiv($y, 5)];
                $offset = $left + (int) round($tilt * ($y - 17) / 17);
                for ($x = 0; $x < 25; $x++) {
                    if ($line[intdiv($x, 5)] === '1') {
                        $rows[$top + $y][$offset + $x] = "\x02";
                    }
                }
            }
        }
        // Vsaka vrstica PNG se začne z bajtom 0 (brez filtra).
        $pixels = "\x00" . implode("\x00", $rows);
        return "\x89PNG\r\n\x1a\n"
            . self::chunk('IHDR', pack('NNCCCCC', 200, 60, 8, 3, 0, 0, 0))
            . self::chunk('PLTE', hex2bin('f5f3edb2c2b520342b'))
            . self::chunk('IDAT', gzcompress($pixels))
            . self::chunk('IEND', '');
    }

    private static function chunk($type, $data) {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }
}
