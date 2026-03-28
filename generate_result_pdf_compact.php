<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireStudentLogin();

$student_id = $_SESSION['student_id'];

// Get student details
$db = new Database();
$conn = $db->getConnection();

$student_sql = "SELECT name, roll_number, class, email FROM students WHERE id = ?";
$stmt = $conn->prepare($student_sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student_result = $stmt->get_result();

if ($student_result->num_rows == 0) {
    die('Student not found');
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
<html>
<head>
    <meta charset="UTF-8">
    <title>Student Result - <?php echo htmlspecialchars($student['name']); ?></title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 0; 
            padding: 15px;
            color: #333;
            background: white;
            font-size: 12px;
            line-height: 1.3;
        }
        .result-container {
            max-width: 100%;
            margin: 0 auto;
            page-break-inside: avoid;
        }
        .header { 
            text-align: center; 
            border-bottom: 2px solid #3498db; 
            padding-bottom: 10px; 
            margin-bottom: 15px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border-radius: 8px;
        }
        .header h1 { 
            margin: 0; 
            font-size: 1.5rem;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }
        .header p { 
            margin: 2px 0; 
            font-size: 0.9rem;
            opacity: 0.9;
        }
        .student-info { 
            background: #f8f9fa; 
            padding: 10px; 
            border-radius: 5px; 
            margin-bottom: 15px; 
            border-left: 3px solid #3498db;
            font-size: 0.9rem;
        }
        .student-info div { 
            margin: 3px 0; 
            display: inline-block;
            margin-right: 15px;
        }
        .student-info strong { 
            color: #2c3e50; 
        }
        .result-summary { 
            background: linear-gradient(135deg, #27ae60, #229954); 
            color: white; 
            padding: 20px; 
            border-radius: 8px; 
            text-align: center; 
            margin-bottom: 15px;
        }
        .result-summary h3 { 
            font-size: 1.2rem; 
            margin-bottom: 10px;
        }
        .result-summary .percentage { 
            font-size: 2.5rem; 
            font-weight: bold; 
            margin: 10px 0;
        }
        .result-summary .grade { 
            font-size: 1.2rem; 
            padding: 8px 20px; 
            background: rgba(255, 255, 255, 0.2); 
            border-radius: 20px; 
            display: inline-block;
            margin: 10px 0;
        }
        .subject-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 15px; 
            font-size: 0.85rem;
        }
        .subject-table th, .subject-table td { 
            padding: 8px; 
            text-align: left; 
            border: 1px solid #ddd; 
        }
        .subject-table th { 
            background: #3498db; 
            color: white; 
            font-weight: 600; 
        }
        .subject-table tr:nth-child(even) { 
            background: #f8f9fa; 
        }
        .summary-stats { 
            display: flex; 
            justify-content: space-around; 
            margin: 15px 0; 
            flex-wrap: wrap;
        }
        .stat-item { 
            text-align: center; 
            background: #f8f9fa; 
            padding: 10px; 
            border-radius: 5px; 
            border: 1px solid #dee2e6;
            flex: 1;
            margin: 0 5px;
            min-width: 100px;
        }
        .stat-number { 
            font-size: 1.2rem; 
            font-weight: bold; 
            color: #3498db;
        }
        .stat-label { 
            font-size: 0.8rem; 
            color: #6c757d;
        }
        .footer { 
            text-align: center; 
            margin-top: 20px; 
            color: #6c757d; 
            font-size: 0.8rem;
            border-top: 1px solid #dee2e6;
            padding-top: 10px;
        }
        .no-results {
            text-align: center; 
            color: #7f8c8d; 
            padding: 30px;
            background: #f8f9fa;
            border-radius: 5px;
            margin: 15px 0;
        }
        @media print { 
            body { 
                margin: 5px; 
                padding: 5px;
                font-size: 10px;
            }
            .result-container {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="result-container">
        <div class="header">
            <h1>📚 Student Result Management System</h1>
            <p>Academic Result Report - Academic Year 2024</p>
        </div>

        <div class="student-info">
            <div><strong>Name:</strong> <?php echo htmlspecialchars($student['name']); ?></div>
            <div><strong>Roll:</strong> <?php echo htmlspecialchars($student['roll_number']); ?></div>
            <div><strong>Class:</strong> <?php echo htmlspecialchars($student['class']); ?></div>
            <div><strong>Date:</strong> <?php echo date('d M Y'); ?></div>
        </div>

        <?php if (empty($results['subjects'])): ?>
            <div class="no-results">
                <h3>📝 No Results Available</h3>
                <p>Your results have not been uploaded yet. Please check back later.</p>
            </div>
        <?php else: ?>
            <div class="result-summary">
                <h3>🎯 Overall Performance</h3>
                <div class="percentage"><?php echo $results['percentage']; ?>%</div>
                <div class="grade">Grade: <?php echo $results['grade']; ?></div>
                <div style="font-size: 1rem;">
                    Status: <strong style="color: <?php echo $results['status'] == 'Pass' ? '#2ecc71' : '#e74c3c'; ?>;">
                        <?php echo $results['status']; ?>
                    </strong>
                </div>
            </div>

            <table class="subject-table">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Marks Obtained</th>
                        <th>Maximum Marks</th>
                        <th>Percentage</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results['subjects'] as $subject): ?>
                        <?php 
                        $subject_percentage = ($subject['marks_obtained'] / $subject['max_marks']) * 100;
                        $subject_status = $subject_percentage >= 40 ? 'Pass' : 'Fail';
                        $status_color = $subject_status == 'Pass' ? '#27ae60' : '#e74c3c';
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($subject['subject_name']); ?></strong></td>
                            <td><?php echo $subject['marks_obtained']; ?></td>
                            <td><?php echo $subject['max_marks']; ?></td>
                            <td><?php echo round($subject_percentage, 1); ?>%</td>
                            <td><span style="color: <?php echo $status_color; ?>; font-weight: bold;"><?php echo $subject_status; ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="summary-stats">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $results['total_marks']; ?> / <?php echo $results['max_total_marks']; ?></div>
                    <div class="stat-label">Total Marks</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $results['percentage']; ?>%</div>
                    <div class="stat-label">Percentage</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $results['grade']; ?></div>
                    <div class="stat-label">Grade</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number" style="color: <?php echo $results['status'] == 'Pass' ? '#27ae60' : '#e74c3c'; ?>;"><?php echo $results['status']; ?></div>
                    <div class="stat-label">Status</div>
                </div>
            </div>
        <?php endif; ?>

        <div class="footer">
            <p><strong>Generated:</strong> <?php echo date('d F Y, h:i A'); ?> | Student Result Management System</p>
        </div>
    </div>

    <script>
        // Auto-print dialog
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>
