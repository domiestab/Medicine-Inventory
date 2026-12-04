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
        $imageError = null;
        $image = store_medicine_image($_FILES['image'] ?? [], $imageError);

        if ($imageError !== null) {
            $errors['image'] = $imageError;
        } else {
            $data['image'] = $image;

            try {
                create_medicine($data);
            } catch (Throwable $exception) {
                delete_medicine_image_file($image);
                throw $exception;
            }

            flash('success', '“' . $data['name'] . '” was added to the inventory.');
            redirect('index.php');
        }
    }

    $medicine = array_merge($medicine, $data);
}

render_page('medicine-form', [
    'pageTitle' => 'Add medicine',
    'activeNav' => 'add',
    'breadcrumb' => [
        ['label' => 'Dashboard', 'url' => url('index.php')],
        ['label' => 'Add medicine'],
    ],
    'medicine' => $medicine,
    'errors' => $errors,
    'isEdit' => false,
]);
