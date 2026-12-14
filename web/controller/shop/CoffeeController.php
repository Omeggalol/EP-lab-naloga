<?php

declare(strict_types=1);

final class CoffeeController
{
    public static function home(): void
    {
        require __DIR__ . '/../../view/shop/home.php';
    }
}
