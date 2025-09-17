<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');  // Change this to your database username
define('DB_PASS', '');      // Change this to your database password
define('DB_NAME', 'rems_db');

// Create database connection
function getConnection() {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch(PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
}

// Site configuration
define('SITE_URL', 'http://localhost/real-estate-project'); // Change this to your site URL
define('ADMIN_URL', SITE_URL . '/admin');
define('USER_URL', SITE_URL . '/user');

// Image upload paths
define('PROPERTY_IMAGE_PATH', 'images/properties/');
define('USER_IMAGE_PATH', 'images/users/');

// Session configuration
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>