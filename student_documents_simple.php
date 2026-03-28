<?php
// Minimal working version to test document upload
echo "<h2>📋 Simple Document Upload Test</h2>";

// Start session
session_start();

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    echo "<p style='color: red;'>❌ Please <a href='student_login.php'>login as student</a> first</p>";
    exit;
}

echo "<p style='color: green;'>✅ Student logged in (ID: " . $_SESSION['student_id'] . ")</p>";

// Handle upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['document'])) {
    echo "<h3>📤 Upload Attempt:</h3>";
    
    $document_type = $_POST['document_type'] ?? '';
    echo "<p>Document type: " . htmlspecialchars($document_type) . "</p>";
    
    $file = $_FILES['document'];
    echo "<p>File name: " . htmlspecialchars($file['name']) . "</p>";
    echo "<p>File size: " . $file['size'] . " bytes</p>";
    echo "<p>File error: " . $file['error'] . "</p>";
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        // Check if PDF
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($file_ext == 'pdf') {
            // Create upload directory
            $upload_dir = 'uploads/student_documents/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Generate unique filename
            $unique_name = time() . '_' . basename($file['name']);
            $file_path = $upload_dir . $unique_name;
            
            // Move file
            if (move_uploaded_file($file['tmp_name'], $file_path)) {
                echo "<p style='color: green;'>✅ File uploaded successfully!</p>";
                echo "<p>File saved as: " . htmlspecialchars($file_path) . "</p>";
                echo "<p><a href='$file_path' target='_blank'>View File</a></p>";
            } else {
                echo "<p style='color: red;'>❌ Failed to move uploaded file</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Only PDF files are allowed</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Upload error: " . $file['error'] . "</p>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Simple Document Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .form-group { margin: 15px 0; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select { padding: 10px; border: 1px solid #ccc; border-radius: 5px; width: 300px; }
        button { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #0056b3; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <h1>📋 Simple Document Upload Test</h1>
    
    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
        <h2>📤 Upload Test Form</h2>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="document_type">Document Type:</label>
                <select id="document_type" name="document_type" required>
                    <option value="">-- Select --</option>
                    <option value="aadhar_card">Aadhar Card</option>
                    <option value="student_id">Student ID</option>
                    <option value="other">Other</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="document">PDF File:</label>
                <input type="file" id="document" name="document" accept=".pdf" required>
            </div>
            
            <button type="submit">📤 Upload Document</button>
        </form>
    </div>
    
    <div style="background: #e9ecef; padding: 20px; border-radius: 8px;">
        <h3>🔍 Test Results:</h3>
        <p>This is a minimal test version to isolate the error.</p>
        <p>If this works, the issue is in the database operations.</p>
        <p>If this fails, the issue is in the file upload process.</p>
    </div>
    
    <div style="margin-top: 20px;">
        <a href="test_documents.php">🔍 Run Full Diagnostics</a> | 
        <a href="student_result.php">📊 Back to Student Portal</a> | 
        <a href="logout.php">🚪 Logout</a>
    </div>
</body>
</html>
