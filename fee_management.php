<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Create notifications table if not exists
$create_table = "
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    related_id INT,
    status ENUM('unread', 'read') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_for VARCHAR(50) NOT NULL
)";

$conn->query($create_table);

// Get unread notifications count
$unread_notifications_sql = "SELECT COUNT(*) as count FROM notifications WHERE created_for = 'admin' AND status = 'unread'";
$unread_result = $conn->query($unread_notifications_sql);
$unread_count = $unread_result->fetch_assoc()['count'];

// Create tables if they don't exist
try {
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
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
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
        rejected_date TIMESTAMP NULL
    )";
    
    $conn->query($create_payments_table);
    $conn->query($create_receipts_table);
} catch (Exception $e) {
    // Tables might already exist, continue
}

// Handle fee payment addition
if ($_POST && isset($_POST['add_payment'])) {
    $student_id = $_POST['student_id'];
    $amount = $_POST['amount'];
    $payment_date = $_POST['payment_date'];
    $payment_method = $_POST['payment_method'];
    $remarks = $_POST['remarks'];
    
    $insert_sql = "INSERT INTO fee_payments (student_id, amount, payment_date, payment_method, remarks, created_by) 
                   VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_sql);
    $stmt->bind_param("idssss", $student_id, $amount, $payment_date, $payment_method, $remarks, $_SESSION['admin_username']);
    
    if ($stmt->execute()) {
        $success = 'Fee payment added successfully!';
    } else {
        $error = 'Error adding payment: ' . $conn->error;
    }
}

// Get filter values
$selected_class = $_GET['class'] ?? '';

// Get classes
$classes = $conn->query("SELECT DISTINCT class FROM students ORDER BY class")->fetch_all(MYSQLI_ASSOC);

// Get students
$where_clause = $selected_class ? "WHERE class = '$selected_class'" : "";
$students = $conn->query("SELECT id, name, roll_number, class FROM students $where_clause ORDER BY name")->fetch_all(MYSQLI_ASSOC);

// Get fee payments with student info and balance calculation
$payments_sql = "SELECT s.id as student_id, s.name as student_name, s.roll_number, s.class,
                COALESCE(cf.total_fees, 0) as total_fees,
                COALESCE(SUM(fp.amount), 0) as amount_paid,
                (COALESCE(cf.total_fees, 0) - COALESCE(SUM(fp.amount), 0)) as balance
                FROM students s 
                LEFT JOIN class_fees cf ON s.class = cf.class
                LEFT JOIN fee_payments fp ON s.id = fp.student_id 
                " . ($selected_class ? "WHERE s.class = '$selected_class'" : "") . "
                GROUP BY s.id, s.name, s.roll_number, s.class, cf.total_fees
                ORDER BY s.name ASC";
$students_with_fees = $conn->query($payments_sql)->fetch_all(MYSQLI_ASSOC);

// Calculate overall statistics
$total_fees_all = 0;
$total_paid_all = 0;
$total_balance_all = 0;

foreach ($students_with_fees as $student) {
    $total_fees_all += $student['total_fees'];
    $total_paid_all += $student['amount_paid'];
    $total_balance_all += $student['balance'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fee Management</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>💰 Fee Management</h1>
            <p>Manage student fee payments and receipts</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="setup_class_fees.php" class="btn btn-warning">💰 Setup Class Fees</a></li>
                <li><a href="fee_management.php" class="btn btn-info">📊 Fee Management</a></li>
                <li><a href="notification_system.php" class="btn btn-secondary">🔔 Notifications <?php if ($unread_count > 0) echo '<span style="background: #dc3545; color: white; padding: 2px 6px; border-radius: 10px; font-size: 10px;">' . $unread_count . '</span>'; ?></a></li>
                <li><a href="manage_students.php" class="btn btn-secondary">👥 Manage Students</a></li>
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

        <!-- Fee Statistics -->
        <div class="card">
            <div class="card-header">
                <h2>📊 Fee Statistics</h2>
            </div>
            <div style="padding: 20px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <div style="text-align: center; padding: 15px; background: #e3f2fd; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #2196f3;">₹<?php echo number_format($total_fees_all); ?></div>
                        <div style="color: #0d47a1; margin-top: 5px;">Total Fees</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #d4edda; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #28a745;">₹<?php echo number_format($total_paid_all); ?></div>
                        <div style="color: #155724; margin-top: 5px;">Amount Paid</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #fff3cd; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #856404;">₹<?php echo number_format($total_balance_all); ?></div>
                        <div style="color: #856404; margin-top: 5px;">Balance Due</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #f8d7da; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #dc3545;"><?php echo count($students_with_fees); ?></div>
                        <div style="color: #721c24; margin-top: 5px;">Total Students</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student Fee Status -->
        <div class="card">
            <div class="card-header">
                <h2>👥 Student Fee Status</h2>
            </div>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Roll Number</th>
                            <th>Class</th>
                            <th>Total Fees</th>
                            <th>Amount Paid</th>
                            <th>Balance</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($students_with_fees as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['roll_number']); ?></td>
                                <td><?php echo htmlspecialchars($student['class']); ?></td>
                                <td>₹<?php echo number_format($student['total_fees']); ?></td>
                                <td>₹<?php echo number_format($student['amount_paid']); ?></td>
                                <td style="color: <?php echo $student['balance'] > 0 ? '#dc3545' : '#28a745'; ?>; font-weight: bold;">
                                    ₹<?php echo number_format(abs($student['balance'])); ?>
                                </td>
                                <td>
                                    <?php if ($student['balance'] <= 0): ?>
                                        <span style="color: #28a745;">✅ Paid</span>
                                    <?php elseif ($student['amount_paid'] > 0): ?>
                                        <span style="color: #ffc107;">⏳ Partial</span>
                                    <?php else: ?>
                                        <span style="color: #dc3545;">❌ Unpaid</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="add_payment.php?student_id=<?php echo $student['student_id']; ?>" class="btn btn-success" style="padding: 5px 10px; font-size: 12px;">💰 Add Payment</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add Payment Form -->
        <div class="card">
            <div class="card-header">
                <h2>➕ Add Fee Payment</h2>
            </div>
            <div style="padding: 20px;">
                <form method="POST">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                        <div class="form-group">
                            <label>📚 Class:</label>
                            <select name="class_filter" class="form-control" onchange="window.location.href='?class='+this.value">
                                <option value="">All Classes</option>
                                <?php foreach($classes as $class): ?>
                                    <option value="<?php echo $class['class']; ?>" <?php echo $selected_class == $class['class'] ? 'selected' : ''; ?>>
                                        Class <?php echo $class['class']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>👤 Student:</label>
                            <select name="student_id" class="form-control" required>
                                <option value="">Select Student</option>
                                <?php foreach($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>">
                                        <?php echo $student['name'] . " (Roll: " . $student['roll_number'] . ")"; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>💰 Amount:</label>
                            <input type="number" name="amount" class="form-control" step="0.01" required>
                        </div>
                        
                        <div class="form-group">
                            <label>📅 Payment Date:</label>
                            <input type="date" name="payment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>💳 Payment Method:</label>
                            <select name="payment_method" class="form-control" required>
                                <option value="Cash">Cash</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Cheque">Cheque</option>
                                <option value="Online">Online Payment</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>📝 Remarks:</label>
                            <textarea name="remarks" class="form-control" rows="1" placeholder="Optional remarks..."></textarea>
                        </div>
                    </div>
                    
                    <div style="text-align: center; margin-top: 20px;">
                        <button type="submit" name="add_payment" class="btn btn-success">💾 Add Payment</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Fee Receipts for Approval -->
        <div class="card">
            <div class="card-header">
                <h2>📋 Fee Receipts Pending Approval</h2>
            </div>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Roll Number</th>
                            <th>Class</th>
                            <th>Amount</th>
                            <th>Upload Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $receipts_sql = "SELECT fr.*, s.name as student_name, s.roll_number, s.class 
                                       FROM fee_receipts fr 
                                       JOIN students s ON fr.student_id = s.id 
                                       WHERE fr.status = 'pending'
                                       ORDER BY fr.upload_date DESC";
                        $receipts = $conn->query($receipts_sql)->fetch_all(MYSQLI_ASSOC);
                        
                        foreach($receipts as $receipt):
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($receipt['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($receipt['roll_number']); ?></td>
                                <td><?php echo htmlspecialchars($receipt['class']); ?></td>
                                <td>₹<?php echo number_format($receipt['amount']); ?></td>
                                <td><?php echo date('d M Y', strtotime($receipt['upload_date'])); ?></td>
                                <td><span style="color: #ffc107;">⏳ Pending</span></td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <a href="<?php echo htmlspecialchars($receipt['receipt_path']); ?>" target="_blank" class="btn btn-info" style="padding: 5px 10px; font-size: 12px;">👁️ View</a>
                                        <a href="fee_receipt_action.php?action=approve&id=<?php echo $receipt['id']; ?>" class="btn btn-success" style="padding: 5px 10px; font-size: 12px;">✅ Approve</a>
                                        <a href="fee_receipt_action.php?action=reject&id=<?php echo $receipt['id']; ?>" class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;">❌ Reject</a>
                                    </div>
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
