<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireStudentLogin();

$student_id = $_SESSION['student_id'];
$db = new Database();
$conn = $db->getConnection();

// Get student information
$student = $conn->query("SELECT name, roll_number, class FROM students WHERE id = $student_id")->fetch_assoc();

// Get attendance records with subject details
$attendance_sql = "SELECT a.*, s.name as subject_name, s.max_marks 
                   FROM attendance a 
                   JOIN subjects s ON a.subject_id = s.id 
                   WHERE a.student_id = $student_id 
                   ORDER BY s.name, a.date DESC";
$attendance_records = $conn->query($attendance_sql)->fetch_all(MYSQLI_ASSOC);

// Calculate attendance statistics
$attendance_stats = [];
$total_lectures = 0;
$total_attended = 0;
$total_subjects = 0;

foreach ($attendance_records as $record) {
    $subject_id = $record['subject_id'];
    
    if (!isset($attendance_stats[$subject_id])) {
        $attendance_stats[$subject_id] = [
            'subject_name' => $record['subject_name'],
            'total_lectures' => 0,
            'attended_lectures' => 0,
            'absent_lectures' => 0,
            'late_lectures' => 0,
            'attendance_percentage' => 0
        ];
        $total_subjects++;
    }
    
    $attendance_stats[$subject_id]['total_lectures']++;
    $total_lectures++;
    
    if ($record['status'] == 'present') {
        $attendance_stats[$subject_id]['attended_lectures']++;
        $total_attended++;
    } elseif ($record['status'] == 'late') {
        $attendance_stats[$subject_id]['attended_lectures']++;
        $attendance_stats[$subject_id]['late_lectures']++;
        $total_attended++;
    } else {
        $attendance_stats[$subject_id]['absent_lectures']++;
    }
}

// Calculate percentages
foreach ($attendance_stats as $subject_id => &$stats) {
    if ($stats['total_lectures'] > 0) {
        $stats['attendance_percentage'] = round(($stats['attended_lectures'] / $stats['total_lectures']) * 100, 2);
    }
}

// Calculate overall percentage
$overall_percentage = $total_lectures > 0 ? round(($total_attended / $total_lectures) * 100, 2) : 0;

// Get grade based on percentage
function getAttendanceGrade($percentage) {
    if ($percentage >= 95) return 'Excellent';
    if ($percentage >= 85) return 'Very Good';
    if ($percentage >= 75) return 'Good';
    if ($percentage >= 65) return 'Average';
    if ($percentage >= 50) return 'Below Average';
    return 'Poor';
}

$overall_grade = getAttendanceGrade($overall_percentage);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Attendance Details</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .overall-stats {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .overall-percentage {
            font-size: 3rem;
            font-weight: bold;
            margin: 10px 0;
        }
        .overall-grade {
            font-size: 1.5rem;
            padding: 10px 20px;
            background: rgba(255,255,255,0.2);
            border-radius: 25px;
            display: inline-block;
        }
        .attendance-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .subject-card {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.2s ease;
        }
        .subject-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .subject-header {
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        .subject-name {
            font-size: 1.3rem;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .stat-item {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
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
        .progress-bar {
            width: 100%;
            height: 12px;
            background: #e9ecef;
            border-radius: 6px;
            overflow: hidden;
            margin-top: 15px;
        }
        .progress-fill {
            height: 100%;
            transition: width 0.3s ease;
        }
        .percentage-excellent { background: #28a745; }
        .percentage-very-good { background: #17a2b8; }
        .percentage-good { background: #ffc107; }
        .percentage-average { background: #fd7e14; }
        .percentage-below-average { background: #e83e8c; }
        .percentage-poor { background: #dc3545; }
        .no-attendance {
            text-align: center;
            padding: 60px 20px;
            background: #f8f9fa;
            border-radius: 10px;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 My Attendance Details</h1>
            <p>View your comprehensive attendance statistics</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="student_dashboard_working.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="student_attendance_detailed.php" class="btn btn-warning">📊 My Attendance</a></li>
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
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; padding: 20px;">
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

        <!-- Overall Statistics -->
        <div class="overall-stats">
            <h2>📈 Overall Attendance Performance</h2>
            <div class="overall-percentage"><?php echo $overall_percentage; ?>%</div>
            <div class="overall-grade">Grade: <?php echo $overall_grade; ?></div>
            <div style="margin-top: 20px; font-size: 1.1rem;">
                <div>Total Lectures: <strong><?php echo $total_lectures; ?></strong></div>
                <div>Attended: <strong><?php echo $total_attended; ?></strong></div>
                <div>Absent: <strong><?php echo $total_lectures - $total_attended; ?></strong></div>
            </div>
        </div>

        <!-- Subject-wise Statistics -->
        <?php if (!empty($attendance_stats)): ?>
            <div class="card">
                <div class="card-header">
                    <h2>📚 Subject-wise Attendance</h2>
                </div>
                <div class="attendance-grid">
                    <?php foreach ($attendance_stats as $subject_id => $stats): ?>
                        <div class="subject-card">
                            <div class="subject-header">
                                <div class="subject-name"><?php echo htmlspecialchars($stats['subject_name']); ?></div>
                            </div>
                            
                            <div class="stats-grid">
                                <div class="stat-item">
                                    <div class="stat-number"><?php echo $stats['total_lectures']; ?></div>
                                    <div class="stat-label">Total Lectures</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-number"><?php echo $stats['attended_lectures']; ?></div>
                                    <div class="stat-label">Attended</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-number"><?php echo $stats['absent_lectures']; ?></div>
                                    <div class="stat-label">Absent</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-number"><?php echo $stats['late_lectures']; ?></div>
                                    <div class="stat-label">Late</div>
                                </div>
                            </div>
                            
                            <div class="progress-bar">
                                <?php 
                                $percentage_class = 'percentage-poor';
                                if ($stats['attendance_percentage'] >= 95) $percentage_class = 'percentage-excellent';
                                elseif ($stats['attendance_percentage'] >= 85) $percentage_class = 'percentage-very-good';
                                elseif ($stats['attendance_percentage'] >= 75) $percentage_class = 'percentage-good';
                                elseif ($stats['attendance_percentage'] >= 65) $percentage_class = 'percentage-average';
                                elseif ($stats['attendance_percentage'] >= 50) $percentage_class = 'percentage-below-average';
                                ?>
                                <div class="progress-fill <?php echo $percentage_class; ?>" 
                                     style="width: <?php echo $stats['attendance_percentage']; ?>%;"></div>
                            </div>
                            
                            <div style="text-align: center; margin-top: 15px; font-weight: bold; font-size: 1.2rem;">
                                <?php echo $stats['attendance_percentage']; ?>%
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="no-attendance">
                <h3>📝 No Attendance Records</h3>
                <p>Your attendance has not been recorded yet.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
