<?php
require_once '../config/database.php';

// Destroy admin session
if (isset($_SESSION['admin_id'])) {
    unset($_SESSION['admin_id']);
    unset($_SESSION['admin_username']);
    unset($_SESSION['admin_name']);
}

session_destroy();

// Redirect to admin login
header('Location: login.php?message=logged_out');
exit();
?>