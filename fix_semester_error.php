<?php
// Quick fix for semester column error
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

echo "<h2>🔧 Fix Semester Column Error</h2>";

// Check if semester column exists
$check = $conn->query("SHOW COLUMNS FROM marks LIKE 'semester'");
if ($check->num_rows == 0) {
    echo "<p style='color: orange;'>⚠️ Semester column not found. Adding it now...</p>";
    
    // Add semester column
    $sql = "ALTER TABLE marks ADD COLUMN semester ENUM('Semester 1', 'Semester 2') NOT NULL DEFAULT 'Semester 1' AFTER subject_id";
    
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>✅ Semester column added successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Error adding semester column: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: green;'>✅ Semester column already exists!</p>";
}

// Create index for better performance
$index_check = $conn->query("SHOW INDEX FROM marks WHERE Key_name = 'idx_marks_semester'");
if ($index_check->num_rows == 0) {
    $sql = "CREATE INDEX idx_marks_semester ON marks(semester)";
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>✅ Semester index created!</p>";
    }
}

echo "<p><a href='enter_marks.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🚀 Go to Enter Marks</a></p>";
?>
