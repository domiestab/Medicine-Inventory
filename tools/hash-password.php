<?php
declare(strict_types=1);

/**
 * Generate a bcrypt hash for ADMIN_PASSWORD_HASH.
 *
 * Usage:
 *   php tools/hash-password.php "your strong password"
 *   php tools/hash-password.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

$password = $argv[1] ?? '';

if ($password === '') {
    fwrite(STDOUT, 'Password: ');
    $line = fgets(STDIN);
    $password = $line === false ? '' : trim($line);
}

if ($password === '') {
    fwrite(STDERR, "No password supplied.\n");
    exit(1);
}

if (strlen($password) < 12) {
    fwrite(STDERR, "Use at least 12 characters for the admin password.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);

if ($hash === false) {
    fwrite(STDERR, "Could not create the password hash.\n");
    exit(1);
}

fwrite(STDOUT, "Password hash:\n" . $hash . "\n\n");
fwrite(STDOUT, "Add it to .env or the Render dashboard, wrapped in single quotes:\n");
fwrite(STDOUT, "ADMIN_PASSWORD_HASH='" . $hash . "'\n");
