<?php

class ViewHelper {

    // Pasica vedno uporablja preverjeno identiteto te zahteve, ne podatkov obrazca.
    public static $viewer = null;

    public static function error($status, $message) {
        http_response_code($status);
        echo self::render('view/shop/error.php', ['message' => $message]);
    }

    // Ključi polja postanejo lokalne spremenljivke v izbranem pogledu.
    public static function render($file, array $variables = []) {
        extract($variables, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/' . $file;
        return ob_get_clean();
    }

    // Po uspešnem POST brskalnik odpre ciljno stran z GET.
    public static function redirect($url) {
        header('Location: ' . $url, true, 303);
        exit;
    }

    public static function error404($customer = null) {
        http_response_code(404);
        echo self::render('view/shop/error404.php', ['customer' => $customer]);
    }
}
