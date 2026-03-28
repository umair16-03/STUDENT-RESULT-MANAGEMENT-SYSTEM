<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Get all students and subjects
$students = [];
$subjects = [];

$students_sql = "SELECT id, name, roll_number, class FROM students ORDER BY name ASC";
$result = $conn->query($students_sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
}

$subjects_sql = "SELECT id, name, max_marks FROM subjects ORDER BY name ASC";
$result = $conn->query($subjects_sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = $_POST['student_id'];
    $selected_subjects = isset($_POST['subjects']) ? $_POST['subjects'] : [];
    
    if (empty($student_id) || empty($selected_subjects)) {
        $error = 'Please select a student and at least one subject';
    } else {
        // Clear existing student subjects
        $delete_sql = "DELETE FROM student_subjects WHERE student_id = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        
        // Insert new student subjects
        $insert_sql = "INSERT INTO student_subjects (student_id, subject_id) VALUES (?, ?)";
        $stmt = $conn->prepare($insert_sql);
        
        foreach ($selected_subjects as $subject_id) {
            $stmt->bind_param("ii", $student_id, $subject_id);
            $stmt->execute();
        }
        
        $success = 'Student subjects updated successfully!';
    }
}

// Get current subjects for a student if selected
$current_subjects = [];
if (isset($_GET['student_id']) && is_numeric($_GET['student_id'])) {
    $student_id = $_GET['student_id'];
    $current_sql = "SELECT subject_id FROM student_subjects WHERE student_id = ?";
    $stmt = $conn->prepare($current_sql);
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $current_subjects[] = $row['subject_id'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Subjects to Students - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📚 Assign Subjects to Students</h1>
            <p>Student Result Management System</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-secondary">🏠 Dashboard</a></li>
                <li><a href="manage_students.php" class="btn btn-primary">👥 Manage Students</a></li>
                <li><a href="enter_marks.php" class="btn btn-success">📊 Enter Marks</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Assign Subjects to Student</h2>
            </div>
            
            <?php if ($error): ?>
                <?php echo displayError($error); ?>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <?php echo displaySuccess($success); ?>
            <?php endif; ?>
            
            <?php if (empty($students)): ?>
                <p style="text-align: center; color: #7f8c8d; padding: 40px;">
                    No students found. <a href="add_student.php">Add a student first</a>.
                </p>
            <?php elseif (empty($subjects)): ?>
                <p style="text-align: center; color: #7f8c8d; padding: 40px;">
                    No subjects found. <a href="add_subject.php">Add a subject first</a>.
                </p>
            <?php else: ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="student_id">Select Student:</label>
                        <select id="student_id" name="student_id" class="form-control" required onchange="loadStudentSubjects(this.value)">
                            <option value="">-- Select Student --</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>" 
                                        <?php echo (isset($_GET['student_id']) && $_GET['student_id'] == $student['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($student['name'] . ' (' . $student['roll_number'] . ' - ' . $student['class'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div id="subjects_section" style="display: none;">
                        <h3>Select Subjects for this Student</h3>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0;">
                            <?php foreach ($subjects as $subject): ?>
                                <div style="padding: 15px; border: 1px solid #ddd; border-radius: 5px;">
                                    <label style="display: flex; align-items: center; cursor: pointer;">
                                        <input type="checkbox" name="subjects[]" value="<?php echo $subject['id']; ?>" 
                                               <?php echo in_array($subject['id'], $current_subjects) ? 'checked' : ''; ?>
                                               style="margin-right: 10px;">
                                        <div>
                                            <strong><?php echo htmlspecialchars($subject['name']); ?></strong>
                                            <br><small style="color: #7f8c8d;">Max Marks: <?php echo $subject['max_marks']; ?></small>
                                        </div>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Assign Subjects</button>
                            <a href="admin_dashboard.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function loadStudentSubjects(studentId) {
            if (studentId) {
                document.getElementById('subjects_section').style.display = 'block';
                // Reload page with student_id parameter to load current subjects
                if (window.location.search.indexOf('student_id=') === -1) {
                    window.location.href = 'student_subjects.php?student_id=' + studentId;
                }
            } else {
                document.getElementById('subjects_section').style.display = 'none';
            }
        }
        
        // Load subjects section if student is already selected
        window.onload = function() {
            var studentSelect = document.getElementById('student_id');
            if (studentSelect.value) {
                document.getElementById('subjects_section').style.display = 'block';
            }
        };
    </script>
</body>
</html>
