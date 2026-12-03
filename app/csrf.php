<?php
declare(strict_types=1);

/**
 * Session-bound CSRF tokens. Every state-changing form includes a token and
 * every POST handler verifies it with a timing-safe comparison.
 */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $stored = $_SESSION['csrf_token'] ?? '';

    if (
        !is_string($submitted)
        || !is_string($stored)
        || $stored === ''
        || !hash_equals($stored, $submitted)
    ) {
        render_error_page(
            403,
            'Session expired',
            'Your security token is missing or invalid. Go back, refresh the page and try again.',
            null,
            true
        );
        exit;
    }
}
