<?php
declare(strict_types=1);

/**
 * Medicine domain logic: validation and database queries.
 * All SQL uses prepared statements.
 */

/**
 * @return array<string, string>
 */
function empty_medicine(): array
{
    return [
        'id' => '',
        'name' => '',
        'generic_name' => '',
        'category' => '',
        'dosage' => '',
        'quantity' => '',
        'price' => '',
        'expiration_date' => '',
        'description' => '',
        'image' => '',
    ];
}

function input_text(array $input, string $key): string
{
    $value = $input[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

const MEDICINE_IMAGE_MAX_BYTES = 2097152;

/**
 * @return array<string, string> MIME type to file extension.
 */
function medicine_image_types(): array
{
    return [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
}

function medicine_upload_directory(): string
{
    return BASE_PATH . '/public/uploads/medicines';
}

/**
 * Accept only filenames created by this application.
 */
function medicine_image_filename(mixed $value): ?string
{
    if (!is_string($value)) {
        return null;
    }

    $value = basename(trim($value));
    return preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp)$/', $value) === 1 ? $value : null;
}

/**
 * @param array<string, mixed> $medicine
 */
function medicine_image_url(array $medicine): string
{
    $filename = medicine_image_filename($medicine['image'] ?? null);
    return $filename === null ? '' : url('uploads/medicines/' . rawurlencode($filename));
}

/**
 * Markup shared by list, card and detail views.
 *
 * @param array<string, mixed> $medicine
 */
function medicine_image_markup(array $medicine, string $class = '', string $loading = 'lazy'): string
{
    $name = trim((string) ($medicine['name'] ?? ''));
    $name = $name !== '' ? $name : 'this medicine';
    $classes = 'medicine-thumb' . ($class !== '' ? ' ' . $class : '');
    $placeholder = '<span class="medicine-thumb__placeholder" aria-hidden="true">' . icon('pill') . '</span>';
    $imageUrl = medicine_image_url($medicine);

    if ($imageUrl === '') {
        return '<span class="' . e($classes) . ' is-missing" role="img" aria-label="'
            . e('No image available for ' . $name) . '">' . $placeholder . '</span>';
    }

    $fallback = 'No image available for ' . $name;

    return '<span class="' . e($classes) . '" data-image-thumb data-fallback-label="' . e($fallback) . '">'
        . '<img src="' . e($imageUrl) . '" alt="' . e('Photo of ' . $name) . '" '
        . 'loading="' . e($loading) . '" decoding="async" data-medicine-image>'
        . $placeholder
        . '</span>';
}

/**
 * Validate and store an uploaded medicine photo.
 *
 * @param array<string, mixed> $file A single entry from $_FILES.
 * @return string|null Generated filename, or null when no file was uploaded.
 */
function store_medicine_image(array $file, ?string &$error = null): ?string
{
    $error = null;

    if ($file === [] || !isset($file['error'])) {
        return null;
    }

    $errorCode = (int) $file['error'];
    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        $error = match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The image is larger than the 2 MB limit.',
            UPLOAD_ERR_PARTIAL => 'The image was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION => 'The image could not be saved. Please try again.',
            default => 'The image could not be uploaded. Please try again.',
        };
        return null;
    }

    $tmpPath = isset($file['tmp_name']) && is_string($file['tmp_name']) ? $file['tmp_name'] : '';
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        $error = 'The image could not be uploaded. Please choose the file again.';
        return null;
    }

    $size = (int) ($file['size'] ?? 0);
    $actualSize = @filesize($tmpPath);
    if ($actualSize !== false) {
        $size = max($size, (int) $actualSize);
    }

    if ($size <= 0) {
        $error = 'The selected image is empty.';
        return null;
    }

    if ($size > MEDICINE_IMAGE_MAX_BYTES) {
        $error = 'The image is larger than the 2 MB limit.';
        return null;
    }

    $mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detected = $finfo->file($tmpPath);
        $mime = is_string($detected) ? strtolower($detected) : '';
    }

    $types = medicine_image_types();
    if ($mime === '' || !isset($types[$mime])) {
        $imageInfo = @getimagesize($tmpPath);
        $mime = is_array($imageInfo) ? strtolower((string) ($imageInfo['mime'] ?? '')) : '';
    }

    if (!isset($types[$mime])) {
        $error = 'Choose a JPG, PNG or WebP image.';
        return null;
    }

    if (@getimagesize($tmpPath) === false) {
        $error = 'The selected file is not a valid image.';
        return null;
    }

    $directory = medicine_upload_directory();
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        $error = 'The image folder is not writable. Contact the administrator.';
        return null;
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    $destination = $directory . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmpPath, $destination)) {
        $error = 'The image could not be saved. Please try again.';
        return null;
    }

    @chmod($destination, 0644);

    return $filename;
}

function delete_medicine_image_file(mixed $value): void
{
    $filename = medicine_image_filename($value);
    if ($filename === null) {
        return;
    }

    $path = medicine_upload_directory() . DIRECTORY_SEPARATOR . $filename;
    if (is_file($path)) {
        @unlink($path);
    }
}

/**
 * Validate and normalise a medicine form submission.
 *
 * @return array{0: array<string, mixed>, 1: array<string, string>}
 */
function validate_medicine(array $input): array
{
    $data = [
        'name' => input_text($input, 'name'),
        'generic_name' => input_text($input, 'generic_name'),
        'category' => input_text($input, 'category'),
        'dosage' => input_text($input, 'dosage'),
        'quantity' => input_text($input, 'quantity'),
        'price' => input_text($input, 'price'),
        'expiration_date' => input_text($input, 'expiration_date'),
        'description' => input_text($input, 'description'),
    ];

    $errors = [];

    if ($data['name'] === '') {
        $errors['name'] = 'Enter the medicine name.';
    } elseif (mb_strlen($data['name']) < 2) {
        $errors['name'] = 'The medicine name must be at least 2 characters.';
    } elseif (mb_strlen($data['name']) > 150) {
        $errors['name'] = 'The medicine name must be 150 characters or fewer.';
    }

    if ($data['generic_name'] === '') {
        $errors['generic_name'] = 'Enter the generic name.';
    } elseif (mb_strlen($data['generic_name']) < 2) {
        $errors['generic_name'] = 'The generic name must be at least 2 characters.';
    } elseif (mb_strlen($data['generic_name']) > 150) {
        $errors['generic_name'] = 'The generic name must be 150 characters or fewer.';
    }

    if ($data['category'] === '') {
        $errors['category'] = 'Select a category.';
    } elseif (!in_array($data['category'], MEDICINE_CATEGORIES, true)) {
        $errors['category'] = 'Select a valid category from the list.';
    }

    if ($data['dosage'] === '') {
        $errors['dosage'] = 'Enter the dosage (for example 500 mg tablet).';
    } elseif (mb_strlen($data['dosage']) > 80) {
        $errors['dosage'] = 'The dosage must be 80 characters or fewer.';
    }

    if ($data['quantity'] === '') {
        $errors['quantity'] = 'Enter the quantity in stock.';
    } elseif (!preg_match('/^\d+$/', $data['quantity'])) {
        $errors['quantity'] = 'The quantity must be a whole number.';
    } else {
        $quantity = filter_var($data['quantity'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 1000000],
        ]);
        if ($quantity === false) {
            $errors['quantity'] = 'The quantity must be between 0 and 1,000,000.';
        } else {
            $data['quantity'] = $quantity;
        }
    }

    if ($data['price'] === '') {
        $errors['price'] = 'Enter the price.';
    } elseif (!is_numeric($data['price'])) {
        $errors['price'] = 'The price must be a number.';
    } else {
        $price = (float) $data['price'];
        if ($price < 0 || $price > 9999999.99) {
            $errors['price'] = 'The price must be between 0.00 and 9,999,999.99.';
        } else {
            $data['price'] = number_format($price, 2, '.', '');
        }
    }

    if ($data['expiration_date'] === '') {
        $errors['expiration_date'] = 'Select the expiration date.';
    } elseif (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data['expiration_date'], $matches)) {
        $errors['expiration_date'] = 'Enter the expiration date as YYYY-MM-DD.';
    } elseif (!checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
        $errors['expiration_date'] = 'Enter a valid calendar date.';
    }

    if ($data['description'] !== '' && mb_strlen($data['description']) > 2000) {
        $errors['description'] = 'The description must be 2,000 characters or fewer.';
    }

    $data['description'] = $data['description'] === '' ? null : $data['description'];

    return [$data, $errors];
}

function find_medicine(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $statement = db()->prepare('SELECT * FROM medicines WHERE id = :id');
    $statement->execute(['id' => $id]);
    $medicine = $statement->fetch();

    return is_array($medicine) ? $medicine : null;
}

/**
 * @param array<string, mixed> $data Validated data from validate_medicine().
 */
function create_medicine(array $data): void
{
    $statement = db()->prepare(
        'INSERT INTO medicines
            (name, generic_name, category, dosage, quantity, price, expiration_date, description, image)
         VALUES
            (:name, :generic_name, :category, :dosage, :quantity, :price, :expiration_date, :description, :image)'
    );

    $statement->execute([
        'name' => $data['name'],
        'generic_name' => $data['generic_name'],
        'category' => $data['category'],
        'dosage' => $data['dosage'],
        'quantity' => $data['quantity'],
        'price' => $data['price'],
        'expiration_date' => $data['expiration_date'],
        'description' => $data['description'],
        'image' => $data['image'] ?? null,
    ]);
}

/**
 * @param array<string, mixed> $data Validated data from validate_medicine().
 */
function update_medicine(int $id, array $data): bool
{
    $statement = db()->prepare(
        'UPDATE medicines SET
            name = :name,
            generic_name = :generic_name,
            category = :category,
            dosage = :dosage,
            quantity = :quantity,
            price = :price,
            expiration_date = :expiration_date,
            description = :description,
            image = :image,
            updated_at = CURRENT_TIMESTAMP
         WHERE id = :id'
    );

    return $statement->execute([
        'id' => $id,
        'name' => $data['name'],
        'generic_name' => $data['generic_name'],
        'category' => $data['category'],
        'dosage' => $data['dosage'],
        'quantity' => $data['quantity'],
        'price' => $data['price'],
        'expiration_date' => $data['expiration_date'],
        'description' => $data['description'],
        'image' => $data['image'] ?? null,
    ]);
}

function delete_medicine(int $id): bool
{
    $statement = db()->prepare('DELETE FROM medicines WHERE id = :id');
    return $statement->execute(['id' => $id]);
}

/**
 * Medicine totals grouped by category, including categories with no records.
 *
 * @return array<string, int>
 */
function medicine_category_counts(): array
{
    $counts = array_fill_keys(MEDICINE_CATEGORIES, 0);

    $rows = db()->query('SELECT category, COUNT(*) AS total FROM medicines GROUP BY category')->fetchAll();
    foreach ($rows as $row) {
        $category = (string) ($row['category'] ?? '');
        if ($category === '') {
            continue;
        }
        $counts[$category] = (int) ($row['total'] ?? 0);
    }

    return $counts;
}

/**
 * Inventory-wide counts for the dashboard cards.
 *
 * @return array{total: int, low_stock: int, expiring: int, expired: int}
 */
function medicine_summary(): array
{
    $today = date('Y-m-d');
    $soon = date('Y-m-d', strtotime('+30 days'));

    $statement = db()->prepare(
        'SELECT
            COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN quantity <= 10 THEN 1 ELSE 0 END), 0) AS low_stock,
            COALESCE(SUM(CASE WHEN expiration_date >= :today_start AND expiration_date <= :soon_end THEN 1 ELSE 0 END), 0) AS expiring,
            COALESCE(SUM(CASE WHEN expiration_date < :today_expired THEN 1 ELSE 0 END), 0) AS expired
         FROM medicines'
    );

    $statement->execute([
        'today_start' => $today,
        'soon_end' => $soon,
        'today_expired' => $today,
    ]);

    $row = $statement->fetch();

    return [
        'total' => (int) ($row['total'] ?? 0),
        'low_stock' => (int) ($row['low_stock'] ?? 0),
        'expiring' => (int) ($row['expiring'] ?? 0),
        'expired' => (int) ($row['expired'] ?? 0),
    ];
}
