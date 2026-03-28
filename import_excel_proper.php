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

// Handle Excel file upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['excel_file'])) {
    $target_class = $_POST['target_class'];
    
    if (empty($target_class)) {
        $error = 'Please select a target class';
    } else {
        $file = $_FILES['excel_file'];
        
        // Check if file is uploaded
        if ($file['error'] === UPLOAD_ERR_OK) {
            $file_tmp_path = $file['tmp_name'];
            $file_name = $file['name'];
            
            // Check file extension
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            if (in_array($file_ext, ['xls', 'xlsx', 'csv'])) {
                
                // Process Excel file
                $students_added = 0;
                $students_skipped = 0;
                
                try {
                    if ($file_ext == 'csv') {
                        $students_added = processCSVFile($file_tmp_path, $target_class, $conn);
                    } elseif ($file_ext == 'xlsx') {
                        $students_added = processXLSXFile($file_tmp_path, $target_class, $conn);
                    } else {
                        $students_added = processXLSFile($file_tmp_path, $target_class, $conn);
                    }
                    
                    if ($students_added > 0) {
                        $success = "$students_added students successfully imported to $target_class!";
                    } else {
                        $error = 'No valid student data found in the Excel file.';
                    }
                    
                } catch (Exception $e) {
                    $error = 'Error processing file: ' . $e->getMessage();
                }
                
            } else {
                $error = 'Invalid file format. Please upload .xls, .xlsx, or .csv files only.';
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
    
    if (($handle = fopen($file_path, 'r')) === FALSE) {
        throw new Exception('Cannot open file');
    }
    
    // Skip header row
    fgetcsv($handle);
    
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        if (count($data) >= 3) {
            $full_name = trim($data[0]);
            $roll_number = trim($data[1]);
            $email = trim($data[2]);
            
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
    
    fclose($handle);
    return $students_added;
}

function processXLSXFile($file_path, $target_class, $conn) {
    // Simple XLSX reader using ZIP extraction
    $students_added = 0;
    
    try {
        // XLSX files are ZIP archives
        $zip = new ZipArchive();
        if ($zip->open($file_path) === TRUE) {
            // Get the main worksheet XML
            $worksheet_xml = $zip->getFromName('xl/worksheets/sheet1.xml');
            
            if ($worksheet_xml) {
                // Parse XML to extract data
                $xml = simplexml_load_string($worksheet_xml);
                
                // Find all rows
                $rows = $xml->xpath('//ns:row', $xml->getNamespaces(true));
                
                $first_row = true;
                foreach ($rows as $row) {
                    if ($first_row) {
                        $first_row = false; // Skip header
                        continue;
                    }
                    
                    // Get cells in this row
                    $cells = $row->xpath('ns:c', $xml->getNamespaces(true));
                    
                    $full_name = '';
                    $roll_number = '';
                    $email = '';
                    
                    foreach ($cells as $i => $cell) {
                        $value = (string)$cell->v;
                        
                        if ($i == 0) $full_name = trim($value);
                        elseif ($i == 1) $roll_number = trim($value);
                        elseif ($i == 2) $email = trim($value);
                    }
                    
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
        }
        $zip->close();
    } catch (Exception $e) {
        throw new Exception('Error reading XLSX file: ' . $e->getMessage());
    }
    
    return $students_added;
}

function processXLSFile($file_path, $target_class, $conn) {
    // For XLS files, we'll try a different approach
    // This is a simplified version - in production, you'd use a proper library
    throw new Exception('XLS files are not supported in this version. Please save your Excel file as .xlsx or .csv format.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Students from Excel - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .upload-area {
            border: 2px dashed #ccc;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            background: #f9f9f9;
            margin: 20px 0;
        }
        
        .upload-area:hover {
            border-color: #007bff;
            background: #f0f8ff;
        }
        
        .file-input {
            margin: 20px 0;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            width: 100%;
            max-width: 400px;
        }
        
        .format-info {
            background: #e7f3ff;
            border: 1px solid #b3d7ff;
            border-radius: 5px;
            padding: 15px;
            margin: 20px 0;
        }
        
        .format-info h4 {
            margin-top: 0;
            color: #0056b3;
        }
        
        .sample-format {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin: 20px 0;
        }
        
        .sample-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        
        .sample-table th {
            background: #007bff;
            color: white;
            padding: 8px;
            text-align: left;
        }
        
        .sample-table td {
            border: 1px solid #dee2e6;
            padding: 8px;
        }
        
        .file-types {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 15px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 Import Students from Excel</h1>
            <p>Student Result Management System - Professional Excel Import</p>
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
                <h2>📋 Import Students from Excel/CSV File</h2>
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
                    <label for="target_class">Target Class:</label>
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
                    <label for="excel_file">Upload Excel/CSV File:</label>
                    <div class="upload-area">
                        <input type="file" id="excel_file" name="excel_file" class="file-input" 
                               accept=".xls,.xlsx,.csv" required>
                        <p style="margin-top: 10px; color: #6c757d;">
                            📄 Supported formats: .csv (Recommended), .xlsx<br>
                            📋 Maximum file size: 5MB<br>
                            ⚠️ Note: .xls files not supported in this version
                        </p>
                    </div>
                </div>
                
                <div class="file-types">
                    <h4>📋 File Format Recommendations:</h4>
                    <ul>
                        <li><strong>🥇 CSV Format</strong> - Best compatibility, works perfectly</li>
                        <li><strong>🥈 XLSX Format</strong> - Modern Excel format, supported</li>
                        <li><strong>🥉 XLS Format</strong> - Older Excel format, not supported</li>
                    </ul>
                    <p><strong>💡 Tip:</strong> Save your Excel file as CSV format for best results!</p>
                </div>
                
                <div class="format-info">
                    <h4>📋 Expected Format:</h4>
                    <p>Your Excel/CSV file should have the following columns in order:</p>
                    
                    <div class="sample-format">
                        <table class="sample-table">
                            <tr>
                                <th>Column A</th>
                                <th>Column B</th>
                                <th>Column C</th>
                            </tr>
                            <tr>
                                <td><strong>Full Name</strong></td>
                                <td><strong>Roll Number</strong></td>
                                <td><strong>Email</strong></td>
                            </tr>
                            <tr>
                                <td>John Doe</td>
                                <td>101</td>
                                <td>john@email.com</td>
                            </tr>
                            <tr>
                                <td>Jane Smith</td>
                                <td>102</td>
                                <td>jane@email.com</td>
                            </tr>
                        </table>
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
