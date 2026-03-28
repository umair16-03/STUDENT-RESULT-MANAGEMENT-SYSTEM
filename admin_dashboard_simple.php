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

// Get attendance statistics
$attendance_stats = $conn->query("SELECT 
                                    COUNT(*) as total_records,
                                    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
                                    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
                                    SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late
                                  FROM attendance")->fetch_assoc();

$total_attendance_records = $attendance_stats['total_records'];
$attendance_percentage = $total_attendance_records > 0 ? 
    round(($attendance_stats['present'] + $attendance_stats['late']) / $total_attendance_records * 100, 2) : 0;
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
                <li><a href="admin_dashboard_simple.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="admin_attendance_simple.php" class="btn btn-warning">📊 Manage Attendance</a></li>
                <li><a href="manage_students.php" class="btn btn-info">👥 Manage Students</a></li>
                <li><a href="manage_subjects.php" class="btn btn-secondary">📚 Manage Subjects</a></li>
                <li><a href="enter_marks.php" class="btn btn-success">📊 Enter Marks</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <!-- Dashboard Statistics -->
        <div class="card">
            <div class="card-header">
                <h2>📈 Dashboard Overview</h2>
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

        <!-- Attendance Summary -->
        <div class="card">
            <div class="card-header">
                <h2>📊 Attendance Summary</h2>
            </div>
            <div style="padding: 20px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
                    <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #007bff;"><?php echo $total_attendance_records; ?></div>
                        <div style="color: #6c757d; margin-top: 5px;">Total Records</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #d4edda; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #28a745;"><?php echo $attendance_stats['present']; ?></div>
                        <div style="color: #155724; margin-top: 5px;">Present</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #f8d7da; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #dc3545;"><?php echo $attendance_stats['absent']; ?></div>
                        <div style="color: #721c24; margin-top: 5px;">Absent</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #fff3cd; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #856404;"><?php echo $attendance_stats['late']; ?></div>
                        <div style="color: #856404; margin-top: 5px;">Late</div>
                    </div>
                </div>
                <div style="text-align: center; padding: 15px; background: #e3f2fd; border-radius: 8px;">
                    <div style="font-size: 2rem; font-weight: bold; color: #2196f3;"><?php echo $attendance_percentage; ?>%</div>
                    <div style="color: #0d47a1; margin-top: 5px;">Overall Attendance Rate</div>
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

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h2>🚀 Quick Actions</h2>
            </div>
            <div style="padding: 20px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <a href="add_student.php" class="btn btn-primary" style="display: block; text-align: center; padding: 15px; text-decoration: none;">
                        ➕ Add Student
                    </a>
                    <a href="admin_attendance_simple.php" class="btn btn-warning" style="display: block; text-align: center; padding: 15px; text-decoration: none;">
                        📊 Manage Attendance
                    </a>
                    <a href="attendance_batch_simple.php" class="btn btn-info" style="display: block; text-align: center; padding: 15px; text-decoration: none;">
                        📝 Mark Attendance
                    </a>
                    <a href="enter_marks.php" class="btn btn-success" style="display: block; text-align: center; padding: 15px; text-decoration: none;">
                        📊 Enter Marks
                    </a>
                    <a href="manage_students.php" class="btn btn-secondary" style="display: block; text-align: center; padding: 15px; text-decoration: none;">
                        👥 Manage Students
                    </a>
                    <a href="manage_subjects.php" class="btn btn-dark" style="display: block; text-align: center; padding: 15px; text-decoration: none;">
                        📚 Manage Subjects
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
