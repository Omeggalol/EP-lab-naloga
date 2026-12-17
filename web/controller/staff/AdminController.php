<?php

require_once __DIR__ . '/StaffController.php';

class AdminController {

    public static function index() {
        $admin = StaffController::currentUser('admin');
        if ($admin === null) {
            http_response_code(403);
        }
        echo ViewHelper::render('view/staff/admin.php', ['admin' => $admin]);
    }
}
