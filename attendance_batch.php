<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Handle batch attendance submission
if ($_POST && isset($_POST['batch_submit'])) {
    $class = $_POST['class'];
    $subject_id = $_POST['subject_id'];
    $date = $_POST['date'];
    $attendance_type = $_POST['attendance_type']; // 'present' or 'absent'
    $selected_students = $_POST['selected_students'] ?? [];
    
    if (empty($class) || empty($subject_id) || empty($date)) {
        $error = 'Please fill all required fields';
    } else {
        // Get all students in the class
        $all_students_sql = "SELECT id FROM students WHERE class = ?";
        $stmt = $conn->prepare($all_students_sql);
        $stmt->bind_param("s", $class);
        $stmt->execute();
        $all_students_result = $stmt->get_result();
        
        $conn->begin_transaction();
        
        try {
            // First, delete existing attendance for this date and subject
            $delete_sql = "DELETE FROM attendance WHERE date = ? AND subject_id = ?";
            $stmt = $conn->prepare($delete_sql);
            $stmt->bind_param("si", $date, $subject_id);
            $stmt->execute();
            
            // Mark attendance for all students
            while ($student = $all_students_result->fetch_assoc()) {
                $student_id = $student['id'];
                
                // Determine status based on selection
                if ($attendance_type == 'present') {
                    $status = in_array($student_id, $selected_students) ? 'present' : 'absent';
                } else {
                    $status = in_array($student_id, $selected_students) ? 'absent' : 'present';
                }
                
                // Insert attendance record
                $insert_sql = "INSERT INTO attendance (student_id, subject_id, class, date, status) 
                               SELECT ?, ?, class, ?, ? FROM students WHERE id = ?";
                $stmt = $conn->prepare($insert_sql);
                $stmt->bind_param("iissi", $student_id, $subject_id, $date, $status, $student_id);
                $stmt->execute();
            }
            
            $conn->commit();
            $success = 'Attendance marked successfully for all students!';
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Error marking attendance: ' . $e->getMessage();
        }
    }
}

// Get selected values
$selected_class = $_GET['class'] ?? '';
$selected_subject = $_GET['subject'] ?? '';
$selected_date = $_GET['date'] ?? date('Y-m-d');
$selected_type = $_GET['type'] ?? '';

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
    $table_check = $conn->query("SHOW TABLES LIKE 'class_subjects'");
    if ($table_check->num_rows > 0) {
        $subjects = $conn->query("SELECT s.id, s.name 
                                 FROM subjects s 
                                 JOIN class_subjects cs ON s.id = cs.subject_id 
                                 WHERE cs.class = '$selected_class' 
                                 ORDER BY s.name")->fetch_all(MYSQLI_ASSOC);
    } else {
        $subjects = $conn->query("SELECT id, name FROM subjects ORDER BY name")->fetch_all(MYSQLI_ASSOC);
    }
}

// Get existing attendance for the day
$existing_attendance = [];
if ($selected_class && $selected_subject && $selected_date) {
    $attendance_sql = "SELECT student_id, status FROM attendance 
                     WHERE class = ? AND subject_id = ? AND date = ?";
    $stmt = $conn->prepare($attendance_sql);
    $stmt->bind_param("sis", $selected_class, $selected_subject, $selected_date);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $existing_attendance[$row['student_id']] = $row['status'];
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Batch Attendance System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .attendance-type-selector {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            justify-content: center;
        }
        .type-button {
            padding: 15px 30px;
            border: 2px solid #dee2e6;
            background: #f8f9fa;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }
        .type-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .type-button.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
        .type-button.present {
            border-color: #28a745;
        }
        .type-button.present.active {
            background: #28a745;
            border-color: #28a745;
        }
        .type-button.absent {
            border-color: #dc3545;
        }
        .type-button.absent.active {
            background: #dc3545;
            border-color: #dc3545;
        }
        .students-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .student-checkbox {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            transition: all 0.2s ease;
        }
        .student-checkbox:hover {
            border-color: #007bff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .student-checkbox label {
            display: flex;
            align-items: center;
            cursor: pointer;
            font-weight: 500;
        }
        .student-checkbox input[type="checkbox"] {
            margin-right: 10px;
            transform: scale(1.2);
        }
        .student-info {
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
        .existing-status {
            margin-left: 10px;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        .status-present {
            background: #d4edda;
            color: #155724;
        }
        .status-absent {
            background: #f8d7da;
            color: #721c24;
        }
        .summary-info {
            background: #e3f2fd;
            border: 1px solid #bbdefb;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 Batch Attendance System</h1>
            <p>Mark attendance for entire class at once</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="attendance_batch.php" class="btn btn-warning">📊 Batch Attendance</a></li>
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
            
            <form method="GET" style="margin-bottom: 20px;">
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
                            <select name="subject" class="form-control" onchange="this.form.submit()" required>
                                <option value="">-- Select Subject --</option>
                                <?php foreach($subjects as $subject): ?>
                                    <option value="<?php echo $subject['id']; ?>" <?php echo $selected_subject == $subject['id'] ? 'selected' : ''; ?>>
                                        <?php echo $subject['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>📅 Date:</label>
                            <input type="date" name="date" class="form-control" value="<?php echo $selected_date; ?>" onchange="this.form.submit()" required>
                        </div>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($selected_class && $selected_subject): ?>
                <!-- Attendance Type Selection -->
                <div class="attendance-type-selector">
                    <div class="type-button present <?php echo $selected_type == 'present' ? 'active' : ''; ?>" 
                         onclick="selectType('present')">
                        <h3>✅ Mark Present Students</h3>
                        <p>Select students who are PRESENT</p>
                        <small>Unselected students will be marked ABSENT</small>
                    </div>
                    <div class="type-button absent <?php echo $selected_type == 'absent' ? 'active' : ''; ?>" 
                         onclick="selectType('absent')">
                        <h3>❌ Mark Absent Students</h3>
                        <p>Select students who are ABSENT</p>
                        <small>Unselected students will be marked PRESENT</small>
                    </div>
                </div>

                <?php if ($selected_type): ?>
                    <div class="summary-info">
                        <strong>
                            <?php 
                            if ($selected_type == 'present') {
                                echo "✅ Select only the students who are PRESENT today";
                            } else {
                                echo "❌ Select only the students who are ABSENT today";
                            }
                            ?>
                        </strong>
                        <br><small>All other students will be automatically marked as <?php echo $selected_type == 'present' ? 'ABSENT' : 'PRESENT'; ?></small>
                    </div>

                    <form method="POST">
                        <input type="hidden" name="class" value="<?php echo $selected_class; ?>">
                        <input type="hidden" name="subject_id" value="<?php echo $selected_subject; ?>">
                        <input type="hidden" name="date" value="<?php echo $selected_date; ?>">
                        <input type="hidden" name="attendance_type" value="<?php echo $selected_type; ?>">
                        <input type="hidden" name="batch_submit" value="1">
                        
                        <div class="students-grid">
                            <?php foreach($students as $student): ?>
                                <div class="student-checkbox">
                                    <label>
                                        <input type="checkbox" name="selected_students[]" value="<?php echo $student['id']; ?>"
                                               <?php 
                                               // Pre-select based on existing attendance
                                               if (isset($existing_attendance[$student['id']])) {
                                                   $existing_status = $existing_attendance[$student['id']];
                                                   if (($selected_type == 'present' && $existing_status == 'present') ||
                                                       ($selected_type == 'absent' && $existing_status == 'absent')) {
                                                       echo 'checked';
                                                   }
                                               }
                                               ?>>
                                        <div class="student-info">
                                            <div class="student-name"><?php echo $student['name']; ?></div>
                                            <div class="student-roll">Roll: <?php echo $student['roll_number']; ?></div>
                                        </div>
                                        <?php if (isset($existing_attendance[$student['id'])): ?>
                                            <span class="existing-status status-<?php echo $existing_attendance[$student['id']]; ?>">
                                                <?php echo strtoupper($existing_attendance[$student['id']]); ?>
                                            </span>
                                        <?php endif; ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div style="text-align: center; margin-top: 30px;">
                            <button type="submit" class="btn btn-primary" style="padding: 15px 40px; font-size: 1.1rem;">
                                💾 Mark Attendance for All Students
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function selectType(type) {
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.set('type', type);
            window.location.search = urlParams.toString();
        }
        
        // Select all functionality
        function toggleAll(selectAll) {
            const checkboxes = document.querySelectorAll('input[name="selected_students[]"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll;
            });
        }
    </script>
</body>
</html>
