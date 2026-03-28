<?php
// Test database connection and table structure
require_once 'config/database.php';

echo "<h2>🔍 Database Test</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Check marks table structure
    $result = $conn->query("DESCRIBE marks");
    echo "<h3>📋 Marks Table Structure:</h3>";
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
    
    // Check if semester column exists
    $semester_check = $conn->query("SHOW COLUMNS FROM marks LIKE 'semester'");
    if ($semester_check->num_rows > 0) {
        echo "<p style='color: green; font-weight: bold;'>✅ Semester column exists!</p>";
    } else {
        echo "<p style='color: red; font-weight: bold;'>❌ Semester column MISSING!</p>";
        
        // Try to add it
        echo "<p>🔧 Attempting to add semester column...</p>";
        $sql = "ALTER TABLE marks ADD COLUMN semester ENUM('Semester 1', 'Semester 2') NOT NULL DEFAULT 'Semester 1' AFTER subject_id";
        
        if ($conn->query($sql)) {
            echo "<p style='color: green;'>✅ Semester column added successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Error adding semester column: " . $conn->error . "</p>";
        }
    }
    
    // Test basic query
    $test_result = $conn->query("SELECT COUNT(*) as total FROM marks");
    $total = $test_result->fetch_assoc()['total'];
    echo "<p>📊 Total marks records: " . $total . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<a href='enter_marks.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🚀 Go to Enter Marks</a>";
?>
