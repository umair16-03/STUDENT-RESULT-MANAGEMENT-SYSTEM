<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireStudentLogin();

$student_id = $_SESSION['student_id'];
$db = new Database();
$conn = $db->getConnection();

// Get student information
$student_sql = "SELECT name, roll_number, class FROM students WHERE id = ?";
$stmt = $conn->prepare($student_sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student_result = $stmt->get_result();

if ($student_result->num_rows == 0) {
    session_destroy();
    redirect('student_login_simple.php');
}

$student = $student_result->fetch_assoc();

// Get attendance records
$attendance_records = [];
$attendance_summary = [];

$attendance_sql = "SELECT a.id, a.subject_id, a.date, a.status, a.remarks, a.created_at,
                   sub.name as subject_name, sub.max_marks
                FROM attendance a
                JOIN subjects sub ON a.subject_id = sub.id
                WHERE a.student_id = ? 
                ORDER BY a.date DESC, sub.name ASC";
$stmt = $conn->prepare($attendance_sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $attendance_records[] = $row;
    
    // Calculate summary for each subject
    $subject_id = $row['subject_id'];
    if (!isset($attendance_summary[$subject_id])) {
        $attendance_summary[$subject_id] = [
            'subject_name' => $row['subject_name'],
            'total_classes' => 0,
            'present_count' => 0,
            'absent_count' => 0,
            'late_count' => 0,
            'attendance_percentage' => 0
        ];
    }
    
    $attendance_summary[$subject_id]['total_classes']++;
    if ($row['status'] == 'present') {
        $attendance_summary[$subject_id]['present_count']++;
    } elseif ($row['status'] == 'absent') {
        $attendance_summary[$subject_id]['absent_count']++;
    } elseif ($row['status'] == 'late') {
        $attendance_summary[$subject_id]['late_count']++;
    }
}

// Calculate percentages
foreach ($attendance_summary as $subject_id => &$summary) {
    if ($summary['total_classes'] > 0) {
        $summary['attendance_percentage'] = round(($summary['present_count'] + $summary['late_count']) / $summary['total_classes'] * 100, 2);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .attendance-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .summary-card {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: transform 0.2s ease;
        }
        .summary-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }
        .summary-card h3 {
            margin: 0 0 15px 0;
            color: #2c3e50;
            font-size: 1.2rem;
        }
        .summary-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 15px;
        }
        .stat-item {
            text-align: center;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .stat-number {
            font-size: 1.8rem;
            font-weight: bold;
            color: #007bff;
        }
        .stat-label {
            font-size: 0.9rem;
            color: #6c757d;
            margin-top: 5px;
        }
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .attendance-table th, .attendance-table td {
            padding: 12px;
            text-align: left;
            border: 1px solid #ddd;
        }
        .attendance-table th {
            background: #007bff;
            color: white;
            font-weight: 600;
        }
        .attendance-table tr:nth-child(even) {
            background: #f8f9fa;
        }
        .status-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-present { background: #28a745; color: white; }
        .status-absent { background: #dc3545; color: white; }
        .status-late { background: #ffc107; color: #856404; }
        .no-attendance {
            text-align: center;
            padding: 60px 20px;
            background: #f8f9fa;
            border-radius: 10px;
            color: #6c757d;
        }
        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 10px;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #28a745, #20c997);
            transition: width 0.3s ease;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 My Attendance</h1>
            <p>View your subject-wise attendance records</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="student_dashboard_working.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="student_result.php" class="btn btn-success">📊 My Results</a></li>
                <li><a href="student_attendance.php" class="btn btn-warning">📊 My Attendance</a></li>
                <li><a href="student_documents_fixed.php" class="btn btn-info">📋 My Documents</a></li>
                <li><a href="generate_result_pdf_compact.php" class="btn btn-secondary">📥 Download PDF</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <!-- Student Info -->
        <div class="card">
            <div class="card-header">
                <h2>👤 Student Information</h2>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <div>
                    <strong>Name:</strong> <?php echo htmlspecialchars($student['name']); ?>
                </div>
                <div>
                    <strong>Roll Number:</strong> <?php echo htmlspecialchars($student['roll_number']); ?>
                </div>
                <div>
                    <strong>Class:</strong> <?php echo htmlspecialchars($student['class']); ?>
                </div>
            </div>
        </div>

        <!-- Attendance Summary -->
        <?php if (!empty($attendance_summary)): ?>
            <div class="card">
                <div class="card-header">
                    <h2>📈 Attendance Summary</h2>
                </div>
                <div class="attendance-summary">
                    <?php foreach ($attendance_summary as $subject_id => $summary): ?>
                        <div class="summary-card">
                            <h3><?php echo htmlspecialchars($summary['subject_name']); ?></h3>
                            <div class="summary-stats">
                                <div class="stat-item">
                                    <div class="stat-number"><?php echo $summary['present_count']; ?></div>
                                    <div class="stat-label">✅ Present</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-number"><?php echo $summary['absent_count']; ?></div>
                                    <div class="stat-label">❌ Absent</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-number"><?php echo $summary['late_count']; ?></div>
                                    <div class="stat-label">⏰ Late</div>
                                </div>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $summary['attendance_percentage']; ?>%;"></div>
                            </div>
                            <div style="text-align: center; margin-top: 10px; font-weight: bold; color: <?php echo $summary['attendance_percentage'] >= 75 ? '#28a745' : ($summary['attendance_percentage'] >= 50 ? '#ffc107' : '#dc3545'); ?>;">
                                <?php echo $summary['attendance_percentage']; ?>% Attendance
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Detailed Attendance Records -->
        <?php if (!empty($attendance_records)): ?>
            <div class="card">
                <div class="card-header">
                    <h2>📋 Detailed Attendance Records</h2>
                </div>
                <div style="overflow-x: auto;">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Subject</th>
                                <th>Status</th>
                                <th>Remarks</th>
                                <th>Recorded On</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendance_records as $record): ?>
                                <tr>
                                    <td><?php echo date('d M Y', strtotime($record['date'])); ?></td>
                                    <td><?php echo htmlspecialchars($record['subject_name']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $record['status']; ?>">
                                            <?php 
                                            $status_icons = [
                                                'present' => '✅ Present',
                                                'absent' => '❌ Absent',
                                                'late' => '⏰ Late'
                                            ];
                                            echo $status_icons[$record['status']] ?? ucfirst($record['status']);
                                            ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['remarks'] ?: '-'); ?></td>
                                    <td><?php echo date('d M Y, h:i A', strtotime($record['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="no-attendance">
                <h3>📝 No Attendance Records</h3>
                <p>Your attendance has not been recorded yet. Please check back later.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
