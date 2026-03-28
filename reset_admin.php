<?php
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

// Create fresh password hash for admin123
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

// Update or insert admin user
$sql = "INSERT INTO admin_users (username, password) VALUES ('admin', ?) 
        ON DUPLICATE KEY UPDATE password = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $hash, $hash);

if ($stmt->execute()) {
    echo "✅ Admin password reset successfully!";
    echo "<br>Username: admin";
    echo "<br>Password: admin123";
    echo "<br><br><a href='admin_login.php'>Go to Admin Login</a>";
} else {
    echo "❌ Error resetting password: " . $conn->error;
}
?>
