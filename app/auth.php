<?php
declare(strict_types=1);

/**
 * Single-admin authentication. The username and password hash come from the
 * environment, so no credentials are stored in the repository or database.
 */

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCK_SECONDS = 60;

function login_configured(): bool
{
    $username = env('ADMIN_USERNAME', '');
    $hash = env('ADMIN_PASSWORD_HASH', '');

    return $username !== null && $username !== '' && $hash !== null && $hash !== '';
}

function is_logged_in(): bool
{
    return ($_SESSION['admin_authenticated'] ?? false) === true;
}

function current_admin(): ?string
{
    if (!is_logged_in()) {
        return null;
    }

    $username = $_SESSION['admin_username'] ?? null;
    return is_string($username) ? $username : null;
}

function require_login(): void
{
    if (is_logged_in()) {
        return;
    }

    flash('info', 'Please sign in to access the medicine inventory.');
    redirect('login.php');
}

/**
 * Attempt a login. Returns an error message, or null on success.
 */
function attempt_login(string $username, string $password): ?string
{
    if (!login_configured()) {
        return 'The admin account is not configured yet. Set ADMIN_USERNAME and ADMIN_PASSWORD_HASH.';
    }

    $lockedUntil = (int) ($_SESSION['login_locked_until'] ?? 0);
    if ($lockedUntil > time()) {
        $seconds = $lockedUntil - time();
        return 'Too many failed attempts. Please try again in ' . $seconds . ' second' . ($seconds === 1 ? '' : 's') . '.';
    }

    $expectedUsername = (string) env('ADMIN_USERNAME', '');
    $hash = (string) env('ADMIN_PASSWORD_HASH', '');

    // Always run password_verify so a wrong username and a wrong password take
    // comparable time. The fallback hash is a valid bcrypt hash, not a secret.
    $dummyHash = '$2y$10$7EqJtq98hPqEX7fNZaFWoO5u5K5Q0G6c1b7JvQ7j8sB3x1o5T8y1u';
    $passwordMatches = password_verify($password, $hash !== '' ? $hash : $dummyHash);
    $usernameMatches = hash_equals($expectedUsername, $username);

    if ($usernameMatches && $passwordMatches) {
        session_regenerate_id(true);
        $_SESSION['admin_authenticated'] = true;
        $_SESSION['admin_username'] = $username;
        unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
        return null;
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

function logout_admin(): void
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
