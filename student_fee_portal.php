<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireStudentLogin();

$student_id = $_SESSION['student_id'];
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

// Handle fee receipt upload
if ($_POST && isset($_POST['upload_receipt'])) {
    // Handle file upload
    if (isset($_FILES['receipt_file']) && $_FILES['receipt_file']['error'] == 0) {
        $file_name = $_FILES['receipt_file']['name'];
        $file_tmp = $_FILES['receipt_file']['tmp_name'];
        $file_size = $_FILES['receipt_file']['size'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Validate file
        $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
        if (!in_array($file_ext, $allowed_ext)) {
            $error = 'Only JPG, PNG, and PDF files are allowed!';
        } elseif ($file_size > 5242880) { // 5MB limit
            $error = 'File size must be less than 5MB!';
        } else {
            // Create upload directory if not exists
            $upload_dir = 'uploads/fee_receipts/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Generate unique filename
            $new_file_name = 'receipt_' . $student_id . '_' . time() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_file_name;
            
            if (move_uploaded_file($file_tmp, $upload_path)) {
                // Insert receipt record with default values (admin will fill details)
                $insert_sql = "INSERT INTO fee_receipts (student_id, amount, payment_date, payment_method, receipt_path, upload_date) 
                               VALUES (?, 0, CURDATE(), 'Pending', ?, NOW())";
                $stmt = $conn->prepare($insert_sql);
                $stmt->bind_param("is", $student_id, $upload_path);
                
                if ($stmt->execute()) {
                    $receipt_id = $conn->insert_id;
                    
                    // Create notification for admin
                    $notification_sql = "INSERT INTO notifications (type, title, message, related_id, created_for) VALUES (?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($notification_sql);
                    $title = "New Fee Receipt Uploaded";
                    $message = "Student {$student['name']} (Roll: {$student['roll_number']}, Class: {$student['class']}) has uploaded a fee receipt. Please review and update payment details.";
                    $created_for = 'admin';
                    $type = 'fee_receipt';
                    $stmt->bind_param("sssis", $type, $title, $message, $receipt_id, $created_for);
                    $stmt->execute();
                    
                    $success = 'Fee receipt uploaded successfully! Admin will review and update payment details.';
                } else {
                    $error = 'Error uploading receipt: ' . $conn->error;
                }
            } else {
                $error = 'Error uploading file!';
            }
        }
    } else {
        $error = 'Please select a file to upload!';
    }
}

// Get student information
$student = $conn->query("SELECT name, roll_number, class FROM students WHERE id = $student_id")->fetch_assoc();

// Get class fees for this student's class
$class_fees_sql = "SELECT total_fees FROM class_fees WHERE class = ?";
$stmt = $conn->prepare($class_fees_sql);
$stmt->bind_param("s", $student['class']);
$stmt->execute();
$class_fees_result = $stmt->get_result();
$class_fees_data = $class_fees_result->fetch_assoc();

$total_fees = $class_fees_data ? $class_fees_data['total_fees'] : 0;

// Get fee payments
$payments_sql = "SELECT * FROM fee_payments WHERE student_id = $student_id ORDER BY payment_date DESC";
$payments = $conn->query($payments_sql)->fetch_all(MYSQLI_ASSOC);

// Get fee receipts
$receipts_sql = "SELECT * FROM fee_receipts WHERE student_id = $student_id ORDER BY upload_date DESC";
$receipts = $conn->query($receipts_sql)->fetch_all(MYSQLI_ASSOC);

// Calculate totals
$total_paid = 0;
foreach ($payments as $payment) {
    $total_paid += $payment['amount'];
}

$balance = $total_fees - $total_paid;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Fee Portal</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>💰 Student Fee Portal</h1>
            <p>View your fee status and upload payment receipts</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="student_dashboard_working.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="student_fee_portal.php" class="btn btn-warning">💰 Fee Portal</a></li>
                <li><a href="student_attendance_basic.php" class="btn btn-info">📊 Attendance</a></li>
                <li><a href="student_documents_fixed.php" class="btn btn-secondary">📋 Documents</a></li>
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

        <!-- Fee Summary -->
        <div class="card">
            <div class="card-header">
                <h2>📊 Fee Summary</h2>
            </div>
            <div style="padding: 20px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <div style="text-align: center; padding: 15px; background: #e3f2fd; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #2196f3;">₹<?php echo number_format($total_fees); ?></div>
                        <div style="color: #0d47a1; margin-top: 5px;">Total Fees</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #d4edda; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #28a745;">₹<?php echo number_format($total_paid); ?></div>
                        <div style="color: #155724; margin-top: 5px;">Amount Paid</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #fff3cd; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: <?php echo $balance >= 0 ? '#856404' : '#dc3545'; ?>;">₹<?php echo number_format(abs($balance)); ?></div>
                        <div style="color: <?php echo $balance >= 0 ? '#856404' : '#dc3545'; ?>; margin-top: 5px;"><?php echo $balance >= 0 ? 'Balance' : 'Overpaid'; ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Upload Receipt -->
        <div class="card">
            <div class="card-header">
                <h2>📤 Upload Fee Receipt</h2>
            </div>
            <div style="padding: 20px;">
                <form method="POST" enctype="multipart/form-data">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                        <div class="form-group">
                            <label> Receipt File:</label>
                            <input type="file" name="receipt_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                            <small style="color: #666;">Allowed: JPG, PNG, PDF (Max 5MB)</small>
                        </div>
                    </div>
                    
                    <div style="text-align: center; margin-top: 20px;">
                        <button type="submit" name="upload_receipt" class="btn btn-success">📤 Upload Receipt</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Payment History -->
        <div class="card">
            <div class="card-header">
                <h2>💳 Payment History</h2>
            </div>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Remarks</th>
                            <th>Recorded By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($payments as $payment): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($payment['payment_date'])); ?></td>
                                <td>₹<?php echo number_format($payment['amount']); ?></td>
                                <td><?php echo htmlspecialchars($payment['payment_method']); ?></td>
                                <td><?php echo htmlspecialchars($payment['remarks']); ?></td>
                                <td><?php echo htmlspecialchars($payment['created_by']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Receipt Upload History -->
        <div class="card">
            <div class="card-header">
                <h2>📋 Receipt Upload History</h2>
            </div>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Upload Date</th>
                            <th>Receipt File</th>
                            <th>Status</th>
                            <th>Admin Notes</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($receipts as $receipt): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($receipt['upload_date'])); ?></td>
                                <td>
                                    <?php 
                                    $file_name = basename($receipt['receipt_path']);
                                    echo htmlspecialchars($file_name);
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    if ($receipt['status'] == 'pending') {
                                        echo '<span style="color: #ffc107;">⏳ Pending Admin Review</span>';
                                    } elseif ($receipt['status'] == 'approved') {
                                        echo '<span style="color: #28a745;">✅ Approved</span>';
                                    } elseif ($receipt['status'] == 'rejected') {
                                        echo '<span style="color: #dc3545;">❌ Rejected</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    if ($receipt['status'] == 'approved') {
                                        echo 'Payment recorded by admin';
                                    } elseif ($receipt['status'] == 'rejected') {
                                        echo 'Please contact admin';
                                    } else {
                                        echo 'Awaiting admin review';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <a href="<?php echo htmlspecialchars($receipt['receipt_path']); ?>" target="_blank" class="btn btn-info" style="padding: 5px 10px; font-size: 12px;">👁️ View</a>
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
