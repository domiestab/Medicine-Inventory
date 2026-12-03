<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

require_admin();

if (is_post()) {
    csrf_verify();

    $action = post_string('action');
    $id = positive_id(post_string('id'));

    if ($id === null || !in_array($action, ['approve', 'reject'], true)) {
        flash('error', 'That account request could not be found.');
        redirect('users.php');
    }

    if ($action === 'approve') {
        if (approve_user($id)) {
            flash('success', 'The account was approved. The staff member can now sign in.');
        } else {
            flash('error', 'The account was already reviewed or no longer exists.');
        }
    } else {
        if (reject_user($id)) {
            flash('success', 'The account request was removed.');
        } else {
            flash('error', 'The account was already reviewed or no longer exists.');
        }
    }

    redirect('users.php');
}

render_page('users', [
    'pageTitle' => 'Staff accounts',
    'activeNav' => 'accounts',
    'pendingUsers' => find_pending_users(),
]);
