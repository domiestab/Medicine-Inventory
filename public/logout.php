<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

require_post();

if (!is_logged_in()) {
    redirect('login.php');
}

csrf_verify();
logout_admin();

redirect('login.php?logged_out=1');
