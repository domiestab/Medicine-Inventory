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
    ];
}

function input_text(array $input, string $key): string
{
    $value = $input[$key] ?? '';
    return is_string($value) ? trim($value) : '';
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
            (name, generic_name, category, dosage, quantity, price, expiration_date, description)
         VALUES
            (:name, :generic_name, :category, :dosage, :quantity, :price, :expiration_date, :description)'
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
    ]);
}

function delete_medicine(int $id): bool
{
    $statement = db()->prepare('DELETE FROM medicines WHERE id = :id');
    return $statement->execute(['id' => $id]);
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
