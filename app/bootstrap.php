<?php
declare(strict_types=1);

/**
 * Shared bootstrap for every public entry point and CLI tool.
 */

if (defined('MEDITRACK_BOOTSTRAPPED')) {
    return;
}
define('MEDITRACK_BOOTSTRAPPED', true);
define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/app/config.php';
load_env(BASE_PATH . '/.env');

if (is_local_env()) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
}

error_reporting(E_ALL);
ini_set('log_errors', '1');
date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Manila') ?? 'Asia/Manila');

require_once BASE_PATH . '/app/helpers.php';
require_once BASE_PATH . '/app/database.php';
require_once BASE_PATH . '/app/csrf.php';
require_once BASE_PATH . '/app/user.php';
require_once BASE_PATH . '/app/auth.php';
require_once BASE_PATH . '/app/medicine.php';
require_once BASE_PATH . '/app/stock.php';

if (PHP_SAPI !== 'cli') {
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), geolocation=(), microphone=()');
        header(
            "Content-Security-Policy: default-src 'self'; " .
            "style-src 'self' https://fonts.googleapis.com; " .
            "font-src 'self' https://fonts.gstatic.com; " .
            "img-src 'self' data:; " .
            "script-src 'self'; " .
            "form-action 'self'; " .
            "base-uri 'self'; " .
            "frame-ancestors 'none'"
        );

        if (is_https()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    if (!defined('APP_SKIP_SESSION') && session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('meditrack_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

set_exception_handler(static function (Throwable $exception): void {
    error_log(sprintf(
        "[MediTrack] Unhandled %s: %s in %s:%d\n%s",
        $exception::class,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    ));

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Error: ' . $exception->getMessage() . PHP_EOL);
        exit(1);
    }

    if (!headers_sent()) {
        http_response_code(500);
    }

    $detail = null;
    if (is_local_env()) {
        $detail = $exception->getMessage();
    }

    render_error_page(
        500,
        'Something went wrong',
        'The request could not be completed. Please try again. If the problem continues, check the server logs.',
        $detail
    );
    exit;
});
