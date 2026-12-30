<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli' || getenv('ZRNO_DB_NAME') !== 'zrno_test') {
    exit(1);
}

require_once __DIR__ . '/../web/model/DB.php';

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "OK  $message\n";
}

function expectError(int $code, PDOStatement $statement, array $values, string $message): void
{
    try {
        $statement->execute($values);
    } catch (PDOException $error) {
        if ($error->errorInfo[1] !== $code) {
            throw $error;
        }
        echo "OK  $message (MySQL $code)\n";
        return;
    }
    throw new RuntimeException("Baza bi morala zavrniti vnos. $message");
}

$db = DB::getInstance();
check($db->query('SELECT DATABASE()')->fetchColumn() === 'zrno_test', 'Povezava uporablja testno bazo.');
check($db === DB::getInstance(), 'Dva klica DB::getInstance() vrneta isto povezavo.');
check(count($db->query('SHOW TABLES')->fetchAll()) === 10, 'Shema ima 10 tabel.');
check($db->query('SELECT COUNT(*) FROM postal_codes')->fetchColumn() === 5, 'Uvoženih je pet pošt.');
check($db->query('SELECT COUNT(*) FROM coffees WHERE active = 1')->fetchColumn() === 30, 'Na voljo je 30 aktivnih kav.');

$db->beginTransaction();
try {
    $hash = password_hash('Samo za test', PASSWORD_DEFAULT);
    $user = $db->prepare("INSERT INTO users (email, password_hash, first_name, last_name, role)
                          VALUES (?, ?, 'Živa', 'Čuk', ?)");
    $user->execute(['ana@example.test', $hash, 'customer']);
    $customer = $db->lastInsertId();
    $user->execute(['rok@example.test', $hash, 'customer']);
    $second = $db->lastInsertId();
    $user->execute(['admin@example.test', $hash, 'admin']);
    expectError(1062, $user, ['drugi@example.test', $hash, 'admin'], 'Drugi administrator je zavrnjen.');
    expectError(1062, $user, ['ana@example.test', $hash, 'seller'], 'E-pošta je enolična tudi med vlogami.');
    expectError(1048, $user, ['brez@example.test', null, 'customer'], 'Geslo ne sme biti NULL.');
    expectError(3819, $user, ['prazen@example.test', '', 'seller'], 'Prazen niz za geslo je zavrnjen.');

    $address = $db->prepare("INSERT INTO customers (user_id, street, house_number, postal_code)
                             VALUES (?, 'Šolska ulica', '12a', ?)");
    $address->execute([$customer, '1000']);
    expectError(1452, $address, [$second, '9999'], 'Poštna številka mora obstajati v šifrantu.');
    $address->execute([$second, '2000']);

    $coffee = $db->query("SELECT id, name, price_eur FROM coffees WHERE slug = 'illy-classico-espresso-250'")->fetch();
    $item = $db->prepare('INSERT INTO cart_items (customer_id, coffee_id, quantity) VALUES (?, ?, ?)');
    $item->execute([$customer, $coffee['id'], 2]);
    $item->execute([$second, $coffee['id'], 1]);
    expectError(1062, $item, [$customer, $coffee['id'], 1], 'Ista kava je v košarici kupca samo enkrat.');
    $quantity = $db->prepare('UPDATE cart_items SET quantity = ? WHERE customer_id = ?');
    expectError(3819, $quantity, [0, $customer], 'Količina nič je zavrnjena.');
    check($db->query('SELECT COUNT(*) FROM orders')->fetchColumn() === 0, 'Vnos v košarico ne ustvari naročila.');

    $order = $db->prepare("INSERT INTO orders (customer_id, delivery_name, delivery_street,
                           delivery_house_number, delivery_postal_code)
                           SELECT u.id, CONCAT(u.first_name, ' ', u.last_name), c.street, c.house_number, c.postal_code
                           FROM users u JOIN customers c ON c.user_id = u.id WHERE u.id = ?");
    $order->execute([$customer]);
    $line = $db->prepare('INSERT INTO order_items (order_id, coffee_id, coffee_name, unit_price_eur, quantity)
                          VALUES (?, ?, ?, ?, ?)');
    $line->execute([$db->lastInsertId(), $coffee['id'], $coffee['name'], $coffee['price_eur'], 2]);
    $invalidPost = $db->prepare('UPDATE orders SET delivery_postal_code = ? WHERE customer_id = ?');
    expectError(1452, $invalidPost, ['9999', $customer], 'Pošta dostave mora obstajati v šifrantu.');
    $db->exec("UPDATE coffees SET price_eur = 15, active = 0 WHERE slug = 'illy-classico-espresso-250'");
    $db->prepare("UPDATE customers SET house_number = '4' WHERE user_id = ?")->execute([$customer]);
    $saved = $db->query('SELECT status, delivery_name, delivery_house_number, unit_price_eur * quantity AS total
                         FROM orders JOIN order_items ON orders.id = order_items.order_id')->fetch();
    check($saved['status'] === 'pending', 'Novo naročilo je neobdelano.');
    check($saved['delivery_name'] === 'Živa Čuk' && $saved['delivery_house_number'] === '12a',
        'Šumniki in prvotni naslov so ohranjeni.');
    check($saved['total'] === '19.80', 'Po spremembi cene in deaktivaciji ostane znesek 19,80 EUR.');
} finally {
    $db->rollBack();
}
check($db->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0, 'Povrnitev transakcije odstrani testne račune.');
