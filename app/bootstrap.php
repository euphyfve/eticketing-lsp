<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('PUBLIC_ROOT', APP_ROOT . '/public');
define('STORAGE_ROOT', APP_ROOT . '/storage');

load_env_file(APP_ROOT . '/.env');

$config = require APP_ROOT . '/app/config.php';

date_default_timezone_set($config['app']['timezone']);

if (session_status() !== PHP_SESSION_ACTIVE) {
    bootstrap_session_path();
    session_start();
}

require APP_ROOT . '/app/Support/helpers.php';
require APP_ROOT . '/app/Support/Database.php';
require APP_ROOT . '/app/Support/Auth.php';

function load_env_file(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (str_starts_with($line, 'export ')) {
            $line = substr($line, 7);
        }

        [$name, $value] = array_pad(explode('=', $line, 2), 2, '');
        $name = trim($name);
        if ($name === '' || getenv($name) !== false) {
            continue;
        }

        $normalizedValue = normalize_env_value($value);

        putenv($name . '=' . $normalizedValue);
        $_ENV[$name] = $normalizedValue;
        $_SERVER[$name] = $normalizedValue;
    }
}

function normalize_env_value(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    $isDoubleQuoted = $value[0] === '"' && str_ends_with($value, '"');
    $isSingleQuoted = $value[0] === "'" && str_ends_with($value, "'");

    if ($isDoubleQuoted || $isSingleQuoted) {
        return substr($value, 1, -1);
    }

    return $value;
}

function bootstrap_session_path(): void
{
    $configuredPath = resolve_session_path(session_save_path());

    if ($configuredPath !== '' && is_dir($configuredPath) && is_writable($configuredPath)) {
        return;
    }

    $fallbackPath = STORAGE_ROOT . '/sessions';
    if (!is_dir($fallbackPath) && !mkdir($fallbackPath, 0777, true) && !is_dir($fallbackPath)) {
        return;
    }

    session_save_path($fallbackPath);
}

function resolve_session_path(string $value): string
{
    if ($value === '') {
        return '';
    }

    $segments = explode(';', $value);

    return trim((string) end($segments));
}
