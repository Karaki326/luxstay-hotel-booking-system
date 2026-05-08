<?php

if (!function_exists('load_env_file')) {
    /**
     * Load simple KEY=VALUE pairs from a .env file.
     */
    function load_env_file(string $path): void
    {
        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$name, $value] = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);

            if ($name === '') {
                continue;
            }

            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
            putenv($name . '=' . $value);
        }
    }
}

load_env_file(dirname(__DIR__) . '/.env');

if (!function_exists('env_value')) {
    function env_value(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        return ($value === false || $value === null || $value === '') ? $default : $value;
    }
}

defined('APP_ENV')         || define('APP_ENV',         (string) env_value('APP_ENV', 'development'));
defined('APP_DEBUG')       || define('APP_DEBUG',       filter_var((string) env_value('APP_DEBUG', '1'), FILTER_VALIDATE_BOOL));
defined('DB_HOST')         || define('DB_HOST',         (string) env_value('DB_HOST', 'localhost'));
defined('DB_NAME')         || define('DB_NAME',         (string) env_value('DB_NAME', 'luxstay'));
defined('DB_USER')         || define('DB_USER',         (string) env_value('DB_USER', 'root'));
defined('DB_PASS')         || define('DB_PASS',         (string) env_value('DB_PASS', ''));
defined('DB_CHARSET')      || define('DB_CHARSET',      (string) env_value('DB_CHARSET', 'utf8mb4'));
defined('SMTP_HOST')       || define('SMTP_HOST',       (string) env_value('SMTP_HOST', 'smtp.gmail.com'));
defined('SMTP_PORT')       || define('SMTP_PORT',       (int) env_value('SMTP_PORT', 587));
defined('SMTP_USER')       || define('SMTP_USER',       (string) env_value('SMTP_USER', ''));
defined('SMTP_PASS')       || define('SMTP_PASS',       (string) env_value('SMTP_PASS', ''));
defined('SMTP_FROM_NAME')  || define('SMTP_FROM_NAME',  (string) env_value('SMTP_FROM_NAME', 'LuxStay Hotel'));
defined('BASE_URL')        || define('BASE_URL',        rtrim((string) env_value('BASE_URL', '/luxstay'), '/'));
defined('BASE_PATH')       || define('BASE_PATH',       dirname(__DIR__));
defined('UPLOAD_PATH')     || define('UPLOAD_PATH',     BASE_PATH . '/assets/uploads/rooms/');
defined('HOTEL_UPLOAD_PATH') || define('HOTEL_UPLOAD_PATH', BASE_PATH . '/assets/uploads/hotels/');
defined('SESSION_TIMEOUT') || define('SESSION_TIMEOUT', (int) env_value('SESSION_TIMEOUT', 1800));
defined('APP_LOG_PATH')    || define('APP_LOG_PATH',    BASE_PATH . '/logs/app.log');

if (!function_exists('ensure_directory')) {
    function ensure_directory(string $dir): void
    {
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }
}

ensure_directory(dirname(APP_LOG_PATH));
ensure_directory(UPLOAD_PATH);
ensure_directory(HOTEL_UPLOAD_PATH);

if (!function_exists('uploaded_image_url')) {
    function uploaded_image_url(?string $image, string $type, ?string $fallback = null): ?string
    {
        $image = trim((string) $image);
        if ($image === '') {
            return $fallback;
        }

        if (preg_match('#^https?://#i', $image) || str_starts_with($image, BASE_URL . '/')) {
            return $image;
        }

        $dir = $type === 'hotel' ? 'hotels' : 'rooms';
        $basePath = $type === 'hotel' ? HOTEL_UPLOAD_PATH : UPLOAD_PATH;
        $filename = basename(str_replace('\\', '/', $image));

        if ($filename === '' || !is_file(rtrim($basePath, '/\\') . DIRECTORY_SEPARATOR . $filename)) {
            return $fallback;
        }

        return BASE_URL . '/assets/uploads/' . $dir . '/' . rawurlencode($filename);
    }
}

if (!function_exists('app_log')) {
    function app_log(string $level, string $message, array $context = []): void
    {
        $entry = [
            'time' => date('c'),
            'level' => strtoupper($level),
            'message' => $message,
            'context' => $context,
        ];

        error_log(json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, 3, APP_LOG_PATH);
    }
}

if (!function_exists('app_log_exception')) {
    function app_log_exception(Throwable $e, string $message = 'Unhandled exception', array $context = []): void
    {
        app_log('error', $message, $context + [
            'exception' => get_class($e),
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);
    }
}

if (!function_exists('resolve_app_redirect')) {
    function resolve_app_redirect(?string $candidate, string $fallback): string
    {
        $fallback = str_starts_with($fallback, '/') ? $fallback : '/' . ltrim($fallback, '/');

        if ($candidate === null || trim($candidate) === '') {
            return $fallback;
        }

        $candidate = trim($candidate);
        $path = parse_url($candidate, PHP_URL_PATH);
        $query = parse_url($candidate, PHP_URL_QUERY);

        if ($path === false || $path === null || $path === '') {
            return $fallback;
        }

        if (!str_starts_with($path, BASE_URL . '/') && $path !== BASE_URL) {
            return $fallback;
        }

        return $query ? $path . '?' . $query : $path;
    }
}

if (!function_exists('redirect_to')) {
    function redirect_to(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }
}

if (!function_exists('get_pdo')) {
    function get_pdo(): PDO
    {
        static $pdo = null;

        if ($pdo === null) {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            try {
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                app_log_exception($e, 'Database connection failed');
                http_response_code(500);
                header('Content-Type: text/plain; charset=UTF-8');
                exit('Database connection failed.');
            }
        }

        return $pdo;
    }
}
