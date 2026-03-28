<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $marks_id = $_GET['delete'];
    
    $delete_sql = "DELETE FROM marks WHERE id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $marks_id);
    
    if ($stmt->execute()) {
        $success = 'Marks record deleted successfully!';
    } else {
        $error = 'Error deleting marks. Please try again.';
    }
}

// Get all marks records with student and subject details
$marks_records = [];
$sql = "SELECT m.id, m.marks_obtained, m.exam_date,
               s.name as student_name, s.roll_number, s.class,
               sub.name as subject_name, sub.max_marks
        FROM marks m
        JOIN students s ON m.student_id = s.id
        JOIN subjects sub ON m.subject_id = sub.id
        ORDER BY s.name, sub.name ASC";
$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $marks_records[] = $row;
    }
}

// Group marks by student for better display
$students_marks = [];
foreach ($marks_records as $record) {
    $student_key = $record['student_name'] . ' (' . $record['roll_number'] . ')';
    if (!isset($students_marks[$student_key])) {
        $students_marks[$student_key] = [
            'student_info' => [
                'name' => $record['student_name'],
                'roll_number' => $record['roll_number'],
                'class' => $record['class']
            ],
            'subjects' => [],
            'total_marks' => 0,
            'max_total_marks' => 0
        ];
    }
    
    $students_marks[$student_key]['subjects'][] = $record;
    $students_marks[$student_key]['total_marks'] += $record['marks_obtained'];
    $students_marks[$student_key]['max_total_marks'] += $record['max_marks'];
}

// Calculate percentages and grades
foreach ($students_marks as $student_key => &$student_data) {
    $percentage = $student_data['max_total_marks'] > 0 ? 
                 ($student_data['total_marks'] / $student_data['max_total_marks']) * 100 : 0;
    $student_data['percentage'] = round($percentage, 2);
    $student_data['grade'] = calculateGrade($percentage);
}
unset($student_data); // Break reference
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Results - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📈 Manage Results</h1>
            <p>Student Result Management System</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-secondary">🏠 Dashboard</a></li>
                <li><a href="enter_marks.php" class="btn btn-success">📊 Enter Marks</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>All Student Results</h2>
            </div>
            
            <?php if ($error): ?>
                <?php echo displayError($error); ?>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <?php echo displaySuccess($success); ?>
            <?php endif; ?>
            
            <?php if (empty($students_marks)): ?>
                <p style="text-align: center; color: #7f8c8d; padding: 40px;">
                    No results found. <a href="enter_marks.php">Enter marks for students</a>.
                </p>
            <?php else: ?>
                <?php foreach ($students_marks as $student_key => $student_data): ?>
                    <div class="card" style="margin-bottom: 20px; border-left: 4px solid #3498db;">
                        <div class="card-header">
                            <h3>
                                <?php echo htmlspecialchars($student_data['student_info']['name']); ?>
                                <small style="color: #7f8c8d;">
                                    (<?php echo htmlspecialchars($student_data['student_info']['roll_number']); ?> - 
                                     <?php echo htmlspecialchars($student_data['student_info']['class']); ?>)
                                </small>
                            </h3>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
                            <div class="result-card" style="background: linear-gradient(135deg, #27ae60, #229954);">
                                <h4>Total Marks</h4>
                                <div style="font-size: 2rem; font-weight: bold;">
                                    <?php echo $student_data['total_marks']; ?> / <?php echo $student_data['max_total_marks']; ?>
                                </div>
                            </div>
                            
                            <div class="result-card" style="background: linear-gradient(135deg, #3498db, #2980b9);">
                                <h4>Percentage</h4>
                                <div style="font-size: 2rem; font-weight: bold;">
                                    <?php echo $student_data['percentage']; ?>%
                                </div>
                            </div>
                            
                            <div class="result-card" style="background: linear-gradient(135deg, #f39c12, #e67e22);">
                                <h4>Grade</h4>
                                <div style="font-size: 2rem; font-weight: bold;">
                                    <?php echo $student_data['grade']; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Marks Obtained</th>
                                        <th>Maximum Marks</th>
                                        <th>Percentage</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($student_data['subjects'] as $subject): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
                                            <td><?php echo $subject['marks_obtained']; ?></td>
                                            <td><?php echo $subject['max_marks']; ?></td>
                                            <td>
                                                <?php 
                                                $subject_percentage = ($subject['marks_obtained'] / $subject['max_marks']) * 100;
                                                echo round($subject_percentage, 2) . '%';
                                                ?>
                                            </td>
                                            <td>
                                                <a href="edit_marks.php?id=<?php echo $subject['id']; ?>" 
                                                   class="btn btn-warning" style="padding: 5px 10px; font-size: 12px;">Edit</a>
                                                <a href="javascript:void(0);" 
                                                   onclick="confirmDelete(<?php echo $subject['id']; ?>, '<?php echo htmlspecialchars($subject['subject_name']); ?>')"
                                                   class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function confirmDelete(marksId, subjectName) {
            if (confirm('Are you sure you want to delete marks for "' + subjectName + '"? This action cannot be undone.')) {
                window.location.href = 'manage_results.php?delete=' + marksId;
            }
        }
    </script>
</body>
</html>
