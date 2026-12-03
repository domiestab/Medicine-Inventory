<?php
declare(strict_types=1);

/**
 * Authentication for four kinds of visitors:
 *
 *  - admin:  the single administrator configured through environment variables
 *  - staff:  accounts created by the administrator and stored in the database
 *  - user:   self-registered accounts that can view the inventory
 *  - guest:  a read-only session that can browse the inventory
 *
 * No plaintext password is stored in the repository or the database.
 */

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCK_SECONDS = 60;
const ROLE_ADMIN = 'admin';
const ROLE_STAFF = 'staff';
const ROLE_USER = 'user';
const ROLE_GUEST = 'guest';
const ROLE_PENDING = 'pending';

// Built-in administrator credentials. The password is stored only as a
// bcrypt hash. Setting both environment variables adds a second admin login.
const DEFAULT_ADMIN_USERNAME = 'doms212';
const DEFAULT_ADMIN_PASSWORD_HASH = '$2y$10$raET9xmJ4/c536DXFjp5HeAxKjirY4d8JcW6qiguG0wdASvihms/.';

function admin_credentials_match(string $username, string $password): bool
{
    $username = normalize_username($username);

    if (hash_equals(DEFAULT_ADMIN_USERNAME, $username)
        && password_verify($password, DEFAULT_ADMIN_PASSWORD_HASH)) {
        return true;
    }

    // An environment admin remains valid alongside the built-in account.
    $envUsername = normalize_username((string) env('ADMIN_USERNAME', ''));
    $envHash = trim((string) env('ADMIN_PASSWORD_HASH', ''));

    return $envUsername !== ''
        && $envHash !== ''
        && hash_equals($envUsername, $username)
        && password_verify($password, $envHash);
}

function login_configured(): bool
{
    return true;
}

function is_logged_in(): bool
{
    return ($_SESSION['auth_authenticated'] ?? false) === true;
}

function current_user(): ?string
{
    if (!is_logged_in()) {
        return null;
    }

    $username = $_SESSION['auth_username'] ?? null;
    return is_string($username) ? $username : null;
}

function current_role(): ?string
{
    if (!is_logged_in()) {
        return null;
    }

    $role = $_SESSION['auth_role'] ?? null;
    return is_string($role) ? $role : null;
}

function is_guest(): bool
{
    return current_role() === ROLE_GUEST;
}

function is_admin(): bool
{
    return current_role() === ROLE_ADMIN;
}

function is_staff(): bool
{
    return current_role() === ROLE_STAFF;
}

function is_user(): bool
{
    return current_role() === ROLE_USER;
}

/**
 * Staff and admin accounts may change inventory records. Users and guests
 * may only read.
 */
function can_manage_inventory(): bool
{
    return in_array(current_role(), [ROLE_ADMIN, ROLE_STAFF], true);
}

function role_label(?string $role = null): string
{
    $role = $role ?? current_role();

    return match ($role) {
        ROLE_ADMIN => 'Administrator',
        ROLE_STAFF => 'Staff',
        ROLE_USER => 'User',
        ROLE_GUEST => 'Guest',
        ROLE_PENDING => 'User',
        default => 'Visitor',
    };
}

function start_authenticated_session(string $username, string $role): void
{
    session_regenerate_id(true);
    $_SESSION['auth_authenticated'] = true;
    $_SESSION['auth_username'] = $username;
    $_SESSION['auth_role'] = $role;
    unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
}

function require_login(): void
{
    if (is_logged_in()) {
        return;
    }

    flash('info', 'Please sign in or continue as a guest to view the medicine inventory.');
    redirect('login.php');
}

/**
 * Require an account that is allowed to change inventory records.
 */
function require_editor(): void
{
    if (!is_logged_in()) {
        flash('info', 'Sign in with a staff account to manage medicines.');
        redirect('login.php');
    }

    if (!can_manage_inventory()) {
        render_error_page(
            403,
            'Read-only access',
            'User and guest accounts can browse the inventory but cannot add, edit or delete medicines. Sign in as staff to make changes.',
            null,
            true
        );
        exit;
    }
}

/**
 * Require the environment administrator for account management.
 */
function require_admin(): void
{
    if (!is_logged_in()) {
        flash('info', 'Sign in as the administrator to manage accounts.');
        redirect('login.php');
    }

    if (!is_admin()) {
        render_error_page(
            403,
            'Administrator access only',
            'Only the administrator can manage staff and user accounts.',
            null,
            true
        );
        exit;
    }
}

/**
 * Attempt a login for the built-in/environment admin or a database-backed
 * account. The stored role decides whether the session can manage inventory.
 * Returns an error message, or null on success.
 */
function attempt_login(string $username, string $password): ?string
{
    $lockedUntil = (int) ($_SESSION['login_locked_until'] ?? 0);
    if ($lockedUntil > time()) {
        $seconds = $lockedUntil - time();
        return 'Too many failed attempts. Please try again in ' . $seconds . ' second' . ($seconds === 1 ? '' : 's') . '.';
    }

    // A valid bcrypt hash keeps timing comparable when the username is unknown.
    $dummyHash = '$2y$10$7EqJtq98hPqEX7fNZaFWoO5u5K5Q0G6c1b7JvQ7j8sB3x1o5T8y1u';

    $user = find_user_by_username($username);
    $accountHash = is_array($user) ? (string) ($user['password_hash'] ?? '') : '';

    if (admin_credentials_match($username, $password)) {
        start_authenticated_session($username, ROLE_ADMIN);
        return null;
    }

    if (is_array($user) && $accountHash !== '' && password_verify($password, $accountHash)) {
        $role = strtolower((string) ($user['role'] ?? ''));

        // Older registrations started as 'pending'. They are user accounts now.
        if ($role === ROLE_PENDING) {
            promote_pending_user((int) ($user['id'] ?? 0));
            $role = ROLE_USER;
        }

        if (!in_array($role, [ROLE_STAFF, ROLE_USER], true)) {
            return 'This account is disabled. Contact the administrator.';
        }

        start_authenticated_session((string) $user['username'], $role);
        return null;
    }

    // Spend the same time on unknown usernames as on known ones.
    if (!is_array($user)) {
        password_verify($password, $dummyHash);
    }

    $attempts = (int) ($_SESSION['login_attempts'] ?? 0) + 1;

    if ($attempts >= LOGIN_MAX_ATTEMPTS) {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['login_locked_until'] = time() + LOGIN_LOCK_SECONDS;
        return 'Too many failed attempts. Please try again in ' . LOGIN_LOCK_SECONDS . ' seconds.';
    }

    $_SESSION['login_attempts'] = $attempts;
    return 'Invalid username or password.';
}

function login_as_guest(): void
{
    start_authenticated_session('Guest', ROLE_GUEST);
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]
        );
    }

    session_destroy();
}
