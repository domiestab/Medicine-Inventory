<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

require_admin();

$errors = [];
$newUsername = '';

if (is_post()) {
    csrf_verify();

    $action = post_string('action');

    if ($action === 'create-staff') {
        [$data, $errors] = validate_registration($_POST);
        $newUsername = $data['username'];

        if ($errors === []) {
            try {
                // Only the administrator reaches this page, and this helper
                // always writes the staff role, never admin.
                create_staff_account($data['username'], $data['password']);
                flash('success', 'The staff account was created. The staff member can now sign in.');
                redirect('users.php');
            } catch (PDOException $exception) {
                error_log('[MediTrack] Staff account creation failed: ' . $exception->getMessage());
                $errors['form'] = 'The staff account could not be created. The username may already be taken.';
            }
        }
    } elseif ($action === 'reset-password') {
        $id = positive_id(post_string('account_id'));
        [$password, $passwordErrors] = validate_password_reset($_POST);

        if ($id === null) {
            $passwordErrors['form'] = 'Select an account to reset.';
        }

        if ($passwordErrors !== []) {
            flash('error', reset($passwordErrors) ?: 'The password could not be reset.');
        } elseif (reset_user_password($id, $password)) {
            flash('success', 'The password was reset. The account holder can sign in with the new password.');
        } else {
            flash('error', 'That account could not be found. The environment administrator is changed through ADMIN_PASSWORD_HASH.');
        }

        redirect('users.php');
    } else {
        flash('error', 'That account action is not supported.');
        redirect('users.php');
    }
}

render_page('users', [
    'pageTitle' => 'Accounts',
    'activeNav' => 'accounts',
    'breadcrumb' => [
        ['label' => 'Dashboard', 'url' => url('index.php')],
        ['label' => 'Accounts'],
    ],
    'accounts' => list_accounts(),
    'errors' => $errors,
    'newUsername' => $newUsername,
]);
