<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';
$debug = '';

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
    $target_division = $_POST['target_division'];
    
    if (empty($target_class)) {
        $error = 'Please select a target class';
    } elseif (empty($target_division)) {
        $error = 'Please select a target division';
    } else {
        $file = $_FILES['csv_file'];
        
        $debug .= "File upload received. ";
        $debug .= "Error code: " . $file['error'] . ". ";
        $debug .= "File name: " . $file['name'] . ". ";
        $debug .= "Temp path: " . $file['tmp_name'] . ". ";
        
        // Check if file is uploaded
        if ($file['error'] === UPLOAD_ERR_OK) {
            $file_tmp_path = $file['tmp_name'];
            $file_name = $file['name'];
            
            $debug .= "File uploaded successfully. ";
            
            // Check file extension
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $debug .= "File extension: " . $file_ext . ". ";
            
            if ($file_ext == 'csv') {
                
                $debug .= "Processing CSV file... ";
                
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
                    $debug .= "Exception: " . $e->getMessage() . ". ";
                }
                
            } else {
                $error = 'Please upload CSV files only. Save your Excel file as CSV format.';
            }
            
            // Clean up temporary file
            if (file_exists($file_tmp_path)) {
                unlink($file_tmp_path);
                $debug .= "Temporary file cleaned up. ";
            }
            
        } else {
            $error = 'Error uploading file. Code: ' . $file['error'];
        }
    }
}

function processCSVFile($file_path, $target_class, $conn) {
    global $debug;
    
    $students_added = 0;
    
    $debug .= "Attempting to open file: " . $file_path . ". ";
    
    // Check if file exists
    if (!file_exists($file_path)) {
        throw new Exception('File does not exist at path: ' . $file_path);
    }
    
    // Check if file is readable
    if (!is_readable($file_path)) {
        throw new Exception('File is not readable: ' . $file_path);
    }
    
    // Open file for reading
    $handle = fopen($file_path, 'r');
    
    if ($handle === FALSE) {
        throw new Exception('Cannot open CSV file. Check file permissions and path.');
    }
    
    $debug .= "File opened successfully. ";
    
    // Skip header row
    $header = fgetcsv($handle);
    $debug .= "Header row: " . implode(', ', $header) . ". ";
    
    $row_count = 0;
    
    // Process each row
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        $row_count++;
        $debug .= "Row $row_count: " . implode(' | ', $data) . ". ";
        
        if (count($data) >= 4) {
                $full_name = trim($data[0]);
                $roll_number = trim($data[1]);
                $email = trim($data[2]);
                $student_class = trim($data[3]);
                $division = trim($data[4]);
                
                $debug .= "Processed: Name='$full_name', Roll='$roll_number', Email='$email', Class='$student_class', Division='$division'. ";
                
                if (!empty($full_name) && !empty($roll_number)) {
                    
                    // Check if student already exists (across all classes)
                    $check_sql = "SELECT id FROM students WHERE roll_number = ?";
                    $stmt = $conn->prepare($check_sql);
                    $stmt->bind_param("s", $roll_number);
                    $stmt->execute();
                    $check_result = $stmt->get_result();
                    
                    if ($check_result->num_rows > 0) {
                        // Student already exists - get the class info
                        $existing_student = $check_result->fetch_assoc();
                        $existing_class = $existing_student['class'] ?? 'Unknown';
                        
                        // Show warning but still allow import with different class
                        if ($existing_class === $target_class) {
                            // Same class - skip
                            $debug .= "Student with roll number '$roll_number' already exists in class '$existing_class'. Skipping. ";
                        } else {
                            // Different class - show warning but allow
                            $debug .= "Student with roll number '$roll_number' already exists in class '$existing_class' but different from target class '$target_class'. ";
                        }
                    } else {
                        // Insert new student
                        $insert_sql = "INSERT INTO students (name, roll_number, class, email) VALUES (?, ?, ?, ?)";
                        $stmt = $conn->prepare($insert_sql);
                        $stmt->bind_param("ssss", $full_name, $roll_number, $target_class, $email);
                        
                        if ($stmt->execute()) {
                            $students_added++;
                            $debug .= "Student '$full_name' (Roll: $roll_number) added to class '$target_class'. ";
                        } else {
                            $debug .= "Student insertion failed: " . $conn->error . ". ";
                        }
                    }
                } else {
                    $debug .= "Empty name or roll number. ";
                }
            } else {
                $debug .= "Insufficient columns in row $row_count. Expected 5 columns (Name, Roll, Email, Class, Division). ";
            }   
        }
        
        // Close file
        fclose($handle);
        $debug .= "File closed. Total rows processed: $row_count. ";
        
        return $students_added;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Students from CSV - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .upload-area {
            border: 2px dashed #007bff;
            border-radius: 15px;
            padding: 40px;
            text-align: center;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            margin: 20px 0;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 123, 255, 0.1);
        }
        
        .upload-area:hover {
            border-color: #0056b3;
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            transform: translateY(-2px);
        }
        
        .file-input {
            margin: 20px 0;
            padding: 15px;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            width: 100%;
            max-width: 400px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: white;
        }
        
        .file-input:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25);
        }
        
        .success-box {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin: 20px 0;
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            box-shadow: 0 10px 25px rgba(40, 167, 69, 0.3);
            animation: slideInDown 0.5s ease;
        }
        
        .error-box {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin: 20px 0;
            text-align: center;
            box-shadow: 0 10px 25px rgba(220, 53, 69, 0.3);
            animation: shake 0.5s ease;
        }
        
        .debug-box {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            border: 1px solid #ffeaa7;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            white-space: pre-wrap;
            box-shadow: 0 5px 15px rgba(255, 193, 7, 0.2);
        }
        
        .info-box {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin: 20px 0;
            box-shadow: 0 10px 25px rgba(23, 162, 184, 0.3);
        }
        
        .info-box h4 {
            margin-top: 0;
            color: #fff;
            font-size: 1.3rem;
            margin-bottom: 15px;
        }
        
        .steps {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 25px;
            margin: 20px 0;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .steps ol {
            margin: 0;
            padding-left: 25px;
        }
        
        .steps li {
            margin: 15px 0;
            line-height: 1.8;
            position: relative;
            padding-left: 35px;
        }
        
        .steps li::before {
            content: "✓";
            position: absolute;
            left: 0;
            top: 2px;
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            width: 25px;
            height: 25px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin: 20px 0;
        }
        
        .card-header {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 20px;
            margin: 0;
            text-align: center;
        }
        
        .card-header h2 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 600;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #333;
            font-size: 1.1rem;
        }
        
        .form-control {
            width: 100%;
            padding: 15px;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-control:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25);
        }
        
        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            box-shadow: 0 5px 15px rgba(0, 123, 255, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 123, 255, 0.4);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #495057);
            color: white;
            box-shadow: 0 5px 15px rgba(108, 117, 125, 0.3);
        }
        
        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(108, 117, 125, 0.4);
        }
        
        .button-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }
        
        .format-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }
        
        .format-table th {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        
        .format-table td {
            padding: 15px;
            border: 1px solid #dee2e6;
            background: #f8f9fa;
        }
        
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 30px 0;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0, 123, 255, 0.3);
        }
        
        .header h1 {
            margin: 0;
            font-size: 2.5rem;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 Import Students from CSV</h1>
            <p>Student Result Management System - Debug Version</p>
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
                <div class="error-box">
                    ❌ <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-box">
                    ✅ <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($debug): ?>
                <div class="debug-box">
                    <h4>🔍 Debug Information:</h4>
                    <?php echo $debug; ?>
                </div>
            <?php endif; ?>
            
            <div class="info-box">
                <h4>📋 Expected CSV Format:</h4>
                <p>Your CSV file should have exactly 5 columns in this order:</p>
                <div style="background: white; padding: 15px; border-radius: 5px; margin-top: 10px;">
                    <strong>Column A:</strong> Full Name (e.g., "Rahul Kumar")<br>
                    <strong>Column B:</strong> Roll Number (e.g., "101")<br>
                    <strong>Column C:</strong> Email (e.g., "rahul@email.com")<br>
                    <strong>Column D:</strong> Class (e.g., "10A")<br>
                    <strong>Column E:</strong> Division (e.g., "A", "B", "C", "D")
                </div>
            </div>
            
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
                    <label for="target_division">🏫 Target Division:</label>
                    <select id="target_division" name="target_division" class="form-control" required>
                        <option value="">-- Select Division --</option>
                        <option value="A">Division A</option>
                        <option value="B">Division B</option>
                        <option value="C">Division C</option>
                        <option value="D">Division D</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="csv_file">📄 Upload CSV File:</label>
                    <div class="upload-area">
                        <input type="file" id="csv_file" name="csv_file" class="file-input" 
                               accept=".csv" required>
                        <p style="margin-top: 15px; color: #6c757d; font-size: 14px;">
                            📋 Format: CSV files only<br>
                            📊 Download sample: <a href="sample_students_import.csv" style="color: #007bff;">sample_students_import.csv</a><br>
                            💡 Tip: Save Excel as CSV for best results
                        </p>
                    </div>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="font-size: 18px; padding: 15px 30px;">
                        📊 Import Students
                    </button>
                    <a href="manage_students.php" class="btn btn-secondary" style="font-size: 18px; padding: 15px 30px;">
                        ❌ Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
