<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireStudentLogin();

$student_id = $_SESSION['student_id'];
$db = new Database();
$conn = $db->getConnection();

// Get student information
$student = $conn->query("SELECT name, roll_number, class FROM students WHERE id = $student_id")->fetch_assoc();

// Get attendance records
$attendance_sql = "SELECT a.*, s.name as subject_name 
                   FROM attendance a 
                   JOIN subjects s ON a.subject_id = s.id 
                   WHERE a.student_id = $student_id 
                   ORDER BY a.date DESC, s.name ASC";
$attendance_records = $conn->query($attendance_sql)->fetch_all(MYSQLI_ASSOC);

// Calculate basic statistics
$total_lectures = count($attendance_records);
$attended_lectures = 0;
$absent_lectures = 0;

foreach ($attendance_records as $record) {
    if ($record['status'] == 'present' || $record['status'] == 'late') {
        $attended_lectures++;
    } else {
        $absent_lectures++;
    }
}

$attendance_percentage = $total_lectures > 0 ? round(($attended_lectures / $total_lectures) * 100, 2) : 0;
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
                <li><a href="student_attendance_basic.php" class="btn btn-warning">📊 My Attendance</a></li>
                <li><a href="student_result.php" class="btn btn-success">📊 My Results</a></li>
                <li><a href="student_documents_fixed.php" class="btn btn-info">📋 My Documents</a></li>
                <li><a href="generate_result_pdf_compact.php" class="btn btn-secondary">📥 Download PDF</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <!-- Student Information -->
        <div class="card">
            <div class="card-header">
                <h2>👤 Student Information</h2>
            </div>
            <div style="padding: 20px;">
                <p><strong>Name:</strong> <?php echo htmlspecialchars($student['name']); ?></p>
                <p><strong>Roll Number:</strong> <?php echo htmlspecialchars($student['roll_number']); ?></p>
                <p><strong>Class:</strong> <?php echo htmlspecialchars($student['class']); ?></p>
            </div>
        </div>

        <!-- Attendance Summary -->
        <div class="card">
            <div class="card-header">
                <h2>📈 Attendance Summary</h2>
            </div>
            <div style="padding: 20px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
                    <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #007bff;"><?php echo $total_lectures; ?></div>
                        <div style="color: #6c757d; margin-top: 5px;">Total Lectures</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #d4edda; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #28a745;"><?php echo $attended_lectures; ?></div>
                        <div style="color: #155724; margin-top: 5px;">Attended</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #f8d7da; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #dc3545;"><?php echo $absent_lectures; ?></div>
                        <div style="color: #721c24; margin-top: 5px;">Absent</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #e3f2fd; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #2196f3;"><?php echo $attendance_percentage; ?>%</div>
                        <div style="color: #0d47a1; margin-top: 5px;">Attendance %</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance Records -->
        <?php if ($attendance_records): ?>
            <div class="card">
                <div class="card-header">
                    <h2>📋 Attendance Records</h2>
                </div>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Subject</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($attendance_records as $record): ?>
                                <tr>
                                    <td><?php echo date('d M Y', strtotime($record['date'])); ?></td>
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
                    <h3>📝 No Attendance Records</h3>
                    <p>Your attendance has not been recorded yet.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
