<?php
echo "<h2>🔧 Attendance System Setup</h2>";

// Initialize database connection
try {
    require_once 'config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    echo "<p style='color: green;'>✅ Database connected successfully</p>";
    
    // Create attendance table
    echo "<h3>🗄️ Creating Attendance Table...</h3>";
    $create_attendance = "CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        subject_id INT NOT NULL,
        class VARCHAR(20) NOT NULL,
        date DATE NOT NULL,
        status ENUM('present', 'absent', 'late') NOT NULL DEFAULT 'present',
        remarks TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_student_attendance (student_id),
        INDEX idx_subject_attendance (subject_id),
        INDEX idx_date_attendance (date),
        INDEX idx_class_attendance (class)
    )";
    
    if ($conn->query($create_attendance)) {
        echo "<p style='color: green;'>✅ Attendance table created successfully</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating attendance table: " . $conn->error . "</p>";
    }
    
    // Create attendance_summary table
    echo "<h3>📊 Creating Attendance Summary Table...</h3>";
    $create_summary = "CREATE TABLE IF NOT EXISTS attendance_summary (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        subject_id INT NOT NULL,
        class VARCHAR(20) NOT NULL,
        total_classes INT DEFAULT 0,
        present_count INT DEFAULT 0,
        absent_count INT DEFAULT 0,
        late_count INT DEFAULT 0,
        attendance_percentage DECIMAL(5,2) DEFAULT 0.00,
        month VARCHAR(7) NOT NULL,
        year VARCHAR(4) NOT NULL,
        INDEX idx_student_summary (student_id),
        INDEX idx_subject_summary (subject_id),
        INDEX idx_month_summary (month, year)
    )";
    
    if ($conn->query($create_summary)) {
        echo "<p style='color: green;'>✅ Attendance summary table created successfully</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating attendance summary table: " . $conn->error . "</p>";
    }
    
    // Check if students and subjects exist
    echo "<h3>👥 Checking Data Availability...</h3>";
    $students_count = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
    $subjects_count = $conn->query("SELECT COUNT(*) as count FROM subjects")->fetch_assoc()['count'];
    
    echo "<p style='color: green;'>✅ Students in database: $students_count</p>";
    echo "<p style='color: green;'>✅ Subjects in database: $subjects_count</p>";
    
    if ($students_count == 0) {
        echo "<p style='color: orange;'>⚠️ No students found. Please add students first.</p>";
    }
    
    if ($subjects_count == 0) {
        echo "<p style='color: orange;'>⚠️ No subjects found. Please add subjects first.</p>";
    }
    
    echo "<h3>🎯 Setup Complete!</h3>";
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px;'>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ol>";
    echo "<li><a href='manage_attendance.php' style='color: #007bff; text-decoration: none;'>👨‍💼 Go to Admin Attendance</a></li>";
    echo "<li><a href='student_attendance.php' style='color: #28a745; text-decoration: none;'>👤 Test Student Attendance</a></li>";
    echo "<li><a href='admin_dashboard.php' style='color: #6c757d; text-decoration: none;'>🏠 Return to Admin Dashboard</a></li>";
    echo "</ol>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
    echo "<p>Please check your database configuration in config/database.php</p>";
}

echo "<hr>";
echo "<h3>🧹 Fix Attendance Duplicates</h3>";

// Check for duplicates
$duplicate_check = $conn->query("SELECT s.name as subject_name, COUNT(*) as count
                               FROM attendance a 
                               JOIN subjects s ON a.subject_id = s.id 
                               GROUP BY a.subject_id, s.name 
                               HAVING COUNT(*) > 1
                               ORDER BY s.name");

if ($duplicate_check->num_rows > 0) {
    echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 5px; margin-bottom: 20px;'>";
    echo "<strong>⚠️ Duplicates Found:</strong><br>";
    while ($row = $duplicate_check->fetch_assoc()) {
        echo "- " . $row['subject_name'] . ": " . $row['count'] . " records<br>";
    }
    echo "</div>";

    if (isset($_GET['fix_duplicates'])) {
        echo "<h4>🔄 Fixing duplicates...</h4>";

        // Fix duplicates for each subject
            $subjects_with_duplicates = $conn->query("SELECT a.subject_id, s.name as subject_name, COUNT(*) as count
                                                  FROM attendance a 
                                                  JOIN subjects s ON a.subject_id = s.id 
                                                  GROUP BY a.subject_id, s.name 
                                                  HAVING COUNT(*) > 1
                                                  ORDER BY s.name");

        $total_deleted = 0;
        while ($subject = $subjects_with_duplicates->fetch_assoc()) {
            $subject_id = $subject['subject_id'];
            $subject_name = $subject['subject_name'];

            // Keep only most recent record
            $delete_sql = "DELETE FROM attendance 
                          WHERE subject_id = ? 
                          AND id NOT IN (
                              SELECT MAX(id) 
                              FROM attendance 
                              WHERE subject_id = ? 
                              GROUP BY subject_id
                          )";

            $stmt = $conn->prepare($delete_sql);
            $stmt->bind_param("ii", $subject_id, $subject_id);
            $stmt->execute();

            $deleted = $stmt->affected_rows;
            $total_deleted += $deleted;
            echo "<p style='color: green;'>✅ Fixed $subject_name: deleted $deleted duplicate records</p>";
        }

        echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<strong>🎉 Fix Complete!</strong><br>";
        echo "Total duplicates deleted: $total_deleted<br>";
        echo "<a href='student_attendance_optimized.php' style='color: #007bff; text-decoration: none;'>👤 Check Student View</a>";
        echo "</div>";

    } else {
        echo "<div style='text-align: center; margin: 20px 0;'>";
        echo "<a href='setup_attendance.php?fix_duplicates=1' style='background: #dc3545; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-size: 1.2rem;'>🗑️ Fix All Duplicates Now</a>";
        echo "</div>";
    }
} else {
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<strong>✅ No Duplicates Found!</strong><br>";
    echo "All subjects have only one record each.";
    echo "</div>";
}
?>
