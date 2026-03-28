<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Handle attendance update
if ($_POST && isset($_POST['update_attendance'])) {
    $attendance_id = $_POST['attendance_id'];
    $status = $_POST['status'];
    $remarks = $_POST['remarks'];
    
    $update_sql = "UPDATE attendance SET status = ?, remarks = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("ssi", $status, $remarks, $attendance_id);
    
    if ($stmt->execute()) {
        $success = 'Attendance updated successfully!';
    } else {
        $error = 'Error updating attendance: ' . $conn->error;
    }
}

// Handle attendance deletion
if ($_GET && isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    
    $delete_sql = "DELETE FROM attendance WHERE id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $delete_id);
    
    if ($stmt->execute()) {
        $success = 'Attendance deleted successfully!';
    } else {
        $error = 'Error deleting attendance: ' . $conn->error;
    }
}

// Get filter values
$selected_class = $_GET['class'] ?? '';
$selected_subject = $_GET['subject'] ?? '';
$selected_student = $_GET['student'] ?? '';
$selected_date = $_GET['date'] ?? '';

// Get classes
$classes = $conn->query("SELECT DISTINCT class FROM students ORDER BY class")->fetch_all(MYSQLI_ASSOC);

// Build WHERE clause for filtering
$where_conditions = [];
$params = [];

if ($selected_class) {
    $where_conditions[] = "a.class = ?";
    $params[] = $selected_class;
}

if ($selected_subject) {
    $where_conditions[] = "a.subject_id = ?";
    $params[] = $selected_subject;
}

if ($selected_student) {
    $where_conditions[] = "a.student_id = ?";
    $params[] = $selected_student;
}

if ($selected_date) {
    $where_conditions[] = "a.date = ?";
    $params[] = $selected_date;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get attendance records with student and subject details
$attendance_sql = "SELECT a.*, s.name as student_name, s.roll_number, sub.name as subject_name
                   FROM attendance a 
                   JOIN students s ON a.student_id = s.id 
                   JOIN subjects sub ON a.subject_id = sub.id 
                   $where_clause
                   ORDER BY a.date DESC, s.name ASC";

// Calculate attendance statistics for students
$student_stats = [];
$attendance_summary_sql = "SELECT a.student_id, s.name as student_name, s.roll_number, s.class,
                              COUNT(*) as total_lectures,
                              SUM(CASE WHEN a.status IN ('present', 'late') THEN 1 ELSE 0 END) as attended_lectures,
                              SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_lectures,
                              ROUND((SUM(CASE WHEN a.status IN ('present', 'late') THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as attendance_percentage
                              FROM attendance a 
                              JOIN students s ON a.student_id = s.id 
                              $where_clause
                              GROUP BY a.student_id, s.name, s.roll_number, s.class
                              ORDER BY attendance_percentage DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($attendance_summary_sql);
    $stmt->bind_param(str_repeat("s", count($params)), ...$params);
    $stmt->execute();
    $student_stats = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $student_stats = $conn->query($attendance_summary_sql)->fetch_all(MYSQLI_ASSOC);
}

if (!empty($params)) {
    $stmt = $conn->prepare($attendance_sql);
    $stmt->bind_param(str_repeat("s", count($params)), ...$params);
    $stmt->execute();
    $attendance_records = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $attendance_records = $conn->query($attendance_sql)->fetch_all(MYSQLI_ASSOC);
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
        // Fallback to all subjects if no class_subjects table
        $subjects = $conn->query("SELECT id, name FROM subjects ORDER BY name")->fetch_all(MYSQLI_ASSOC);
    }
} else {
    // Show all subjects if no class selected
    $subjects = $conn->query("SELECT id, name FROM subjects ORDER BY name")->fetch_all(MYSQLI_ASSOC);
}

// Get students for selected class
$students = [];
if ($selected_class) {
    $students = $conn->query("SELECT id, name, roll_number FROM students WHERE class = '$selected_class' ORDER BY name")->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Attendance</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .filter-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .filter-row {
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
            padding: 12px;
            text-align: left;
            border: 1px solid #dee2e6;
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
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-present { background: #28a745; color: white; }
        .status-absent { background: #dc3545; color: white; }
        .status-late { background: #ffc107; color: #856404; }
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
            text-decoration: none;
            border-radius: 3px;
        }
        .btn-edit { background: #ffc107; color: #212529; }
        .btn-delete { background: #dc3545; color: white; }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }
        .modal-content {
            background: white;
            margin: 50px auto;
            padding: 30px;
            border-radius: 15px;
            max-width: 500px;
            position: relative;
        }
        .close-modal {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 2rem;
            cursor: pointer;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 Manage Attendance</h1>
            <p>View and edit student attendance records</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="manage_attendance_edit.php" class="btn btn-warning">📊 Manage Attendance</a></li>
                <li><a href="attendance_batch_simple.php" class="btn btn-info">📝 Mark Attendance</a></li>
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

        <!-- Attendance Summary -->
        <?php if ($student_stats): ?>
            <div class="card">
                <div class="card-header">
                    <h2>📈 Student Attendance Summary</h2>
                </div>
                <div style="overflow-x: auto;">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Roll Number</th>
                                <th>Class</th>
                                <th>Total Lectures</th>
                                <th>Attended</th>
                                <th>Absent</th>
                                <th>Attendance %</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($student_stats as $stat): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($stat['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['roll_number']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['class']); ?></td>
                                    <td><?php echo $stat['total_lectures']; ?></td>
                                    <td><?php echo $stat['attended_lectures']; ?></td>
                                    <td><?php echo $stat['absent_lectures']; ?></td>
                                    <td>
                                        <span style="font-weight: bold; color: <?php 
                                            echo $stat['attendance_percentage'] >= 75 ? '#28a745' : 
                                                 ($stat['attendance_percentage'] >= 50 ? '#ffc107' : '#dc3545'); ?>;">
                                            <?php echo $stat['attendance_percentage']; ?>%
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        $percentage = $stat['attendance_percentage'];
                                        if ($percentage >= 95) echo '🌟 Excellent';
                                        elseif ($percentage >= 85) echo '✅ Very Good';
                                        elseif ($percentage >= 75) echo '👍 Good';
                                        elseif ($percentage >= 50) echo '⚠️ Average';
                                        else echo '❌ Poor';
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- Filter Section -->
        <div class="card">
            <div class="card-header">
                <h2>🔍 Filter Attendance</h2>
            </div>
            <div class="filter-section">
                <form method="GET">
                    <div class="filter-row">
                        <div class="form-group">
                            <label>📚 Class:</label>
                            <select name="class" class="form-control" onchange="this.form.submit()">
                                <option value="">All Classes</option>
                                <?php foreach($classes as $class): ?>
                                    <option value="<?php echo $class['class']; ?>" <?php echo $selected_class == $class['class'] ? 'selected' : ''; ?>>
                                        Class <?php echo $class['class']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>👤 Student:</label>
                            <select name="student" class="form-control" onchange="this.form.submit()">
                                <option value="">All Students</option>
                                <?php foreach($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>" <?php echo $selected_student == $student['id'] ? 'selected' : ''; ?>>
                                        <?php echo $student['name'] . " (Roll: " . $student['roll_number'] . ")"; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>📖 Subject:</label>
                            <select name="subject" class="form-control" onchange="this.form.submit()">
                                <option value="">All Subjects</option>
                                <?php foreach($subjects as $subject): ?>
                                    <option value="<?php echo $subject['id']; ?>" <?php echo $selected_subject == $subject['id'] ? 'selected' : ''; ?>>
                                        <?php echo $subject['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>📅 Date:</label>
                            <input type="date" name="date" class="form-control" value="<?php echo $selected_date; ?>" onchange="this.form.submit()">
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Attendance Records -->
        <?php if ($attendance_records): ?>
            <div class="card">
                <div class="card-header">
                    <h2>📋 Attendance Records</h2>
                </div>
                <div style="overflow-x: auto;">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Student</th>
                                <th>Roll Number</th>
                                <th>Class</th>
                                <th>Subject</th>
                                <th>Status</th>
                                <th>Remarks</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($attendance_records as $record): ?>
                                <tr>
                                    <td><?php echo date('d M Y', strtotime($record['date'])); ?></td>
                                    <td><?php echo htmlspecialchars($record['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['roll_number']); ?></td>
                                    <td><?php echo htmlspecialchars($record['class']); ?></td>
                                    <td><?php echo htmlspecialchars($record['subject_name']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $record['status']; ?>">
                                            <?php echo ucfirst($record['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['remarks'] ?: '-'); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="#" onclick="openEditModal(<?php echo $record['id']; ?>, '<?php echo $record['status']; ?>', '<?php echo htmlspecialchars($record['remarks']); ?>')" class="btn-sm btn-edit">✏️ Edit</a>
                                            <a href="manage_attendance_edit.php?delete_id=<?php echo $record['id']; ?>" onclick="return confirm('Are you sure you want to delete this attendance record?')" class="btn-sm btn-delete">🗑️ Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div style="text-align: center; padding: 40px; color: #666;">
                    <h3>📝 No Attendance Records Found</h3>
                    <p>No attendance records match your filter criteria.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeEditModal()">&times;</span>
            <h2>✏️ Edit Attendance</h2>
            <form method="POST">
                <input type="hidden" name="attendance_id" id="attendance_id">
                
                <div class="form-group">
                    <label>📊 Status:</label>
                    <select name="status" id="status" class="form-control" required>
                        <option value="present">✅ Present</option>
                        <option value="absent">❌ Absent</option>
                        <option value="late">⏰ Late</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>📝 Remarks:</label>
                    <textarea name="remarks" id="remarks" class="form-control" rows="3" placeholder="Optional remarks..."></textarea>
                </div>
                
                <div style="text-align: center; margin-top: 20px;">
                    <button type="submit" name="update_attendance" class="btn btn-primary">💾 Update Attendance</button>
                    <button type="button" onclick="closeEditModal()" class="btn btn-secondary">❌ Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id, status, remarks) {
            document.getElementById('attendance_id').value = id;
            document.getElementById('status').value = status;
            document.getElementById('remarks').value = remarks;
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target == modal) {
                closeEditModal();
            }
        }
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeEditModal();
            }
        });
    </script>
</body>
</html>
