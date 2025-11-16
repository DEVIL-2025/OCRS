<?php
require_once '../config/config.php';

// Clear all admin session variables
unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);
unset($_SESSION['admin_email']);
unset($_SESSION['admin_role']);

// Set success message
$_SESSION['admin_success_message'] = 'You have been successfully logged out.';

// Redirect to admin login
redirect('admin/index.php');
?>
