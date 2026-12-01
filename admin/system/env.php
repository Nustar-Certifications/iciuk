<?php

/**
 * Load variables from project root .env (no Composer required).
 */
if (!function_exists('iciuk_load_env')) {
    function iciuk_load_env(): void
    {
        static $loaded = false;
        if ($loaded) {
            return;
        }
        $loaded = true;

        $root = dirname(__DIR__, 2);
        $envFile = $root . DIRECTORY_SEPARATOR . '.env';
        if (!is_readable($envFile)) {
            return;
        }

        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (strpos($line, '=') === false) {
                continue;
            }

            [$name, $value] = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);

            if ($name === '') {
                continue;
            }

            if (
                (strlen($value) >= 2)
                && (
                    ($value[0] === '"' && substr($value, -1) === '"')
                    || ($value[0] === "'" && substr($value, -1) === "'")
                )
            ) {
                $value = substr($value, 1, -1);
            }

            if (getenv($name) === false) {
                putenv("$name=$value");
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

if (!function_exists('env')) {
    function env(string $key, $default = null)
    {
        iciuk_load_env();

        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }

        $value = getenv($key);
        if ($value !== false) {
            return $value;
        }

        return $default;
    }
}

if (!function_exists('iciuk_is_https')) {
    function iciuk_is_https(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])
            && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_SSL'])
            && strtolower((string) $_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
            return true;
        }

        return false;
    }
}

if (!function_exists('iciuk_resolve_app_url')) {
    function iciuk_resolve_app_url(): string
    {
        $appUrl = env('APP_URL');
        if (!empty($appUrl)) {
            return rtrim($appUrl, '/') . '/';
        }

        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        if (stripos($host, 'localhost') !== false || strncmp($host, '127.0.0.1', 9) === 0) {
            return 'http://' . $host . '/iciuk/';
        }

        $scheme = iciuk_is_https() ? 'https' : 'http';

        return $scheme . '://' . $host . '/';
    }
}

iciuk_load_env();