<?php
require_once 'config/database.php';

echo "<h2>🔍 Check Marks Table Structure</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<p>✅ Database connection successful!</p>";
    
    // Check if marks table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'marks'");
    if ($table_check->num_rows > 0) {
        echo "<p style='color: green;'>✅ Marks table exists!</p>";
        
        // Show table structure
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
        
        // Check for sample data
        $sample_check = $conn->query("SELECT COUNT(*) as total FROM marks");
        $total = $sample_check->fetch_assoc()['total'];
        echo "<p>📊 Total marks records: " . $total . "</p>";
        
        // Show sample records
        $sample_result = $conn->query("SELECT * FROM marks LIMIT 5");
        if ($sample_result->num_rows > 0) {
            echo "<h3>📋 Sample Records:</h3>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr style='background: #f0f0f0;'><th>Student ID</th><th>Subject ID</th><th>Marks Obtained</th></tr>";
            
            while ($row = $sample_result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['student_id'] . "</td>";
                echo "<td>" . $row['subject_id'] . "</td>";
                echo "<td>" . $row['marks_obtained'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Marks table does not exist!</p>";
        
        // Create the table
        echo "<h3>🔧 Creating Marks Table...</h3>";
        $create_sql = "CREATE TABLE marks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            subject_id INT NOT NULL,
            marks_obtained DECIMAL(5,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
            INDEX idx_marks_student (student_id),
            INDEX idx_marks_subject (subject_id)
        )";
        
        if ($conn->query($create_sql)) {
            echo "<p style='color: green;'>✅ Marks table created successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Error creating marks table: " . $conn->error . "</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<a href='enter_marks.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🚀 Go to Enter Marks</a>";
echo "<a href='admin_dashboard.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🏠 Dashboard</a>";
?>
