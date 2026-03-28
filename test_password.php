<?php
// Test password verification
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

$sql = "SELECT username, password FROM admin_users WHERE username = 'admin'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $admin = $result->fetch_assoc();
    echo "Username: " . $admin['username'] . "<br>";
    echo "Password Hash: " . $admin['password'] . "<br><br>";
    
    // Test password verification
    $test_password = 'admin123';
    if (password_verify($test_password, $admin['password'])) {
        echo "✅ Password 'admin123' is CORRECT!";
    } else {
        echo "❌ Password 'admin123' is INCORRECT!";
        
        // Create new hash for admin123
        $new_hash = password_hash('admin123', PASSWORD_DEFAULT);
        echo "<br><br>New hash for admin123: " . $new_hash;
        
        // Update the database
        $update_sql = "UPDATE admin_users SET password = ? WHERE username = 'admin'";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("s", $new_hash);
        if ($stmt->execute()) {
            echo "<br><br>✅ Database updated with new password hash!";
        }
    }
} else {
    echo "❌ Admin user not found in database!";
}
?>
