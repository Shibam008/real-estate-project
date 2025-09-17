<?php
require_once '../config/database.php';

// Destroy user session
if (isset($_SESSION['user_id'])) {
    unset($_SESSION['user_id']);
    unset($_SESSION['user_email']);
    unset($_SESSION['user_name']);
    unset($_SESSION['user_type']);
}

session_destroy();

// Redirect to homepage
header('Location: ../index.php?message=logged_out');
exit();
?>