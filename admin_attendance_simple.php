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

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get attendance records with student and subject details
$attendance_sql = "SELECT a.*, s.name as student_name, s.roll_number, sub.name as subject_name
                   FROM attendance a 
                   JOIN students s ON a.student_id = s.id 
                   JOIN subjects sub ON a.subject_id = sub.id 
                   $where_clause
                   ORDER BY a.date DESC, s.name ASC";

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
} else {
    $subjects = $conn->query("SELECT id, name FROM subjects ORDER BY name")->fetch_all(MYSQLI_ASSOC);
}

// Calculate attendance statistics
$total_records = count($attendance_records);
$present_count = 0;
$absent_count = 0;
$late_count = 0;

foreach ($attendance_records as $record) {
    if ($record['status'] == 'present') {
        $present_count++;
    } elseif ($record['status'] == 'absent') {
        $absent_count++;
    } else {
        $late_count++;
    }
}

$attendance_percentage = $total_records > 0 ? round((($present_count + $late_count) / $total_records) * 100, 2) : 0;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Attendance</title>
    <link rel="stylesheet" href="css/style.css">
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
                <li><a href="admin_dashboard_simple.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="admin_attendance_simple.php" class="btn btn-warning">📊 Manage Attendance</a></li>
                <li><a href="manage_students.php" class="btn btn-info">👥 Manage Students</a></li>
                <li><a href="manage_subjects.php" class="btn btn-secondary">📚 Manage Subjects</a></li>
                <li><a href="enter_marks.php" class="btn btn-success">📊 Enter Marks</a></li>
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
        <div class="card">
            <div class="card-header">
                <h2>📈 Attendance Summary</h2>
            </div>
            <div style="padding: 20px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
                    <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #007bff;"><?php echo $total_records; ?></div>
                        <div style="color: #6c757d; margin-top: 5px;">Total Records</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #d4edda; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #28a745;"><?php echo $present_count; ?></div>
                        <div style="color: #155724; margin-top: 5px;">Present</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #f8d7da; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #dc3545;"><?php echo $absent_count; ?></div>
                        <div style="color: #721c24; margin-top: 5px;">Absent</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #fff3cd; border-radius: 8px;">
                        <div style="font-size: 2rem; font-weight: bold; color: #856404;"><?php echo $late_count; ?></div>
                        <div style="color: #856404; margin-top: 5px;">Late</div>
                    </div>
                </div>
                <div style="text-align: center; padding: 15px; background: #e3f2fd; border-radius: 8px;">
                    <div style="font-size: 2rem; font-weight: bold; color: #2196f3;"><?php echo $attendance_percentage; ?>%</div>
                    <div style="color: #0d47a1; margin-top: 5px;">Attendance Rate</div>
                </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="card">
            <div class="card-header">
                <h2>🔍 Filter Attendance</h2>
            </div>
            <div style="padding: 20px;">
                <form method="GET">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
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
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Student</th>
                                <th>Roll Number</th>
                                <th>Class</th>
                                <th>Subject</th>
                                <th>Status</th>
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
                                        <?php 
                                        $status = $record['status'];
                                        $icon = $status == 'present' ? '✅ Present' : ($status == 'absent' ? '❌ Absent' : '⏰ Late');
                                        echo $icon;
                                        ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 5px;">
                                            <a href="#" onclick="openEditModal(<?php echo $record['id']; ?>, '<?php echo $record['status']; ?>', '<?php echo htmlspecialchars($record['remarks']); ?>')" style="background: #ffc107; color: #212529; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px;">✏️ Edit</a>
                                            <a href="admin_attendance_simple.php?delete_id=<?php echo $record['id']; ?>" onclick="return confirm('Are you sure you want to delete this attendance record?')" style="background: #dc3545; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px;">🗑️ Delete</a>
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
    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div style="background: white; margin: 50px auto; padding: 30px; border-radius: 15px; max-width: 500px; position: relative;">
            <span style="position: absolute; top: 15px; right: 20px; font-size: 2rem; cursor: pointer; color: #6c757d;" onclick="closeEditModal()">&times;</span>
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
    </script>
</body>
</html>
