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
    fgetcsv($handle);
    
    // Process each row
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        if (count($data) >= 3) {
            $full_name = trim($data[0]);
            $roll_number = trim($data[1]);
            $email = trim($data[2]);
            
            // Validate required fields
            if (!empty($full_name) && !empty($roll_number)) {
                
                // Check if student already exists
                $check_sql = "SELECT id FROM students WHERE roll_number = ? OR email = ?";
                $stmt = $conn->prepare($check_sql);
                $stmt->bind_param("ss", $roll_number, $email);
                $stmt->execute();
                $check_result = $stmt->get_result();
                
                if ($check_result->num_rows == 0) {
                    // Insert new student
                    $insert_sql = "INSERT INTO students (name, roll_number, class, email) VALUES (?, ?, ?, ?)";
                    $stmt = $conn->prepare($insert_sql);
                    $stmt->bind_param("ssss", $full_name, $roll_number, $target_class, $email);
                    
                    if ($stmt->execute()) {
                        $students_added++;
                    }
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
    <style>
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .upload-area {
            border: 2px dashed #007bff;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            background: #f8f9fa;
            margin: 20px 0;
            transition: all 0.3s ease;
        }
        
        .upload-area:hover {
            border-color: #0056b3;
            background: #e3f2fd;
        }
        
        .file-input {
            margin: 20px 0;
            padding: 12px;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            width: 100%;
            max-width: 400px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }
        
        .file-input:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }
        
        .success-box {
            background: #28a745;
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: center;
            font-size: 18px;
            font-weight: bold;
        }
        
        .error-box {
            background: #dc3545;
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: center;
            font-size: 16px;
        }
        
        .info-box {
            background: #17a2b8;
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }
        
        .info-box h4 {
            margin-top: 0;
            color: #fff;
        }
        
        .steps {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .steps ol {
            margin: 0;
            padding-left: 20px;
        }
        
        .steps li {
            margin: 10px 0;
            line-height: 1.6;
        }
        
        .format-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        
        .format-table th {
            background: #007bff;
            color: white;
            padding: 10px;
            text-align: left;
        }
        
        .format-table td {
            padding: 10px;
            border: 1px solid #dee2e6;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
        }
        
        .btn-primary {
            background: #007bff;
            color: white;
        }
        
        .btn-primary:hover {
            background: #0056b3;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #545b62;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 Import Students from CSV</h1>
            <p>Student Result Management System - Working Version</p>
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
                    <div class="upload-area">
                        <input type="file" id="csv_file" name="csv_file" class="file-input" accept=".csv" required>
                        <p style="margin-top: 15px; color: #6c757d; font-size: 14px;">
                            📋 Format: CSV files only<br>
                            📊 Download sample: <a href="sample_students_import.csv" style="color: #007bff;">sample_students_import.csv</a><br>
                            💡 Tip: Save Excel as CSV for best results
                        </p>
                    </div>
                </div>
                
                <div class="info-box">
                    <h4>📋 Expected CSV Format:</h4>
                    <p>Your CSV file should have exactly 3 columns in this order:</p>
                    <div style="background: white; padding: 15px; border-radius: 5px; margin-top: 10px;">
                        <strong>Column A:</strong> Full Name (e.g., "Rahul Kumar")<br>
                        <strong>Column B:</strong> Roll Number (e.g., "101")<br>
                        <strong>Column C:</strong> Email (e.g., "rahul@email.com")
                    </div>
                </div>
                
                <div class="steps">
                    <h4>🚀 How to Use:</h4>
                    <ol>
                        <li><strong>Download Sample:</strong> Click the sample link above to get the correct format</li>
                        <li><strong>Prepare Your Data:</strong> Fill in your student information in the CSV file</li>
                        <li><strong>Select Class:</strong> Choose the target class from the dropdown</li>
                        <li><strong>Upload File:</strong> Select your CSV file and click Import</li>
                        <li><strong>Check Results:</strong> Review the success message with the import count</li>
                    </ol>
                </div>
                
                <div style="text-align: center; margin-top: 30px;">
                    <button type="submit" class="btn btn-primary">📊 Import Students</button>
                    <a href="manage_students.php" class="btn btn-secondary">❌ Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
