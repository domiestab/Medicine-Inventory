<?php
declare(strict_types=1);

/**
 * Database-backed accounts.
 *
 * Self-registration always creates a read-only "user" account. Staff accounts
 * can only be created by the administrator, either from the Accounts page or
 * with tools/account.php. The single administrator still comes from the
 * environment and is never stored in the users table.
 */

function normalize_username(string $username): string
{
    return mb_strtolower(trim($username));
}

function find_user_by_username(string $username): ?array
{
    $username = normalize_username($username);
    if ($username === '') {
        return null;
    }

    try {
        $statement = db()->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
        $statement->execute(['username' => $username]);
        $user = $statement->fetch();
    } catch (PDOException $exception) {
        // Keep the environment admin able to sign in before the users table
        // has been created on a fresh database.
        error_log('[MediTrack] Could not read the users table: ' . $exception->getMessage());
        return null;
    }

    return is_array($user) ? $user : null;
}

function is_reserved_username(string $username): bool
{
    $username = normalize_username($username);

    if (in_array($username, ['admin', 'guest', 'root', DEFAULT_ADMIN_USERNAME], true)) {
        return true;
    }

    $envAdmin = normalize_username((string) env('ADMIN_USERNAME', ''));
    return $envAdmin !== '' && $username === $envAdmin;
}

/**
 * @return array{0: array{username: string, password: string, password_confirmation: string}, 1: array<string, string>}
 */
function validate_registration(array $input): array
{
    $data = [
        'username' => normalize_username(is_string($input['username'] ?? null) ? $input['username'] : ''),
        'password' => is_string($input['password'] ?? null) ? $input['password'] : '',
        'password_confirmation' => is_string($input['password_confirmation'] ?? null) ? $input['password_confirmation'] : '',
    ];

    $errors = [];

    if ($data['username'] === '') {
        $errors['username'] = 'Choose a username.';
    } elseif (!preg_match('/^[a-z0-9_]{3,30}$/', $data['username'])) {
        $errors['username'] = 'Use 3–30 lowercase letters, numbers or underscores.';
    } elseif (is_reserved_username($data['username'])) {
        $errors['username'] = 'That username is reserved for the administrator.';
    } elseif (find_user_by_username($data['username']) !== null) {
        $errors['username'] = 'That username is already taken.';
    }

    if ($data['password'] === '') {
        $errors['password'] = 'Choose a password.';
    } elseif (strlen($data['password']) < 8) {
        $errors['password'] = 'The password must be at least 8 characters.';
    } elseif (strlen($data['password']) > 72) {
        $errors['password'] = 'The password must be 72 characters or fewer.';
    }

    if ($data['password_confirmation'] === '') {
        $errors['password_confirmation'] = 'Repeat the password.';
    } elseif ($data['password_confirmation'] !== $data['password']) {
        $errors['password_confirmation'] = 'The passwords do not match.';
    }

    return [$data, $errors];
}

/**
 * @return array{0: string, 1: array<string, string>}
 */
function validate_password_reset(array $input): array
{
    $password = is_string($input['password'] ?? null) ? $input['password'] : '';
    $confirmation = is_string($input['password_confirmation'] ?? null) ? $input['password_confirmation'] : '';
    $errors = [];

    if ($password === '') {
        $errors['password'] = 'Enter a new password.';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'The password must be at least 8 characters.';
    } elseif (strlen($password) > 72) {
        $errors['password'] = 'The password must be 72 characters or fewer.';
    }

    if ($confirmation === '') {
        $errors['password_confirmation'] = 'Repeat the new password.';
    } elseif ($confirmation !== $password) {
        $errors['password_confirmation'] = 'The passwords do not match.';
    }

    return [$password, $errors];
}

/**
 * Self-registration entry point. The role is fixed here on the server, so a
 * posted "role=staff" or "role=admin" field can never elevate the account.
 */
function create_user(string $username, string $password): void
{
    create_account($username, $password, ROLE_USER);
}

/**
 * Administrator-only action. Callers must enforce require_admin() first.
 */
function create_staff_account(string $username, string $password): void
{
    create_account($username, $password, ROLE_STAFF);
}

function create_account(string $username, string $password, string $role): void
{
    if (!in_array($role, [ROLE_USER, ROLE_STAFF], true)) {
        throw new InvalidArgumentException('Only user or staff accounts can be created.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    if ($hash === false) {
        throw new RuntimeException('Could not create the account password hash.');
    }

    $statement = db()->prepare(
        'INSERT INTO users (username, password_hash, role)
         VALUES (:username, :password_hash, :role)'
    );

    $statement->execute([
        'username' => normalize_username($username),
        'password_hash' => $hash,
        'role' => $role,
    ]);
}

/**
 * @return array<int, array<string, mixed>>
 */
function list_accounts(): array
{
    try {
        $statement = db()->query(
            "SELECT id, username, role, created_at
             FROM users
             WHERE role IN ('staff', 'user')
             ORDER BY CASE WHEN role = 'staff' THEN 0 ELSE 1 END, username ASC"
        );
        $accounts = $statement->fetchAll();
    } catch (PDOException $exception) {
        error_log('[MediTrack] Could not list accounts: ' . $exception->getMessage());
        return [];
    }

    return is_array($accounts) ? $accounts : [];
}

/**
 * Reset a staff or user password. The environment administrator cannot be
 * changed here; change ADMIN_PASSWORD_HASH instead.
 */
function reset_user_password(int $id, string $password): bool
{
    if ($id <= 0) {
        return false;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    if ($hash === false) {
        throw new RuntimeException('Could not create the account password hash.');
    }

    $statement = db()->prepare(
        "UPDATE users
         SET password_hash = :password_hash
         WHERE id = :id AND role IN ('staff', 'user')"
    );
    $statement->execute([
        'password_hash' => $hash,
        'id' => $id,
    ]);

    return $statement->rowCount() > 0;
}

/**
 * Convert one old self-registered "pending" account into a User account.
 * Existing admin, staff and user rows are untouched.
 */
function promote_pending_user(int $id): bool
{
    if ($id <= 0) {
        return false;
    }

    $statement = db()->prepare(
        "UPDATE users SET role = :role WHERE id = :id AND role = 'pending'"
    );
    $statement->execute(['role' => ROLE_USER, 'id' => $id]);

    return $statement->rowCount() > 0;
}

/**
 * Convert every remaining pending registration to User. This is idempotent and
 * only affects rows whose role is still exactly 'pending'.
 */
function migrate_pending_users(): int
{
    try {
        $statement = db()->prepare(
            "UPDATE users SET role = :role WHERE role = 'pending'"
        );
        $statement->execute(['role' => ROLE_USER]);

        return $statement->rowCount();
    } catch (PDOException $exception) {
        error_log('[MediTrack] Could not convert pending accounts: ' . $exception->getMessage());
        return 0;
    }
}
