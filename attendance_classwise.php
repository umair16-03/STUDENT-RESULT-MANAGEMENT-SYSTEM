<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Handle attendance submission
if ($_POST) {
    $student_id = $_POST['student_id'];
    $subject_id = $_POST['subject_id'];
    $date = $_POST['date'];
    $status = $_POST['status'];
    
    $sql = "INSERT INTO attendance (student_id, subject_id, class, date, status) 
            SELECT ?, ?, class, ?, ? FROM students WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iissi", $student_id, $subject_id, $date, $status, $student_id);
    
    if ($stmt->execute()) {
        $success = 'Attendance recorded successfully!';
    } else {
        $error = 'Error recording attendance';
    }
}

// Get selected values
$selected_class = $_GET['class'] ?? '';
$selected_student = $_GET['student'] ?? '';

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
        // Fallback to all subjects
        $subjects = $conn->query("SELECT id, name FROM subjects ORDER BY name")->fetch_all(MYSQLI_ASSOC);
    }
}

// Get attendance records
$attendance = [];
if ($selected_class) {
    $attendance = $conn->query("SELECT a.*, s.name as student_name, s.roll_number, sub.name as subject_name 
                               FROM attendance a 
                               JOIN students s ON a.student_id = s.id 
                               JOIN subjects sub ON a.subject_id = sub.id 
                               WHERE a.class = '$selected_class' 
                               ORDER BY a.date DESC, s.name ASC")->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Class-wise Attendance</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        .step {
            padding: 10px 20px;
            background: #f8f9fa;
            border: 2px solid #dee2e6;
            border-radius: 20px;
            margin: 0 10px;
            font-weight: bold;
        }
        .step.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
        .step.completed {
            background: #28a745;
            color: white;
            border-color: #28a745;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 Class-wise Attendance</h1>
            <p>Record attendance by class, student, and subject</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="attendance_classwise.php" class="btn btn-warning">📊 Attendance</a></li>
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

        <!-- Step Indicator -->
        <div class="step-indicator">
            <div class="step <?php echo $selected_class ? 'completed' : 'active'; ?>">
                1. Select Class
            </div>
            <div class="step <?php echo $selected_class && $selected_student ? 'completed' : ($selected_class ? 'active' : ''); ?>">
                2. Select Student
            </div>
            <div class="step <?php echo $selected_class && $selected_student ? 'active' : ''; ?>">
                3. Record Attendance
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>📝 Record Attendance</h2>
            </div>
            
            <form method="GET" style="margin-bottom: 20px;">
                <div class="form-group">
                    <label>📚 Step 1: Select Class:</label>
                    <select name="class" class="form-control" onchange="this.form.submit()" required>
                        <option value="">-- Select Class --</option>
                        <?php foreach($classes as $class): ?>
                            <option value="<?php echo $class['class']; ?>" <?php echo $selected_class == $class['class'] ? 'selected' : ''; ?>>
                                Class <?php echo $class['class']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <?php if ($selected_class): ?>
                <form method="GET" style="margin-bottom: 20px;">
                    <input type="hidden" name="class" value="<?php echo $selected_class; ?>">
                    <div class="form-group">
                        <label>👤 Step 2: Select Student:</label>
                        <select name="student" class="form-control" onchange="this.form.submit()" required>
                            <option value="">-- Select Student --</option>
                            <?php foreach($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>" <?php echo $selected_student == $student['id'] ? 'selected' : ''; ?>>
                                    <?php echo $student['name'] . " (Roll: " . $student['roll_number'] . ")"; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            <?php endif; ?>

            <?php if ($selected_class && $selected_student): ?>
                <form method="POST">
                    <input type="hidden" name="student_id" value="<?php echo $selected_student; ?>">
                    
                    <div class="form-group">
                        <label>📖 Step 3: Select Subject:</label>
                        <select name="subject_id" class="form-control" required>
                            <option value="">-- Select Subject --</option>
                            <?php foreach($subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>">
                                    <?php echo $subject['name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>📅 Date:</label>
                        <input type="date" name="date" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>📊 Status:</label>
                        <select name="status" class="form-control" required>
                            <option value="present">✅ Present</option>
                            <option value="absent">❌ Absent</option>
                            <option value="late">⏰ Late</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">💾 Save Attendance</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if ($attendance): ?>
            <div class="card">
                <div class="card-header">
                    <h2>📋 Attendance Records - Class <?php echo $selected_class; ?></h2>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Student</th>
                            <th>Roll Number</th>
                            <th>Subject</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($attendance as $record): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($record['date'])); ?></td>
                                <td><?php echo $record['student_name']; ?></td>
                                <td><?php echo $record['roll_number']; ?></td>
                                <td><?php echo $record['subject_name']; ?></td>
                                <td>
                                    <?php 
                                    $status = $record['status'];
                                    $icon = $status == 'present' ? '✅' : ($status == 'absent' ? '❌' : '⏰');
                                    echo "$icon " . ucfirst($status);
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
