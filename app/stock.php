<?php
declare(strict_types=1);

/**
 * Stock in/out movement log.
 *
 * Every adjustment writes one row to stock_movements and updates the
 * medicine quantity in the same transaction, so the total and the history
 * cannot disagree.
 */

/**
 * @return array<string, string>
 */
function stock_movement_types(): array
{
    return [
        'in' => 'Stock in',
        'out' => 'Stock out',
    ];
}

/**
 * Validate a stock adjustment form submission.
 *
 * @return array{0: array{type: string, quantity: int, note: ?string}, 1: array<string, string>}
 */
function validate_stock_movement(array $input): array
{
    $type = input_text($input, 'movement_type');
    $quantityRaw = input_text($input, 'quantity');
    $note = input_text($input, 'note');

    $data = ['type' => $type, 'quantity' => 0, 'note' => $note === '' ? null : $note];
    $errors = [];

    if ($type === '') {
        $errors['movement_type'] = 'Choose stock in or stock out.';
    } elseif (!array_key_exists($type, stock_movement_types())) {
        $errors['movement_type'] = 'Choose a valid movement type.';
    }

    if ($quantityRaw === '') {
        $errors['quantity'] = 'Enter how many units to move.';
    } elseif (!preg_match('/^\d+$/', $quantityRaw)) {
        $errors['quantity'] = 'The quantity must be a whole number.';
    } else {
        $quantity = filter_var($quantityRaw, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 1000000],
        ]);
        if ($quantity === false) {
            $errors['quantity'] = 'The quantity must be between 1 and 1,000,000.';
        } else {
            $data['quantity'] = $quantity;
        }
    }

    if ($note !== '' && mb_strlen($note) > 255) {
        $errors['note'] = 'The reason must be 255 characters or fewer.';
    }

    return [$data, $errors];
}

/**
 * Record one stock adjustment and update the medicine total atomically.
 *
 * @param array{type: string, quantity: int, note: ?string} $data
 * @return string|null Error message for the user, or null on success.
 */
function record_stock_movement(int $medicineId, array $data, string $performedBy): ?string
{
    $quantity = (int) $data['quantity'];
    $type = (string) $data['type'];

    if ($quantity < 1) {
        return 'Enter at least one unit.';
    }

    if (!array_key_exists($type, stock_movement_types())) {
        return 'Choose a valid movement type.';
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        // Lock the row so two adjustments cannot overwrite each other's total.
        $lock = $pdo->prepare('SELECT quantity FROM medicines WHERE id = :id FOR UPDATE');
        $lock->execute(['id' => $medicineId]);
        $current = $lock->fetchColumn();

        if ($current === false) {
            $pdo->rollBack();
            return 'This medicine no longer exists.';
        }

        $current = (int) $current;
        $delta = $type === 'in' ? $quantity : -$quantity;
        $newQuantity = $current + $delta;

        if ($newQuantity < 0) {
            $pdo->rollBack();
            return 'Only ' . $current . ' unit' . ($current === 1 ? '' : 's')
                . ' in stock, so ' . $quantity . ' cannot be removed.';
        }

        $update = $pdo->prepare(
            'UPDATE medicines SET quantity = :quantity, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $update->execute(['quantity' => $newQuantity, 'id' => $medicineId]);

        $insert = $pdo->prepare(
            'INSERT INTO stock_movements (medicine_id, movement_type, quantity, note, created_by)
             VALUES (:medicine_id, :movement_type, :quantity, :note, :created_by)'
        );
        $insert->execute([
            'medicine_id' => $medicineId,
            'movement_type' => $type,
            'quantity' => $quantity,
            'note' => $data['note'],
            'created_by' => $performedBy,
        ]);

        $pdo->commit();

        return null;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

/**
 * Newest movements first for one medicine.
 *
 * @return array<int, array<string, mixed>>
 */
function stock_movements_for_medicine(int $medicineId, int $limit = 50): array
{
    $limit = max(1, min(200, $limit));

    $statement = db()->prepare(
        'SELECT * FROM stock_movements
         WHERE medicine_id = :medicine_id
         ORDER BY created_at DESC, id DESC
         LIMIT ' . $limit
    );
    $statement->execute(['medicine_id' => $medicineId]);

    return $statement->fetchAll();
}

/**
 * Total units added and removed for one medicine.
 *
 * @return array{in: int, out: int}
 */
function stock_movement_totals(int $medicineId): array
{
    $statement = db()->prepare(
        'SELECT movement_type, COALESCE(SUM(quantity), 0) AS units
         FROM stock_movements
         WHERE medicine_id = :medicine_id
         GROUP BY movement_type'
    );
    $statement->execute(['medicine_id' => $medicineId]);

    $totals = ['in' => 0, 'out' => 0];
    foreach ($statement->fetchAll() as $row) {
        $type = (string) ($row['movement_type'] ?? '');
        if (isset($totals[$type])) {
            $totals[$type] = (int) ($row['units'] ?? 0);
        }
    }

    return $totals;
}

/**
 * @return array{label: string, tone: string}
 */
function stock_movement_info(string $type): array
{
    return $type === 'out'
        ? ['label' => 'Stock out', 'tone' => 'danger']
        : ['label' => 'Stock in', 'tone' => 'success'];
}
