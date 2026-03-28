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

// Generate HTML content for printing
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Student Result - <?php echo htmlspecialchars($student['name']); ?></title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 20px; 
            line-height: 1.6;
            color: #333;
            display: block;
        }
        .header { 
            text-align: center; 
            border-bottom:3px solid #3498db; 
            padding-bottom: 20px; 
            margin-bottom: 30px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            display: block;
            clear: both;
        }
        .header h1 { 
            margin: 0; 
            font-size: 2.5rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            display: block;
        }
        .header p { 
            margin: 5px 0; 
            font-size: 1.2rem;
            opacity: 0.9;
            display: block;
        }
        .student-info { 
            background: #f8f9fa; 
            padding: 20px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            border-left: 4px solid #3498db;
            display: block;
            clear: both;
        }
        .student-info div { 
            margin: 8px 0; 
            font-size: 1.1rem;
            display: block;
            line-height: 1.8;
        }
        .student-info strong { 
            color: #2c3e50; 
            min-width: 120px;
            display: inline-block;
        }
        .result-card { 
            background: linear-gradient(135deg, #27ae60, #229954); 
            color: white; 
            padding: 40px; 
            border-radius: 15px; 
            text-align: center; 
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            display: block;
            clear: both;
        }
        .result-card h3 { 
            font-size: 2rem; 
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            display: block;
        }
        .result-card .percentage { 
            font-size: 4rem; 
            font-weight: bold; 
            margin: 20px 0;
            text-shadow: 3px 3px 6px rgba(0,0,0,0.3);
            display: block;
        }
        .result-card .grade { 
            font-size: 2rem; 
            padding: 15px 30px; 
            background: rgba(255, 255, 255, 0.2); 
            border-radius: 30px; 
            display: inline-block;
            margin: 20px 0;
        }
        .subject-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 30px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            display: table;
        }
        .subject-table th, .subject-table td { 
            padding: 15px; 
            text-align: left; 
            border-bottom: 1px solid #ddd; 
            display: table-cell;
        }
        .subject-table th { 
            background: #3498db; 
            color: white; 
            font-weight: 600; 
            font-size: 1.1rem;
            display: table-cell;
        }
        .subject-table tr:nth-child(even) { 
            background: #f8f9fa; 
            display: table-row;
        }
        .subject-table tr:hover { 
            background: #e8f4f8; 
            display: table-row;
        }
        .summary { 
            background: linear-gradient(135deg, #f8f9fa, #e9ecef); 
            padding: 30px; 
            border-radius: 10px; 
            margin-top: 30px;
            border: 1px solid #dee2e6;
            display: block;
            clear: both;
        }
        .summary h4 { 
            margin-top: 0; 
            color: #2c3e50; 
            font-size: 1.5rem;
            display: block;
        }
        .summary-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); 
            gap: 20px; 
            margin-top: 20px; 
            display: grid;
        }
        .summary-grid div { 
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: block;
        }
        .summary-grid div strong { 
            display: block;
            margin-bottom: 5px;
        }
        .summary-grid div span { 
            display: block;
            font-size: 1.5rem;
            font-weight: bold;
        }
        .footer { 
            text-align: center; 
            margin-top: 40px; 
            color: #7f8c8d; 
            font-size: 14px;
            padding: 20px;
            border-top: 1px solid #dee2e6;
            display: block;
            clear: both;
        }
        .no-results {
            text-align: center; 
            color: #7f8c8d; 
            padding: 60px 20px;
            background: #f8f9fa;
            border-radius: 10px;
            margin: 20px 0;
            display: block;
        }
        .no-results h3 {
            color: #e74c3c;
            margin-bottom: 15px;
            display: block;
        }
        h3 {
            display: block;
            margin: 20px 0 10px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #3498db;
        }
        @keyframes pulse {
            0% { transform: translate(-50%, -50%) scale(1); }
            50% { transform: translate(-50%, -50%) scale(1.05); }
            100% { transform: translate(-50%, -50%) scale(1); }
        }
        @media screen {
            .print-button {
                position: fixed;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                background: linear-gradient(135deg, #3498db, #2980b9);
                color: white;
                padding: 20px 40px;
                border: none;
                border-radius: 50px;
                cursor: pointer;
                font-size: 18px;
                font-weight: bold;
                box-shadow: 0 8px 25px rgba(52, 152, 219, 0.3);
                z-index: 1000;
                transition: all 0.3s ease;
                animation: pulse 2s infinite;
            }
            .print-button:hover {
                background: linear-gradient(135deg, #2980b9, #1e3a8a);
                transform: translate(-50%, -50%) scale(1.05);
                box-shadow: 0 12px 35px rgba(52, 152, 219, 0.4);
            }
            .print-button:active {
                transform: translate(-50%, -50%) scale(0.95);
                box-shadow: 0 4px 15px rgba(52, 152, 219, 0.4);
            }
            .print-button::before {
                content: '🖨️';
                margin-right: 10px;
                font-size: 20px;
                vertical-align: middle;
            }
            .print-button::after {
                content: 'Print & Save as PDF';
                font-size: 14px;
                margin-left: 10px;
                vertical-align: middle;
            }
            .print-button { display: none; }
        }
    </style>
</head>
<body>
    <button class="print-button" onclick="window.print()" style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: linear-gradient(135deg, #3498db, #2980b9); color: white; padding: 20px 40px; border: none; border-radius: 50px; cursor: pointer; font-size: 18px; font-weight: bold; box-shadow: 0 8px 25px rgba(52, 152, 219, 0.3); z-index: 1000; transition: all 0.3s ease; animation: pulse 2s infinite;">🖨️ Print & Save as PDF</button>
    
    <div class="header">
        <h1>📚 Student Result Management System</h1>
        <p>Academic Result Report</p>
        <p><strong>Academic Year 2024</strong></p>
    </div>

    <div class="student-info">
        <div><strong>Name:</strong> <?php echo htmlspecialchars($student['name']); ?></div>
        <div><strong>Roll Number:</strong> <?php echo htmlspecialchars($student['roll_number']); ?></div>
        <div><strong>Class:</strong> <?php echo htmlspecialchars($student['class']); ?></div>
        <div><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></div>
        <div><strong>Date:</strong> <?php echo date('d F Y'); ?></div>
    </div>

    <?php if (empty($results['subjects'])): ?>
        <div class="no-results">
            <h3>📝 No Results Available</h3>
            <p>Your results have not been uploaded yet. Please check back later or contact the school administration.</p>
        </div>
    <?php else: ?>
        <div class="result-card">
            <h3>🎯 Overall Performance</h3>
            <div class="percentage"><?php echo $results['percentage']; ?>%</div>
            <div class="grade">Grade: <?php echo $results['grade']; ?></div>
            <div style="margin-top: 25px; font-size: 1.4rem;">
                Status: <strong style="color: <?php echo $results['status'] == 'Pass' ? '#2ecc71' : '#e74c3c'; ?>; text-shadow: 1px 1px 2px rgba(0,0,0,0.2);">
                    <?php echo $results['status']; ?>
                </strong>
            </div>
        </div>

        <h3 style="color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 10px;">📚 Subject-wise Results</h3>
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
                        <td><?php echo round($subject_percentage, 2); ?>%</td>
                        <td><span style="color: <?php echo $status_color; ?>; font-weight: bold; padding: 5px 10px; background: <?php echo $status_color; ?>20; border-radius: 5px;"><?php echo $subject_status; ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="summary">
            <h4>📊 Performance Summary</h4>
            <div class="summary-grid">
                <div>
                    <strong>Total Marks:</strong><br>
                    <span style="font-size: 1.5rem; color: #3498db;"><?php echo $results['total_marks']; ?> / <?php echo $results['max_total_marks']; ?></span>
                </div>
                <div>
                    <strong>Percentage:</strong><br>
                    <span style="font-size: 1.5rem; color: #27ae60;"><?php echo $results['percentage']; ?>%</span>
                </div>
                <div>
                    <strong>Grade:</strong><br>
                    <span style="font-size: 1.5rem; color: #f39c12;"><?php echo $results['grade']; ?></span>
                </div>
                <div>
                    <strong>Overall Status:</strong><br>
                    <span style="font-size: 1.5rem; color: <?php echo $results['status'] == 'Pass' ? '#27ae60' : '#e74c3c'; ?>; font-weight: bold;"><?php echo $results['status']; ?></span>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="footer">
        <p><strong>Generated on:</strong> <?php echo date('d F Y, h:i A'); ?></p>
        <p><strong>Student Result Management System</strong></p>
        <p style="margin-top: 10px; font-size: 12px;">This is an electronically generated result. For verification, please contact the school administration.</p>
        <p style="margin-top: 5px; font-size: 12px; color: #95a5a6;">📧 For queries: admin@school.edu | 📞 Phone: +123-456-7890</p>
    </div>

    <script>
        // Auto-focus on print button when page loads
        window.onload = function() {
            setTimeout(function() {
                alert('Click the "Print/Save PDF" button to download your result as PDF.\n\nYou can also use Ctrl+P to print and save as PDF.');
            }, 1000);
        };
    </script>
</body>
</html>
