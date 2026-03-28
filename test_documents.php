<?php
// Simple test to check for errors
echo "<h2>🔍 Testing Document System</h2>";

// Test 1: Check if files exist
echo "<h3>📁 File Check:</h3>";
$files_to_check = [
    'includes/functions.php',
    'config/database.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✅ $file exists</p>";
    } else {
        echo "<p style='color: red;'>❌ $file missing</p>";
    }
}

// Test 2: Check database connection
echo "<h3>🗄️ Database Test:</h3>";
try {
    require_once 'config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Check if students table exists
    $result = $conn->query("SHOW TABLES LIKE 'students'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✅ Students table exists</p>";
    } else {
        echo "<p style='color: red;'>❌ Students table missing</p>";
    }
    
    // Check if student_documents table exists
    $result = $conn->query("SHOW TABLES LIKE 'student_documents'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✅ Student documents table exists</p>";
    } else {
        echo "<p style='color: red;'>❌ Student documents table missing</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

// Test 3: Check session
echo "<h3>🔐 Session Test:</h3>";
session_start();
if (isset($_SESSION['student_id'])) {
    echo "<p style='color: green;'>✅ Student session active (ID: " . $_SESSION['student_id'] . ")</p>";
} else {
    echo "<p style='color: red;'>❌ No student session found</p>";
    echo "<p><a href='student_login.php'>Please login first</a></p>";
}

// Test 4: Check functions
echo "<h3>🔧 Functions Test:</h3>";
try {
    require_once 'includes/functions.php';
    echo "<p style='color: green;'>✅ Functions file loaded</p>";
    
    if (function_exists('requireStudentLogin')) {
        echo "<p style='color: green;'>✅ requireStudentLogin function exists</p>";
    } else {
        echo "<p style='color: red;'>❌ requireStudentLogin function missing</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Functions error: " . $e->getMessage() . "</p>";
}

// Test 5: Check uploads directory
echo "<h3>📁 Upload Directory Test:</h3>";
$upload_dir = 'uploads/student_documents/';
if (file_exists($upload_dir)) {
    echo "<p style='color: green;'>✅ Upload directory exists</p>";
    if (is_writable($upload_dir)) {
        echo "<p style='color: green;'>✅ Upload directory is writable</p>";
    } else {
        echo "<p style='color: red;'>❌ Upload directory is not writable</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Upload directory missing</p>";
    if (mkdir($upload_dir, 0777, true)) {
        echo "<p style='color: green;'>✅ Created upload directory</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to create upload directory</p>";
    }
}

echo "<hr>";
echo "<h3>🎯 Next Steps:</h3>";
echo "<p>If all tests pass, try the document upload:</p>";
echo "<p><a href='student_documents.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📋 Try Document Upload</a></p>";
echo "<p><a href='student_login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔐 Student Login</a></p>";
echo "<p><a href='admin_dashboard.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>👨‍💼 Admin Dashboard</a></p>";
?>
