<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Create class_fees table if not exists
$create_table = "
CREATE TABLE IF NOT EXISTS class_fees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class VARCHAR(20) NOT NULL UNIQUE,
    total_fees DECIMAL(10,2) NOT NULL,
    academic_year VARCHAR(20) NOT NULL,
    created_by VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_by VARCHAR(100),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

$conn->query($create_table);

// Handle fee setup
if ($_POST && isset($_POST['setup_fees'])) {
    $class = $_POST['class'];
    $total_fees = $_POST['total_fees'];
    $academic_year = $_POST['academic_year'];
    
    // Check if fees already exist for this class
    $check_sql = "SELECT id FROM class_fees WHERE class = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("s", $class);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        // Update existing fees
        $update_sql = "UPDATE class_fees SET total_fees = ?, academic_year = ?, updated_by = ? WHERE class = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("dsss", $total_fees, $academic_year, $_SESSION['admin_username'], $class);
        
        if ($stmt->execute()) {
            $success = 'Class fees updated successfully!';
        } else {
            $error = 'Error updating fees: ' . $conn->error;
        }
    } else {
        // Insert new fees
        $insert_sql = "INSERT INTO class_fees (class, total_fees, academic_year, created_by) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("sdss", $class, $total_fees, $academic_year, $_SESSION['admin_username']);
        
        if ($stmt->execute()) {
            $success = 'Class fees set successfully!';
        } else {
            $error = 'Error setting fees: ' . $conn->error;
        }
    }
}

// Get all classes
$classes = $conn->query("SELECT DISTINCT class FROM students ORDER BY class")->fetch_all(MYSQLI_ASSOC);

// Get existing class fees
$class_fees = $conn->query("SELECT cf.*, 
                           (SELECT COUNT(*) FROM students WHERE class = cf.class) as student_count 
                           FROM class_fees cf ORDER BY cf.class")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Setup Class Fees</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>💰 Setup Class Fees</h1>
            <p>Set total fees for each class</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="setup_class_fees.php" class="btn btn-warning">💰 Setup Class Fees</a></li>
                <li><a href="fee_management.php" class="btn btn-info">📊 Fee Management</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <?php if ($success): ?>
            <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Setup Fees Form -->
        <div class="card">
            <div class="card-header">
                <h2>💰 Set Class Fees</h2>
            </div>
            <div style="padding: 20px;">
                <form method="POST">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                        <div class="form-group">
                            <label>📚 Class:</label>
                            <select name="class" class="form-control" required>
                                <option value="">Select Class</option>
                                <?php foreach($classes as $class): ?>
                                    <option value="<?php echo $class['class']; ?>">
                                        Class <?php echo $class['class']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>💰 Total Fees:</label>
                            <input type="number" name="total_fees" class="form-control" step="0.01" required placeholder="e.g., 10000">
                        </div>
                        
                        <div class="form-group">
                            <label>📅 Academic Year:</label>
                            <input type="text" name="academic_year" class="form-control" value="2024-2025" required>
                        </div>
                    </div>
                    
                    <div style="text-align: center; margin-top: 20px;">
                        <button type="submit" name="setup_fees" class="btn btn-success">💾 Set/Update Fees</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Existing Class Fees -->
        <div class="card">
            <div class="card-header">
                <h2>📋 Class Fees Summary</h2>
            </div>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Class</th>
                            <th>Total Fees</th>
                            <th>Academic Year</th>
                            <th>Students</th>
                            <th>Potential Revenue</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($class_fees as $fee): ?>
                            <tr>
                                <td>Class <?php echo htmlspecialchars($fee['class']); ?></td>
                                <td>₹<?php echo number_format($fee['total_fees']); ?></td>
                                <td><?php echo htmlspecialchars($fee['academic_year']); ?></td>
                                <td><?php echo $fee['student_count']; ?></td>
                                <td>₹<?php echo number_format($fee['total_fees'] * $fee['student_count']); ?></td>
                                <td>
                                    <a href="edit_class_fees.php?id=<?php echo $fee['id']; ?>" class="btn btn-warning" style="padding: 5px 10px; font-size: 12px;">✏️ Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
