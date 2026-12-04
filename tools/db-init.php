<?php
declare(strict_types=1);

/**
 * Initialise the database schema from the command line.
 *
 * Usage:
 *   php tools/db-init.php            Create tables and indexes.
 *   php tools/db-init.php --seed     Also load demo data when the table is empty.
 *
 * Safe to run more than once: schema statements use IF NOT EXISTS and seed data
 * is only inserted into an empty table.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

/**
 * @return array<int, string>
 */
function split_sql_statements(string $sql): array
{
    $lines = preg_split('/\R/', $sql) ?: [];
    $kept = [];

    foreach ($lines as $line) {
        $trimmed = ltrim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }
        $kept[] = $line;
    }

    $statements = [];
    foreach (explode(';', implode("\n", $kept)) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $statements[] = $statement;
        }
    }

    return $statements;
}

function run_sql_file(PDO $pdo, string $path, string $label): int
{
    if (!is_file($path) || !is_readable($path)) {
        throw new RuntimeException('SQL file not found: ' . $path);
    }

    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Could not read SQL file: ' . $path);
    }

    $statements = split_sql_statements($sql);

    foreach ($statements as $index => $statement) {
        try {
            $pdo->exec($statement);
        } catch (PDOException $exception) {
            throw new RuntimeException(
                sprintf('%s failed at statement %d: %s', $label, $index + 1, $exception->getMessage()),
                0,
                $exception
            );
        }
    }

    return count($statements);
}

/**
 * Add the optional medicine image column to databases created before photos
 * were supported. Existing rows and values are left untouched.
 *
 * @return bool True when the column was added by this run.
 */
function ensure_medicine_image_column(PDO $pdo, string $driver): bool
{
    $schemaExpression = $driver === 'pgsql' ? 'current_schema()' : 'DATABASE()';
    $check = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = ' . $schemaExpression . '
           AND table_name = :table_name
           AND column_name = :column_name'
    );
    $check->execute(['table_name' => 'medicines', 'column_name' => 'image']);

    if ((int) $check->fetchColumn() > 0) {
        return false;
    }

    $pdo->exec('ALTER TABLE medicines ADD COLUMN image VARCHAR(255) NULL');
    return true;
}

try {
    $driver = db_driver();
    $pdo = db();

    $schemaFile = $driver === 'pgsql' ? 'postgresql.sql' : 'mysql.sql';
    $seedFile = $driver === 'pgsql' ? 'seed-postgresql.sql' : 'seed-mysql.sql';

    $schemaPath = BASE_PATH . '/database/' . $schemaFile;
    $count = run_sql_file($pdo, $schemaPath, 'Schema');

    fwrite(STDOUT, sprintf("Schema ready (%s): %d statements from %s\n", $driver, $count, $schemaFile));

    if (ensure_medicine_image_column($pdo, $driver)) {
        fwrite(STDOUT, "Added optional medicines.image column; existing records were kept.\n");
    }

    // One-way, idempotent migration for registrations created before accounts
    // became immediate Users. Only role='pending' rows are touched; admin,
    // staff, user and any other existing accounts keep their data and role.
    $converted = migrate_pending_users();
    if ($converted > 0) {
        fwrite(STDOUT, sprintf("Converted %d pending account(s) to User.\n", $converted));
    }

    $seedRequested = in_array('--seed', $argv, true);

    if ($seedRequested) {
        $existing = (int) $pdo->query('SELECT COUNT(*) FROM medicines')->fetchColumn();

        if ($existing > 0) {
            fwrite(STDOUT, "Seed skipped: medicines table already has {$existing} row(s).\n");
        } else {
            $seedCount = run_sql_file($pdo, BASE_PATH . '/database/' . $seedFile, 'Seed');
            fwrite(STDOUT, sprintf("Demo data inserted: %d statement(s) from %s\n", $seedCount, $seedFile));
        }
    }

    fwrite(STDOUT, "Done.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'Database init failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
