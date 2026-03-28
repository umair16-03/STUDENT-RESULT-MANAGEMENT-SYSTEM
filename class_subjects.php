<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Get all classes and subjects
$classes = [];
$subjects = [];

// Get unique classes from students
$classes_sql = "SELECT DISTINCT class FROM students ORDER BY class ASC";
$result = $conn->query($classes_sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row['class'];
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
    $class = cleanInput($_POST['class']);
    $selected_subjects = isset($_POST['subjects']) ? $_POST['subjects'] : [];
    
    if (empty($class) || empty($selected_subjects)) {
        $error = 'Please select a class and at least one subject';
    } else {
        // Check if class_subjects table exists
        $table_check = $conn->query("SHOW TABLES LIKE 'class_subjects'");
        if ($table_check->num_rows == 0) {
            $error = 'Database table not found. Please run the database setup script first.';
        } else {
            // Clear existing class subjects
            $delete_sql = "DELETE FROM class_subjects WHERE class = ?";
            $stmt = $conn->prepare($delete_sql);
            if ($stmt) {
                $stmt->bind_param("s", $class);
                $stmt->execute();
                
                // Insert new class subjects
                $insert_sql = "INSERT INTO class_subjects (class, subject_id) VALUES (?, ?)";
                $stmt = $conn->prepare($insert_sql);
                
                foreach ($selected_subjects as $subject_id) {
                    $stmt->bind_param("si", $class, $subject_id);
                    $stmt->execute();
                }
                
                $success = 'Class subjects updated successfully!';
            } else {
                $error = 'Database error. Please try again.';
            }
        }
    }
}

// Get current subjects for a class if selected
$current_subjects = [];
if (isset($_GET['class']) && !empty($_GET['class'])) {
    $class = $_GET['class'];
    
    // Check if class_subjects table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'class_subjects'");
    if ($table_check->num_rows > 0) {
        $current_sql = "SELECT subject_id FROM class_subjects WHERE class = ?";
        $stmt = $conn->prepare($current_sql);
        if ($stmt) {
            $stmt->bind_param("s", $class);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $current_subjects[] = $row['subject_id'];
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Subjects to Classes - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📚 Assign Subjects to Classes</h1>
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
                <h2>Assign Subjects to Class</h2>
                <p>Configure which subjects are available for each class</p>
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
            <?php elseif (empty($subjects)): ?>
                <p style="text-align: center; color: #7f8c8d; padding: 40px;">
                    No subjects found. <a href="add_subject.php">Add a subject first</a>.
                </p>
            <?php else: ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="class">Select Class:</label>
                        <select id="class" name="class" class="form-control" required onchange="loadClassSubjects(this.value)">
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $class_name): ?>
                                <option value="<?php echo htmlspecialchars($class_name); ?>" 
                                        <?php echo (isset($_GET['class']) && $_GET['class'] == $class_name) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class_name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div id="subjects_section" style="display: none;">
                        <h3>Select Subjects for this Class</h3>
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
        function loadClassSubjects(className) {
            if (className) {
                document.getElementById('subjects_section').style.display = 'block';
                // Reload page with class parameter to load current subjects
                if (window.location.search.indexOf('class=') === -1) {
                    window.location.href = 'class_subjects.php?class=' + encodeURIComponent(className);
                }
            } else {
                document.getElementById('subjects_section').style.display = 'none';
            }
        }
        
        // Load subjects section if class is already selected
        window.onload = function() {
            var classSelect = document.getElementById('class');
            if (classSelect.value) {
                document.getElementById('subjects_section').style.display = 'block';
            }
        };
    </script>
</body>
</html>
