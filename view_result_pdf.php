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
    
    // Get all subjects assigned to this class
    $subjects_sql = "SELECT s.id, s.name, s.max_marks 
                    FROM subjects s 
                    JOIN class_subjects cs ON s.id = cs.subject_id 
                    WHERE cs.class = ? 
                    ORDER BY s.name";
    $stmt = $conn->prepare($subjects_sql);
    $stmt->bind_param("s", $student_class);
    $stmt->execute();
    $subjects_result = $stmt->get_result();
    
    $subjects = [];
    $total_marks = 0;
    $max_total_marks = 0;
    
    while ($subject = $subjects_result->fetch_assoc()) {
        // Get marks for this student in this subject
        $marks_sql = "SELECT marks_obtained FROM marks WHERE student_id = ? AND subject_id = ?";
        $stmt = $conn->prepare($marks_sql);
        $stmt->bind_param("ii", $student_id, $subject['id']);
        $stmt->execute();
        $marks_result = $stmt->get_result();
        
        $marks_obtained = 0;
        if ($marks_result->num_rows > 0) {
            $marks_data = $marks_result->fetch_assoc();
            $marks_obtained = $marks_data['marks_obtained'];
        }
        
        $subjects[] = [
            'subject_name' => $subject['name'],
            'marks_obtained' => $marks_obtained,
            'max_marks' => $subject['max_marks']
        ];
        
        $total_marks += $marks_obtained;
        $max_total_marks += $subject['max_marks'];
    }
    
    // Calculate percentage and grade
    $percentage = $max_total_marks > 0 ? round(($total_marks / $max_total_marks) * 100, 2) : 0;
    
    $grade = 'F';
    $status = 'Fail';
    
    if ($percentage >= 90) {
        $grade = 'A+';
        $status = 'Pass';
    } elseif ($percentage >= 80) {
        $grade = 'A';
        $status = 'Pass';
    } elseif ($percentage >= 70) {
        $grade = 'B';
        $status = 'Pass';
    } elseif ($percentage >= 60) {
        $grade = 'C';
        $status = 'Pass';
    } elseif ($percentage >= 50) {
        $grade = 'D';
        $status = 'Pass';
    } elseif ($percentage >= 40) {
        $grade = 'E';
        $status = 'Pass';
    }
    
    return [
        'subjects' => $subjects,
        'total_marks' => $total_marks,
        'max_total_marks' => $max_total_marks,
        'percentage' => $percentage,
        'grade' => $grade,
        'status' => $status
    ];
}

$results = calculateStudentResults($student_id);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Result Report - <?php echo htmlspecialchars($student['name']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: white;
            color: #333;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            border-bottom: 3px solid #007bff;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        
        .header h1 {
            color: #007bff;
            margin: 0;
            font-size: 2.5rem;
        }
        
        .header h2 {
            color: #666;
            margin: 10px 0 0 0;
            font-size: 1.2rem;
        }
        
        .student-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            border-left: 4px solid #007bff;
        }
        
        .student-info h3 {
            color: #007bff;
            margin-top: 0;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .info-item {
            padding: 10px;
            background: white;
            border-radius: 5px;
            border: 1px solid #dee2e6;
        }
        
        .info-item strong {
            color: #495057;
            display: block;
            margin-bottom: 5px;
        }
        
        .result-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .result-table th {
            background: #007bff;
            color: white;
            padding: 15px;
            text-align: center;
            font-weight: bold;
            border: 1px solid #0056b3;
        }
        
        .result-table td {
            padding: 12px;
            text-align: center;
            border: 1px solid #dee2e6;
        }
        
        .result-table tr:nth-child(even) {
            background: #f8f9fa;
        }
        
        .result-table tr:hover {
            background: #e3f2fd;
        }
        
        .summary-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-item {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
            color: #666;
        }
        
        @media print {
            body { margin: 0; padding: 10px; }
            .container { max-width: 100%; }
            .header h1 { font-size: 2rem; }
            .summary-stats { grid-template-columns: repeat(4, 1fr); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Student Result Report</h1>
            <h2>Student Result Management System</h2>
        </div>
        
        <div class="student-info">
            <h3>Student Information</h3>
            <div class="info-grid">
                <div class="info-item">
                    <strong>Name:</strong>
                    <?php echo htmlspecialchars($student['name']); ?>
                </div>
                <div class="info-item">
                    <strong>Roll Number:</strong>
                    <?php echo htmlspecialchars($student['roll_number']); ?>
                </div>
                <div class="info-item">
                    <strong>Class:</strong>
                    <?php echo htmlspecialchars($student['class']); ?>
                </div>
                <div class="info-item">
                    <strong>Date:</strong>
                    <?php echo date('d M Y'); ?>
                </div>
            </div>
        </div>
        
        <?php if (!empty($results['subjects'])): ?>
            <table class="result-table">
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
        <?php else: ?>
            <div style="text-align: center; padding: 40px; background: #f8f9fa; border-radius: 8px;">
                <h3>No Results Available</h3>
                <p>No marks have been recorded for this student yet.</p>
            </div>
        <?php endif; ?>

        <div class="footer">
            <p><strong>Generated:</strong> <?php echo date('d F Y, h:i A'); ?> | Student Result Management System</p>
        </div>
    </div>
</body>
</html>
