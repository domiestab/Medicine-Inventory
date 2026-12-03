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

    // Self-registration can only create a read-only User account. Any role
    // field in the request is ignored; create_user() fixes the role server-side.
    [$data, $errors] = validate_registration($_POST);
    $username = $data['username'];

    if ($errors === []) {
        try {
            create_user($data['username'], $data['password']);
            start_authenticated_session($data['username'], ROLE_USER);
            flash('success', 'Your account was created. You are signed in.');
            redirect('index.php');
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
