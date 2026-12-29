<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    public static function input(string $key, mixed $default = ''): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public static function int(string $key): int
    {
        return (int) self::input($key, 0);
    }
}
