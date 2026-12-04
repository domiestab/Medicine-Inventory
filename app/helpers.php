<?php
declare(strict_types=1);

/**
 * Small, dependency-free helpers shared across the application.
 */

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    $forwarded = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    return $forwarded === 'https' || $forwarded === 'https,http';
}

/**
 * Base URL of the directory that contains the public PHP files.
 * Works both at a domain root and in a sub-folder such as /Medicine-Inventory/public.
 */
function base_path_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $directory = str_replace('\\', '/', dirname($scriptName));

    if ($directory === '/' || $directory === '.' || $directory === '') {
        $base = '';
    } else {
        $base = rtrim($directory, '/');
    }

    return $base;
}

function url(string $path = ''): string
{
    return base_path_url() . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
}

function request_method(): string
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
}

function require_post(): void
{
    if (!is_post()) {
        header('Allow: POST');
        render_error_page(405, 'Method not allowed', 'This action must be submitted from the application form.', null, true);
        exit;
    }
}

/**
 * Accept a strictly positive database identifier (up to 10 digits).
 */
function positive_id(string $value): ?int
{
    if (!preg_match('/^[1-9]\d{0,9}$/', $value)) {
        return null;
    }

    $id = (int) $value;
    return $id > 0 ? $id : null;
}

function post_string(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function get_string(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/**
 * Flash messages survive exactly one redirect.
 *
 * @return array<int, array{type: string, message: string}>
 */
function get_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);

    if (!is_array($flashes)) {
        return [];
    }

    $allowed = ['success', 'error', 'info'];
    $clean = [];
    foreach ($flashes as $flash) {
        if (!is_array($flash)) {
            continue;
        }
        $type = in_array($flash['type'] ?? '', $allowed, true) ? $flash['type'] : 'info';
        $message = is_string($flash['message'] ?? null) ? $flash['message'] : '';
        if ($message !== '') {
            $clean[] = ['type' => $type, 'message' => $message];
        }
    }

    return $clean;
}

function flash(string $type, string $message): void
{
    if (!in_array($type, ['success', 'error', 'info'], true)) {
        $type = 'info';
    }

    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

/**
 * Render a view inside a layout. The view receives the data array as variables.
 */
function render_page(string $view, array $data = [], string $layout = 'app'): void
{
    $data['pageTitle'] = $data['pageTitle'] ?? 'MediTrack';
    $data['activeNav'] = $data['activeNav'] ?? '';
    $data['flashes'] = get_flashes();

    extract($data, EXTR_SKIP);

    ob_start();
    require BASE_PATH . '/app/views/' . $view . '.php';
    $content = ob_get_clean();

    require BASE_PATH . '/app/views/layouts/' . $layout . '.php';
}

/**
 * Safe, standalone error page that works even before the layout data exists.
 */
function render_error_page(
    int $status,
    string $title,
    string $message,
    ?string $detail = null,
    bool $showBackLink = true
): void {
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
    }

    $title = e($title);
    $message = e($message);
    $detail = $detail !== null ? e($detail) : null;
    $home = e(url(is_logged_in() ? 'index.php' : 'login.php'));
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= $title ?> · MediTrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="error-body">
    <main class="error-card" id="main">
        <span class="error-card__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <p class="eyebrow">Error <?= e((string) $status) ?></p>
        <h1><?= $title ?></h1>
        <p><?= $message ?></p>
        <?php if ($detail !== null && $detail !== ''): ?>
            <p class="error-card__detail"><code><?= $detail ?></code></p>
        <?php endif; ?>
        <?php if ($showBackLink): ?>
            <a class="btn btn--primary" href="<?= $home ?>"><?= icon('arrow-left') ?> Back to <?= is_logged_in() ? 'inventory' : 'sign in' ?></a>
        <?php endif; ?>
    </main>
</body>
</html>
    <?php
}

function icon(string $name, string $class = ''): string
{
    $paths = [
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'edit' => '<path d="M4 20h4l10.5-10.5a2.1 2.1 0 0 0-3-3L5 17v3Z"/><path d="m13.5 6.5 3 3"/>',
        'trash' => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v5M14 11v5"/>',
        'eye' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
        'box' => '<path d="M3.5 7.5 12 3l8.5 4.5v9L12 21l-8.5-4.5v-9Z"/><path d="m3.5 7.5 8.5 4.5 8.5-4.5"/><path d="M12 12v9"/>',
        'alert' => '<path d="M12 3 2.8 20h18.4L12 3Z"/><path d="M12 9v5"/><path d="M12 17.5h.01"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 11h18"/>',
        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>',
        'x' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'logout' => '<path d="M9 4H5v16h4"/><path d="M15 8l4 4-4 4"/><path d="M19 12H9"/>',
        'pill' => '<rect x="3" y="8.5" width="18" height="7" rx="3.5" transform="rotate(-40 12 12)"/><path d="m9 14 6-6"/>',
        'chevron-left' => '<path d="m14.5 6-6 6 6 6"/>',
        'chevron-right' => '<path d="m9.5 6 6 6-6 6"/>',
        'arrow-left' => '<path d="M19 12H5"/><path d="m11 18-6-6 6-6"/>',
        'lock' => '<rect x="4.5" y="10" width="15" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
        'shield' => '<path d="M12 3 5 6v5.5c0 4.2 2.9 7.6 7 9.5 4.1-1.9 7-5.3 7-9.5V6l-7-3Z"/><path d="m9 12 2 2 4-4"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'filter' => '<path d="M4 6h16"/><path d="M7 12h10"/><path d="M10 18h4"/>',
        'sort' => '<path d="M8 5v14"/><path d="m4.5 8.5 3.5-3.5 3.5 3.5"/><path d="M16 19V5"/><path d="m12.5 15.5 3.5 3.5 3.5-3.5"/>',
        'list' => '<path d="M8 6h12M8 12h12M8 18h12"/><path d="M4 6h.01M4 12h.01M4 18h.01"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="m21 15-5-5L5 20"/>',
        'upload' => '<path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'trending-up' => '<path d="m3 17 6-6 4 4 8-8"/><path d="M14 7h7v7"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'arrow-up-right' => '<path d="M7 17 17 7"/><path d="M8 7h9v9"/>',
        'clipboard' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2.5h6V4"/><path d="M9 10h6M9 14h6M9 18h4"/>',
        'refresh' => '<path d="M20 11a8 8 0 1 0-2.3 5.7"/><path d="M20 4v7h-7"/>',
    ];

    if (!isset($paths[$name])) {
        return '';
    }

    $classAttribute = $class !== '' ? ' ' . e($class) : '';

    return '<svg class="icon' . $classAttribute . '" viewBox="0 0 24 24" width="24" height="24" '
        . 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" '
        . 'stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
}

function format_price(mixed $price): string
{
    return '₱' . number_format((float) $price, 2);
}

function format_date(?string $date): string
{
    if ($date === null || $date === '') {
        return 'Not set';
    }

    $timestamp = strtotime(substr($date, 0, 10));
    return $timestamp === false ? 'Not set' : date('M j, Y', $timestamp);
}

function format_datetime(?string $date): string
{
    if ($date === null || $date === '') {
        return 'Not set';
    }

    $timestamp = strtotime($date);
    return $timestamp === false ? 'Not set' : date('M j, Y g:i A', $timestamp);
}

/**
 * @return array{label: string, tone: string, days: ?int}
 */
function expiry_info(?string $date): array
{
    if ($date === null || $date === '') {
        return ['label' => 'No expiry', 'tone' => 'neutral', 'days' => null];
    }

    $expiry = DateTimeImmutable::createFromFormat('!Y-m-d', substr($date, 0, 10));
    if ($expiry === false) {
        return ['label' => 'No expiry', 'tone' => 'neutral', 'days' => null];
    }

    $today = new DateTimeImmutable('today');
    $days = (int) $today->diff($expiry)->format('%r%a');

    if ($days < 0) {
        return ['label' => 'Expired', 'tone' => 'danger', 'days' => $days];
    }

    if ($days === 0) {
        return ['label' => 'Expires today', 'tone' => 'warning', 'days' => 0];
    }

    if ($days <= 30) {
        return [
            'label' => 'Expires in ' . $days . ' day' . ($days === 1 ? '' : 's'),
            'tone' => 'warning',
            'days' => $days,
        ];
    }

    return ['label' => 'Valid', 'tone' => 'success', 'days' => $days];
}

/**
 * @return array{label: string, tone: string}
 */
function stock_info(mixed $quantity): array
{
    $quantity = (int) $quantity;

    if ($quantity <= 0) {
        return ['label' => 'Out of stock', 'tone' => 'danger'];
    }

    if ($quantity <= 10) {
        return ['label' => 'Low stock', 'tone' => 'warning'];
    }

    return ['label' => 'In stock', 'tone' => 'success'];
}

function initials(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return '?';
    }

    $parts = preg_split('/\s+/', $name) ?: [];
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $second = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';
    return mb_strtoupper($first . $second);
}

/**
 * Build a link to the inventory while keeping the current filters.
 *
 * @param array<string, scalar|null> $overrides
 */
function inventory_url(array $overrides = []): string
{
    $allowed = ['q', 'category', 'sort', 'dir', 'view', 'page', 'scope', 'stock', 'expiry'];
    $query = array_intersect_key($_GET, array_flip($allowed));
    $query = array_map(static fn ($value): string => is_scalar($value) ? (string) $value : '', $query);
    $query = array_merge($query, $overrides);

    foreach ($query as $key => $value) {
        if ((string) $value === '') {
            unset($query[$key]);
        }
    }

    return url('index.php') . ($query !== [] ? '?' . http_build_query($query) : '');
}
