<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireStudentLogin();

$student_id = $_SESSION['student_id'];
$db = new Database();
$conn = $db->getConnection();

$student = $conn->query("SELECT name, roll_number, class FROM students WHERE id = $student_id")->fetch_assoc();
$attendance = $conn->query("SELECT a.*, sub.name as subject_name 
                           FROM attendance a 
                           JOIN subjects sub ON a.subject_id = sub.id 
                           WHERE a.student_id = $student_id 
                           ORDER BY a.date DESC")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Attendance</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 My Attendance</h1>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="student_dashboard_working.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="student_attendance_simple.php" class="btn btn-warning">📊 My Attendance</a></li>
                <li><a href="student_result.php" class="btn btn-success">📊 My Results</a></li>
                <li><a href="student_documents_fixed.php" class="btn btn-info">📋 My Documents</a></li>
                <li><a href="generate_result_pdf_compact.php" class="btn btn-secondary">📥 Download PDF</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>👤 Student Information</h2>
            </div>
            <div style="padding: 20px;">
                <p><strong>Name:</strong> <?php echo $student['name']; ?></p>
                <p><strong>Roll Number:</strong> <?php echo $student['roll_number']; ?></p>
                <p><strong>Class:</strong> <?php echo $student['class']; ?></p>
            </div>
        </div>

        <?php if ($attendance): ?>
            <div class="card">
                <div class="card-header">
                    <h2>📋 Attendance Records</h2>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Subject</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($attendance as $record): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($record['date'])); ?></td>
                                <td><?php echo $record['subject_name']; ?></td>
                                <td>
                                    <?php 
                                    $status = $record['status'];
                                    $icon = $status == 'present' ? '✅' : ($status == 'absent' ? '❌' : '⏰');
                                    echo "$icon " . ucfirst($status);
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="card">
                <div style="text-align: center; padding: 40px; color: #666;">
                    <h3>📝 No Attendance Records</h3>
                    <p>Your attendance has not been recorded yet.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
