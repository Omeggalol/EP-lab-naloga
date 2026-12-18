<?php

class CoffeeImages {
    private const PUBLIC_DIR = __DIR__ . '/../public/';
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    // Najprej preverimo vse datoteke. Imena in tipa iz brskalnika ne uporabimo.
    public static function prepare(array $files) {
        $images = [];
        foreach (['replace', 'images'] as $field) {
            if (!isset($files[$field])) {
                continue;
            }
            $group = $files[$field];
            if (!is_array($group['error'] ?? null)) {
                throw new InvalidArgumentException('Neveljaven seznam slik.');
            }
            foreach ($group['error'] as $key => $error) {
                if ($error === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $tmp = $group['tmp_name'][$key] ?? null;
                if ($error !== UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp)
                    || filesize($tmp) > 2 * 1024 * 1024) {
                    throw new InvalidArgumentException('Prenos slike ni uspel. Preveri, ali je manjša od 2 MB.');
                }
                $info = @getimagesize($tmp);
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
                if (!isset(self::TYPES[$mime]) || !$info || $info['mime'] !== $mime) {
                    throw new InvalidArgumentException('Izberi veljavno sliko JPG, PNG ali WebP.');
                }
                $images[] = [
                    'id' => $field === 'replace' ? $key : null,
                    'tmp' => $tmp,
                    'path' => 'uploads/kava-' . bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime]
                ];
            }
        }
        return $images;
    }

    public static function store($image) {
        $target = self::PUBLIC_DIR . $image['path'];
        if (!is_dir(dirname($target))) {
            @mkdir(dirname($target), 0755);
        }
        if (!@move_uploaded_file($image['tmp'], $target)) {
            throw new InvalidArgumentException('Slike ni mogoče shraniti. Preveri pravice za mapo uploads.');
        }
    }

    // Po zamenjavi ali razveljavitvi odstranimo le datoteke, ki jih je ustvaril ta obrazec.
    public static function discard($path) {
        if (preg_match('~\Auploads/kava-[a-f0-9]{32}\.(jpg|png|webp)\z~', $path)
            && is_file(self::PUBLIC_DIR . $path) && !@unlink(self::PUBLIC_DIR . $path)) {
            error_log('Zrno: čiščenje stare slike ni uspelo.');
        }
    }
}
