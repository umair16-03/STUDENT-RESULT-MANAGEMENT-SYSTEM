<?php
// Quick fix to add division column to students table
require_once 'config/database.php';

echo "<h2>🔧 Add Division Column to Students Table</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<p>🔍 Checking database connection...</p>";
    
    // Check if division column exists
    $check = $conn->query("SHOW COLUMNS FROM students LIKE 'division'");
    if ($check->num_rows == 0) {
        echo "<p style='color: orange;'>⚠️ Division column not found. Adding it now...</p>";
        
        // Add division column
        $sql = "ALTER TABLE students ADD COLUMN division VARCHAR(10) DEFAULT 'A' AFTER class";
        
        if ($conn->query($sql)) {
            echo "<p style='color: green;'>✅ Division column added successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Error adding division column: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ Division column already exists!</p>";
    }
    
    // Show current table structure
    echo "<h3>📋 Current Students Table Structure:</h3>";
    $result = $conn->query("DESCRIBE students");
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f0f0f0;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test the import system
    echo "<h3>🧪 Testing Import System</h3>";
    
    // Test with sample data
    $test_name = "Test Student";
    $test_roll = "999";
    $test_email = "test@email.com";
    $test_class = "10A";
    $test_division = "A";
    
    // Check if test student exists
    $check_sql = "SELECT id FROM students WHERE roll_number = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("s", $test_roll);
    $stmt->execute();
    $check_result = $stmt->get_result();
    
    if ($check_result->num_rows == 0) {
        // Insert test student
        $insert_sql = "INSERT INTO students (name, roll_number, class, division, email) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("sssss", $test_name, $test_roll, $test_class, $test_division, $test_email);
        
        if ($stmt->execute()) {
            echo "<p style='color: green;'>✅ Test student with division inserted successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Test insertion failed: " . $stmt->error . "</p>";
        }
    } else {
        echo "<p style='color: blue;'>ℹ️ Test student already exists.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='import_students_debug.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🚀 Go to Import System</a></p>";
echo "<p><a href='manage_students.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>👥 View Students</a></p>";
?>
