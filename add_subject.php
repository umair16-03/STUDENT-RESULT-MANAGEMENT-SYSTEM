<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = cleanInput($_POST['name']);
    $max_marks = $_POST['max_marks'];
    
    // Validation
    if (empty($name)) {
        $error = 'Subject name is required';
    } elseif (empty($max_marks) || !is_numeric($max_marks) || $max_marks <= 0) {
        $error = 'Maximum marks must be a positive number';
    } else {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Check if subject already exists
        $check_sql = "SELECT id FROM subjects WHERE name = ?";
        $stmt = $conn->prepare($check_sql);
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Subject already exists';
        } else {
            // Insert new subject
            $insert_sql = "INSERT INTO subjects (name, max_marks) VALUES (?, ?)";
            $stmt = $conn->prepare($insert_sql);
            $stmt->bind_param("si", $name, $max_marks);
            
            if ($stmt->execute()) {
                $success = 'Subject added successfully!';
                // Clear form
                $_POST = array();
            } else {
                $error = 'Error adding subject. Please try again.';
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
    <title>Add Subject - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📖 Add Subject</h1>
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
                <h2>Add New Subject</h2>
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
                           value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" 
                           placeholder="e.g., Mathematics, Physics" required>
                </div>
                
                <div class="form-group">
                    <label for="max_marks">Maximum Marks:</label>
                    <input type="number" id="max_marks" name="max_marks" class="form-control" 
                           value="<?php echo isset($_POST['max_marks']) ? htmlspecialchars($_POST['max_marks']) : '100'; ?>" 
                           min="1" max="1000" required>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Add Subject</button>
                    <a href="admin_dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
