<?php
echo "<h2>🔍 Student Dashboard Debug Tool</h2>";

// Test 1: Check if student is logged in
echo "<h3>🔐 Session Check:</h3>";
session_start();
if (isset($_SESSION['student_id'])) {
    echo "<p style='color: green;'>✅ Student session active (ID: " . $_SESSION['student_id'] . ")</p>";
    if (isset($_SESSION['student_username'])) {
        echo "<p style='color: green;'>✅ Student username: " . htmlspecialchars($_SESSION['student_username']) . "</p>";
    }
    $student_id = $_SESSION['student_id'];
} else {
    echo "<p style='color: red;'>❌ No student session found</p>";
    echo "<p><a href='student_login.php'>Please login first</a></p>";
    exit;
}

// Test 2: Check database connection
echo "<h3>🗄️ Database Connection:</h3>";
try {
    require_once 'config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    echo "<p style='color: green;'>✅ Database connected successfully</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
    exit;
}

// Test 3: Check if student exists in database
echo "<h3>👤 Student Record Check:</h3>";
$student_sql = "SELECT id, name, roll_number, class, email FROM students WHERE id = ?";
$stmt = $conn->prepare($student_sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $student = $result->fetch_assoc();
    echo "<p style='color: green;'>✅ Student record found:</p>";
    echo "<ul>";
    echo "<li><strong>Name:</strong> " . htmlspecialchars($student['name']) . "</li>";
    echo "<li><strong>Roll Number:</strong> " . htmlspecialchars($student['roll_number']) . "</li>";
    echo "<li><strong>Class:</strong> " . htmlspecialchars($student['class']) . "</li>";
    echo "<li><strong>Email:</strong> " . htmlspecialchars($student['email']) . "</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red;'>❌ Student record not found in database</p>";
    echo "<p>Student ID from session: " . $student_id . "</p>";
}

// Test 4: Check if required files exist
echo "<h3>📁 File Check:</h3>";
$required_files = [
    'includes/functions.php',
    'config/database.php',
    'student_result.php',
    'student_documents.php',
    'css/style.css'
];

foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✅ $file exists</p>";
    } else {
        echo "<p style='color: red;'>❌ $file missing</p>";
    }
}

// Test 5: Check functions
echo "<h3>🔧 Functions Check:</h3>";
try {
    require_once 'includes/functions.php';
    echo "<p style='color: green;'>✅ Functions file loaded</p>";
    
    if (function_exists('requireStudentLogin')) {
        echo "<p style='color: green;'>✅ requireStudentLogin function exists</p>";
    } else {
        echo "<p style='color: red;'>❌ requireStudentLogin function missing</p>";
    }
    
    if (function_exists('isStudentLoggedIn')) {
        echo "<p style='color: green;'>✅ isStudentLoggedIn function exists</p>";
    } else {
        echo "<p style='color: red;'>❌ isStudentLoggedIn function missing</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Functions error: " . $e->getMessage() . "</p>";
}

// Test 6: Check CSS file
echo "<h3>🎨 CSS Check:</h3>";
$css_file = 'css/style.css';
if (file_exists($css_file)) {
    echo "<p style='color: green;'>✅ CSS file exists</p>";
    echo "<p>File size: " . round(filesize($css_file) / 1024, 2) . " KB</p>";
} else {
    echo "<p style='color: red;'>❌ CSS file missing</p>";
}

// Test 7: Try to load student_result.php
echo "<h3>📊 Student Result Page Test:</h3>";
try {
    // Capture any errors
    ob_start();
    include 'student_result.php';
    ob_end_clean();
    echo "<p style='color: green;'>✅ Student result page loads without errors</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Student result page error: " . $e->getMessage() . "</p>";
} catch (Error $e) {
    echo "<p style='color: red;'>❌ Student result page fatal error: " . $e->getMessage() . "</p>";
}

// Test 8: Check for common issues
echo "<h3>🔍 Common Issues Check:</h3>";

// Check PHP version
echo "<p><strong>PHP Version:</strong> " . PHP_VERSION . "</p>";

// Check required extensions
$required_extensions = ['mysqli', 'session', 'json'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "<p style='color: green;'>✅ $ext extension loaded</p>";
    } else {
        echo "<p style='color: red;'>❌ $ext extension missing</p>";
    }
}

// Check error reporting
echo "<p><strong>Error Reporting:</strong> " . (error_reporting() ? 'Enabled' : 'Disabled') . "</p>";
echo "<p><strong>Display Errors:</strong> " . (ini_get('display_errors') ? 'On' : 'Off') . "</p>";

echo "<hr>";
echo "<h3>🎯 Quick Actions:</h3>";
echo "<p><a href='student_result.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📊 Try Student Result</a></p>";
echo "<p><a href='student_documents.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📋 Try Documents</a></p>";
echo "<p><a href='student_login.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔐 Re-login</a></p>";
echo "<p><a href='logout.php' style='background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🚪 Logout</a></p>";

echo "<h3>🔧 Manual Tests:</h3>";
echo "<p>If you're getting an error, try these steps:</p>";
echo "<ol>";
echo "<li>Clear your browser cookies and cache</li>";
echo "<li>Logout and login again</li>";
echo "<li>Check if the student record exists in database</li>";
echo "<li>Verify all required files exist</li>";
echo "<li>Check PHP error logs for specific error messages</li>";
echo "</ol>";
?>
