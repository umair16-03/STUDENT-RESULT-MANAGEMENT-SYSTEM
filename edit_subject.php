<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$error = '';
$success = '';
$subject = null;

// Get subject ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('manage_subjects.php');
}

$subject_id = $_GET['id'];

$db = new Database();
$conn = $db->getConnection();

// Get subject details
$sql = "SELECT * FROM subjects WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $subject_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    redirect('manage_subjects.php');
}

$subject = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = cleanInput($_POST['name']);
    $max_marks = $_POST['max_marks'];
    
    // Validation
    if (empty($name)) {
        $error = 'Subject name is required';
    } elseif (empty($max_marks) || !is_numeric($max_marks) || $max_marks <= 0) {
        $error = 'Maximum marks must be a positive number';
    } else {
        // Check if subject name already exists (excluding current subject)
        $check_sql = "SELECT id FROM subjects WHERE name = ? AND id != ?";
        $stmt = $conn->prepare($check_sql);
        $stmt->bind_param("si", $name, $subject_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Subject name already exists';
        } else {
            // Update subject
            $update_sql = "UPDATE subjects SET name = ?, max_marks = ? WHERE id = ?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param("sii", $name, $max_marks, $subject_id);
            
            if ($stmt->execute()) {
                $success = 'Subject updated successfully!';
                // Update subject variable
                $subject['name'] = $name;
                $subject['max_marks'] = $max_marks;
            } else {
                $error = 'Error updating subject. Please try again.';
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
    <title>Edit Subject - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>✏️ Edit Subject</h1>
            <p>Student Result Management System</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-secondary">🏠 Dashboard</a></li>
                <li><a href="manage_subjects.php" class="btn btn-primary">📚 Manage Subjects</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Edit Subject Information</h2>
            </div>
            
            <?php if ($error): ?>
                <?php echo displayError($error); ?>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <?php echo displaySuccess($success); ?>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Subject Name:</label>
                    <input type="text" id="name" name="name" class="form-control" 
                           value="<?php echo htmlspecialchars($subject['name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="max_marks">Maximum Marks:</label>
                    <input type="number" id="max_marks" name="max_marks" class="form-control" 
                           value="<?php echo $subject['max_marks']; ?>" 
                           min="1" max="1000" required>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Update Subject</button>
                    <a href="manage_subjects.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
