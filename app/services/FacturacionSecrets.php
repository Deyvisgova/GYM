<?php

final class FacturacionSecrets
{
    private const CIPHER = 'aes-256-gcm';

    public static function encrypt(string $plain): string
    {
        if ($plain === '') return '';
        $iv = random_bytes(12); $tag = '';
        $encrypted = openssl_encrypt($plain, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($encrypted === false) throw new RuntimeException('No se pudo cifrar la credencial.');
        return base64_encode($iv . $tag . $encrypted);
    }

    public static function decrypt(?string $payload): string
    {
        if (!$payload) return '';
        $raw = base64_decode($payload, true);
        if ($raw === false || strlen($raw) < 29) throw new RuntimeException('Credencial cifrada invalida.');
        $plain = openssl_decrypt(substr($raw, 28), self::CIPHER, self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        if ($plain === false) throw new RuntimeException('No se pudo descifrar la credencial.');
        return $plain;
    }

    public static function storagePath(string $child = ''): string
    {
        $base = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'facturacion';
        if (!is_dir($base) && !mkdir($base, 0700, true) && !is_dir($base)) throw new RuntimeException('No se pudo crear el almacenamiento seguro.');
        return $child === '' ? $base : $base . DIRECTORY_SEPARATOR . ltrim($child, '\\/');
    }

    private static function key(): string
    {
        $path = self::storagePath('app.key');
        if (!is_file($path)) {
            if (@file_put_contents($path, base64_encode(random_bytes(32)), LOCK_EX) === false) throw new RuntimeException('No se pudo crear la clave local.');
            @chmod($path, 0600);
        }
        $key = base64_decode(trim((string)file_get_contents($path)), true);
        if ($key === false || strlen($key) !== 32) throw new RuntimeException('La clave local no es valida.');
        return $key;
    }
}
