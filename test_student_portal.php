<?php
echo "<h2>🧪 Simple Student Portal Test</h2>";

// Test basic student login functionality
echo "<h3>🔐 Basic Test:</h3>";

// Start session
session_start();

// Check if student is logged in
if (isset($_SESSION['student_id'])) {
    echo "<p style='color: green;'>✅ Student is logged in (ID: " . $_SESSION['student_id'] . ")</p>";
    
    // Try to get student data
    try {
        require_once 'config/database.php';
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("SELECT name, roll_number, class FROM students WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['student_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $student = $result->fetch_assoc();
            echo "<p style='color: green;'>✅ Student data found:</p>";
            echo "<ul>";
            echo "<li>Name: " . htmlspecialchars($student['name']) . "</li>";
            echo "<li>Roll: " . htmlspecialchars($student['roll_number']) . "</li>";
            echo "<li>Class: " . htmlspecialchars($student['class']) . "</li>";
            echo "</ul>";
            
            echo "<h3>🎯 Portal Links Test:</h3>";
            echo "<p><a href='student_result.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📊 My Results</a></p>";
            echo "<p><a href='student_documents.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📋 My Documents</a></p>";
            echo "<p><a href='logout.php' style='background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🚪 Logout</a></p>";
            
        } else {
            echo "<p style='color: red;'>❌ Student data not found in database</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
    }
    
} else {
    echo "<p style='color: orange;'>⚠️ No student session found</p>";
    echo "<p><a href='student_login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔐 Login as Student</a></p>";
}

echo "<hr>";
echo "<h3>🔧 Common Issues:</h3>";
echo "<ul>";
echo "<li><strong>Blank page:</strong> Check PHP error logs</li>";
echo "<li><strong>Login loop:</strong> Clear browser cookies</li>";
echo "<li><strong>Database error:</strong> Check database connection</li>";
echo "<li><strong>Session error:</strong> Re-login as student</li>";
echo "</ul>";

echo "<p><a href='debug_student_dashboard.php' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔍 Run Full Debug</a></p>";
?>
