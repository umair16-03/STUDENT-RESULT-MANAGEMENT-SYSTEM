<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$error = '';
$success = '';
$student = null;

// Get student ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('manage_students.php');
}

$student_id = $_GET['id'];

$db = new Database();
$conn = $db->getConnection();

// Get student details
$sql = "SELECT * FROM students WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    redirect('manage_students.php');
}

$student = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = cleanInput($_POST['name']);
    $roll_number = cleanInput($_POST['roll_number']);
    $class = cleanInput($_POST['class']);
    $email = cleanInput($_POST['email']);
    
    // Validation
    if (empty($name) || empty($roll_number) || empty($class) || empty($email)) {
        $error = 'All fields are required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } else {
        // Check if roll number or email already exists (excluding current student)
        $check_sql = "SELECT id FROM students WHERE (roll_number = ? OR email = ?) AND id != ?";
        $stmt = $conn->prepare($check_sql);
        $stmt->bind_param("ssi", $roll_number, $email, $student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Roll number or email already exists';
        } else {
            // Update student
            $update_sql = "UPDATE students SET name = ?, roll_number = ?, class = ?, email = ? WHERE id = ?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param("ssssi", $name, $roll_number, $class, $email, $student_id);
            
            if ($stmt->execute()) {
                $success = 'Student updated successfully!';
                // Update student variable
                $student['name'] = $name;
                $student['roll_number'] = $roll_number;
                $student['class'] = $class;
                $student['email'] = $email;
            } else {
                $error = 'Error updating student. Please try again.';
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
    <title>Edit Student - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>✏️ Edit Student</h1>
            <p>Student Result Management System</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-secondary">🏠 Dashboard</a></li>
                <li><a href="manage_students.php" class="btn btn-primary">👥 Manage Students</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Edit Student Information</h2>
            </div>
            
            <?php if ($error): ?>
                <?php echo displayError($error); ?>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <?php echo displaySuccess($success); ?>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Full Name:</label>
                    <input type="text" id="name" name="name" class="form-control" 
                           value="<?php echo htmlspecialchars($student['name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="roll_number">Roll Number:</label>
                    <input type="text" id="roll_number" name="roll_number" class="form-control" 
                           value="<?php echo htmlspecialchars($student['roll_number']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="class">Class:</label>
                    <input type="text" id="class" name="class" class="form-control" 
                           value="<?php echo htmlspecialchars($student['class']); ?>" 
                           placeholder="e.g., 10A, 12B" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" class="form-control" 
                           value="<?php echo htmlspecialchars($student['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Update Student</button>
                    <a href="manage_students.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
