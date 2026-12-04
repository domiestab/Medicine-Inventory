<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

require_login();

$id = positive_id(get_string('id'));
if ($id === null) {
    render_error_page(404, 'Medicine not found', 'The medicine you are looking for does not exist or was removed.');
    exit;
}

$medicine = find_medicine($id);
if ($medicine === null) {
    render_error_page(404, 'Medicine not found', 'The medicine you are looking for does not exist or was removed.');
    exit;
}

render_page('medicine-view', [
    'pageTitle' => 'Medicine details',
    'activeNav' => 'view',
    'breadcrumb' => [
        ['label' => 'Dashboard', 'url' => url('index.php')],
        ['label' => 'All medicines', 'url' => url('index.php?scope=all#inventory')],
        ['label' => (string) $medicine['name']],
    ],
    'medicine' => $medicine,
    'movements' => stock_movements_for_medicine($id),
    'movementTotals' => stock_movement_totals($id),
]);
