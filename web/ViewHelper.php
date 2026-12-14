<?php

class ViewHelper {

    // Ključi polja postanejo lokalne spremenljivke v izbranem pogledu.
    public static function render($file, array $variables = []) {
        extract($variables, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/' . $file;
        return ob_get_clean();
    }

    public static function error404() {
        http_response_code(404);
        echo self::render('view/shop/error404.php');
    }
}
