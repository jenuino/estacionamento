<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(home_for_role(user_role()));
}
redirect('login.php');
