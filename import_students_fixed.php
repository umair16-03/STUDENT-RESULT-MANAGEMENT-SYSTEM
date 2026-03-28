<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Get all classes for dropdown
$classes = [];
$classes_sql = "SELECT DISTINCT class FROM students ORDER BY class ASC";
$result = $conn->query($classes_sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row['class'];
    }
}

// Handle CSV file upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['csv_file'])) {
    $target_class = $_POST['target_class'];
    
    if (empty($target_class)) {
        $error = 'Please select a target class';
    } else {
        $file = $_FILES['csv_file'];
        
        // Check if file is uploaded
        if ($file['error'] === UPLOAD_ERR_OK) {
            $file_tmp_path = $file['tmp_name'];
            $file_name = $file['name'];
            
            // Check file extension
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            if ($file_ext == 'csv') {
                
                $students_added = 0;
                
                try {
                    $students_added = processCSVFile($file_tmp_path, $target_class, $conn);
                    
                    if ($students_added > 0) {
                        $success = "$students_added students successfully imported to $target_class!";
                    } else {
                        $error = 'No valid student data found in the CSV file.';
                    }
                    
                } catch (Exception $e) {
                    $error = 'Error processing file: ' . $e->getMessage();
                }
                
            } else {
                $error = 'Please upload CSV files only. Save your Excel file as CSV format.';
            }
            
            // Clean up temporary file
            if (file_exists($file_tmp_path)) {
                unlink($file_tmp_path);
            }
            
        } else {
            $error = 'Error uploading file. Please try again.';
        }
    }
}

function processCSVFile($file_path, $target_class, $conn) {
    $students_added = 0;
    
    // Open file for reading
    $handle = fopen($file_path, 'r');
    
    if ($handle === FALSE) {
        throw new Exception('Cannot open CSV file');
    }
    
    // Skip header row
    $header = fgetcsv($handle);
    
    // Process each row
    $row_count = 0;
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        $row_count++;
        
        // Check if we have at least 3 columns
        if (count($data) >= 3) {
            $full_name = trim($data[0]);
            $roll_number = trim($data[1]);
            $email = trim($data[2]);
            
            // Validate required fields
            if (!empty($full_name) && !empty($roll_number)) {
                
                // Check if student already exists (across all classes)
                $check_sql = "SELECT id FROM students WHERE roll_number = ?";
                $stmt = $conn->prepare($check_sql);
                $stmt->bind_param("s", $roll_number);
                $stmt->execute();
                $check_result = $stmt->get_result();
                
                if ($check_result->num_rows == 0) {
                    // Insert new student
                    $insert_sql = "INSERT INTO students (name, roll_number, class, email) VALUES (?, ?, ?, ?)";
                    $stmt = $conn->prepare($insert_sql);
                    $stmt->bind_param("ssss", $full_name, $roll_number, $target_class, $email);
                    
                    if ($stmt->execute()) {
                        $students_added++;
                    } else {
                        // Continue processing even if one student fails
                    }
                } else {
                    // Student already exists - skip but continue processing
                }
            }
        }
    }
    
    // Close file
    fclose($handle);
    return $students_added;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Students from CSV - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 Import Students from CSV</h1>
            <p>Student Result Management System - Simple Working Version</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-secondary">🏠 Dashboard</a></li>
                <li><a href="manage_students.php" class="btn btn-primary">👥 Manage Students</a></li>
                <li><a href="add_student.php" class="btn btn-success">➕ Add Student</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>📋 Import Students from CSV File</h2>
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
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="target_class">🎓 Target Class:</label>
                    <select id="target_class" name="target_class" class="form-control" required>
                        <option value="">-- Select Class --</option>
                        <?php foreach ($classes as $class_name): ?>
                            <option value="<?php echo htmlspecialchars($class_name); ?>">
                                <?php echo htmlspecialchars($class_name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="csv_file">📄 Upload CSV File:</label>
                    <input type="file" id="csv_file" name="csv_file" class="form-control" accept=".csv" required>
                    <p style="margin-top: 10px; color: #6c757d;">
                        📋 Format: CSV files only<br>
                        📊 Download sample: <a href="sample_students_import.csv">sample_students_import.csv</a><br>
                        💡 Tip: Save Excel as CSV for best results
                    </p>
                </div>
                
                <div style="background: #e7f3ff; border: 1px solid #b3d7ff; border-radius: 5px; padding: 15px; margin: 20px 0;">
                    <h4>📋 Expected CSV Format:</h4>
                    <p>Your CSV file should have exactly 3 columns in this order:</p>
                    <div style="background: white; padding: 10px; border-radius: 5px; margin-top: 10px;">
                        <strong>Column A:</strong> Full Name (e.g., "Rahul Kumar")<br>
                        <strong>Column B:</strong> Roll Number (e.g., "101")<br>
                        <strong>Column C:</strong> Email (e.g., "rahul@email.com")
                    </div>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">📊 Import Students</button>
                    <a href="manage_students.php" class="btn btn-secondary">❌ Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
