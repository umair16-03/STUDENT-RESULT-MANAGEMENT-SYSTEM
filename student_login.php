<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

// Check if student is already logged in
if (isStudentLoggedIn()) {
    redirect('student_result.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = cleanInput($_POST['name']);
    $roll_number = cleanInput($_POST['roll_number']);
    
    if (empty($name) || empty($roll_number)) {
        $error = 'Please enter both name and roll number';
    } else {
        $db = new Database();
        $conn = $db->getConnection();
        
        $sql = "SELECT id, name, roll_number FROM students WHERE name = ? AND roll_number = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $name, $roll_number);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $student = $result->fetch_assoc();
            $_SESSION['student_id'] = $student['id'];
            $_SESSION['student_name'] = $student['name'];
            $_SESSION['student_roll_number'] = $student['roll_number'];
            redirect('student_dashboard_working.php');
        } else {
            $error = 'Invalid name or roll number';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>🎓 Student Login</h1>
            <p>Student Result Management System</p>
        </div>
    </div>

    <div class="container">
        <div class="login-section">
            <div class="card" style="max-width: 400px; width: 100%;">
                <div class="card-header">
                    <h2>Student Login</h2>
                </div>
                
                <?php if ($error): ?>
                    <?php echo displayError($error); ?>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="name">Full Name:</label>
                        <input type="text" id="name" name="name" class="form-control" 
                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="roll_number">Roll Number:</label>
                        <input type="text" id="roll_number" name="roll_number" class="form-control" 
                               value="<?php echo isset($_POST['roll_number']) ? htmlspecialchars($_POST['roll_number']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-success" style="width: 100%;">Login</button>
                    </div>
                </form>
                
                <div style="text-align: center; margin-top: 20px;">
                    <a href="index.php" class="btn btn-secondary">← Back to Home</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
