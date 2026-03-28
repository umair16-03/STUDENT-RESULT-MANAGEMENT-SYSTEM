<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

// Get statistics
$total_students = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
$total_subjects = $conn->query("SELECT COUNT(*) as count FROM subjects")->fetch_assoc()['count'];
$total_classes = $conn->query("SELECT COUNT(DISTINCT class) as count FROM students")->fetch_assoc()['count'];
$total_attendance = $conn->query("SELECT COUNT(*) as count FROM attendance")->fetch_assoc()['count'];

// Get recent activity
$recent_attendance = $conn->query("SELECT a.*, s.name as student_name, sub.name as subject_name 
                                  FROM attendance a 
                                  JOIN students s ON a.student_id = s.id 
                                  JOIN subjects sub ON a.subject_id = sub.id 
                                  ORDER BY a.created_at DESC 
                                  LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>🎓 Admin Dashboard</h1>
            <p>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard_clean.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="fee_management.php" class="btn btn-warning">💰 Fee Management</a></li>
                <li><a href="manage_students.php" class="btn btn-info">👥 Manage Students</a></li>
                <li><a href="manage_subjects.php" class="btn btn-secondary">📚 Manage Subjects</a></li>
                <li><a href="enter_marks.php" class="btn btn-success">📊 Enter Marks</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <!-- Admin Information -->
        <div class="card">
            <div class="card-header">
                <h2>👤 Admin Information</h2>
            </div>
            <div style="padding: 20px;">
                <p><strong>Username:</strong> <?php echo htmlspecialchars($_SESSION['admin_username']); ?></p>
                <p><strong>Role:</strong> Administrator</p>
                <p><strong>System:</strong> Student Result Management System</p>
            </div>
        </div>

        <!-- Dashboard Statistics -->
        <div class="card">
            <div class="card-header">
                <h2>📈 Dashboard Statistics</h2>
            </div>
            <div style="padding: 20px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
                    <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #007bff;"><?php echo $total_students; ?></div>
                        <div style="color: #6c757d; margin-top: 5px;">Total Students</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #d4edda; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #28a745;"><?php echo $total_subjects; ?></div>
                        <div style="color: #155724; margin-top: 5px;">Total Subjects</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #fff3cd; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #856404;"><?php echo $total_classes; ?></div>
                        <div style="color: #856404; margin-top: 5px;">Total Classes</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #e3f2fd; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #2196f3;"><?php echo $total_attendance; ?></div>
                        <div style="color: #0d47a1; margin-top: 5px;">Total Attendance</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <?php if ($recent_attendance): ?>
            <div class="card">
                <div class="card-header">
                    <h2>📋 Recent Activity</h2>
                </div>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Student</th>
                                <th>Subject</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recent_attendance as $record): ?>
                                <tr>
                                    <td><?php echo date('d M Y', strtotime($record['date'])); ?></td>
                                    <td><?php echo htmlspecialchars($record['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['subject_name']); ?></td>
                                    <td>
                                        <?php 
                                        $status = $record['status'];
                                        $icon = $status == 'present' ? '✅ Present' : ($status == 'absent' ? '❌ Absent' : '⏰ Late');
                                        echo $icon;
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div style="text-align: center; padding: 40px; color: #666;">
                    <h3>📝 No Recent Activity</h3>
                    <p>No attendance records have been added yet.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
