<?php

require_once __DIR__ . '/AbstractDB.php';

class CoffeeDB extends AbstractDB {

    public const ROASTS = ['svetlo' => 'Svetlo', 'srednje' => 'Srednje', 'temno' => 'Temno'];
    public const SORTS = [
        'default' => 'Privzeto',
        'low' => 'Najnižja cena',
        'high' => 'Najvišja cena',
        'name' => 'Ime od A do Ž',
    ];

    public static function getAll($query = '', $roast = '', $sort = 'default') {
        // Ocene združimo po kavi. Dodatne slike ne povečajo števila ocen.
        $sql = "SELECT c.id, c.slug, c.name, c.origin, c.roast, c.weight_grams, c.price_eur,
                       i.path, i.alt_text, AVG(r.score) AS average_score, COUNT(r.score) AS rating_count
                FROM coffees c
                LEFT JOIN images i ON i.id = (
                    SELECT id FROM images WHERE coffee_id = c.id ORDER BY position LIMIT 1
                )
                LEFT JOIN ratings r ON r.coffee_id = c.id
                WHERE c.active = 1";
        $params = [];
        if ($roast !== '') {
            $sql .= ' AND c.roast = :roast';
            $params['roast'] = $roast;
        }

        // Primer »lavazza -forte« zahteva prvo besedo in izključi drugo.
        $terms = preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($terms as $index => $term) {
            $exclude = str_starts_with($term, '-');
            if ($exclude) {
                $term = substr($term, 1);
            }
            if ($term === '') {
                continue;
            }
            $operator = $exclude ? 'NOT LIKE' : 'LIKE';
            $key = 'term' . $index;
            $sql .= " AND CONCAT_WS(' ', c.name, c.origin, c.roast, c.description) $operator :$key ESCAPE '!'";
            $params[$key] = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }

        $sql .= ' GROUP BY c.id, i.id ORDER BY ' . match ($sort) {
            'low' => 'c.price_eur ASC, c.id',
            'high' => 'c.price_eur DESC, c.id',
            'name' => 'c.name, c.id',
            default => 'i.id IS NULL, c.id',
        };
        return parent::query($sql, $params);
    }

    public static function get($slug) {
        $coffees = parent::query(
            'SELECT c.*, AVG(r.score) AS average_score, COUNT(r.score) AS rating_count
             FROM coffees c LEFT JOIN ratings r ON r.coffee_id = c.id
             WHERE c.slug = :slug AND c.active = 1
             GROUP BY c.id',
            ['slug' => $slug]
        );
        if (empty($coffees)) {
            return null;
        }

        $coffee = $coffees[0];
        $coffee['images'] = parent::query(
            'SELECT path, alt_text FROM images WHERE coffee_id = :id ORDER BY position',
            ['id' => $coffee['id']]
        );
        return $coffee;
    }

    public static function getById($id) {
        $rows = parent::query(
            'SELECT slug FROM coffees WHERE id = :id AND active = 1',
            ['id' => $id]
        );

        if (empty($rows)) {
            return null;
        }

        return self::get($rows[0]['slug']);
    }
}
