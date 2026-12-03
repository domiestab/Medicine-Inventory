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
 * @return array{status: int, body: string, headers: array<string, string>, error: string}
 */
function request(string $method, string $path, ?array $post = null): array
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
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post ?? []));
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

foreach (['Total medicines' => 'total', 'Low stock' => 'low_stock', 'Expiring soon' => 'expiring', 'Expired' => 'expired'] as $label => $key) {
    $pattern = '/' . preg_quote($label, '/') . '.*?stat-card__value">(\d+)</s';
    preg_match($pattern, $indexHtml, $matches);
    check(
        'Summary card is correct: ' . $label,
        isset($matches[1]) && (int) $matches[1] === (int) $expectedSummary[$key],
        'expected ' . (int) $expectedSummary[$key] . ', found ' . ($matches[1] ?? 'none')
    );
}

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
