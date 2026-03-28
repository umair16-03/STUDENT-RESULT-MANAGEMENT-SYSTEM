<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

// Simple attendance form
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
        echo "<script>alert('Attendance recorded!'); location.href='attendance_simple.php';</script>";
    }
}

// Get data
$students = $conn->query("SELECT id, name, roll_number, class FROM students ORDER BY name");
$subjects = $conn->query("SELECT id, name FROM subjects ORDER BY name");
$attendance = $conn->query("SELECT a.*, s.name as student_name, sub.name as subject_name 
                           FROM attendance a 
                           JOIN students s ON a.student_id = s.id 
                           JOIN subjects sub ON a.subject_id = sub.id 
                           ORDER BY a.date DESC")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Simple Attendance</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 Attendance Management</h1>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="attendance_simple.php" class="btn btn-warning">📊 Attendance</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>📝 Record Attendance</h2>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Student:</label>
                    <select name="student_id" class="form-control" required>
                        <option value="">Select Student</option>
                        <?php while($row = $students->fetch_assoc()): ?>
                            <option value="<?php echo $row['id']; ?>">
                                <?php echo $row['name'] . " (Roll: " . $row['roll_number'] . ")"; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Subject:</label>
                    <select name="subject_id" class="form-control" required>
                        <option value="">Select Subject</option>
                        <?php while($row = $subjects->fetch_assoc()): ?>
                            <option value="<?php echo $row['id']; ?>"><?php echo $row['name']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Date:</label>
                    <input type="date" name="date" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Status:</label>
                    <select name="status" class="form-control" required>
                        <option value="present">✅ Present</option>
                        <option value="absent">❌ Absent</option>
                        <option value="late">⏰ Late</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">💾 Save Attendance</button>
            </form>
        </div>

        <?php if ($attendance): ?>
            <div class="card">
                <div class="card-header">
                    <h2>📋 Attendance Records</h2>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Student</th>
                            <th>Subject</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($attendance as $record): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($record['date'])); ?></td>
                                <td><?php echo $record['student_name']; ?></td>
                                <td><?php echo $record['subject_name']; ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $record['status']; ?>">
                                        <?php echo ucfirst($record['status']); ?>
                                    </span>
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
