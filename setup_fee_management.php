<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Create fee_payments table
$create_payments_table = "
CREATE TABLE IF NOT EXISTS fee_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    remarks TEXT,
    created_by VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
)";

// Create fee_receipts table
$create_receipts_table = "
CREATE TABLE IF NOT EXISTS fee_receipts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    receipt_path VARCHAR(255) NOT NULL,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    approved_by VARCHAR(100),
    approved_date TIMESTAMP NULL,
    rejected_by VARCHAR(100),
    rejected_date TIMESTAMP NULL,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
)";

// Execute table creation
try {
    $conn->query($create_payments_table);
    $conn->query($create_receipts_table);
    
    // Check if tables exist
    $payments_check = $conn->query("SHOW TABLES LIKE 'fee_payments'");
    $receipts_check = $conn->query("SHOW TABLES LIKE 'fee_receipts'");
    
    if ($payments_check->num_rows > 0 && $receipts_check->num_rows > 0) {
        $success = 'Fee management tables created successfully!';
    } else {
        $error = 'Error creating fee management tables!';
    }
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Setup Fee Management</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>💰 Setup Fee Management</h1>
            <p>Create database tables for fee management system</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard_clean.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="fee_management.php" class="btn btn-warning">💰 Fee Management</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <?php if ($success): ?>
            <div class="card">
                <div style="text-align: center; padding: 40px; color: #155724;">
                    <h2>✅ Setup Complete!</h2>
                    <p><?php echo $success; ?></p>
                    <p>The following tables have been created:</p>
                    <ul style="text-align: left; max-width: 400px; margin: 20px auto;">
                        <li>fee_payments - Stores fee payment records</li>
                        <li>fee_receipts - Stores uploaded fee receipts</li>
                    </ul>
                    <a href="fee_management.php" class="btn btn-success">🚀 Go to Fee Management</a>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="card">
                <div style="text-align: center; padding: 40px; color: #721c24;">
                    <h2>❌ Setup Error</h2>
                    <p><?php echo $error; ?></p>
                    <a href="admin_dashboard_clean.php" class="btn btn-danger">🔙 Back to Dashboard</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
