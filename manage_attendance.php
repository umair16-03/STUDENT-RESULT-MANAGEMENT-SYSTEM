<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Handle attendance submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = $_POST['student_id'];
    $subject_id = $_POST['subject_id'];
    $class = $_POST['class'];
    $date = $_POST['date'];
    $status = $_POST['status'];
    $remarks = $_POST['remarks'] ?? '';
    
    if (empty($student_id) || empty($subject_id) || empty($date) || empty($status)) {
        $error = 'Please fill all required fields';
    } else {
        $sql = "INSERT INTO attendance (student_id, subject_id, class, date, status, remarks) 
                VALUES (?, ?, ?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE 
                status = VALUES(status), remarks = VALUES(remarks), updated_at = CURRENT_TIMESTAMP";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iissss", $student_id, $subject_id, $class, $date, $status, $remarks);
        
        if ($stmt->execute()) {
            $success = 'Attendance recorded successfully!';
        } else {
            $error = 'Error recording attendance';
        }
    }
}

// Get classes for dropdown
$classes = [];
$classes_sql = "SELECT DISTINCT class FROM students ORDER BY class ASC";
$result = $conn->query($classes_sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row['class'];
    }
}

// Get subjects for dropdown
$subjects = [];
$subjects_sql = "SELECT id, name FROM subjects ORDER BY name ASC";
$result = $conn->query($subjects_sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }
}

// Get students for selected class
$students = [];
$selected_class = $_GET['class'] ?? '';
if ($selected_class) {
    $students_sql = "SELECT id, name, roll_number FROM students WHERE class = ? ORDER BY name ASC";
    $stmt = $conn->prepare($students_sql);
    $stmt->bind_param("s", $selected_class);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
}

// Get attendance records
$attendance_records = [];
if ($selected_class) {
    $attendance_sql = "SELECT a.id, a.student_id, a.subject_id, a.date, a.status, a.remarks, a.created_at,
                           s.name as student_name, s.roll_number, sub.name as subject_name
                    FROM attendance a
                    JOIN students s ON a.student_id = s.id
                    JOIN subjects sub ON a.subject_id = sub.id
                    WHERE a.class = ? 
                    ORDER BY a.date DESC, s.name ASC";
    $stmt = $conn->prepare($attendance_sql);
    $stmt->bind_param("s", $selected_class);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $attendance_records[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Attendance - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .attendance-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .attendance-table th, .attendance-table td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
        }
        .attendance-table th {
            background: #007bff;
            color: white;
            font-weight: 600;
        }
        .attendance-table tr:nth-child(even) {
            background: #f8f9fa;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-present { background: #28a745; color: white; }
        .status-absent { background: #dc3545; color: white; }
        .status-late { background: #ffc107; color: #856404; }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 Manage Attendance</h1>
            <p>Record and track student attendance</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="manage_attendance.php" class="btn btn-warning">📊 Attendance</a></li>
                <li><a href="manage_student_documents_v2.php" class="btn btn-info">📋 Student Documents</a></li>
                <li><a href="manage_students.php" class="btn btn-secondary">👥 Manage Students</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <?php if ($error): ?>
            <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <!-- Attendance Form -->
        <div class="card">
            <div class="card-header">
                <h2>📝 Record Attendance</h2>
            </div>
            <div class="attendance-form">
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="class">📚 Class:</label>
                            <select id="class" name="class" class="form-control" onchange="this.form.submit()" required>
                                <option value="">-- Select Class --</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo htmlspecialchars($class); ?>" <?php echo $selected_class == $class ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <?php if ($selected_class): ?>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="student_id">👤 Student:</label>
                                <select id="student_id" name="student_id" class="form-control" required>
                                    <option value="">-- Select Student --</option>
                                    <?php foreach ($students as $student): ?>
                                        <option value="<?php echo $student['id']; ?>">
                                            <?php echo htmlspecialchars($student['name'] . ' (Roll: ' . $student['roll_number'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="subject_id">📖 Subject:</label>
                                <select id="subject_id" name="subject_id" class="form-control" required>
                                    <option value="">-- Select Subject --</option>
                                    <?php foreach ($subjects as $subject): ?>
                                        <option value="<?php echo $subject['id']; ?>">
                                            <?php echo htmlspecialchars($subject['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="date">📅 Date:</label>
                                <input type="date" id="date" name="date" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="status">📊 Status:</label>
                                <select id="status" name="status" class="form-control" required>
                                    <option value="present">✅ Present</option>
                                    <option value="absent">❌ Absent</option>
                                    <option value="late">⏰ Late</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="remarks">📝 Remarks:</label>
                            <textarea id="remarks" name="remarks" class="form-control" rows="3" placeholder="Optional remarks..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">💾 Save Attendance</button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Attendance Records -->
        <?php if (!empty($attendance_records)): ?>
            <div class="card">
                <div class="card-header">
                    <h2>📋 Attendance Records - <?php echo htmlspecialchars($selected_class); ?></h2>
                </div>
                <div style="overflow-x: auto;">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Student</th>
                                <th>Roll Number</th>
                                <th>Subject</th>
                                <th>Status</th>
                                <th>Remarks</th>
                                <th>Recorded</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendance_records as $record): ?>
                                <tr>
                                    <td><?php echo date('d M Y', strtotime($record['date'])); ?></td>
                                    <td><?php echo htmlspecialchars($record['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['roll_number']); ?></td>
                                    <td><?php echo htmlspecialchars($record['subject_name']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $record['status']; ?>">
                                            <?php echo ucfirst($record['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['remarks'] ?: '-'); ?></td>
                                    <td><?php echo date('d M Y, h:i A', strtotime($record['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
