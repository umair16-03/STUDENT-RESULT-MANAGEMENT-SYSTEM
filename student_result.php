<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireStudentLogin();

// Calculate student results function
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
    
    $student = $result->fetch_assoc();
    $student_class = $student['class'];
    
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
    session_destroy();
    redirect('student_login.php');
}

$student = $student_result->fetch_assoc();

// Calculate student results
$results = calculateStudentResults($student_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Results - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>🎓 My Results</h1>
            <p>Welcome, <?php echo htmlspecialchars($student['name']); ?>!</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="student_dashboard_working.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="student_result.php" class="btn btn-success">📊 My Results</a></li>
                <li><a href="student_documents.php" class="btn btn-info">📋 My Documents</a></li>
                <li><a href="generate_result_pdf_compact.php" class="btn btn-warning">📥 Download PDF</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Student Information</h2>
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
                <div>
                    <strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?>
                </div>
            </div>
        </div>

        <?php if (empty($results['subjects'])): ?>
            <div class="card">
                <div class="card-header">
                    <h2>No Results Available</h2>
                </div>
                <p style="text-align: center; color: #7f8c8d; padding: 40px;">
                    Your results have not been uploaded yet. Please check back later.
                </p>
            </div>
        <?php else: ?>
            <div class="result-card">
                <h3>Overall Performance</h3>
                <div class="percentage"><?php echo $results['percentage']; ?>%</div>
                <div class="grade">Grade: <?php echo $results['grade']; ?></div>
                <div style="margin-top: 20px; font-size: 1.2rem;">
                    Status: <strong style="color: <?php echo $results['status'] == 'Pass' ? '#27ae60' : '#e74c3c'; ?>">
                        <?php echo $results['status']; ?>
                    </strong>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Subject-wise Results</h2>
                </div>
                
                <div class="table-responsive">
                    <table class="table">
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
                                    <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
                                    <td><?php echo $subject['marks_obtained']; ?></td>
                                    <td><?php echo $subject['max_marks']; ?></td>
                                    <td><?php echo round($subject_percentage, 2); ?>%</td>
                                    <td>
                                        <span style="color: <?php echo $status_color; ?>; font-weight: bold;">
                                            <?php echo $subject_status; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 5px;">
                    <h4>Summary</h4>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 15px;">
                        <div>
                            <strong>Total Marks:</strong> <?php echo $results['total_marks']; ?> / <?php echo $results['max_total_marks']; ?>
                        </div>
                        <div>
                            <strong>Percentage:</strong> <?php echo $results['percentage']; ?>%
                        </div>
                        <div>
                            <strong>Grade:</strong> <?php echo $results['grade']; ?>
                        </div>
                        <div>
                            <strong>Overall Status:</strong> 
                            <span style="color: <?php echo $results['status'] == 'Pass' ? '#27ae60' : '#e74c3c'; ?>; font-weight: bold;">
                                <?php echo $results['status']; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Grade Information</h2>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Percentage Range</th>
                                <th>Grade</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>90% and above</td>
                                <td><strong>A+</strong></td>
                                <td>Outstanding</td>
                            </tr>
                            <tr>
                                <td>80% - 89.9%</td>
                                <td><strong>A</strong></td>
                                <td>Excellent</td>
                            </tr>
                            <tr>
                                <td>70% - 79.9%</td>
                                <td><strong>B</strong></td>
                                <td>Good</td>
                            </tr>
                            <tr>
                                <td>60% - 69.9%</td>
                                <td><strong>C</strong></td>
                                <td>Average</td>
                            </tr>
                            <tr>
                                <td>50% - 59.9%</td>
                                <td><strong>D</strong></td>
                                <td>Below Average</td>
                            </tr>
                            <tr>
                                <td>Below 50%</td>
                                <td><strong>Fail</strong></td>
                                <td>Needs Improvement</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
