<?php

require_once __DIR__ . '/StaffController.php';
require_once __DIR__ . '/../shop/CustomerController.php';
require_once __DIR__ . '/../../model/SellerDB.php';
require_once __DIR__ . '/../../model/AdminDB.php';

class SellerController {

    public static function handle($path, $method, $seller) {
        $token = $_SESSION['csrf_token'];
        if ($method === 'POST' && !hash_equals($token, filter_input(INPUT_POST, 'csrf_token') ?: '')) {
            ViewHelper::error(403, 'Obrazec je potekel. Osveži stran in poskusi znova.');
            return;
        }

        // Usmerjevalnik dovoli le znane poti, npr. seller/coffees/edit?id=7.
        $parts = explode('/', $path);
        $section = $parts[1] ?? 'orders';
        $action = $parts[2] ?? '';
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $saved = $_SESSION['saved'] ?? '';
        unset($_SESSION['saved']);
        $view = compact('seller', 'token', 'section', 'saved');

        if ($section === 'orders') {
            self::orders($view, $id, $method);
        } elseif ($section === 'profile') {
            self::form($view, $seller, $method);
        } elseif ($action === '') {
            $view['records'] = $section === 'customers' ? SellerDB::getCustomers() : SellerDB::getCoffees();
            echo ViewHelper::render('view/staff/seller.php', $view);
        } elseif ($action === 'add') {
            self::form($view, null, $method);
        } else {
            $record = $id ? ($section === 'customers' ? SellerDB::getCustomer($id) : SellerDB::getCoffee($id)) : null;
            if (!$record) {
                ViewHelper::error404();
            } elseif ($action === 'status') {
                self::setActive($section, $id);
            } else {
                self::form($view, $record, $method);
            }
        }
    }

    private static function orders($view, $id, $method) {
        if ($id === null && $method !== 'POST') {
            $status = filter_input(INPUT_GET, 'status') ?? '';
            if ($status !== '' && !isset(OrderDB::STATUSES[$status])) {
                ViewHelper::error(400, 'Neveljavno stanje naročila.');
                return;
            }
            $view['status'] = $status;
            $view['orders'] = SellerDB::getOrders($status);
        } else {
            $order = $id ? SellerDB::getOrder($id) : null;
            if (!$order) {
                ViewHelper::error404();
                return;
            }
            if ($method === 'POST') {
                $next = filter_input(INPUT_POST, 'status');
                if (!in_array($next, ['confirmed', 'cancelled', 'reversed'], true)) {
                    ViewHelper::error(400, 'Neveljavno stanje naročila.');
                    return;
                }
                if (SellerDB::changeOrderStatus($id, $next)) {
                    $_SESSION['saved'] = 'Novo stanje naročila št. ' . $id . ' je »' . OrderDB::STATUSES[$next] . '«.';
                    ViewHelper::redirect(SELLER_URL . '/orders?id=' . $id);
                }
                http_response_code(409);
                $view['conflict'] = true;
                $order = SellerDB::getOrder($id);
            }
            $view['order'] = $order;
        }
        echo ViewHelper::render('view/staff/seller.php', $view);
    }

    private static function setActive($section, $id) {
        $active = filter_input(INPUT_POST, 'active');
        if (!in_array($active, ['0', '1'], true)) {
            ViewHelper::error(400, 'Neveljavna izbira.');
            return;
        }
        if ($section === 'customers') {
            SellerDB::setCustomerActive($id, $active);
            $_SESSION['saved'] = $active ? 'Stranka je aktivirana.' : 'Stranka je deaktivirana.';
        } else {
            SellerDB::setCoffeeActive($id, $active);
            $_SESSION['saved'] = $active ? 'Kava je v ponudbi.' : 'Kava je umaknjena iz ponudbe.';
        }
        ViewHelper::redirect(SELLER_URL . '/' . $section);
    }

    private static function form($view, $record, $method) {
        $section = $view['section'];
        $id = $record['id'] ?? null;
        $values = $record ?? [];
        $errors = [];
        if ($method === 'POST') {
            $fields = match ($section) {
                'profile' => ['first_name', 'last_name', 'email'],
                'customers' => ['first_name', 'last_name', 'email', 'street', 'house_number', 'postal_code'],
                'coffees' => ['name', 'origin', 'description', 'roast', 'weight_grams', 'price_eur']
            };
            $values = [];
            foreach ($fields as $field) {
                $values[$field] = trim((string) filter_input(INPUT_POST, $field));
            }
            $errors = match ($section) {
                'profile' => self::saveProfile($id, $values),
                'customers' => self::saveCustomer($id, $values),
                'coffees' => self::saveCoffee($id, $values)
            };
            if (!$errors) {
                $_SESSION['saved'] = $id ? 'Spremembe so shranjene.' :
                    ($section === 'customers' ? 'Stranka je dodana.' : 'Kava je dodana v ponudbo.');
                ViewHelper::redirect(SELLER_URL . '/' . $section);
            }
            http_response_code(422);
        }

        if ($section === 'customers') {
            $view['postalCodes'] = PostalCodeDB::getAll();
        } elseif ($section === 'coffees') {
            $view['images'] = $id ? SellerDB::getCoffeeImages($id) : [];
        }
        echo ViewHelper::render('view/staff/seller-form.php', $view + compact('id', 'values', 'errors'));
    }

    private static function saveProfile($id, $data) {
        $errors = PersonalData::checkValues($data);
        if (!$errors) {
            try {
                AdminDB::updateProfile($id, 'seller', $data);
            } catch (PDOException $error) {
                if (($error->errorInfo[1] ?? null) !== 1062) {
                    throw $error;
                }
                $errors['email'] = 'E-poštni naslov je že zaseden.';
            }
        }
        return $errors;
    }

    private static function saveCustomer($id, $data) {
        if ($id === null) {
            $data['password'] = filter_input(INPUT_POST, 'password') ?: '';
            $data['password_confirmation'] = filter_input(INPUT_POST, 'password_confirmation') ?: '';
            $errors = CustomerController::checkValues($data);
            if (!$errors && CustomerDB::insert($data) === null) {
                $errors['email'] = 'E-poštni naslov je že zaseden.';
            }
        } else {
            $errors = CustomerController::checkProfileValues($data);
            if (!$errors && !CustomerDB::update($id, $data, true)) {
                $errors['email'] = 'E-poštni naslov je že zaseden.';
            }
        }
        return $errors;
    }

    private static function saveCoffee($id, $data) {
        $errors = [];
        foreach (['name' => 120, 'origin' => 100, 'description' => 4000] as $field => $limit) {
            if (!preg_match('/\A[^<>\x00]{1,' . $limit . '}\z/u', $data[$field])) {
                $errors[$field] = "Vpiši do $limit znakov brez < in >.";
            }
        }
        if (!isset(CoffeeDB::ROASTS[$data['roast']])) {
            $errors['roast'] = 'Izberi praženje.';
        }
        if (!filter_var($data['weight_grams'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]])) {
            $errors['weight_grams'] = 'Vpiši celo število od 1 do 65535.';
        }
        $data['price_eur'] = str_replace(',', '.', $data['price_eur']);
        if (!preg_match('/\A[0-9]{1,8}(\.[0-9]{1,2})?\z/', $data['price_eur'])) {
            $errors['price_eur'] = 'Vpiši ceno z največ dvema decimalkama.';
        }
        if (!$errors && $id === null) {
            $name = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $data['name']);
            $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
            $data['slug'] = substr($slug ?: 'kava', 0, 110) . '-' . $data['weight_grams'];
        }
        if (!$errors) {
            try {
                $images = CoffeeImages::prepare($_FILES);
                $remove = filter_input(INPUT_POST, 'remove_images', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY);
                if ($remove === false || ($id === null && $remove)) {
                    throw new InvalidArgumentException('Neveljaven izbor slik za odstranitev.');
                }
                if (!SellerDB::saveCoffee($id, $data, $images, $remove ?? [])) {
                    $errors['name'] = 'Oznaka za to ime in težo že obstaja. Preveri tudi neaktivne kave.';
                }
            } catch (InvalidArgumentException $error) {
                $errors['images'] = $error->getMessage();
            }
        }
        return $errors;
    }
}
