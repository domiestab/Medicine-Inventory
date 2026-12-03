<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

require_editor();

$medicine = empty_medicine();
$errors = [];

if (is_post()) {
    csrf_verify();
    [$data, $errors] = validate_medicine($_POST);

    if ($errors === []) {
        create_medicine($data);
        flash('success', '“' . $data['name'] . '” was added to the inventory.');
        redirect('index.php');
    }

    $medicine = array_merge($medicine, $data);
}

render_page('medicine-form', [
    'pageTitle' => 'Add medicine',
    'activeNav' => 'add',
    'medicine' => $medicine,
    'errors' => $errors,
    'isEdit' => false,
]);
