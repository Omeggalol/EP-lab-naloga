<?php

// Lokalni Apache ne dovoljuje izvedljivega pomnilnika za PCRE JIT.
ini_set('pcre.jit', '0');
require_once __DIR__ . '/../controller/staff/AdminController.php';
require_once __DIR__ . '/../controller/staff/SellerController.php';
require_once __DIR__ . '/../controller/shop/CartController.php';
require_once __DIR__ . '/../controller/shop/OrderController.php';
require_once __DIR__ . '/../controller/shop/CoffeeController.php';
require_once __DIR__ . '/../controller/shop/CustomerController.php';
require_once __DIR__ . '/../controller/api/CoffeeApiController.php';
require_once __DIR__ . '/../controller/api/CustomerApiController.php';
require_once __DIR__ . '/../controller/api/CartApiController.php';

header('Content-Type: text/html; charset=UTF-8');
define('BASE_URL', rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/');
define('STAFF_URL', BASE_URL . 'index.php/staff');
define('SELLER_URL', BASE_URL . 'index.php/seller');
define('ADMIN_URL', BASE_URL . 'index.php/admin');
define('CART_URL', BASE_URL . 'index.php/cart');
define('CHECKOUT_URL', BASE_URL . 'index.php/checkout');
define('ORDERS_URL', BASE_URL . 'index.php/orders');
define('REGISTER_URL', BASE_URL . 'index.php/register');
define('LOGIN_URL', BASE_URL . 'index.php/login');
define('LOGOUT_URL', BASE_URL . 'index.php/logout');
define('PROFILE_URL', BASE_URL . 'index.php/profile');
define('PASSWORD_URL', PROFILE_URL . '/password');
$path = trim($_SERVER['PATH_INFO'] ?? '', '/');
$method = $_SERVER['REQUEST_METHOD'];
$certificateLogin = getenv('ZRNO_CERT_LOGIN') === '1';
$publicOrigin = getenv('ZRNO_PUBLIC_ORIGIN') ?: 'https://zrno.local';
if ($certificateLogin && ($path !== 'staff' || $method !== 'POST')) {
    ViewHelper::redirect($publicOrigin . LOGIN_URL);
}
if ($path === 'api/coffees' || str_starts_with($path, 'api/coffees/')) {
    CoffeeApiController::handle($method, $path);
    return;
}

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (isset(CustomerApiController::METHODS[$path])) {
    CustomerApiController::handle($method, $path, $https, file_get_contents('php://input'));
    return;
}
if (isset(CartApiController::METHODS[$path]) || str_starts_with($path, 'api/cart/')
    || str_starts_with($path, 'api/orders/')) {
    CartApiController::handle($method, $path, $https, file_get_contents('php://input'));
    return;
}

$accountForms = [
    'register' => REGISTER_URL, 'login' => LOGIN_URL,
    'profile' => PROFILE_URL, 'profile/password' => PASSWORD_URL,
    'cart' => CART_URL, 'checkout' => CHECKOUT_URL, 'orders' => ORDERS_URL
];

if (isset($accountForms[$path]) || $path === 'logout') {
    $allowed = match ($path) {
        'logout' => ['POST'],
        'orders' => ['GET', 'HEAD'],
        default => ['GET', 'HEAD', 'POST']
    };
    if (!in_array($method, $allowed, true)) {
        http_response_code(405);
        header('Allow: ' . implode(', ', $allowed));
        return;
    }
    if (!$https) {
        if ($method === 'POST') {
            http_response_code(403);
            echo 'Podatke lahko oddaš samo prek HTTPS.';
            return;
        }
        $host = getenv('ZRNO_HTTPS_HOST') ?: 'localhost';
        $url = $accountForms[$path];
        if ($path === 'orders' && isset($_GET['id'])) {
            $url .= '?' . http_build_query(['id' => $_GET['id']]);
        }
        header('Location: https://' . $host . $url);
        return;
    }
}

try {
    // Dovoljene metode za osebje.
    $staffPaths = [
        'staff' => ['GET', 'HEAD', 'POST'],
        'seller' => ['GET', 'HEAD'],
        'seller/profile' => ['GET', 'HEAD', 'POST'],
        'seller/orders' => ['GET', 'HEAD'],
        'seller/orders/status' => ['POST'],
        'seller/customers' => ['GET', 'HEAD'],
        'seller/customers/add' => ['GET', 'HEAD', 'POST'],
        'seller/customers/edit' => ['GET', 'HEAD', 'POST'],
        'seller/customers/status' => ['POST'],
        'seller/coffees' => ['GET', 'HEAD'],
        'seller/coffees/add' => ['GET', 'HEAD', 'POST'],
        'seller/coffees/edit' => ['GET', 'HEAD', 'POST'],
        'seller/coffees/status' => ['POST'],
        'admin' => ['GET', 'HEAD'],
        'admin/profile' => ['GET', 'HEAD', 'POST'],
        'admin/sellers/add' => ['GET', 'HEAD', 'POST'],
        'admin/sellers/edit' => ['GET', 'HEAD', 'POST'],
        'admin/sellers/status' => ['POST']
    ];
    if (isset($staffPaths[$path])) {
        if (!in_array($method, $staffPaths[$path], true)) {
            http_response_code(405);
            header('Allow: ' . implode(', ', $staffPaths[$path]));
            return;
        }
        if (!$https) {
            if ($method === 'POST') {
                http_response_code(403);
                return;
            }
            $host = getenv('ZRNO_HTTPS_HOST') ?: 'localhost';
            $url = BASE_URL . 'index.php/' . $path;
            if (isset($_GET['id'])) {
                $url .= '?' . http_build_query(['id' => $_GET['id']]);
            }
            header('Location: https://' . $host . $url);
            return;
        }
    }

    $customer = $staff = null;
    if ($https && (isset($accountForms[$path]) || isset($staffPaths[$path])
        || $path === 'logout' || isset($_COOKIE['ZRNOSESSID']))) {
        CustomerController::startSession();
        // Veljavna odjava ne potrebuje povezave z bazo.
        if ($path === 'logout' && CustomerController::logout()) {
            ViewHelper::redirect(BASE_URL);
        }
        $customer = CustomerController::currentCustomer();
        $staff = StaffController::currentUser();
        ViewHelper::$viewer = $staff ?? $customer;
        if ($path === 'logout') {
            // Le pri napačnem žetonu ostanemo prijavljeni in prikažemo isto pasico.
            ViewHelper::error(403, 'Odjava ni uspela. Osveži stran in poskusi znova.');
            return;
        }
    }

    if (($customer || $staff) && in_array($path, ['login', 'register', 'staff'], true)) {
        ViewHelper::redirect(($certificateLogin ? $publicOrigin : '') . BASE_URL);
    }
    if ($path === 'staff') {
        if ($method !== 'POST') {
            ViewHelper::redirect(LOGIN_URL);
        }
        $token = filter_input(INPUT_POST, 'csrf_token');
        if (!is_string($token) || !isset($_SESSION['login_token']) || !hash_equals($_SESSION['login_token'], $token)) {
            if ($certificateLogin) {
                ViewHelper::redirect($publicOrigin . LOGIN_URL);
            }
            ViewHelper::error(403, 'Obrazec je potekel. Znova odpri prijavo.');
            return;
        }
        if (!$certificateLogin) {
            // 307 ohrani metodo POST in žeton obrazca ob prehodu na druga vrata HTTPS.
            $certificateOrigin = getenv('ZRNO_CERT_ORIGIN') ?: 'https://zrno.local:8443';
            header('Location: ' . $certificateOrigin . STAFF_URL, true, 307);
            return;
        }
        StaffController::login($publicOrigin);
        return;
    }
    if (isset($staffPaths[$path])) {
        $role = explode('/', $path)[0];
        if (!$staff || $staff['role'] !== $role) {
            if (!$customer && !$staff && !empty($_SESSION['staff_signed_out']) && $method !== 'POST') {
                ViewHelper::redirect(LOGIN_URL);
            }
            ViewHelper::error(403, 'Za dostop potrebuješ prijavo z ustreznim osebnim potrdilom.');
        } elseif ($role === 'seller') {
            SellerController::handle($path, $method, $staff);
        } else {
            AdminController::handle($path, $method, $staff);
        }
        return;
    }
    if (!$customer && in_array($path, ['profile', 'profile/password', 'cart', 'checkout', 'orders'], true)) {
        ViewHelper::redirect($staff ? BASE_URL : LOGIN_URL);
    }

    $urls = [
        '' => function () use ($customer, $staff, $method) {
            CoffeeController::index($customer, $staff, $method);
        },
        'register' => function () use ($method) {
            if ($method === 'POST') {
                CustomerController::register();
            } else {
                CustomerController::registerForm();
            }
        },
        'login' => function () use ($method) {
            if ($method === 'POST') {
                CustomerController::login();
            } else {
                CustomerController::loginForm();
            }
        },
        'profile' => function () use ($method, $customer) {
            if ($method === 'POST') {
                CustomerController::edit($customer);
            } else {
                CustomerController::editForm($customer);
            }
        },
        'profile/password' => function () use ($method, $customer) {
            if ($method === 'POST') {
                CustomerController::changePassword($customer);
            } else {
                CustomerController::passwordForm($customer);
            }
        },
        'cart' => function () use ($method, $customer) {
            if ($method === 'POST') {
                CartController::change($customer);
            } else {
                CartController::index($customer);
            }
        },
        'checkout' => function () use ($method, $customer) {
            if ($method === 'POST') {
                OrderController::add($customer);
            } else {
                OrderController::addForm($customer);
            }
        },
        'orders' => function () use ($customer) {
            OrderController::index($customer);
        }
    ];

    if (isset($urls[$path])) {
        $urls[$path]();
    } else {
        ViewHelper::error404();
    }
} catch (RuntimeException $error) {
    http_response_code(503);
    error_log('Zrno: napaka pri dostopu do baze ' . $error->getCode());
    echo 'Trgovina trenutno ni dosegljiva. Poskusi znova pozneje.';
}
