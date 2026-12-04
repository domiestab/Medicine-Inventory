<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

require_editor();
require_post();
csrf_verify();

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

if (!isset($_POST['confirmed'])) {
    render_page('medicine-delete', [
        'pageTitle' => 'Delete medicine',
        'activeNav' => 'delete',
        'breadcrumb' => [
            ['label' => 'Dashboard', 'url' => url('index.php')],
            ['label' => 'All medicines', 'url' => url('index.php?scope=all#inventory')],
            ['label' => 'Delete medicine'],
        ],
        'medicine' => $medicine,
    ]);
    exit;
}

delete_medicine($id);
delete_medicine_image_file($medicine['image'] ?? null);
flash('success', '“' . $medicine['name'] . '” was deleted from the inventory.');
redirect('index.php');
