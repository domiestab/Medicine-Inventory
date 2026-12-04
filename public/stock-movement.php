<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

require_editor();
require_post();

$id = positive_id(post_string('id'));

if ($id === null) {
    render_error_page(404, 'Medicine not found', 'The medicine you are looking for does not exist or was removed.');
    exit;
}

$medicine = find_medicine($id);
if ($medicine === null) {
    render_error_page(404, 'Medicine not found', 'The medicine you are looking for does not exist or was removed.');
    exit;
}

csrf_verify();

[$data, $errors] = validate_stock_movement($_POST);

if ($errors !== []) {
    flash('error', reset($errors));
    redirect('medicine-view.php?id=' . $id . '#stock-log');
}

$error = record_stock_movement($id, $data, (string) (current_user() ?? 'Unknown'));

if ($error !== null) {
    flash('error', $error);
    redirect('medicine-view.php?id=' . $id . '#stock-log');
}

$verb = $data['type'] === 'in' ? 'added to' : 'removed from';
flash(
    'success',
    $data['quantity'] . ' unit' . ($data['quantity'] === 1 ? '' : 's') . ' ' . $verb . ' “'
        . $medicine['name'] . '”.'
);

redirect('medicine-view.php?id=' . $id . '#stock-log');
