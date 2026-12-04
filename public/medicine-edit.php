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
$currentImage = medicine_image_filename($medicine['image'] ?? null);

if (is_post()) {
    csrf_verify();
    [$data, $errors] = validate_medicine($_POST);
    $removeImage = isset($_POST['remove_image']);

    if ($errors === []) {
        $imageError = null;
        $newImage = store_medicine_image($_FILES['image'] ?? [], $imageError);

        if ($imageError !== null) {
            $errors['image'] = $imageError;
        } else {
            $image = $removeImage ? null : $currentImage;
            if ($newImage !== null) {
                $image = $newImage;
            }

            $data['image'] = $image;

            try {
                $updated = update_medicine($id, $data);
            } catch (Throwable $exception) {
                delete_medicine_image_file($newImage);
                throw $exception;
            }

            if (!$updated) {
                delete_medicine_image_file($newImage);
                throw new RuntimeException('The medicine could not be updated.');
            }

            if ($currentImage !== null && $currentImage !== $image) {
                delete_medicine_image_file($currentImage);
            }

            flash('success', '“' . $data['name'] . '” was updated.');
            redirect('medicine-view.php?id=' . $id);
        }
    }

    $medicine = array_merge($medicine, $data);
}

render_page('medicine-form', [
    'pageTitle' => 'Edit medicine',
    'activeNav' => 'edit',
    'breadcrumb' => [
        ['label' => 'Dashboard', 'url' => url('index.php')],
        ['label' => 'All medicines', 'url' => url('index.php?scope=all#inventory')],
        ['label' => 'Edit medicine'],
    ],
    'medicine' => $medicine,
    'errors' => $errors,
    'isEdit' => true,
]);
