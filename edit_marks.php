<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$error = '';
$success = '';
$marks_record = null;

// Get marks ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('manage_results.php');
}

$marks_id = $_GET['id'];

$db = new Database();
$conn = $db->getConnection();

// Get marks record with student and subject details
$sql = "SELECT m.id, m.marks_obtained, m.student_id, m.subject_id,
               s.name as student_name, s.roll_number,
               sub.name as subject_name, sub.max_marks
        FROM marks m
        JOIN students s ON m.student_id = s.id
        JOIN subjects sub ON m.subject_id = sub.id
        WHERE m.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $marks_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    redirect('manage_results.php');
}

$marks_record = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $marks_obtained = $_POST['marks_obtained'];
    
    // Validation
    if (!is_numeric($marks_obtained) || $marks_obtained < 0 || $marks_obtained > $marks_record['max_marks']) {
        $error = 'Marks must be between 0 and ' . $marks_record['max_marks'];
    } else {
        // Update marks
        $update_sql = "UPDATE marks SET marks_obtained = ? WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("di", $marks_obtained, $marks_id);
        
        if ($stmt->execute()) {
            $success = 'Marks updated successfully!';
            $marks_record['marks_obtained'] = $marks_obtained;
        } else {
            $error = 'Error updating marks. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Marks - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>✏️ Edit Marks</h1>
            <p>Student Result Management System</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-secondary">🏠 Dashboard</a></li>
                <li><a href="manage_results.php" class="btn btn-primary">📈 Manage Results</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Edit Student Marks</h2>
            </div>
            
            <?php if ($error): ?>
                <?php echo displayError($error); ?>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <?php echo displaySuccess($success); ?>
            <?php endif; ?>
            
            <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <p><strong>Student:</strong> <?php echo htmlspecialchars($marks_record['student_name']); ?> (<?php echo htmlspecialchars($marks_record['roll_number']); ?>)</p>
                <p><strong>Subject:</strong> <?php echo htmlspecialchars($marks_record['subject_name']); ?></p>
                <p><strong>Maximum Marks:</strong> <?php echo $marks_record['max_marks']; ?></p>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="marks_obtained">Marks Obtained:</label>
                    <input type="number" id="marks_obtained" name="marks_obtained" class="form-control" 
                           value="<?php echo $marks_record['marks_obtained']; ?>" 
                           min="0" max="<?php echo $marks_record['max_marks']; ?>" 
                           step="0.1" required>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Update Marks</button>
                    <a href="manage_results.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
