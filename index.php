<?php
require __DIR__ . '/includes/config.php';
if (!user()) {
    redirect('login.php');
}
redirect(user()['role'] === 'admin' ? 'admin_assign.php' : 'dashboard.php');
