<?php
declare(strict_types=1);

/**
 * PDO connection factory. Supports MySQL (local XAMPP) and PostgreSQL
 * (Render) through environment variables.
 */

/**
 * @return array{driver: string, dsn: string, user: string, password: string}
 */
function database_config(): array
{
    $url = env('DATABASE_URL', '');

    if ($url !== null && $url !== '') {
        $parts = parse_url($url);
        if ($parts === false || empty($parts['scheme'])) {
            throw new RuntimeException('DATABASE_URL is not a valid connection URL.');
        }

        $scheme = strtolower((string) $parts['scheme']);
        $driver = match ($scheme) {
            'postgres', 'postgresql', 'pgsql' => 'pgsql',
            'mysql' => 'mysql',
            default => throw new RuntimeException('Unsupported database scheme in DATABASE_URL: ' . $scheme),
        };

        $host = (string) ($parts['host'] ?? '127.0.0.1');
        $port = (int) ($parts['port'] ?? ($driver === 'pgsql' ? 5432 : 3306));
        $database = ltrim((string) ($parts['path'] ?? ''), '/');
        $user = rawurldecode((string) ($parts['user'] ?? ''));
        $password = rawurldecode((string) ($parts['pass'] ?? ''));

        if ($database === '') {
            throw new RuntimeException('DATABASE_URL does not include a database name.');
        }

        parse_str((string) ($parts['query'] ?? ''), $query);

        return build_database_config($driver, $host, $port, $database, $user, $password, $query);
    }

    $driver = strtolower(env('DB_DRIVER', 'mysql') ?? 'mysql');
    if (in_array($driver, ['postgres', 'postgresql'], true)) {
        $driver = 'pgsql';
    }

    if (!in_array($driver, ['mysql', 'pgsql'], true)) {
        throw new RuntimeException('DB_DRIVER must be either "mysql" or "pgsql".');
    }

    $host = env('DB_HOST', '127.0.0.1') ?? '127.0.0.1';
    $port = (int) (env('DB_PORT', $driver === 'pgsql' ? '5432' : '3306') ?? '3306');
    $database = env('DB_NAME', 'medicine_inventory') ?? 'medicine_inventory';
    $user = env('DB_USER', 'root') ?? 'root';
    $password = env('DB_PASSWORD', '') ?? '';
    $sslMode = env('DB_SSLMODE', '');

    $query = [];
    if ($sslMode !== null && $sslMode !== '') {
        $query['sslmode'] = $sslMode;
    }

    return build_database_config($driver, $host, $port, $database, $user, $password, $query);
}

/**
 * @param array<string, mixed> $query
 * @return array{driver: string, dsn: string, user: string, password: string}
 */
function build_database_config(
    string $driver,
    string $host,
    int $port,
    string $database,
    string $user,
    string $password,
    array $query
): array {
    if ($driver === 'pgsql') {
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;connect_timeout=10',
            $host,
            $port,
            $database
        );
        if (isset($query['sslmode']) && is_scalar($query['sslmode'])) {
            $sslMode = (string) $query['sslmode'];
            if (in_array($sslMode, ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full'], true)) {
                $dsn .= ';sslmode=' . $sslMode;
            }
        }
    } else {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $database
        );
    }

    return ['driver' => $driver, 'dsn' => $dsn, 'user' => $user, 'password' => $password];
}

function db_driver(): string
{
    return database_config()['driver'];
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = database_config();

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    if ($config['driver'] === 'mysql') {
        $options[PDO::ATTR_EMULATE_PREPARES] = false;
    }

    try {
        $pdo = new PDO($config['dsn'], $config['user'], $config['password'], $options);
    } catch (PDOException $exception) {
        error_log('[MediTrack] Database connection failed: ' . $exception->getMessage());
        throw new RuntimeException('Database connection failed. Check the database settings.', 0, $exception);
    }

    return $pdo;
}
