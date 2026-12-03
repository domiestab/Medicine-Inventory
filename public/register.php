<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$username = '';

if (is_post()) {
    csrf_verify();

    [$data, $errors] = validate_registration($_POST);
    $username = $data['username'];

    if ($errors === []) {
        try {
            create_user($data['username'], $data['password']);
            flash('success', 'Your account was created. An administrator must approve it before you can sign in.');
            redirect('login.php');
        } catch (PDOException $exception) {
            error_log('[MediTrack] Registration failed: ' . $exception->getMessage());
            $errors['form'] = 'The account could not be created. The username may already be taken.';
        }
    }
}

render_page('register', [
    'pageTitle' => 'Create account',
    'errors' => $errors,
    'username' => $username,
], 'auth');
