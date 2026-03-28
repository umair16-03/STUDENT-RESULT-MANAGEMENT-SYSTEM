<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Handle batch attendance submission
if ($_POST && isset($_POST['submit_attendance'])) {
    $class = $_POST['class'];
    $subject_id = $_POST['subject_id'];
    $date = $_POST['date'];
    $attendance_type = $_POST['attendance_type'];
    $selected_students = $_POST['students'] ?? [];
    
    if (empty($class) || empty($subject_id) || empty($date)) {
        $error = 'Please fill all required fields';
    } else {
        // Get all students in the class
        $all_students_result = $conn->query("SELECT id, name, roll_number FROM students WHERE class = '$class' ORDER BY name");
        
        $marked_count = 0;
        while ($student = $all_students_result->fetch_assoc()) {
            $student_id = $student['id'];
            
            // Determine status
            if ($attendance_type == 'present') {
                $status = in_array($student_id, $selected_students) ? 'present' : 'absent';
            } else {
                $status = in_array($student_id, $selected_students) ? 'absent' : 'present';
            }
            
            // Delete existing attendance for this student/subject/date
            $conn->query("DELETE FROM attendance WHERE student_id = $student_id AND subject_id = $subject_id AND date = '$date'");
            
            // Insert new attendance
            $insert_sql = "INSERT INTO attendance (student_id, subject_id, class, date, status) 
                           VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_sql);
            $stmt->bind_param("iisss", $student_id, $subject_id, $class, $date, $status);
            
            if ($stmt->execute()) {
                $marked_count++;
            }
        }
        
        if ($marked_count > 0) {
            $success = "Attendance marked successfully for $marked_count students!";
        } else {
            $error = 'No students found in this class';
        }
    }
}

// Get form data
$selected_class = $_POST['class'] ?? $_GET['class'] ?? '';
$selected_subject = $_POST['subject_id'] ?? $_GET['subject'] ?? '';
$selected_date = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d');
$selected_type = $_POST['attendance_type'] ?? $_GET['type'] ?? '';

// Get classes
$classes = $conn->query("SELECT DISTINCT class FROM students ORDER BY class")->fetch_all(MYSQLI_ASSOC);

// Get students for selected class
$students = [];
if ($selected_class) {
    $students = $conn->query("SELECT id, name, roll_number FROM students WHERE class = '$selected_class' ORDER BY name")->fetch_all(MYSQLI_ASSOC);
}

// Get subjects for selected class
$subjects = [];
if ($selected_class) {
    // Check if class_subjects table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'class_subjects'");
    if ($table_check->num_rows > 0) {
        $subjects = $conn->query("SELECT s.id, s.name 
                                 FROM subjects s 
                                 JOIN class_subjects cs ON s.id = cs.subject_id 
                                 WHERE cs.class = '$selected_class' 
                                 ORDER BY s.name")->fetch_all(MYSQLI_ASSOC);
    } else {
        // If no class_subjects table, show message
        $subjects = [];
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Batch Attendance</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .attendance-type {
            display: flex;
            gap: 20px;
            margin: 20px 0;
            justify-content: center;
        }
        .type-card {
            padding: 20px;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s ease;
            min-width: 200px;
        }
        .type-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .type-card.present {
            border-color: #28a745;
        }
        .type-card.present.active {
            background: #28a745;
            color: white;
        }
        .type-card.absent {
            border-color: #dc3545;
        }
        .type-card.absent.active {
            background: #dc3545;
            color: white;
        }
        .students-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .student-item {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            transition: all 0.2s ease;
        }
        .student-item:hover {
            border-color: #007bff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .student-checkbox {
            display: flex;
            align-items: center;
            cursor: pointer;
        }
        .student-checkbox input {
            margin-right: 10px;
            transform: scale(1.3);
        }
        .student-details {
            flex: 1;
        }
        .student-name {
            font-weight: 600;
            color: #2c3e50;
        }
        .student-roll {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .instruction-box {
            background: #e3f2fd;
            border: 1px solid #bbdefb;
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 Batch Attendance</h1>
            <p>Mark attendance for entire class at once</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="attendance_batch_simple.php" class="btn btn-warning">📊 Batch Attendance</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <?php if ($success): ?>
            <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h2>📝 Mark Attendance</h2>
            </div>
            
            <form method="POST">
                <div class="form-row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
                    <div class="form-group">
                        <label>📚 Class:</label>
                        <select name="class" class="form-control" onchange="this.form.submit()" required>
                            <option value="">-- Select Class --</option>
                            <?php foreach($classes as $class): ?>
                                <option value="<?php echo $class['class']; ?>" <?php echo $selected_class == $class['class'] ? 'selected' : ''; ?>>
                                    Class <?php echo $class['class']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if ($selected_class): ?>
                        <div class="form-group">
                            <label>📖 Subject:</label>
                            <?php if (empty($subjects)): ?>
                                <div style="background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 10px; border-radius: 5px; margin-bottom: 10px;">
                                    <strong>⚠️ No subjects assigned to this class</strong><br>
                                    Please assign subjects to Class <?php echo $selected_class; ?> first.
                                    <a href="class_subjects.php" style="color: #007bff; text-decoration: none;">Assign Subjects</a>
                                </div>
                            <?php else: ?>
                                <select name="subject_id" class="form-control" onchange="this.form.submit()" required>
                                    <option value="">-- Select Subject --</option>
                                    <?php foreach($subjects as $subject): ?>
                                        <option value="<?php echo $subject['id']; ?>" <?php echo $selected_subject == $subject['id'] ? 'selected' : ''; ?>>
                                            <?php echo $subject['name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label>📅 Date:</label>
                            <input type="date" name="date" class="form-control" value="<?php echo $selected_date; ?>" onchange="this.form.submit()" required>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($selected_class && $selected_subject): ?>
                    <!-- Attendance Type Selection -->
                    <div class="attendance-type">
                        <div class="type-card present <?php echo $selected_type == 'present' ? 'active' : ''; ?>" 
                             onclick="selectType('present')">
                            <h3>✅ Mark Present</h3>
                            <p>Select students who are present</p>
                            <small>Others will be marked absent</small>
                        </div>
                        <div class="type-card absent <?php echo $selected_type == 'absent' ? 'active' : ''; ?>" 
                             onclick="selectType('absent')">
                            <h3>❌ Mark Absent</h3>
                            <p>Select students who are absent</p>
                            <small>Others will be marked present</small>
                        </div>
                    </div>

                    <?php if ($selected_type): ?>
                        <div class="instruction-box">
                            <strong>
                                <?php 
                                if ($selected_type == 'present') {
                                    echo "✅ Select only students who are PRESENT";
                                } else {
                                    echo "❌ Select only students who are ABSENT";
                                }
                                ?>
                            </strong>
                            <br><small>All other students will be automatically marked as <?php echo $selected_type == 'present' ? 'ABSENT' : 'PRESENT'; ?></small>
                        </div>

                        <input type="hidden" name="attendance_type" value="<?php echo $selected_type; ?>">
                        
                        <div class="students-list">
                            <?php foreach($students as $student): ?>
                                <div class="student-item">
                                    <label class="student-checkbox">
                                        <input type="checkbox" name="students[]" value="<?php echo $student['id']; ?>">
                                        <div class="student-details">
                                            <div class="student-name"><?php echo $student['name']; ?></div>
                                            <div class="student-roll">Roll: <?php echo $student['roll_number']; ?></div>
                                        </div>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div style="text-align: center; margin-top: 30px;">
                            <button type="submit" name="submit_attendance" class="btn btn-primary" style="padding: 15px 40px; font-size: 1.1rem;">
                                💾 Mark Attendance for All Students
                            </button>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <script>
        function selectType(type) {
            const form = document.querySelector('form');
            const typeInput = document.createElement('input');
            typeInput.type = 'hidden';
            typeInput.name = 'attendance_type';
            typeInput.value = type;
            form.appendChild(typeInput);
            form.submit();
        }
        
        // Select all functionality
        function toggleAll(selectAll) {
            const checkboxes = document.querySelectorAll('input[name="students[]"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll;
            });
        }
    </script>
</body>
</html>
