<?php
declare(strict_types=1);

/**
 * Application configuration and environment loading.
 *
 * Settings come from real environment variables first, then from the
 * project .env file (which is git-ignored). Nothing secret belongs here.
 */

const MEDICINE_CATEGORIES = [
    'Analgesic',
    'Antibiotic',
    'Antihistamine',
    'Antiviral',
    'Cardiovascular',
    'Dermatology',
    'Diabetes',
    'Gastrointestinal',
    'Respiratory',
    'Vitamin & Supplement',
    'Other',
];

/**
 * Read a KEY=VALUE file into the process environment without overwriting
 * values that were already supplied by the host (for example Render).
 */
function load_env(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $index => $line) {
        if ($index === 0) {
            $line = preg_replace('/^\xEF\xBB\xBF/', '', $line) ?? $line;
        }

        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (str_starts_with($line, 'export ')) {
            $line = trim(substr($line, 7));
        }

        if (!str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        if ($key === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
            continue;
        }

        if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
            $quote = $value[0];
            if (strlen($value) >= 2 && str_ends_with($value, $quote)) {
                $value = substr($value, 1, -1);
            }
        }

        if (getenv($key) !== false || isset($_ENV[$key])) {
            continue;
        }

        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
    }
}

/**
 * Fetch a configuration value, falling back to the given default.
 */
function env(string $key, ?string $default = null): ?string
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

    if ($value === false || $value === null) {
        return $default;
    }

    return (string) $value;
}

function app_env(): string
{
    return strtolower(env('APP_ENV', 'production') ?? 'production');
}

function is_local_env(): bool
{
    return in_array(app_env(), ['local', 'development', 'dev', 'testing'], true);
}
