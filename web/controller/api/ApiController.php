<?php

require_once __DIR__ . '/../shop/CustomerController.php';

abstract class ApiController {

    // Račun in nakup uporabljata enaka pravila za HTTPS, metode in JSON.
    protected static function requestData($method, $allowed, $https, $body) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');

        if (!in_array($method, $allowed, true)) {
            header('Allow: ' . implode(', ', $allowed));
            self::error(405, 'method_not_allowed', 'Metoda za to pot ni dovoljena.');
            return null;
        }
        if (!$https) {
            self::error(403, 'https_required', 'Uporabi HTTPS.');
            return null;
        }

        if ($method === 'GET' || ($method === 'DELETE' && $body === '')) {
            return new stdClass();
        }
        $type = explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0];
        if (strtolower(trim($type)) !== 'application/json') {
            self::error(415, 'json_required', 'Pošlji podatke v obliki application/json.');
            return null;
        }
        $data = json_decode($body);
        if (!is_object($data)) {
            self::error(400, 'invalid_json', 'Pričakovan je objekt JSON.');
            return null;
        }
        return $data;
    }

    protected static function error($status, $code, $message) {
        http_response_code($status);
        echo json_encode(['code' => $code, 'message' => $message], JSON_UNESCAPED_UNICODE);
    }
}
