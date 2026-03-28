<?php
// Fix ENUM syntax error
require_once 'config/database.php';

echo "<h2>🔧 Fix ENUM Syntax Error</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Check if semester column exists
    $check = $conn->query("SHOW COLUMNS FROM marks LIKE 'semester'");
    if ($check->num_rows > 0) {
        echo "<p style='color: orange;'>🔧 Adding semester column with correct syntax...</p>";
        
        // Fix the ENUM syntax - remove extra quotes
        $sql = "ALTER TABLE marks ADD COLUMN semester ENUM('Semester 1','Semester 2') NOT NULL DEFAULT 'Semester 1' AFTER subject_id";
        
        if ($conn->query($sql)) {
            echo "<p style='color: green;'>✅ Semester column added successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Error: " . $conn->error . "</p>";
            
            // Try alternative syntax
            echo "<p>🔄 Trying alternative syntax...</p>";
            $sql2 = "ALTER TABLE marks ADD COLUMN semester VARCHAR(20) NOT NULL DEFAULT 'Semester 1' AFTER subject_id";
            if ($conn->query($sql2)) {
                echo "<p style='color: green;'>✅ Semester column added with VARCHAR!</p>";
            } else {
                echo "<p style='color: red;'>❌ Alternative also failed: " . $conn->error . "</p>";
            }
        }
    } else {
        echo "<p style='color: green;'>✅ Semester column already exists!</p>";
    }
    
    // Verify the column
    $verify = $conn->query("DESCRIBE marks");
    echo "<h3>📋 Updated Table Structure:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f0f0f0;'><th>Field</th><th>Type</th></tr>";
    
    while ($row = $verify->fetch_assoc()) {
        if (strpos($row['Field'], 'semester') !== false) {
            echo "<tr style='background: #d4edda;'>";
        } else {
            echo "<tr>";
        }
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<a href='enter_marks.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🚀 Go to Enter Marks</a>";
?>
