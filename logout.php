<?php
require_once __DIR__ . '/includes/functions.php';

unset($_SESSION['user_id']);
unset($_SESSION['user_name']);
unset($_SESSION['user_email']);
unset($_SESSION['user_role']);

set_flash('info', 'You have been logged out successfully.');
header('Location: login.php');
exit;
