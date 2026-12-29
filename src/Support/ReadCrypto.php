<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/** Reader chapter bodies are encrypted using a separately configured 32-byte key. */
final class ReadCrypto
{
    private static function key(): string
    {
        $envKey = getenv('READ_ENCRYPTION_KEY');
        $encoded = is_string($envKey) ? $envKey : '';
        $key = base64_decode($encoded, true);
        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('READ_ENCRYPTION_KEY noto‘g‘ri: 32 baytli base64 kalit kerak.');
        }
        return $key;
    }

    public static function encrypt(string $plaintext): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $encrypted = openssl_encrypt($plaintext, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($encrypted === false || strlen($tag) !== 16) {
            throw new RuntimeException('Matnni shifrlash bajarilmadi.');
        }
        return 'v1:' . base64_encode($iv . $tag . $encrypted);
    }

    public static function decrypt(string $payload): string
    {
        if (!str_starts_with($payload, 'v1:')) {
            throw new RuntimeException('Noma’lum matn shifrlash formati.');
        }
        $raw = base64_decode(substr($payload, 3), true);
        if ($raw === false || strlen($raw) < 28) {
            throw new RuntimeException('Shifrlangan ma’lumot buzilgan.');
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        if ($plain === false) {
            throw new RuntimeException('Matnni ochib bo‘lmadi. READ_ENCRYPTION_KEY ni tekshiring.');
        }
        return $plain;
    }
}
