<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$action = $_GET['action'] ?? '';
$receipt_id = $_GET['id'] ?? '';

if (empty($action) || empty($receipt_id)) {
    header('Location: fee_management.php');
    exit;
}

$db = new Database();
$conn = $db->getConnection();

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

if ($action == 'approve') {
    // Get receipt details
    $receipt_sql = "SELECT fr.*, s.name as student_name FROM fee_receipts fr JOIN students s ON fr.student_id = s.id WHERE fr.id = ?";
    $stmt = $conn->prepare($receipt_sql);
    $stmt->bind_param("i", $receipt_id);
    $stmt->execute();
    $receipt = $stmt->get_result()->fetch_assoc();
    
    if ($receipt) {
        // Add payment record
        $insert_sql = "INSERT INTO fee_payments (student_id, amount, payment_date, payment_method, remarks, created_by) 
                       VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_sql);
        $payment_method = 'Receipt Upload';
        $remarks = 'Approved by Admin';
        $stmt->bind_param("idssss", $receipt['student_id'], $receipt['amount'], $receipt['payment_date'], $payment_method, $remarks, $_SESSION['admin_username']);
        $stmt->execute();
        
        // Update receipt status
        $update_sql = "UPDATE fee_receipts SET status = 'approved', approved_by = ?, approved_date = NOW() WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("si", $_SESSION['admin_username'], $receipt_id);
        $stmt->execute();
        
        // Create notification for student
        $notification_sql = "INSERT INTO notifications (type, title, message, related_id, created_for) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($notification_sql);
        $title = "Fee Receipt Approved";
        $message = "Your fee receipt of ₹{$receipt['amount']} has been approved. Payment has been recorded.";
        $created_for = 'student_' . $receipt['student_id'];
        $type = 'fee_receipt';
        $stmt->bind_param("sssis", $type, $title, $message, $receipt_id, $created_for);
        $stmt->execute();
        
        $_SESSION['success'] = 'Fee receipt approved and payment recorded successfully!';
    }
} elseif ($action == 'reject') {
    // Get receipt details
    $receipt_sql = "SELECT fr.*, s.name as student_name FROM fee_receipts fr JOIN students s ON fr.student_id = s.id WHERE fr.id = ?";
    $stmt = $conn->prepare($receipt_sql);
    $stmt->bind_param("i", $receipt_id);
    $stmt->execute();
    $receipt = $stmt->get_result()->fetch_assoc();
    
    if ($receipt) {
        // Update receipt status
        $update_sql = "UPDATE fee_receipts SET status = 'rejected', rejected_by = ?, rejected_date = NOW() WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("si", $_SESSION['admin_username'], $receipt_id);
        $stmt->execute();
        
        // Create notification for student
        $notification_sql = "INSERT INTO notifications (type, title, message, related_id, created_for) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($notification_sql);
        $title = "Fee Receipt Rejected";
        $message = "Your fee receipt of ₹{$receipt['amount']} has been rejected. Please contact admin for details.";
        $created_for = 'student_' . $receipt['student_id'];
        $type = 'fee_receipt';
        $stmt->bind_param("sssis", $type, $title, $message, $receipt_id, $created_for);
        $stmt->execute();
        
        $_SESSION['success'] = 'Fee receipt rejected successfully!';
    }
}

header('Location: fee_management.php');
exit;
?>
