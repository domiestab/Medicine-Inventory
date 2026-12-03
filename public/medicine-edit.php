<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

require_editor();

$idParam = get_string('id');
if ($idParam === '') {
    $idParam = post_string('id');
}

$id = positive_id($idParam);
if ($id === null) {
    render_error_page(404, 'Medicine not found', 'The medicine you are looking for does not exist or was removed.');
    exit;
}

$medicine = find_medicine($id);
if ($medicine === null) {
    render_error_page(404, 'Medicine not found', 'The medicine you are looking for does not exist or was removed.');
    exit;
}

$errors = [];

if (is_post()) {
    csrf_verify();
    [$data, $errors] = validate_medicine($_POST);

    if ($errors === []) {
        update_medicine($id, $data);
        flash('success', '“' . $data['name'] . '” was updated.');
        redirect('medicine-view.php?id=' . $id);
    }

    $medicine = array_merge($medicine, $data);
}

render_page('medicine-form', [
    'pageTitle' => 'Edit medicine',
    'activeNav' => 'inventory',
    'medicine' => $medicine,
    'errors' => $errors,
    'isEdit' => true,
]);
