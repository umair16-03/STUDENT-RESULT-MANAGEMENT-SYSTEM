<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireStudentLogin();

$student_id = $_SESSION['student_id'];
$db = new Database();
$conn = $db->getConnection();

// Get student information
$student = $conn->query("SELECT name, roll_number, class FROM students WHERE id = $student_id")->fetch_assoc();

// Get marks with subject information
$marks_sql = "SELECT m.*, s.subject_name, s.max_marks 
              FROM marks m 
              JOIN subjects s ON m.subject_id = s.id 
              WHERE m.student_id = $student_id 
              ORDER BY s.subject_name";
$marks = $conn->query($marks_sql)->fetch_all(MYSQLI_ASSOC);

// Calculate totals
$total_obtained = 0;
$total_max = 0;
foreach ($marks as $mark) {
    $total_obtained += $mark['marks_obtained'];
    $total_max += $mark['max_marks'];
}

$percentage = $total_max > 0 ? round(($total_obtained / $total_max) * 100, 2) : 0;

// Determine grade
$grade = '';
if ($percentage >= 90) $grade = 'A+';
elseif ($percentage >= 80) $grade = 'A';
elseif ($percentage >= 70) $grade = 'B';
elseif ($percentage >= 60) $grade = 'C';
elseif ($percentage >= 50) $grade = 'D';
elseif ($percentage >= 40) $grade = 'E';
else $grade = 'F';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Marks Report - <?php echo htmlspecialchars($student['name']); ?></title>
    <style>
        @media print {
            body { margin: 0; padding: 10px; font-family: Arial, sans-serif; }
            .header { text-align: center; margin-bottom: 30px; }
            .student-info { text-align: center; margin-bottom: 20px; }
            .marks-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            .marks-table th, .marks-table td { border: 1px solid #000; padding: 8px; text-align: center; }
            .marks-table th { background-color: #f0f0f0; font-weight: bold; }
            .summary { text-align: center; margin-top: 20px; }
            .no-print { display: none; }
        }
        
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .student-info { text-align: center; margin-bottom: 20px; }
        .marks-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .marks-table th, .marks-table td { border: 1px solid #ddd; padding: 8px; text-align: center; }
        .marks-table th { background-color: #f8f9fa; font-weight: bold; }
        .summary { text-align: center; margin-top: 20px; }
        .print-btn { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
        .print-btn:hover { background: #0056b3; }
    </style>
</head>
<body>
    <div class="header">
        <h2>🎓 Student Result Report</h2>
        <p>Academic Year 2024-2025</p>
    </div>

    <div class="student-info">
        <h3>Student Information</h3>
        <p><strong>Name:</strong> <?php echo htmlspecialchars($student['name']); ?></p>
        <p><strong>Roll Number:</strong> <?php echo htmlspecialchars($student['roll_number']); ?></p>
        <p><strong>Class:</strong> <?php echo htmlspecialchars($student['class']); ?></p>
    </div>

    <div>
        <h3 style="text-align: center; margin-bottom: 15px;">Subject-wise Marks</h3>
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
                    <tr>
                        <td><?php echo htmlspecialchars($mark['subject_name']); ?></td>
                        <td><?php echo $mark['marks_obtained']; ?></td>
                        <td><?php echo $mark['max_marks']; ?></td>
                        <td>
                            <?php 
                            $subject_percentage = $mark['max_marks'] > 0 ? round(($mark['marks_obtained'] / $mark['max_marks']) * 100, 2) : 0;
                            echo $subject_percentage . '%';
                            ?>
                        </td>
                        <td>
                            <?php 
                            if ($mark['marks_obtained'] >= $mark['max_marks'] * 0.4) {
                                echo '<span style="color: green;">✅ Pass</span>';
                            } else {
                                echo '<span style="color: red;">❌ Fail</span>';
                            }
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="summary">
        <h3>Summary</h3>
        <table class="marks-table" style="width: 60%; margin: 0 auto;">
            <tr>
                <th>Total Marks Obtained</th>
                <td><?php echo $total_obtained; ?></td>
            </tr>
            <tr>
                <th>Total Maximum Marks</th>
                <td><?php echo $total_max; ?></td>
            </tr>
            <tr>
                <th>Overall Percentage</th>
                <td><strong><?php echo $percentage; ?>%</strong></td>
            </tr>
            <tr>
                <th>Grade</th>
                <td><strong style="font-size: 18px;"><?php echo $grade; ?></strong></td>
            </tr>
            <tr>
                <th>Result</th>
                <td>
                    <?php 
                    if ($percentage >= 40) {
                        echo '<span style="color: green; font-size: 16px;">✅ PASS</span>';
                    } else {
                        echo '<span style="color: red; font-size: 16px;">❌ FAIL</span>';
                    }
                    ?>
                </td>
            </tr>
        </table>
    </div>

    <div style="text-align: center; margin-top: 30px;" class="no-print">
        <button onclick="window.print()" class="print-btn">🖨️ Print / Save PDF</button>
    </div>
</body>
</html>
