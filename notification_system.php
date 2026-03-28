<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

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

// Get unread notifications
$notifications_sql = "SELECT * FROM notifications WHERE created_for = 'admin' AND status = 'unread' ORDER BY created_at DESC";
$notifications = $conn->query($notifications_sql)->fetch_all(MYSQLI_ASSOC);

// Mark all as read
if ($_GET && isset($_GET['mark_all_read'])) {
    $update_sql = "UPDATE notifications SET status = 'read' WHERE created_for = 'admin' AND status = 'unread'";
    $conn->query($update_sql);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Mark single as read
if ($_GET && isset($_GET['mark_read'])) {
    $notification_id = $_GET['mark_read'];
    $update_sql = "UPDATE notifications SET status = 'read' WHERE id = ? AND created_for = 'admin'";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("i", $notification_id);
    $stmt->execute();
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Function to create notification
function createNotification($type, $title, $message, $related_id = null, $created_for = 'admin') {
    global $conn;
    $insert_sql = "INSERT INTO notifications (type, title, message, related_id, created_for) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_sql);
    $stmt->bind_param("sssis", $type, $title, $message, $related_id, $created_for);
    $stmt->execute();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Notifications</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>🔔 Notifications</h1>
            <p>View system notifications and alerts</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="notification_system.php" class="btn btn-warning">🔔 Notifications</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <div style="margin-bottom: 20px;">
            <?php if (!empty($notifications)): ?>
                <a href="?mark_all_read" class="btn btn-success">✅ Mark All as Read</a>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>📋 Recent Notifications</h2>
            </div>
            <div style="padding: 20px;">
                <?php if (!empty($notifications)): ?>
                    <?php foreach($notifications as $notification): ?>
                        <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; margin-bottom: 10px; border-radius: 5px; border-left: 4px solid #ffc107;">
                            <div style="display: flex; justify-content: space-between; align-items: start;">
                                <div>
                                    <h4 style="margin: 0 0 5px 0; color: #856404;">
                                        <?php 
                                        $icon = '';
                                        switch($notification['type']) {
                                            case 'fee_receipt': $icon = '💰'; break;
                                            case 'student_document': $icon = '📋'; break;
                                            case 'system': $icon = '⚙️'; break;
                                            default: $icon = '📢';
                                        }
                                        echo $icon . ' ' . htmlspecialchars($notification['title']); 
                                        ?>
                                    </h4>
                                    <p style="margin: 0; color: #856404;"><?php echo htmlspecialchars($notification['message']); ?></p>
                                    <small style="color: #856404;"><?php echo date('d M Y, h:i A', strtotime($notification['created_at'])); ?></small>
                                </div>
                                <div>
                                    <a href="?mark_read=<?php echo $notification['id']; ?>" class="btn btn-sm btn-secondary" style="padding: 5px 10px; font-size: 12px;">✓ Read</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: #666;">
                        <h3>✅ No Unread Notifications</h3>
                        <p>All notifications have been read.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
