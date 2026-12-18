<?php

require_once __DIR__ . '/AbstractDB.php';

class RatingDB extends AbstractDB {

    public static function get($customerId, $coffeeId) {
        $rows = parent::query(
            'SELECT score FROM ratings WHERE customer_id = :customer AND coffee_id = :coffee',
            ['customer' => $customerId, 'coffee' => $coffeeId]
        );
        return $rows[0]['score'] ?? null;
    }

    public static function save($customerId, $coffeeId, $score) {
        // Sestavljeni ključ (customer_id, coffee_id) prepreči podvojene glasove.
        // Ob zapisu še enkrat preverimo, ali sta stranka in kava aktivni.
        parent::modify(
            "INSERT INTO ratings (customer_id, coffee_id, score)
             SELECT u.id, c.id, :score FROM users u JOIN coffees c ON c.id = :coffee
             WHERE u.id = :customer AND u.role = 'customer' AND u.active = 1 AND c.active = 1
             ON DUPLICATE KEY UPDATE score = :new_score",
            ['customer' => $customerId, 'coffee' => $coffeeId, 'score' => $score, 'new_score' => $score]
        );
    }
}
