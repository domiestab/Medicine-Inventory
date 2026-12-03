<?php
declare(strict_types=1);

/**
 * Registered staff accounts. The single administrator still comes from the
 * environment, while staff accounts are stored in the database with bcrypt
 * password hashes.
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

    if (in_array($username, ['admin', 'guest', 'root'], true)) {
        return true;
    }

    $admin = normalize_username((string) env('ADMIN_USERNAME', ''));
    return $admin !== '' && $username === $admin;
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

function create_user(string $username, string $password): void
{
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
        'role' => ROLE_PENDING,
    ]);
}

/**
 * @return array<int, array<string, mixed>>
 */
function find_pending_users(): array
{
    try {
        $statement = db()->query(
            "SELECT id, username, created_at FROM users WHERE role = 'pending' ORDER BY created_at ASC, id ASC"
        );
        $users = $statement->fetchAll();
    } catch (PDOException $exception) {
        error_log('[MediTrack] Could not read pending accounts: ' . $exception->getMessage());
        return [];
    }

    return is_array($users) ? $users : [];
}

function count_pending_users(): int
{
    try {
        $statement = db()->query("SELECT COUNT(*) FROM users WHERE role = 'pending'");
        return (int) $statement->fetchColumn();
    } catch (PDOException $exception) {
        error_log('[MediTrack] Could not count pending accounts: ' . $exception->getMessage());
        return 0;
    }
}

/**
 * Promote a pending account to staff. Returns false when no pending account
 * with that id exists.
 */
function approve_user(int $id): bool
{
    $statement = db()->prepare(
        "UPDATE users SET role = :role WHERE id = :id AND role = 'pending'"
    );
    $statement->execute(['role' => ROLE_STAFF, 'id' => $id]);

    return $statement->rowCount() > 0;
}

/**
 * Remove a pending account. Approved staff accounts are never deleted here.
 */
function reject_user(int $id): bool
{
    $statement = db()->prepare(
        "DELETE FROM users WHERE id = :id AND role = 'pending'"
    );
    $statement->execute(['id' => $id]);

    return $statement->rowCount() > 0;
}
