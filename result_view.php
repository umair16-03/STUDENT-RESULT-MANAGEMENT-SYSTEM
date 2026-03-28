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

// Get marks data
$marks_sql = "SELECT m.marks_obtained, s.name as subject_name, s.max_marks 
             FROM marks m 
             JOIN subjects s ON m.subject_id = s.id 
             WHERE m.student_id = ? 
             ORDER BY s.name";
$stmt = $conn->prepare($marks_sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$marks_result = $stmt->get_result();

$marks = [];
$total_obtained = 0;
$total_max = 0;

while ($mark = $marks_result->fetch_assoc()) {
    $marks[] = $mark;
    $total_obtained += $mark['marks_obtained'];
    $total_max += $mark['max_marks'];
}

$percentage = $total_max > 0 ? round(($total_obtained / $total_max) * 100, 2) : 0;

// Calculate grade
if ($percentage >= 90) $grade = 'A+';
elseif ($percentage >= 80) $grade = 'A';
elseif ($percentage >= 70) $grade = 'B';
elseif ($percentage >= 60) $grade = 'C';
elseif ($percentage >= 50) $grade = 'D';
elseif ($percentage >= 40) $grade = 'E';
else $grade = 'F';

$status = $percentage >= 40 ? 'Pass' : 'Fail';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Result - <?php echo htmlspecialchars($student['name']); ?></title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }
        .result-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 2.5rem;
        }
        .header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
        }
        .student-info {
            padding: 30px;
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        .info-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #007bff;
        }
        .info-item strong {
            display: block;
            color: #007bff;
            margin-bottom: 5px;
        }
        .marks-section {
            padding: 30px;
        }
        .marks-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .marks-table th {
            background: #007bff;
            color: white;
            padding: 15px;
            text-align: left;
            border: 1px solid #0056b3;
        }
        .marks-table td {
            padding: 12px 15px;
            border: 1px solid #dee2e6;
        }
        .marks-table tr:nth-child(even) {
            background: #f8f9fa;
        }
        .summary {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        .summary-item {
            background: rgba(255,255,255,0.1);
            padding: 20px;
            border-radius: 8px;
        }
        .summary-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .summary-label {
            font-size: 1rem;
            opacity: 0.9;
        }
        .grade-display {
            font-size: 3rem;
            font-weight: bold;
            margin: 20px 0;
        }
        .print-btn {
            background: white;
            color: #28a745;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-size: 1rem;
            cursor: pointer;
            margin-top: 20px;
        }
        .print-btn:hover {
            background: #f8f9fa;
        }
        @media print {
            body { background: white; }
            .result-container { box-shadow: none; }
            .print-btn { display: none; }
        }
    </style>
</head>
<body>
    <div class="result-container">
        <div class="header">
            <h1>🎓 Student Result Report</h1>
            <p>Student Result Management System</p>
        </div>
        
        <div class="student-info">
            <div class="info-grid">
                <div class="info-item">
                    <strong>Student Name</strong>
                    <?php echo htmlspecialchars($student['name']); ?>
                </div>
                <div class="info-item">
                    <strong>Roll Number</strong>
                    <?php echo htmlspecialchars($student['roll_number']); ?>
                </div>
                <div class="info-item">
                    <strong>Class</strong>
                    <?php echo htmlspecialchars($student['class']); ?>
                </div>
                <div class="info-item">
                    <strong>Date</strong>
                    <?php echo date('d M Y'); ?>
                </div>
            </div>
        </div>
        
        <div class="marks-section">
            <h2 style="margin-bottom: 20px; color: #333;">📊 Subject-wise Results</h2>
            
            <?php if (!empty($marks)): ?>
                <table class="marks-table">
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
                        <?php foreach ($marks as $mark): ?>
                            <?php 
                            $subject_percentage = ($mark['marks_obtained'] / $mark['max_marks']) * 100;
                            $subject_status = $subject_percentage >= 40 ? 'Pass' : 'Fail';
                            $status_color = $subject_status == 'Pass' ? '#28a745' : '#dc3545';
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($mark['subject_name']); ?></strong></td>
                                <td><?php echo $mark['marks_obtained']; ?></td>
                                <td><?php echo $mark['max_marks']; ?></td>
                                <td><?php echo round($subject_percentage, 1); ?>%</td>
                                <td><span style="color: <?php echo $status_color; ?>; font-weight: bold;"><?php echo $subject_status; ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; background: #f8f9fa; border-radius: 8px;">
                    <h3>No Results Available</h3>
                    <p>No marks have been recorded for this student yet.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($marks)): ?>
            <div class="summary">
                <h2 style="margin-bottom: 20px;">📈 Result Summary</h2>
                
                <div class="summary-grid">
                    <div class="summary-item">
                        <div class="summary-number"><?php echo $total_obtained; ?>/<?php echo $total_max; ?></div>
                        <div class="summary-label">Total Marks</div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-number"><?php echo $percentage; ?>%</div>
                        <div class="summary-label">Percentage</div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-number"><?php echo $grade; ?></div>
                        <div class="summary-label">Grade</div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-number"><?php echo $status; ?></div>
                        <div class="summary-label">Status</div>
                    </div>
                </div>
                
                <div class="grade-display">Grade: <?php echo $grade; ?></div>
                
                <button class="print-btn" onclick="window.print()">🖨️ Print Result</button>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
