<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$username = '';
$loggedOut = get_string('logged_out') === '1';

if (is_post()) {
    csrf_verify();

    if (post_string('action') === 'guest') {
        login_as_guest();
        flash('info', 'You are browsing as a guest. Inventory changes are disabled.');
        redirect('index.php');
    }

    $username = post_string('username');
    $password = $_POST['password'] ?? '';
    $password = is_string($password) ? $password : '';

    if ($username === '') {
        $errors['username'] = 'Enter your username.';
    }

    if ($password === '') {
        $errors['password'] = 'Enter your password.';
    }

    if ($errors === []) {
        $loginError = attempt_login($username, $password);

        if ($loginError === null) {
            flash('success', 'Welcome back. You are signed in.');
            redirect('index.php');
        }

        $errors['form'] = $loginError;
    }
}

render_page('login', [
    'pageTitle' => 'Sign in',
    'errors' => $errors,
    'username' => $username,
    'loggedOut' => $loggedOut,
], 'auth');
