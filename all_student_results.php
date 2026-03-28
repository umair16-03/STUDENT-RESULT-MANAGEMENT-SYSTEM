<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Get all classes
$classes = [];
$classes_sql = "SELECT DISTINCT class FROM students ORDER BY class ASC";
$result = $conn->query($classes_sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row['class'];
    }
}

// Get students filtered by class if selected
$students = [];
$selected_class = '';

if (isset($_GET['class']) && !empty($_GET['class'])) {
    $selected_class = $_GET['class'];
    $students_sql = "SELECT id, name, roll_number, class FROM students WHERE class = ? ORDER BY name ASC";
    $stmt = $conn->prepare($students_sql);
    $stmt->bind_param("s", $selected_class);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $students[] = $row;
        }
    }
}

// Calculate results for students in selected class
$students_results = [];
if (!empty($students)) {
    foreach ($students as $student) {
        $result_data = calculateStudentResults($student['id']);
        $students_results[] = [
            'student_info' => $student,
            'results' => $result_data
        ];
    }
}

// Calculate student results function (same as in student_result.php)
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Student Results - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 All Student Results</h1>
            <p>Student Result Management System</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-secondary">🏠 Dashboard</a></li>
                <li><a href="manage_results.php" class="btn btn-primary">📈 Manage Results</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Class-wise Student Results</h2>
            </div>
            
            <?php if ($error): ?>
                <?php echo displayError($error); ?>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <?php echo displaySuccess($success); ?>
            <?php endif; ?>
            
            <?php if (empty($classes)): ?>
                <p style="text-align: center; color: #7f8c8d; padding: 40px;">
                    No classes found. <a href="add_student.php">Add students first to create classes</a>.
                </p>
            <?php else: ?>
                <div class="form-group">
                    <label for="class">Select Class:</label>
                    <select id="class" name="class" class="form-control" required onchange="loadClassResults(this.value)">
                        <option value="">-- Select Class --</option>
                        <?php foreach ($classes as $class_name): ?>
                            <option value="<?php echo htmlspecialchars($class_name); ?>" 
                                    <?php echo ($selected_class == $class_name) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($class_name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <?php if (empty($students) && $selected_class): ?>
                    <p style="text-align: center; color: #7f8c8d; padding: 40px;">
                        No students found in this class. <a href="add_student.php">Add students to this class</a>.
                    </p>
                <?php elseif (!empty($students)): ?>
                    <div id="results_section">
                        <h3>Results for Class <?php echo htmlspecialchars($selected_class); ?></h3>
                        
                        <!-- Summary Table -->
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Roll Number</th>
                                        <th>Total Marks</th>
                                        <th>Percentage</th>
                                        <th>Grade</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students_results as $student_result): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($student_result['student_info']['name']); ?></td>
                                            <td><?php echo htmlspecialchars($student_result['student_info']['roll_number']); ?></td>
                                            <td><?php echo $student_result['results']['total_marks']; ?> / <?php echo $student_result['results']['max_total_marks']; ?></td>
                                            <td><?php echo $student_result['results']['percentage']; ?>%</td>
                                            <td>
                                                <span style="background: <?php 
                                                    echo match($student_result['results']['grade']) {
                                                        'A+' => '#27ae60',
                                                        'A' => '#2ecc71',
                                                        'B' => '#f39c12',
                                                        'C' => '#e67e22',
                                                        'D' => '#e74c3c',
                                                        default => '#95a5a6'
                                                    }; ?>; color: white; padding: 3px 8px; border-radius: 3px; font-weight: bold;">
                                                    <?php echo $student_result['results']['grade']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span style="color: <?php echo $student_result['results']['status'] == 'Pass' ? '#27ae60' : '#e74c3c'; ?>; font-weight: bold;">
                                                    <?php echo $student_result['results']['status']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="javascript:void(0);" 
                                                   onclick="showFullResult(<?php echo $student_result['student_info']['id']; ?>)"
                                                   class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">View Details</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Full Result Modal/Section -->
                    <div id="full_result_section" style="display: none; margin-top: 30px;">
                        <div class="card">
                            <div class="card-header">
                                <h3 id="full_result_title">Student Full Result</h3>
                            </div>
                            <div id="full_result_content">
                                <!-- Content will be loaded here -->
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function loadClassResults(className) {
            if (className) {
                window.location.href = 'all_student_results.php?class=' + encodeURIComponent(className);
            } else {
                window.location.href = 'all_student_results.php';
            }
        }
        
        function showFullResult(studentId) {
            var fullResultSection = document.getElementById('full_result_section');
            var fullResultContent = document.getElementById('full_result_content');
            var fullResultTitle = document.getElementById('full_result_title');
            
            // Show loading message
            fullResultContent.innerHTML = '<p style="text-align: center; padding: 20px;">Loading...</p>';
            fullResultSection.style.display = 'block';
            
            // Load full result via AJAX (simplified version - in production, use proper AJAX)
            // For now, we'll reload the page with a parameter
            window.location.href = 'all_student_results.php?class=<?php echo urlencode($selected_class); ?>&student_id=' + studentId + '#full_result';
        }
        
        // Show full result if student_id is in URL
        window.onload = function() {
            var urlParams = new URLSearchParams(window.location.search);
            var studentId = urlParams.get('student_id');
            
            if (studentId && window.location.hash === '#full_result') {
                // Find the student data and display full result
                <?php if (!empty($students_results)): ?>
                    var studentData = <?php echo json_encode($students_results); ?>;
                    var student = studentData.find(s => s.student_info.id == studentId);
                    
                    if (student) {
                        var fullResultSection = document.getElementById('full_result_section');
                        var fullResultContent = document.getElementById('full_result_content');
                        var fullResultTitle = document.getElementById('full_result_title');
                        
                        fullResultTitle.textContent = 'Full Result - ' + student.student_info.name + ' (' + student.student_info.roll_number + ')';
                        
                        var html = '<div class="result-card">' +
                            '<h3>' + student.student_info.name + ' (' + student.student_info.roll_number + ' - ' + student.student_info.class + ')</h3>' +
                            '<div class="percentage">' + student.results.percentage + '%</div>' +
                            '<div class="grade">Grade: ' + student.results.grade + '</div>' +
                            '<div style="margin-top: 20px; font-size: 1.2rem;">' +
                                'Status: <strong style="color: ' + (student.results.status === 'Pass' ? '#27ae60' : '#e74c3c') + ';">' + student.results.status + '</strong>' +
                            '</div>' +
                        '</div>' +
                        '<div class="card">' +
                            '<div class="card-header">' +
                                '<h4>Subject-wise Results</h4>' +
                            '</div>' +
                            '<div class="table-responsive">' +
                                '<table class="table">' +
                                    '<thead>' +
                                        '<tr>' +
                                            '<th>Subject</th>' +
                                            '<th>Marks Obtained</th>' +
                                            '<th>Maximum Marks</th>' +
                                            '<th>Percentage</th>' +
                                        '</tr>' +
                                    '</thead>' +
                                    '<tbody>';
                        
                        student.results.subjects.forEach(function(subject) {
                            var subjectPercentage = (subject.marks_obtained / subject.max_marks) * 100;
                            html += '<tr>' +
                                '<td>' + subject.subject_name + '</td>' +
                                '<td>' + subject.marks_obtained + '</td>' +
                                '<td>' + subject.max_marks + '</td>' +
                                '<td>' + subjectPercentage.toFixed(2) + '%</td>' +
                                '</tr>';
                        });
                        
                        html += '</tbody></table></div>' +
                            '<div style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 5px;">' +
                                '<h4>Summary</h4>' +
                                '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 15px;">' +
                                    '<div><strong>Total Marks:</strong> ' + student.results.total_marks + ' / ' + student.results.max_total_marks + '</div>' +
                                    '<div><strong>Percentage:</strong> ' + student.results.percentage + '%</div>' +
                                    '<div><strong>Grade:</strong> ' + student.results.grade + '</div>' +
                                    '<div><strong>Overall Status:</strong> <span style="color: ' + (student.results.status === 'Pass' ? '#27ae60' : '#e74c3c') + '; font-weight: bold;">' + student.results.status + '</span></div>' +
                                '</div>' +
                            '</div>' +
                            '<div style="margin-top: 20px; text-align: center;">' +
                                '<a href="javascript:void(0);" onclick="document.getElementById(\'full_result_section\').style.display=\'none\'" class="btn btn-secondary">Close</a>' +
                            '</div>' +
                        '</div>';
                        
                        fullResultContent.innerHTML = html;
                        fullResultSection.style.display = 'block';
                        
                        // Scroll to the full result
                        fullResultSection.scrollIntoView({ behavior: 'smooth' });
                    }
                <?php endif; ?>
            }
        };
    </script>
</body>
</html>
