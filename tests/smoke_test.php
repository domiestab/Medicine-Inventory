<?php
declare(strict_types=1);

/**
 * HTTP smoke test for MediTrack.
 *
 * Usage:
 *   php tests/smoke_test.php [base-url] [username] [password]
 *
 * Defaults: http://127.0.0.1:8000 admin (password from TEST_ADMIN_PASSWORD)
 * The server must already be running and .env must point at the test database.
 */

require_once dirname(__DIR__) . '/app/bootstrap.php';

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$username = $argv[2] ?? (string) env('ADMIN_USERNAME', 'admin');
$password = $argv[3] ?? (string) env('TEST_ADMIN_PASSWORD', '');

if ($password === '') {
    fwrite(STDERR, "Admin password missing. Pass it as the third argument.\n");
    exit(2);
}

$cookieJar = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'meditrack_smoke_' . getmypid() . '.txt';
@unlink($cookieJar);

$passes = 0;
$failures = 0;
$bodies = [];

/**
 * @param array<string, string>|null $files Paths keyed by form field name.
 * @return array{status: int, body: string, headers: array<string, string>, error: string}
 */
function request(string $method, string $path, ?array $post = null, ?array $files = null): array
{
    global $baseUrl, $cookieJar, $bodies;

    $curl = curl_init($baseUrl . $path);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_COOKIEJAR => $cookieJar,
        CURLOPT_COOKIEFILE => $cookieJar,
        CURLOPT_HTTPHEADER => ['Accept: text/html,application/json'],
        CURLOPT_USERAGENT => 'MediTrack-SmokeTest/1.0',
    ]);

    if ($method === 'POST') {
        curl_setopt($curl, CURLOPT_POST, true);

        if ($files !== null && $files !== []) {
            $fields = $post ?? [];
            foreach ($files as $field => $filePath) {
                $fields[$field] = new CURLFile($filePath);
            }
            curl_setopt($curl, CURLOPT_POSTFIELDS, $fields);
        } else {
            curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post ?? []));
        }
    } elseif ($method !== 'GET') {
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $method);
    }

    $raw = curl_exec($curl);
    $error = curl_error($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    curl_close($curl);

    if ($raw === false) {
        return ['status' => 0, 'body' => '', 'headers' => [], 'error' => $error];
    }

    $headerText = substr($raw, 0, $headerSize);
    $body = substr($raw, $headerSize);
    $headers = [];

    foreach (preg_split('/\r?\n/', $headerText) ?: [] as $line) {
        if (str_contains($line, ':')) {
            [$name, $value] = explode(':', $line, 2);
            $headers[strtolower(trim($name))] = trim($value);
        }
    }

    $bodies[] = $body;

    return ['status' => $status, 'body' => $body, 'headers' => $headers, 'error' => ''];
}

function check(string $label, bool $condition, string $detail = ''): void
{
    global $passes, $failures;

    if ($condition) {
        $passes++;
        fwrite(STDOUT, "PASS  {$label}\n");
        return;
    }

    $failures++;
    fwrite(STDOUT, "FAIL  {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n");
}

/**
 * PHP caches file checks per process. Clear it after the server changes a file.
 */
function file_exists_fresh(string $path): bool
{
    clearstatcache(true, $path);
    return is_file($path);
}

function csrf(string $html): string
{
    if (preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $matches)) {
        return $matches[1];
    }

    return '';
}

function db_row(string $name): ?array
{
    $statement = db()->prepare('SELECT * FROM medicines WHERE name = :name LIMIT 1');
    $statement->execute(['name' => $name]);
    $row = $statement->fetch();
    return is_array($row) ? $row : null;
}

function db_count(): int
{
    return (int) db()->query('SELECT COUNT(*) FROM medicines')->fetchColumn();
}

$suffix = date('YmdHis') . bin2hex(random_bytes(3));
$createName = 'ZZ Smoke Test ' . $suffix;
$editName = $createName . ' Updated';
$xssName = 'ZZ XSS <script>alert(1)</script> ' . $suffix;

// Clean up any leftovers from an interrupted previous run.
$cleanup = db()->prepare("DELETE FROM medicines WHERE name LIKE 'ZZ Smoke Test %' OR name LIKE 'ZZ XSS %'");
$cleanup->execute();

fwrite(STDOUT, "MediTrack smoke test: {$baseUrl}\n\n");

// ---------------------------------------------------------------------------
// Public pages, headers and authentication
// ---------------------------------------------------------------------------
$response = request('GET', '/health.php');
check('Health endpoint returns 200', $response['status'] === 200, (string) $response['status']);
check('Health endpoint reports database ok', str_contains($response['body'], '"database":"ok"'), $response['body']);

$response = request('GET', '/index.php');
$initialSessionCookie = $response['headers']['set-cookie'] ?? '';
check('Inventory redirects when signed out', $response['status'] === 302, (string) $response['status']);
check('Redirect points at login', str_contains($response['headers']['location'] ?? '', 'login.php'));

$response = request('GET', '/login.php');
$loginToken = csrf($response['body']);
check('Login page renders', $response['status'] === 200 && str_contains($response['body'], 'Welcome back'));
check('Login page includes CSRF token', $loginToken !== '');
check('Login page has no PHP errors', !preg_match('/\b(Fatal error|Parse error|Warning|Notice|Deprecated|Uncaught)\b\s*:/', $response['body']));
check('Security headers are present', ($response['headers']['x-frame-options'] ?? '') === 'DENY'
    && str_contains($response['headers']['content-security-policy'] ?? '', "frame-ancestors 'none'"));
check('Session cookie is HttpOnly with SameSite', stripos($initialSessionCookie, 'HttpOnly') !== false
    && stripos($initialSessionCookie, 'SameSite=Lax') !== false, $initialSessionCookie);

$response = request('GET', '/assets/css/style.css');
check('Stylesheet loads', $response['status'] === 200 && str_contains($response['body'], '--primary'));
$response = request('GET', '/assets/js/app.js');
check('JavaScript loads', $response['status'] === 200 && str_contains($response['body'], 'data-password-toggle'));

$response = request('GET', '/medicine-create.php');
check('Create page is protected when signed out', $response['status'] === 302
    && str_contains($response['headers']['location'] ?? '', 'login.php'));

$response = request('POST', '/login.php', [
    'username' => $username,
    'password' => $password,
]);
check('Login without CSRF is blocked', $response['status'] === 403, (string) $response['status']);

$response = request('POST', '/login.php', [
    'csrf_token' => $loginToken,
    'username' => $username,
    'password' => 'definitely-the-wrong-password',
]);
check('Invalid login is rejected', $response['status'] === 200 && str_contains($response['body'], 'Invalid username or password.'));

$response = request('POST', '/login.php', [
    'csrf_token' => $loginToken,
    'username' => $username,
    'password' => $password,
]);
check('Valid login redirects', $response['status'] === 302, (string) $response['status']);
check('Valid login lands on inventory', str_contains($response['headers']['location'] ?? '', 'index.php'));

$response = request('GET', '/index.php');
$indexHtml = $response['body'];
$csrfToken = csrf($indexHtml);
check('Inventory renders after login', $response['status'] === 200 && str_contains($indexHtml, 'Total medicines'));
check('Inventory has CSRF token', $csrfToken !== '');

$response = request('GET', '/medicine-edit.php?id=999999999');
check('Editing a missing medicine returns 404', $response['status'] === 404);

$response = request('POST', '/medicine-delete.php', [
    'csrf_token' => $csrfToken,
    'id' => '999999999',
]);
check('Deleting a missing medicine returns 404', $response['status'] === 404);

$response = request('GET', '/index.php?q=' . urlencode('Paracetamol'));
check('Seeded inventory appears', $response['status'] === 200 && str_contains($response['body'], 'Paracetamol'));

$expectedTotal = db_count();
$today = date('Y-m-d');
$soon = date('Y-m-d', strtotime('+30 days'));
$summaryStmt = db()->prepare(
    'SELECT
        COUNT(*) AS total,
        COALESCE(SUM(CASE WHEN quantity <= 10 THEN 1 ELSE 0 END), 0) AS low_stock,
        COALESCE(SUM(CASE WHEN expiration_date >= :today_start AND expiration_date <= :soon_end THEN 1 ELSE 0 END), 0) AS expiring,
        COALESCE(SUM(CASE WHEN expiration_date < :today_expired THEN 1 ELSE 0 END), 0) AS expired
     FROM medicines'
);
$summaryStmt->execute(['today_start' => $today, 'soon_end' => $soon, 'today_expired' => $today]);
$expectedSummary = $summaryStmt->fetch();

foreach (['Total medicines' => 'total', 'Low stock' => 'low_stock', 'Expiring in 30 days' => 'expiring', 'Expired' => 'expired'] as $label => $key) {
    $pattern = '/stat-card__label">' . preg_quote($label, '/') . '<\/span>\s*<span class="stat-card__value">(\d+)</s';
    preg_match($pattern, $indexHtml, $matches);
    check(
        'Summary card is correct: ' . $label,
        isset($matches[1]) && (int) $matches[1] === (int) $expectedSummary[$key],
        'expected ' . (int) $expectedSummary[$key] . ', found ' . ($matches[1] ?? 'none')
    );
}

check('Sidebar shows the main navigation', str_contains($indexHtml, '>Dashboard<')
    && str_contains($indexHtml, '>All medicines<')
    && str_contains($indexHtml, '>Low stock<')
    && str_contains($indexHtml, '>Expiry alerts<'));
check('Sidebar highlights the dashboard', preg_match('/sidebar__link is-active[\s\S]*?<span>Dashboard<\/span>/', $indexHtml) === 1);
check('Sidebar has a mobile menu control', str_contains($indexHtml, 'data-sidebar-open')
    && str_contains($indexHtml, 'aria-controls="app-sidebar"'));
check('Quick actions link to the real pages', str_contains($indexHtml, '/medicine-create.php')
    && str_contains($indexHtml, '/index.php?stock=low#inventory')
    && str_contains($indexHtml, '/index.php?expiry=alerts#inventory')
    && str_contains($indexHtml, '/users.php'));
check('Dashboard renders the category chart', str_contains($indexHtml, 'Inventory by category')
    && str_contains($indexHtml, 'bar-chart__progress'));
check('Dashboard shows the topbar user and breadcrumb', str_contains($indexHtml, 'class="breadcrumb"')
    && str_contains($indexHtml, 'topbar__user'));
check('Table is the default inventory layout', str_contains($indexHtml, 'data-table')
    && !str_contains($indexHtml, 'medicine-grid'));
check('Inventory form exposes a loading state', str_contains($indexHtml, 'data-loading-state'));

$response = request('GET', '/index.php?view=grid');
check('Card view renders medicine cards', $response['status'] === 200
    && str_contains($response['body'], 'medicine-grid')
    && str_contains($response['body'], 'medicine-card')
    && str_contains($response['body'], 'medicine-thumb--card'));

$response = request('GET', '/index.php?scope=all');
check('All medicines view works', $response['status'] === 200
    && str_contains($response['body'], 'All medicines')
    && preg_match('/sidebar__link is-active[\s\S]*?<span>All medicines<\/span>/', $response['body']) === 1);

$response = request('GET', '/index.php?stock=low');
$lowCount = (int) db()->query('SELECT COUNT(*) FROM medicines WHERE quantity <= 10')->fetchColumn();
preg_match_all('/class="medicine-cell"/', $response['body'], $lowCells);
check('Low stock filter works', $response['status'] === 200
    && str_contains($response['body'], 'Showing medicines with')
    && str_contains($response['body'], 'name="stock" value="low"')
    && count($lowCells[0]) === min(10, $lowCount));
check('Low stock navigation is highlighted', preg_match('/sidebar__link is-active[\s\S]*?<span>Low stock<\/span>/', $response['body']) === 1);

$response = request('GET', '/index.php?expiry=alerts');
$expiryCount = (int) db()->query(
    'SELECT COUNT(*) FROM medicines WHERE expiration_date <= ' . db()->quote($soon)
)->fetchColumn();
preg_match_all('/class="medicine-cell"/', $response['body'], $expiryCells);
check('Expiry alerts filter works', $response['status'] === 200
    && str_contains($response['body'], 'expired')
    && str_contains($response['body'], 'expiring within 30 days')
    && str_contains($response['body'], 'name="expiry" value="alerts"')
    && count($expiryCells[0]) === min(10, $expiryCount));
check('Expiry alerts navigation is highlighted', preg_match('/sidebar__link is-active[\s\S]*?<span>Expiry alerts<\/span>/', $response['body']) === 1);

$response = request('GET', '/index.php?page=2');
check('Pagination renders a second page', $response['status'] === 200 && str_contains($response['body'], 'Page 2 of'));

$response = request('GET', '/index.php?q=' . urlencode('paracetamol') . '&category=Analgesic&sort=price&dir=desc');
check('Search, category filter and sort combine', $response['status'] === 200 && str_contains($response['body'], 'Paracetamol'));

$response = request('GET', '/index.php?q=' . urlencode('no-such-medicine-xyz'));
check('Empty filter state is shown', $response['status'] === 200 && str_contains($response['body'], 'No medicines match your filters'));

// ---------------------------------------------------------------------------
// Create
// ---------------------------------------------------------------------------
$response = request('GET', '/medicine-create.php');
$createToken = csrf($response['body']);
check('Create form renders', $response['status'] === 200 && str_contains($response['body'], 'Add a medicine'));
check('Create form accepts photo uploads', str_contains($response['body'], 'enctype="multipart/form-data"')
    && str_contains($response['body'], 'accept="image/jpeg,image/png,image/webp"')
    && str_contains($response['body'], 'Maximum 2 MB'));

$response = request('POST', '/medicine-create.php', [
    'csrf_token' => $createToken,
    'name' => $createName,
    'generic_name' => 'Smoke Generic',
    'category' => 'Antibiotic',
    'dosage' => '250 mg tablet',
    'quantity' => '7',
    'price' => '12.34',
    'expiration_date' => date('Y-m-d', strtotime('+20 days')),
    'description' => 'Created by the automated smoke test.',
]);
check('Valid create redirects', $response['status'] === 302, (string) $response['status'] . ' ' . $response['body']);

$created = db_row($createName);
check('Created medicine is stored', $created !== null);
$medicineId = $created !== null ? (int) $created['id'] : 0;
check('Created quantity is stored', $created !== null && (int) $created['quantity'] === 7);
check('Created price is stored', $created !== null && (float) $created['price'] === 12.34);
check('Detail page formats price in pesos', str_contains(
    request('GET', '/medicine-view.php?id=' . $medicineId)['body'],
    '₱12.34'
));

$response = request('GET', '/index.php?q=' . urlencode($createName));
check('Medicines without a photo show the placeholder', str_contains($response['body'], 'No image available for')
    && str_contains($response['body'], ' is-missing" role="img"'));

// ---------------------------------------------------------------------------
// Medicine photos: upload, replace, reject invalid files, remove
// ---------------------------------------------------------------------------
$imageName = $createName . ' Photo';
$imageRow = null;
$imageFilename = '';
$imagePath = '';
$pngPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'meditrack_smoke_' . getmypid() . '.png';
$pngBytes = base64_decode(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
    true
);
file_put_contents($pngPath, $pngBytes === false ? '' : $pngBytes);

$response = request('GET', '/medicine-create.php');
$imageToken = csrf($response['body']);
$response = request('POST', '/medicine-create.php', [
    'csrf_token' => $imageToken,
    'name' => $imageName,
    'generic_name' => 'Photo Generic',
    'category' => 'Other',
    'dosage' => '1 tablet',
    'quantity' => '3',
    'price' => '24.50',
    'expiration_date' => date('Y-m-d', strtotime('+45 days')),
    'description' => 'Photo upload test.',
], ['image' => $pngPath]);
check('Medicine with a photo can be created', $response['status'] === 302, (string) $response['status'] . ' ' . $response['body']);

$imageRow = db_row($imageName);
$imageFilename = (string) ($imageRow['image'] ?? '');
$imagePath = BASE_PATH . '/public/uploads/medicines/' . $imageFilename;
check('Photo filename is stored in the database', preg_match('/^[a-f0-9]{32}\.png$/', $imageFilename) === 1,
    $imageFilename);
check('Uploaded photo exists on disk', $imageFilename !== '' && file_exists_fresh($imagePath));
$imageId = (int) ($imageRow['id'] ?? 0);

$response = request('GET', '/medicine-view.php?id=' . $imageId);
check('Detail page shows the uploaded photo with alt text', str_contains($response['body'], 'Photo of ' . $imageName)
    && str_contains($response['body'], 'data-medicine-image'));
check('Detail page shows the peso price', str_contains($response['body'], '₱24.50'));

$response = request('GET', '/index.php?view=grid&q=' . urlencode($imageName));
check('Card view renders medicine cards', $response['status'] === 200
    && str_contains($response['body'], 'medicine-card')
    && str_contains($response['body'], 'Photo of ' . $imageName));

$response = request('GET', '/medicine-edit.php?id=' . $imageId);
$replaceToken = csrf($response['body']);
$response = request('POST', '/medicine-edit.php?id=' . $imageId, [
    'csrf_token' => $replaceToken,
    'name' => $imageName,
    'generic_name' => 'Photo Generic',
    'category' => 'Other',
    'dosage' => '1 tablet',
    'quantity' => '3',
    'price' => '24.50',
    'expiration_date' => date('Y-m-d', strtotime('+45 days')),
    'description' => 'Photo replacement test.',
], ['image' => $pngPath]);
check('Medicine photo can be replaced', $response['status'] === 302, (string) $response['status']);

$replacedRow = db_row($imageName);
$replacedFilename = (string) ($replacedRow['image'] ?? '');
check('Replacement photo has a new filename', $replacedFilename !== '' && $replacedFilename !== $imageFilename);
check('Old photo file is removed', $imageFilename !== '' && !file_exists_fresh($imagePath));
check('Replacement photo exists on disk', file_exists_fresh(BASE_PATH . '/public/uploads/medicines/' . $replacedFilename));
$imageFilename = $replacedFilename;
$imagePath = BASE_PATH . '/public/uploads/medicines/' . $imageFilename;

$textPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'meditrack_smoke_' . getmypid() . '_invalid.txt';
file_put_contents($textPath, 'This is not an image.');
$response = request('GET', '/medicine-create.php');
$invalidImageToken = csrf($response['body']);
$response = request('POST', '/medicine-create.php', [
    'csrf_token' => $invalidImageToken,
    'name' => 'ZZ Smoke Test Invalid Photo ' . $suffix,
    'generic_name' => 'Invalid Photo',
    'category' => 'Other',
    'dosage' => '1 tablet',
    'quantity' => '1',
    'price' => '1.00',
    'expiration_date' => date('Y-m-d'),
    'description' => '',
], ['image' => $textPath]);
check('Invalid photo type is rejected', $response['status'] === 200
    && str_contains($response['body'], 'Choose a JPG, PNG or WebP image.'));
check('Invalid photo does not insert a medicine', db_row('ZZ Smoke Test Invalid Photo ' . $suffix) === null);

$largePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'meditrack_smoke_' . getmypid() . '_large.png';
file_put_contents($largePath, str_repeat('A', MEDICINE_IMAGE_MAX_BYTES + 1));
$response = request('GET', '/medicine-create.php');
$largeToken = csrf($response['body']);
$response = request('POST', '/medicine-create.php', [
    'csrf_token' => $largeToken,
    'name' => 'ZZ Smoke Test Oversized Photo ' . $suffix,
    'generic_name' => 'Oversized Photo',
    'category' => 'Other',
    'dosage' => '1 tablet',
    'quantity' => '1',
    'price' => '1.00',
    'expiration_date' => date('Y-m-d'),
    'description' => '',
], ['image' => $largePath]);
check('Oversized photo is rejected', $response['status'] === 200
    && str_contains($response['body'], 'larger than the 2 MB limit'));
check('Oversized photo does not insert a medicine', db_row('ZZ Smoke Test Oversized Photo ' . $suffix) === null);

$response = request('GET', '/medicine-edit.php?id=' . $imageId);
$removeToken = csrf($response['body']);
$response = request('POST', '/medicine-edit.php?id=' . $imageId, [
    'csrf_token' => $removeToken,
    'name' => $imageName,
    'generic_name' => 'Photo Generic',
    'category' => 'Other',
    'dosage' => '1 tablet',
    'quantity' => '3',
    'price' => '24.50',
    'expiration_date' => date('Y-m-d', strtotime('+45 days')),
    'description' => 'Photo removal test.',
    'remove_image' => '1',
]);
check('Medicine photo can be removed', $response['status'] === 302, (string) $response['status']);
$removedRow = db_row($imageName);
check('Removed photo clears the database value', $removedRow !== null && ($removedRow['image'] ?? null) === null);
check('Removed photo file is deleted', $imageFilename !== '' && !file_exists_fresh($imagePath));

$response = request('GET', '/medicine-view.php?id=' . $imageId);
$imageDeleteToken = csrf($response['body']);
$response = request('POST', '/medicine-delete.php', [
    'csrf_token' => $imageDeleteToken,
    'id' => (string) $imageId,
    'confirmed' => '1',
]);
check('Photo test medicine can be deleted', $response['status'] === 302 && db_row($imageName) === null);

@unlink($pngPath);
@unlink($textPath);
@unlink($largePath);

// ---------------------------------------------------------------------------
// Validation and CSRF
// ---------------------------------------------------------------------------
$countBefore = db_count();
$response = request('GET', '/medicine-create.php');
$createToken = csrf($response['body']);

$response = request('POST', '/medicine-create.php', [
    'csrf_token' => $createToken,
    'name' => '',
    'generic_name' => '',
    'category' => 'Hacking',
    'dosage' => '',
    'quantity' => '-5',
    'price' => 'not-a-price',
    'expiration_date' => '2026-02-31',
    'description' => '',
]);
check('Invalid form stays on the page', $response['status'] === 200);
check('Validation summary appears', str_contains($response['body'], 'Please fix'));
check('Name validation message appears', str_contains($response['body'], 'Enter the medicine name.'));
check('Category validation message appears', str_contains($response['body'], 'Select a valid category'));
check('Quantity validation message appears', str_contains($response['body'], 'whole number'));
check('Price validation message appears', str_contains($response['body'], 'price must be a number'));
check('Date validation message appears', str_contains($response['body'], 'valid calendar date'));
check('Invalid form does not insert a row', db_count() === $countBefore);

$negativeName = 'ZZ Smoke Test Negative Price ' . $suffix;
$response = request('GET', '/medicine-create.php');
$negativeToken = csrf($response['body']);
$response = request('POST', '/medicine-create.php', [
    'csrf_token' => $negativeToken,
    'name' => $negativeName,
    'generic_name' => 'Negative Price',
    'category' => 'Other',
    'dosage' => '1 tablet',
    'quantity' => '1',
    'price' => '-1.00',
    'expiration_date' => date('Y-m-d'),
    'description' => '',
]);
check('Negative price is rejected', $response['status'] === 200
    && str_contains($response['body'], 'price must be between 0.00'));
check('Negative price does not insert a medicine', db_row($negativeName) === null);

$response = request('POST', '/medicine-create.php', [
    'name' => 'No CSRF ' . $suffix,
    'generic_name' => 'No CSRF',
    'category' => 'Other',
    'dosage' => '1 tablet',
    'quantity' => '1',
    'price' => '1.00',
    'expiration_date' => date('Y-m-d'),
]);
check('Create without CSRF is blocked', $response['status'] === 403, (string) $response['status']);
check('CSRF block shows a safe error page', str_contains($response['body'], 'Session expired'));
check('CSRF block does not insert a row', db_row('No CSRF ' . $suffix) === null);

// ---------------------------------------------------------------------------
// Read and edit
// ---------------------------------------------------------------------------
$response = request('GET', '/medicine-view.php?id=' . $medicineId);
check('Detail page renders', $response['status'] === 200 && str_contains($response['body'], $createName));
check('Detail page shows stock status', str_contains($response['body'], 'Low stock'));
check('Detail page shows expiry status', str_contains($response['body'], 'Expires in 20 days'));

$response = request('GET', '/medicine-view.php?id=999999999');
check('Missing medicine returns 404', $response['status'] === 404);

$response = request('GET', '/medicine-edit.php?id=' . $medicineId);
$editToken = csrf($response['body']);
check('Edit form renders with existing values', $response['status'] === 200
    && str_contains($response['body'], $createName)
    && str_contains($response['body'], '12.34'));

$response = request('POST', '/medicine-edit.php?id=' . $medicineId, [
    'csrf_token' => $editToken,
    'name' => $editName,
    'generic_name' => 'Smoke Generic Updated',
    'category' => 'Analgesic',
    'dosage' => '500 mg tablet',
    'quantity' => '42',
    'price' => '15.00',
    'expiration_date' => date('Y-m-d', strtotime('+90 days')),
    'description' => 'Updated by the automated smoke test.',
]);
check('Valid edit redirects', $response['status'] === 302, (string) $response['status']);

$edited = db_row($editName);
check('Edited medicine is stored', $edited !== null);
check('Edited quantity is stored', $edited !== null && (int) $edited['quantity'] === 42);
check('Edited price is stored', $edited !== null && (float) $edited['price'] === 15.0);

$response = request('GET', '/medicine-view.php?id=' . $medicineId);
check('Detail page reflects the edit', $response['status'] === 200
    && str_contains($response['body'], $editName)
    && str_contains($response['body'], '15.00')
    && str_contains($response['body'], 'In stock'));

$response = request('GET', '/index.php?q=' . urlencode($editName));
check('Search finds the edited medicine', $response['status'] === 200 && str_contains($response['body'], $editName));

// ---------------------------------------------------------------------------
// Stock in/out log
// ---------------------------------------------------------------------------
$response = request('GET', '/medicine-view.php?id=' . $medicineId);
check('Detail page shows the stock movement form', $response['status'] === 200
    && str_contains($response['body'], 'Stock in / stock out')
    && str_contains($response['body'], 'stock-movement.php'));
$stockToken = csrf($response['body']);

$response = request('POST', '/stock-movement.php', [
    'csrf_token' => $stockToken,
    'id' => (string) $medicineId,
    'movement_type' => 'in',
    'quantity' => '8',
    'note' => 'Smoke restock',
]);
check('Stock in redirects', $response['status'] === 302, (string) $response['status']);
$afterIn = db_row($editName);
check('Stock in updates the quantity', $afterIn !== null && (int) $afterIn['quantity'] === 50);

$movementStatement = db()->prepare('SELECT * FROM stock_movements WHERE medicine_id = :id');
$movementStatement->execute(['id' => $medicineId]);
$movements = $movementStatement->fetchAll();
check('Stock in writes one movement', count($movements) === 1);
check('Movement stores type, units, reason and user', (int) ($movements[0]['quantity'] ?? 0) === 8
    && ($movements[0]['movement_type'] ?? '') === 'in'
    && ($movements[0]['note'] ?? '') === 'Smoke restock'
    && ($movements[0]['created_by'] ?? '') === $username);

$response = request('GET', '/medicine-view.php?id=' . $medicineId);
check('Movement history and flash are shown', str_contains($response['body'], 'Smoke restock')
    && str_contains($response['body'], '+8')
    && str_contains($response['body'], '8 units added'));
$stockToken = csrf($response['body']);

$response = request('POST', '/stock-movement.php', [
    'csrf_token' => $stockToken,
    'id' => (string) $medicineId,
    'movement_type' => 'out',
    'quantity' => '5',
    'note' => 'Smoke dispensed',
]);
check('Stock out redirects', $response['status'] === 302, (string) $response['status']);
$afterOut = db_row($editName);
check('Stock out updates the quantity', $afterOut !== null && (int) $afterOut['quantity'] === 45);

$response = request('POST', '/stock-movement.php', [
    'csrf_token' => $stockToken,
    'id' => (string) $medicineId,
    'movement_type' => 'out',
    'quantity' => '999',
    'note' => 'Too many',
]);
check('Stock out beyond the total redirects with an error', $response['status'] === 302, (string) $response['status']);
$afterOverdraw = db_row($editName);
check('Stock out beyond the total is rejected', $afterOverdraw !== null && (int) $afterOverdraw['quantity'] === 45);

$movementStatement->execute(['id' => $medicineId]);
check('Rejected stock out writes no movement', count($movementStatement->fetchAll()) === 2);

$response = request('POST', '/stock-movement.php', [
    'csrf_token' => $stockToken,
    'id' => (string) $medicineId,
    'movement_type' => 'in',
    'quantity' => '0',
]);
check('Non-positive stock quantity is rejected', $response['status'] === 302);
$afterInvalid = db_row($editName);
check('Non-positive stock quantity changes nothing', $afterInvalid !== null && (int) $afterInvalid['quantity'] === 45);

// ---------------------------------------------------------------------------
// Delete: POST only, confirmation, CSRF
// ---------------------------------------------------------------------------
$response = request('GET', '/medicine-delete.php?id=' . $medicineId);
check('Delete over GET is rejected', $response['status'] === 405, (string) $response['status']);

$response = request('GET', '/medicine-view.php?id=' . $medicineId);
$deleteToken = csrf($response['body']);

$response = request('POST', '/medicine-delete.php', [
    'csrf_token' => $deleteToken,
    'id' => (string) $medicineId,
]);
check('Delete first shows confirmation', $response['status'] === 200
    && str_contains($response['body'], 'Remove this medicine?'));
check('Confirmation does not delete yet', db_row($editName) !== null);

$response = request('POST', '/medicine-delete.php', [
    'csrf_token' => str_repeat('0', 64),
    'id' => (string) $medicineId,
    'confirmed' => '1',
]);
check('Delete with a bad CSRF token is blocked', $response['status'] === 403, (string) $response['status']);
check('Bad CSRF delete leaves the row intact', db_row($editName) !== null);

$response = request('POST', '/medicine-delete.php', [
    'csrf_token' => $deleteToken,
    'id' => (string) $medicineId,
    'confirmed' => '1',
]);
check('Confirmed delete redirects', $response['status'] === 302, (string) $response['status']);
check('Confirmed delete removes the row', db_row($editName) === null);

// ---------------------------------------------------------------------------
// Output escaping
// ---------------------------------------------------------------------------
$response = request('GET', '/medicine-create.php');
$xssToken = csrf($response['body']);

$response = request('POST', '/medicine-create.php', [
    'csrf_token' => $xssToken,
    'name' => $xssName,
    'generic_name' => '<b>Generic</b>',
    'category' => 'Other',
    'dosage' => '<img src=x onerror=alert(1)>',
    'quantity' => '1',
    'price' => '1.00',
    'expiration_date' => date('Y-m-d', strtotime('+10 days')),
    'description' => '<script>alert(2)</script>',
]);
check('Medicine with HTML characters can be created', $response['status'] === 302, (string) $response['status']);

$xssRow = db_row($xssName);
$response = request('GET', '/medicine-view.php?id=' . (int) ($xssRow['id'] ?? 0));
check('Stored HTML is escaped in the name', str_contains($response['body'], '&lt;script&gt;alert(1)&lt;/script&gt;'));
check('Stored HTML is not executed in the name', !str_contains($response['body'], '<script>alert(1)</script>'));
check('Stored HTML is escaped in the dosage', !str_contains($response['body'], '<img src=x onerror=alert(1)>'));
check('Stored HTML is escaped in the description', !str_contains($response['body'], '<script>alert(2)</script>'));

$response = request('GET', '/index.php?q=' . urlencode('ZZ XSS'));
check('Stored HTML stays escaped in the list', !str_contains($response['body'], '<script>alert(1)</script>'));

if ($xssRow !== null) {
    $deleteToken = csrf($response['body']);
    $response = request('POST', '/medicine-delete.php', [
        'csrf_token' => $deleteToken,
        'id' => (string) (int) $xssRow['id'],
        'confirmed' => '1',
    ]);
    check('Escaped test row can be deleted', $response['status'] === 302 && db_row($xssName) === null);
}

// ---------------------------------------------------------------------------
// SQL injection attempt and logout
// ---------------------------------------------------------------------------
$response = request('GET', '/index.php?q=' . urlencode("' OR 1=1 --"));
check('SQL injection attempt is handled safely', $response['status'] === 200
    && str_contains($response['body'], 'No medicines match your filters'));

$response = request('GET', '/index.php');
$logoutToken = csrf($response['body']);

$response = request('GET', '/logout.php');
check('Logout over GET is rejected', $response['status'] === 405);

$response = request('POST', '/logout.php', ['csrf_token' => $logoutToken]);
check('Logout redirects', $response['status'] === 302);

$response = request('GET', '/login.php?logged_out=1');
check('Signed-out message appears', str_contains($response['body'], 'You have been signed out safely.'));

$response = request('GET', '/index.php');
check('Inventory is protected after logout', $response['status'] === 302
    && str_contains($response['headers']['location'] ?? '', 'login.php'));

// ---------------------------------------------------------------------------
// Roles, self-registration and account management
// ---------------------------------------------------------------------------
function db_account(string $username): ?array
{
    $statement = db()->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
    $statement->execute(['username' => $username]);
    $row = $statement->fetch();
    return is_array($row) ? $row : null;
}

function login_with(string $name, string $secret): array
{
    $page = request('GET', '/login.php');
    return request('POST', '/login.php', [
        'csrf_token' => csrf($page['body']),
        'username' => $name,
        'password' => $secret,
    ]);
}

function sign_out(): array
{
    $page = request('GET', '/index.php');
    return request('POST', '/logout.php', ['csrf_token' => csrf($page['body'])]);
}

$userName = 'zz_role_user_' . substr($suffix, -8);
$staffName = 'zz_role_staff_' . substr($suffix, -8);
$pendingName = 'zz_role_pending_' . substr($suffix, -6);
$disabledName = 'zz_role_disabled_' . substr($suffix, -6);
$roleMedicine = 'ZZ Role Medicine ' . $suffix;
$staffMedicine = 'ZZ Role Staff Medicine ' . $suffix;
$testPassword = 'RoleTestPass_' . substr($suffix, -6) . '!1';
$newPassword = 'RoleResetPass_' . substr($suffix, -6) . '!1';

db()->prepare("DELETE FROM users WHERE username LIKE 'zz_role_%' ")->execute();
db()->prepare("DELETE FROM medicines WHERE name LIKE 'ZZ Role %'")->execute();

// The administrator creates a Staff account from the Accounts page.
$response = login_with($username, $password);
check('Administrator can sign in again', $response['status'] === 302, (string) $response['status']);

$response = request('GET', '/users.php');
$accountsPage = $response['body'];
check('Accounts page renders for the administrator', $response['status'] === 200
    && str_contains($accountsPage, 'Create a staff account'));
check('Accounts page has no pending-approval flow', !str_contains($accountsPage, 'waiting for approval'));

$response = request('POST', '/users.php', [
    'csrf_token' => csrf($accountsPage),
    'action' => 'create-staff',
    'username' => $staffName,
    'password' => $testPassword,
    'password_confirmation' => $testPassword,
]);
check('Administrator creates a staff account', $response['status'] === 302, (string) $response['status']);
$staffAccount = db_account($staffName);
check('Created staff account has the staff role', $staffAccount !== null && $staffAccount['role'] === 'staff');

// Create one medicine the User role must not be able to change.
$response = request('GET', '/medicine-create.php');
$response = request('POST', '/medicine-create.php', [
    'csrf_token' => csrf($response['body']),
    'name' => $roleMedicine,
    'generic_name' => 'Role Test Generic',
    'category' => 'Other',
    'dosage' => '1 tablet',
    'quantity' => '5',
    'price' => '1.00',
    'expiration_date' => date('Y-m-d', strtotime('+100 days')),
    'description' => 'Created for role tests.',
]);
$roleMedicineRow = db_row($roleMedicine);
check('Administrator can create a role test medicine', $response['status'] === 302 && $roleMedicineRow !== null);
$roleMedicineId = (int) ($roleMedicineRow['id'] ?? 0);

check('Administrator signs out', sign_out()['status'] === 302);

// Self-registration creates and signs in a User. A posted admin role is ignored.
$response = request('GET', '/register.php');
$registerToken = csrf($response['body']);
$response = request('POST', '/register.php', [
    'csrf_token' => $registerToken,
    'username' => $userName,
    'password' => $testPassword,
    'password_confirmation' => $testPassword,
    'role' => 'admin',
]);
check('Registration signs the user in immediately', $response['status'] === 302
    && str_contains($response['headers']['location'] ?? '', 'index.php'), (string) $response['status']);
$registered = db_account($userName);
check('Registration creates a user account, not staff or admin', $registered !== null && $registered['role'] === 'user',
    (string) ($registered['role'] ?? 'missing'));

$response = request('GET', '/index.php');
$userIndex = $response['body'];
check('User sees the inventory', $response['status'] === 200 && str_contains($userIndex, 'Total medicines'));
check('User badge shows the User role', str_contains($userIndex, '>User<'));
check('User does not see Add medicine', !str_contains($userIndex, '>Add medicine<'));
check('User does not see Accounts navigation', !str_contains($userIndex, '>Accounts<'));
$userToken = csrf($userIndex);

$response = request('GET', '/medicine-view.php?id=' . $roleMedicineId);
check('User can view a medicine', $response['status'] === 200 && str_contains($response['body'], $roleMedicine));
$response = request('GET', '/index.php?q=' . urlencode('Role Medicine'));
check('User can search the inventory', $response['status'] === 200 && str_contains($response['body'], $roleMedicine));

$response = request('GET', '/medicine-create.php');
check('User direct create page is forbidden', $response['status'] === 403, (string) $response['status']);
$response = request('GET', '/users.php');
check('User direct accounts page is forbidden', $response['status'] === 403, (string) $response['status']);

$response = request('POST', '/medicine-create.php', [
    'csrf_token' => $userToken,
    'name' => 'ZZ Role User Hack ' . $suffix,
    'generic_name' => 'Blocked',
    'category' => 'Other',
    'dosage' => '1 tablet',
    'quantity' => '1',
    'price' => '1.00',
    'expiration_date' => date('Y-m-d'),
]);
check('User direct create request is forbidden', $response['status'] === 403, (string) $response['status']);
check('User direct create request inserts nothing', db_row('ZZ Role User Hack ' . $suffix) === null);

$response = request('POST', '/medicine-edit.php?id=' . $roleMedicineId, [
    'csrf_token' => $userToken,
    'name' => 'ZZ Role Hacked',
    'generic_name' => 'Blocked',
    'category' => 'Other',
    'dosage' => '1 tablet',
    'quantity' => '1',
    'price' => '1.00',
    'expiration_date' => date('Y-m-d'),
]);
check('User direct edit request is forbidden', $response['status'] === 403, (string) $response['status']);
check('User direct edit request changes nothing', db_row($roleMedicine) !== null);

$response = request('POST', '/medicine-delete.php', [
    'csrf_token' => $userToken,
    'id' => (string) $roleMedicineId,
    'confirmed' => '1',
]);
check('User direct delete request is forbidden', $response['status'] === 403, (string) $response['status']);
check('User direct delete request keeps the row', db_row($roleMedicine) !== null);

$response = request('POST', '/stock-movement.php', [
    'csrf_token' => $userToken,
    'id' => (string) $roleMedicineId,
    'movement_type' => 'in',
    'quantity' => '1',
]);
check('User direct stock movement is forbidden', $response['status'] === 403, (string) $response['status']);
$roleAfterUserAttempt = db_row($roleMedicine);
check('User direct stock movement changes nothing', $roleAfterUserAttempt !== null && (int) $roleAfterUserAttempt['quantity'] === 5);

check('User signs out', sign_out()['status'] === 302);

// Guest is read-only even with a valid CSRF token.
$response = request('GET', '/login.php');
$guestToken = csrf($response['body']);
$response = request('POST', '/login.php', [
    'csrf_token' => $guestToken,
    'action' => 'guest',
]);
check('Guest can continue', $response['status'] === 302);
$response = request('GET', '/index.php');
$guestIndex = $response['body'];
check('Guest sees the inventory', $response['status'] === 200 && str_contains($guestIndex, '>Guest<'));
$guestToken = csrf($guestIndex);

$response = request('POST', '/medicine-create.php', [
    'csrf_token' => $guestToken,
    'name' => 'ZZ Role Guest Hack ' . $suffix,
    'generic_name' => 'Blocked',
    'category' => 'Other',
    'dosage' => '1 tablet',
    'quantity' => '1',
    'price' => '1.00',
    'expiration_date' => date('Y-m-d'),
]);
check('Guest direct create request is forbidden', $response['status'] === 403, (string) $response['status']);
check('Guest direct create request inserts nothing', db_row('ZZ Role Guest Hack ' . $suffix) === null);
$response = request('POST', '/medicine-delete.php', [
    'csrf_token' => $guestToken,
    'id' => (string) $roleMedicineId,
    'confirmed' => '1',
]);
check('Guest direct delete request is forbidden', $response['status'] === 403);
check('Guest direct delete request keeps the row', db_row($roleMedicine) !== null);
$response = request('POST', '/stock-movement.php', [
    'csrf_token' => $guestToken,
    'id' => (string) $roleMedicineId,
    'movement_type' => 'in',
    'quantity' => '1',
]);
check('Guest direct stock movement is forbidden', $response['status'] === 403);
check('Guest direct accounts page is forbidden', request('GET', '/users.php')['status'] === 403);
check('Guest signs out', sign_out()['status'] === 302);

// Staff can sign in and manage medicines, but cannot manage accounts.
check('Staff can sign in with the created password', login_with($staffName, $testPassword)['status'] === 302);
$response = request('GET', '/index.php');
$staffIndex = $response['body'];
check('Staff badge shows the Staff role', str_contains($staffIndex, '>Staff<'));
check('Staff sees Add medicine', str_contains($staffIndex, '>Add medicine<'));
check('Staff cannot see Accounts navigation', !str_contains($staffIndex, '>Accounts<'));
$staffToken = csrf($staffIndex);

$response = request('GET', '/medicine-create.php');
$response = request('POST', '/medicine-create.php', [
    'csrf_token' => csrf($response['body']),
    'name' => $staffMedicine,
    'generic_name' => 'Staff Generic',
    'category' => 'Other',
    'dosage' => '2 tablets',
    'quantity' => '3',
    'price' => '2.00',
    'expiration_date' => date('Y-m-d', strtotime('+60 days')),
    'description' => 'Staff CRUD test.',
]);
$staffMedicineRow = db_row($staffMedicine);
check('Staff can create a medicine', $response['status'] === 302 && $staffMedicineRow !== null);
$staffMedicineId = (int) ($staffMedicineRow['id'] ?? 0);

$response = request('GET', '/medicine-edit.php?id=' . $staffMedicineId);
$response = request('POST', '/medicine-edit.php?id=' . $staffMedicineId, [
    'csrf_token' => csrf($response['body']),
    'name' => $staffMedicine,
    'generic_name' => 'Staff Generic Updated',
    'category' => 'Other',
    'dosage' => '2 tablets',
    'quantity' => '4',
    'price' => '2.50',
    'expiration_date' => date('Y-m-d', strtotime('+70 days')),
    'description' => 'Staff CRUD test updated.',
]);
$staffMedicineRow = db_row($staffMedicine);
check('Staff can edit a medicine', $response['status'] === 302
    && $staffMedicineRow !== null && (int) $staffMedicineRow['quantity'] === 4);

$response = request('GET', '/medicine-view.php?id=' . $staffMedicineId);
$response = request('POST', '/medicine-delete.php', [
    'csrf_token' => csrf($response['body']),
    'id' => (string) $staffMedicineId,
    'confirmed' => '1',
]);
check('Staff can delete a medicine', $response['status'] === 302 && db_row($staffMedicine) === null);

$response = request('POST', '/users.php', [
    'csrf_token' => $staffToken,
    'action' => 'create-staff',
    'username' => 'zz_role_escalate_' . substr($suffix, -6),
    'password' => $testPassword,
    'password_confirmation' => $testPassword,
]);
check('Staff direct account creation is forbidden', $response['status'] === 403, (string) $response['status']);
check('Staff direct account creation inserts nothing', db_account('zz_role_escalate_' . substr($suffix, -6)) === null);
check('Staff signs out', sign_out()['status'] === 302);

// The administrator resets a Staff password from the Accounts page.
check('Administrator can sign in for the reset', login_with($username, $password)['status'] === 302);
$response = request('GET', '/users.php');
$staffId = (int) ($staffAccount['id'] ?? 0);
$response = request('POST', '/users.php', [
    'csrf_token' => csrf($response['body']),
    'action' => 'reset-password',
    'account_id' => (string) $staffId,
    'password' => $newPassword,
    'password_confirmation' => $newPassword,
]);
check('Administrator resets a staff password', $response['status'] === 302);
check('Administrator signs out after the reset', sign_out()['status'] === 302);

$response = login_with($staffName, $testPassword);
check('Old staff password is rejected', $response['status'] === 200
    && str_contains($response['body'], 'Invalid username or password.'));
check('New staff password is accepted', login_with($staffName, $newPassword)['status'] === 302);
check('Reset staff account signs out', sign_out()['status'] === 302);

// Old pending accounts become Users; staff and disabled rows are untouched.
$pendingHash = password_hash($testPassword, PASSWORD_DEFAULT);
$insert = db()->prepare('INSERT INTO users (username, password_hash, role) VALUES (:username, :hash, :role)');
$insert->execute(['username' => $pendingName, 'hash' => $pendingHash, 'role' => 'pending']);
$insert->execute(['username' => $disabledName, 'hash' => $pendingHash, 'role' => 'disabled']);
$converted = migrate_pending_users();
check('Pending accounts are converted to User', $converted >= 1
    && (db_account($pendingName)['role'] ?? '') === 'user');
check('Existing staff role is unchanged by the conversion', (db_account($staffName)['role'] ?? '') === 'staff');
check('Disabled accounts are not reactivated', (db_account($disabledName)['role'] ?? '') === 'disabled');

$response = login_with($pendingName, $testPassword);
check('Converted pending account can sign in as User', $response['status'] === 302);
$response = request('GET', '/index.php');
check('Converted account has User permissions', str_contains($response['body'], '>User<') && !str_contains($response['body'], '>Add medicine<'));
check('Converted account signs out', sign_out()['status'] === 302);

$deleteAccounts = db()->prepare("DELETE FROM users WHERE username LIKE 'zz_role_%' ");
$deleteAccounts->execute();
$deleteRoleMedicines = db()->prepare("DELETE FROM medicines WHERE name LIKE 'ZZ Role %'");
$deleteRoleMedicines->execute();

// ---------------------------------------------------------------------------
// Final checks
// ---------------------------------------------------------------------------
$cleanup->execute();

$phpErrorPattern = '/\b(Fatal error|Parse error|Warning|Notice|Deprecated|Uncaught)\b\s*:/';
$errorPages = 0;
foreach ($bodies as $body) {
    if (preg_match($phpErrorPattern, $body)) {
        $errorPages++;
    }
}
check('No PHP warnings or errors appeared in any response', $errorPages === 0, $errorPages . ' response(s) contained PHP errors');

fwrite(STDOUT, "\n{$passes} passed, {$failures} failed.\n");

@unlink($cookieJar);
exit($failures === 0 ? 0 : 1);
