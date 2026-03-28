<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireStudentLogin();

$student_id = $_SESSION['student_id'];

// Get student information
$db = new Database();
$conn = $db->getConnection();

$student_sql = "SELECT name, roll_number, class, email FROM students WHERE id = ?";
$stmt = $conn->prepare($student_sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student_result = $stmt->get_result();

if ($student_result->num_rows == 0) {
    session_destroy();
    redirect('student_login.php');
}

$student = $student_result->fetch_assoc();

// Calculate student results
function calculateStudentResults($student_id) {
    $db = new Database();
    $conn = $db->getConnection();
    
    // First get the student's class
    $class_sql = "SELECT class FROM students WHERE id = ?";
    $stmt = $conn->prepare($class_sql);
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        return [
            'subjects' => [],
            'total_marks' => 0,
            'max_total_marks' => 0,
            'percentage' => 0,
            'grade' => 'Fail',
            'status' => 'Fail'
        ];
    }
    
    $student_data = $result->fetch_assoc();
    $student_class = $student_data['class'];
    
    // Check if class_subjects table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'class_subjects'");
    if ($table_check->num_rows > 0) {
        // Get student's marks for their class subjects
        $sql = "SELECT m.marks_obtained, sub.max_marks, sub.name as subject_name 
                FROM marks m 
                JOIN subjects sub ON m.subject_id = sub.id 
                JOIN class_subjects cs ON sub.id = cs.subject_id 
                WHERE m.student_id = ? AND cs.class = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("is", $student_id, $student_class);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = false;
        }
    } else {
        // Fallback to all marks if class_subjects table doesn't exist
        $sql = "SELECT m.marks_obtained, sub.max_marks, sub.name as subject_name 
                FROM marks m 
                JOIN subjects sub ON m.subject_id = sub.id 
                WHERE m.student_id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("i", $student_id);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = false;
        }
    }
    
    $total_marks = 0;
    $max_total_marks = 0;
    $subjects = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $subjects[] = $row;
            $total_marks += $row['marks_obtained'];
            $max_total_marks += $row['max_marks'];
        }
    }
    
    $percentage = $max_total_marks > 0 ? ($total_marks / $max_total_marks) * 100 : 0;
    $grade = calculateGrade($percentage);
    
    return [
        'subjects' => $subjects,
        'total_marks' => $total_marks,
        'max_total_marks' => $max_total_marks,
        'percentage' => round($percentage, 2),
        'grade' => $grade,
        'status' => $grade == 'Fail' ? 'Fail' : 'Pass'
    ];
}

$results = calculateStudentResults($student_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .dashboard-card {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.2s ease;
        }
        .dashboard-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .dashboard-card h3 {
            color: #007bff;
            margin-bottom: 15px;
            font-size: 1.3rem;
        }
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }
        .stat-item {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin: 10px 0;
        }
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .action-btn {
            display: block;
            padding: 15px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            text-align: center;
            transition: background 0.3s ease;
        }
        .action-btn:hover {
            background: #0056b3;
            transform: translateY(-2px);
        }
        .welcome-section {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }
        .welcome-section h1 {
            margin: 0 0 10px 0;
            font-size: 2rem;
        }
        .welcome-section p {
            margin: 5px 0;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>🎓 Student Dashboard</h1>
            <p>Welcome to your Student Portal</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="student_dashboard_working.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="student_attendance_basic.php" class="btn btn-warning">📊 My Attendance</a></li>
                <li><a href="student_documents_fixed.php" class="btn btn-info">📋 My Documents</a></li>
                <li><a href="student_fee_portal.php" class="btn btn-warning">� Fee Portal</a></li>
                <li><a href="print_marks_pdf.php" class="btn btn-primary">� View Marks</a></li>
            </ul>
        </div>

        <!-- Welcome Section -->
        <div class="welcome-section">
            <h1>👋 Welcome, <?php echo htmlspecialchars($student['name']); ?>!</h1>
            <p>📚 Class: <?php echo htmlspecialchars($student['class']); ?> | 🎯 Roll Number: <?php echo htmlspecialchars($student['roll_number']); ?></p>
            <p>📧 Email: <?php echo htmlspecialchars($student['email']); ?></p>
        </div>

        <!-- Statistics -->
        <div class="stat-grid">
            <div class="stat-item">
                <div class="stat-label">📊 Overall Percentage</div>
                <div class="stat-number"><?php echo $results['percentage']; ?>%</div>
                <div class="stat-label">Grade: <?php echo $results['grade']; ?></div>
            </div>
            <div class="stat-item">
                <div class="stat-label">✏️ Total Marks</div>
                <div class="stat-number"><?php echo $results['total_marks']; ?></div>
                <div class="stat-label">Out of <?php echo $results['max_total_marks']; ?></div>
            </div>
            <div class="stat-item">
                <div class="stat-label">📚 Subjects</div>
                <div class="stat-number"><?php echo count($results['subjects']); ?></div>
                <div class="stat-label">Total Subjects</div>
            </div>
            <div class="stat-item">
                <div class="stat-label">🎯 Status</div>
                <div class="stat-number" style="color: <?php echo $results['status'] == 'Pass' ? '#28a745' : '#dc3545'; ?>;">
                    <?php echo $results['status']; ?>
                </div>
                <div class="stat-label">Academic Status</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="dashboard-card">
            <h3>🚀 Quick Actions</h3>
            <div class="quick-actions">
                <a href="student_attendance_basic.php" class="action-btn">
                    📊 View Attendance
                </a>
                <a href="student_documents_fixed.php" class="action-btn">
                    📋 Manage Documents
                </a>
                <a href="result_view.php" target="_blank" class="action-btn">
                    📥 View Result
                </a>
                <a href="logout.php" class="action-btn" style="background: #dc3545;">
                    🚪 Logout
                </a>
            </div>
        </div>

        <!-- Recent Performance -->
        <div class="dashboard-card">
            <h3>📈 Recent Performance</h3>
            <?php if (empty($results['subjects'])): ?>
                <p style="text-align: center; color: #6c757d; padding: 20px;">
                    📝 No results available yet. Please check back later.
                </p>
            <?php else: ?>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 5px;">
                    <?php foreach (array_slice($results['subjects'], 0, 3) as $subject): ?>
                        <?php 
                        $subject_percentage = ($subject['marks_obtained'] / $subject['max_marks']) * 100;
                        $subject_status = $subject_percentage >= 40 ? 'Pass' : 'Fail';
                        $status_color = $subject_status == 'Pass' ? '#28a745' : '#dc3545';
                        ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin: 10px 0; padding: 10px; background: white; border-radius: 5px;">
                            <strong><?php echo htmlspecialchars($subject['subject_name']); ?></strong>
                            <span style="color: <?php echo $status_color; ?>; font-weight: bold;">
                                <?php echo $subject['marks_obtained']; ?>/<?php echo $subject['max_marks']; ?> (<?php echo round($subject_percentage, 1); ?>%)
                            </span>
                        </div>
                    <?php endforeach; ?>
                    <?php if (count($results['subjects']) > 3): ?>
                        <p style="text-align: center; margin-top: 15px;">
                            <a href="student_result.php" style="color: #007bff; text-decoration: none;">
                                View all subjects →
                            </a>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Important Notice -->
        <div class="dashboard-card" style="background: #fff3cd; border: 1px solid #ffeaa7;">
            <h3 style="color: #856404;">📢 Important Notice</h3>
            <p style="color: #856404;">
                📚 Make sure to upload all required documents in the "My Documents" section.<br>
                📊 Check your results regularly and download PDF copies for your records.<br>
                🎯 Contact administration if you find any discrepancies in your results.
            </p>
        </div>
    </div>
</body>
</html>
