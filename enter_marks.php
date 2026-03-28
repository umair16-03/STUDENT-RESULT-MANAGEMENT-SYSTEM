<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$students = [];
$subjects = [];
$error = '';
$success = '';

// Get all classes and students
$classes = [];
$students = [];

// Get unique classes from students
$classes_sql = "SELECT DISTINCT class FROM students ORDER BY class ASC";
$result = $conn->query($classes_sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row['class'];
    }
}

// Get all students (we'll filter by class using JavaScript)
$all_students_sql = "SELECT id, name, roll_number, class FROM students ORDER BY class, name ASC";
$result = $conn->query($all_students_sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
}

// Get subjects assigned to the selected class
$subjects = [];
$selected_class = '';

// Handle class and student selection from URL parameters
if (isset($_GET['class']) && !empty($_GET['class'])) {
    $selected_class = $_GET['class'];
    
    // Check if class_subjects table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'class_subjects'");
    if ($table_check->num_rows > 0) {
        // Get subjects for this class
        $subjects_sql = "SELECT s.id, s.name, s.max_marks 
                        FROM subjects s 
                        JOIN class_subjects cs ON s.id = cs.subject_id 
                        WHERE cs.class = ? 
                        ORDER BY s.name ASC";
        $stmt = $conn->prepare($subjects_sql);
        if ($stmt) {
            $stmt->bind_param("s", $selected_class);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $subjects[] = $row;
                }
            }
        }
    } else {
        // Fallback to all subjects if class_subjects table doesn't exist
        $subjects_sql = "SELECT id, name, max_marks FROM subjects ORDER BY name ASC";
        $result = $conn->query($subjects_sql);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $subjects[] = $row;
            }
        }
    }
} else {
    // Get all subjects for display purposes
    $subjects_sql = "SELECT id, name, max_marks FROM subjects ORDER BY name ASC";
    $result = $conn->query($subjects_sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $subjects[] = $row;
        }
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = $_POST['student_id'];
    $marks_data = $_POST['marks'];
    
    if (empty($student_id)) {
        $error = 'Please select a student';
    } else {
        $success_count = 0;
        $error_count = 0;
        
        foreach ($marks_data as $subject_id => $marks) {
            if ($marks !== '' && is_numeric($marks)) {
                $marks = floatval($marks);
                
                // Get subject max marks
                $subject_sql = "SELECT max_marks FROM subjects WHERE id = ?";
                $stmt = $conn->prepare($subject_sql);
                $stmt->bind_param("i", $subject_id);
                $stmt->execute();
                $subject_result = $stmt->get_result();
                $subject = $subject_result->fetch_assoc();
                $max_marks = $subject['max_marks'];
                
                // Validate marks
                if ($marks < 0 || $marks > $max_marks) {
                    $error_count++;
                    continue;
                }
                
                // Check if marks already exist for this student and subject
                $check_sql = "SELECT id FROM marks WHERE student_id = ? AND subject_id = ?";
                $stmt = $conn->prepare($check_sql);
                $stmt->bind_param("ii", $student_id, $subject_id);
                $stmt->execute();
                $check_result = $stmt->get_result();
                
                if ($check_result->num_rows > 0) {
                    // Update existing marks
                    $update_sql = "UPDATE marks SET marks_obtained = ? WHERE student_id = ? AND subject_id = ?";
                    $stmt = $conn->prepare($update_sql);
                    $stmt->bind_param("dii", $marks, $student_id, $subject_id);
                    
                    if ($stmt->execute()) {
                        $success_count++;
                    } else {
                        $error_count++;
                    }
                } else {
                    // Insert new marks
                    $insert_sql = "INSERT INTO marks (student_id, subject_id, marks_obtained) VALUES (?, ?, ?)";
                    $stmt = $conn->prepare($insert_sql);
                    $stmt->bind_param("iid", $student_id, $subject_id, $marks);
                    
                    if ($stmt->execute()) {
                        $success_count++;
                    } else {
                        $error_count++;
                    }
                }
            }
        }
        
        if ($success_count > 0) {
            $success = "$success_count marks(s) saved successfully!";
        }
        if ($error_count > 0) {
            $error .= ($error ? ' ' : '') . "$error_count marks(s) failed to save. Please check the values.";
        }
    }
}

// Get existing marks for a student if selected
$existing_marks = [];
if (isset($_GET['student_id']) && is_numeric($_GET['student_id'])) {
    $student_id = $_GET['student_id'];
    $marks_sql = "SELECT subject_id, marks_obtained FROM marks WHERE student_id = ?";
    $stmt = $conn->prepare($marks_sql);
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $existing_marks[$row['subject_id']] = $row['marks_obtained'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enter Marks - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 Enter Marks</h1>
            <p>Student Result Management System</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-secondary">🏠 Dashboard</a></li>
                <li><a href="manage_results.php" class="btn btn-warning">📈 Manage Results</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Enter Student Marks</h2>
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
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="class">Select Class:</label>
                        <select id="class" name="class" class="form-control" required onchange="filterStudentsByClass()">
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $class_name): ?>
                                <option value="<?php echo htmlspecialchars($class_name); ?>" 
                                        <?php echo ($selected_class == $class_name) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class_name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" id="student_group" style="display: <?php echo ($selected_class) ? 'block' : 'none'; ?>;">
                        <label for="student_id">Select Student:</label>
                        <select id="student_id" name="student_id" class="form-control" required onchange="loadStudentMarks(this.value)">
                            <option value="">-- Select Student --</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>" 
                                        data-class="<?php echo htmlspecialchars($student['class']); ?>"
                                        <?php echo ($selected_class && $student['class'] === $selected_class) ? '' : 'style="display: none;"'; ?>
                                        <?php echo (isset($_GET['student_id']) && $_GET['student_id'] == $student['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($student['name'] . ' (' . $student['roll_number'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div id="marks_section" style="display: <?php echo (isset($_GET['student_id']) && !empty($subjects)) ? 'block' : 'none'; ?>;">
                        <h3>Enter Marks for Subjects</h3>
                        <?php if (empty($subjects) && $selected_class): ?>
                            <p style="text-align: center; color: #7f8c8d; padding: 20px;">
                                No subjects assigned to this class. <a href="class_subjects.php">Assign subjects for this class first</a>.
                            </p>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Maximum Marks</th>
                                        <th>Marks Obtained</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($subjects as $subject): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($subject['name']); ?></td>
                                            <td><?php echo $subject['max_marks']; ?></td>
                                            <td>
                                                <input type="number" 
                                                       name="marks[<?php echo $subject['id']; ?>]" 
                                                       class="form-control" 
                                                       min="0" 
                                                       max="<?php echo $subject['max_marks']; ?>" 
                                                       step="0.1"
                                                       value="<?php echo isset($existing_marks[$subject['id']]) ? $existing_marks[$subject['id']] : ''; ?>"
                                                       placeholder="Enter marks">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Save Marks</button>
                            <a href="admin_dashboard.php" class="btn btn-secondary">Cancel</a>
                        </div>
                        <?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function filterStudentsByClass() {
            var selectedClass = document.getElementById('class').value;
            var studentSelect = document.getElementById('student_id');
            var studentGroup = document.getElementById('student_group');
            var marksSection = document.getElementById('marks_section');
            
            // Reset student selection
            studentSelect.value = '';
            
            if (selectedClass === '') {
                // Hide student dropdown and marks section
                studentGroup.style.display = 'none';
                marksSection.style.display = 'none';
            } else {
                // Show student dropdown and filter students
                studentGroup.style.display = 'block';
                
                // Hide all student options first
                var options = studentSelect.options;
                for (var i = 1; i < options.length; i++) {
                    options[i].style.display = 'none';
                }
                
                // Show only students from selected class
                for (var i = 1; i < options.length; i++) {
                    if (options[i].getAttribute('data-class') === selectedClass) {
                        options[i].style.display = 'block';
                    }
                }
                
                // Hide marks section
                marksSection.style.display = 'none';
            }
        }
        
        function loadStudentMarks(studentId) {
            var marksSection = document.getElementById('marks_section');
            var selectedClass = document.getElementById('class').value;
            
            if (studentId && selectedClass) {
                // Show marks section and load subjects for this class
                marksSection.style.display = 'block';
                
                // Load subjects dynamically for this class (only if not already loaded)
                if (!marksSection.hasAttribute('data-loaded')) {
                    loadSubjectsForClass(selectedClass);
                    marksSection.setAttribute('data-loaded', 'true');
                }
            } else {
                marksSection.style.display = 'none';
                marksSection.removeAttribute('data-loaded');
            }
        }
        
        function loadSubjectsForClass(className) {
            // Reload the page to get the correct subjects for this class
            var studentId = document.getElementById('student_id').value;
            window.location.href = 'enter_marks.php?class=' + encodeURIComponent(className) + '&student_id=' + (studentId || '');
        }
        
        // Initialize the page if class and semester are pre-selected
        window.onload = function() {
            var classSelect = document.getElementById('class');
            var studentSelect = document.getElementById('student_id');
            var marksSection = document.getElementById('marks_section');
            
            // Set the class and semester if they're in the URL
            var urlParams = new URLSearchParams(window.location.search);
            var classParam = urlParams.get('class');
            var semesterParam = urlParams.get('semester');
            var studentParam = urlParams.get('student_id');
            
            if (classParam) {
                classSelect.value = classParam;
                filterStudentsByClass();
                
                if (semesterParam) {
                    semesterSelect.value = semesterParam;
                }
                
                if (studentParam) {
                    studentSelect.value = studentParam;
                    marksSection.style.display = 'block';
                    marksSection.setAttribute('data-loaded', 'true');
                }
            }
        };
    </script>
</body>
</html>
