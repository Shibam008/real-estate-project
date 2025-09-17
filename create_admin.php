<?php
// Temporary script to create admin user
// Place this file in your rems root directory and run it once
// Then delete this file for security

require_once 'config/database.php';

try {
    $pdo = getConnection();
    
    // Delete existing admin user
    $stmt = $pdo->prepare("DELETE FROM admin WHERE username = 'admin'");
    $stmt->execute();
    
    // Create new admin user
    $username = 'admin';
    $email = 'admin@rems.com';
    $password = 'admin123';
    $full_name = 'System Administrator';
    
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO admin (username, email, password, full_name) VALUES (?, ?, ?, ?)");
    $result = $stmt->execute([$username, $email, $hashed_password, $full_name]);
    
    if ($result) {
        echo "<h2>✅ Admin user created successfully!</h2>";
        echo "<p><strong>Username:</strong> admin</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
        echo "<p><strong>Email:</strong> admin@rems.com</p>";
        echo "<hr>";
        echo "<p style='color: red;'><strong>⚠️ IMPORTANT: Delete this file (create_admin.php) immediately for security!</strong></p>";
        echo "<p><a href='admin/login.php'>Go to Admin Login</a></p>";
    } else {
        echo "<h2>❌ Failed to create admin user</h2>";
    }
    
    // Verify by checking if user exists
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if ($admin) {
        echo "<h3>✅ Verification: Admin user exists in database</h3>";
        echo "<p>ID: " . $admin['id'] . "</p>";
        echo "<p>Username: " . $admin['username'] . "</p>";
        echo "<p>Email: " . $admin['email'] . "</p>";
    } else {
        echo "<h3>❌ Verification failed: Admin user not found</h3>";
    }
    
} catch(PDOException $e) {
    echo "<h2>❌ Database Error:</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "<p>Please check your database connection settings in config/database.php</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; }
h2, h3 { color: #333; }
p { margin: 10px 0; }
a { color: #4a90e2; text-decoration: none; }
a:hover { text-decoration: underline; }
</style>