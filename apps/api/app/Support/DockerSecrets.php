<?php

namespace App\Support;

use RuntimeException;

/**
 * Produção usa Docker secrets: X_FILE=/run/secrets/x vira X com o conteúdo do arquivo.
 * Roda antes do .env/config; o valor nunca entra em mensagem de erro.
 */
class DockerSecrets
{
    public static function load(): void
    {
        foreach (getenv() as $key => $path) {
            if (! str_ends_with($key, '_FILE') || $key === '_FILE') {
                continue;
            }
            $name = substr($key, 0, -5);

            if (getenv($name) !== false) {
                throw new RuntimeException("{$name} and {$key} are both set; use only one.");
            }
            if (! is_file($path) || ! is_readable($path)) {
                throw new RuntimeException("{$key} points to {$path}, which is missing or unreadable.");
            }

            $value = rtrim((string) file_get_contents($path), "\r\n");
            putenv("{$name}={$value}");
            $_ENV[$name] = $_SERVER[$name] = $value;
        }
    }
}
