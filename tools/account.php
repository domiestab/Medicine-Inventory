<?php
declare(strict_types=1);

/**
 * Account helper for local use, where a shell is available.
 *
 * Usage:
 *   php tools/account.php list
 *   php tools/account.php create-staff <username>
 *   php tools/account.php reset-password <username>
 *   php tools/account.php migrate-pending
 *
 * Passwords are prompted without echo where the terminal supports it. You can
 * also set ACCOUNT_PASSWORD for scripted local use; avoid leaving it in shell
 * history or shared environment files.
 *
 * On Render, use the Accounts page after signing in as the administrator.
 * To reset the administrator password, run tools/hash-password.php locally and
 * update ADMIN_PASSWORD_HASH in the Render dashboard.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

function prompt_password(string $label): string
{
    $fromEnv = getenv('ACCOUNT_PASSWORD');
    if (is_string($fromEnv) && $fromEnv !== '') {
        return $fromEnv;
    }

    fwrite(STDOUT, $label . ': ');
    $stty = trim((string) shell_exec('stty -g 2>/dev/null'));

    if ($stty !== '') {
        shell_exec('stty -echo');
    }

    $line = fgets(STDIN);

    if ($stty !== '') {
        shell_exec('stty ' . escapeshellarg($stty));
    }

    fwrite(STDOUT, PHP_EOL);

    return $line === false ? '' : rtrim($line, "\r\n");
}

function fail(string $message): never
{
    fwrite(STDERR, 'Error: ' . $message . PHP_EOL);
    exit(1);
}

$command = $argv[1] ?? 'help';
$username = $argv[2] ?? '';

try {
    switch ($command) {
        case 'list':
            $accounts = list_accounts();

            if ($accounts === []) {
                fwrite(STDOUT, "No staff or user accounts found.\n");
                break;
            }

            fwrite(STDOUT, "ID\tROLE\tUSERNAME\tCREATED\n");
            foreach ($accounts as $account) {
                fwrite(STDOUT, sprintf(
                    "%d\t%s\t%s\t%s\n",
                    (int) $account['id'],
                    (string) $account['role'],
                    (string) $account['username'],
                    (string) ($account['created_at'] ?? '')
                ));
            }
            break;

        case 'create-staff':
            if ($username === '') {
                fail('Usage: php tools/account.php create-staff <username>');
            }

            $password = prompt_password('New staff password');
            [$data, $errors] = validate_registration([
                'username' => $username,
                'password' => $password,
                'password_confirmation' => $password,
            ]);

            if ($errors !== []) {
                fail(implode(' ', $errors));
            }

            create_staff_account($data['username'], $data['password']);
            fwrite(STDOUT, 'Staff account created: ' . $data['username'] . PHP_EOL);
            break;

        case 'reset-password':
            if ($username === '') {
                fail('Usage: php tools/account.php reset-password <username>');
            }

            $account = find_user_by_username($username);
            if ($account === null) {
                fail('No account found with that username.');
            }

            $role = (string) ($account['role'] ?? '');
            if (!in_array($role, [ROLE_STAFF, ROLE_USER], true)) {
                fail('Only staff and user passwords can be reset here. Use ADMIN_PASSWORD_HASH for the administrator.');
            }

            $password = prompt_password('New password for ' . $account['username']);
            [$validated, $errors] = validate_password_reset([
                'password' => $password,
                'password_confirmation' => $password,
            ]);

            if ($errors !== []) {
                fail(implode(' ', $errors));
            }

            if (!reset_user_password((int) $account['id'], $validated)) {
                fail('The password could not be reset.');
            }

            fwrite(STDOUT, 'Password reset for: ' . $account['username'] . PHP_EOL);
            break;

        case 'migrate-pending':
            $converted = migrate_pending_users();
            fwrite(STDOUT, sprintf("Converted %d pending account(s) to User.\n", $converted));
            break;

        case 'help':
        default:
            fwrite(STDOUT, <<<'TEXT'
MediTrack account helper

  php tools/account.php list
  php tools/account.php create-staff <username>
  php tools/account.php reset-password <username>
  php tools/account.php migrate-pending

Staff accounts can be created here or from the administrator Accounts page.
Self-registration always creates a User account.
To change the administrator password, run:
  php tools/hash-password.php "a strong password"
and update ADMIN_PASSWORD_HASH in .env or the Render dashboard.

TEXT);
            break;
    }
} catch (Throwable $exception) {
    fail($exception->getMessage());
}
