<?php

declare(strict_types=1);

require_once __DIR__ . '/DB.php';

final class CoffeeDB
{
    public const ROASTS = ['svetlo' => 'Svetlo', 'srednje' => 'Srednje', 'temno' => 'Temno'];
    public const SORTS = [
        'default' => 'Privzeto',
        'low' => 'Najnižja cena',
        'high' => 'Najvišja cena',
        'name' => 'Ime od A do Ž',
    ];

    public static function getAll(string $query, string $roast, string $sort): array
    {
        // Za kartico izberemo prvo sliko. Tako dobimo eno vrstico na kavo.
        $sql = "SELECT c.id, c.slug, c.name, c.origin, c.roast, c.weight_grams, c.price_eur,
                       i.path, i.alt_text
                FROM coffees c
                LEFT JOIN images i ON i.id = (
                    SELECT id FROM images WHERE coffee_id = c.id ORDER BY position LIMIT 1
                )
                WHERE c.active = 1";
        $params = [];
        if ($roast !== '') {
            $sql .= ' AND c.roast = ?';
            $params[] = $roast;
        }

        // Primer »lavazza -forte« zahteva prvo besedo in izključi drugo.
        $terms = preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($terms as $term) {
            $exclude = str_starts_with($term, '-');
            if ($exclude) {
                $term = substr($term, 1);
            }
            if ($term === '') {
                continue;
            }
            $operator = $exclude ? 'NOT LIKE' : 'LIKE';
            $sql .= " AND CONCAT_WS(' ', c.name, c.origin, c.roast, c.description) $operator ? ESCAPE '!'";
            $params[] = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }

        $sql .= ' ORDER BY ' . match ($sort) {
            'low' => 'c.price_eur ASC, c.id',
            'high' => 'c.price_eur DESC, c.id',
            'name' => 'c.name, c.id',
            default => 'i.id IS NULL, c.id',
        };
        $statement = DB::getInstance()->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public static function get(string $slug): ?array
    {
        $db = DB::getInstance();
        $statement = $db->prepare('SELECT * FROM coffees WHERE slug = ? AND active = 1');
        $statement->execute([$slug]);
        $coffee = $statement->fetch();
        if (!$coffee) {
            return null;
        }
        $images = $db->prepare('SELECT path, alt_text FROM images WHERE coffee_id = ? ORDER BY position');
        $images->execute([$coffee['id']]);
        $coffee['images'] = $images->fetchAll();
        return $coffee;
    }
}
