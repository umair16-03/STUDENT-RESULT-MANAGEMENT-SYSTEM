<?php
echo "<h2>🔍 Attendance System Debug Tool</h2>";

// Test 1: Check if attendance tables exist
echo "<h3>🗄️ Database Tables Check:</h3>";
try {
    require_once 'config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    echo "<p style='color: green;'>✅ Database connected successfully</p>";
    
    // Check attendance table
    $result = $conn->query("SHOW TABLES LIKE 'attendance'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✅ Attendance table exists</p>";
        
        // Show table structure
        $structure = $conn->query("DESCRIBE attendance");
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr style='background: #f0f0f0;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
        while ($row = $structure->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['Field'] . "</td>";
            echo "<td>" . $row['Type'] . "</td>";
            echo "<td>" . $row['Null'] . "</td>";
            echo "<td>" . $row['Key'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>❌ Attendance table missing</p>";
        echo "<p>Creating attendance table...</p>";
        
        $create_table = "CREATE TABLE IF NOT EXISTS attendance (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            subject_id INT NOT NULL,
            class VARCHAR(20) NOT NULL,
            date DATE NOT NULL,
            status ENUM('present', 'absent', 'late') NOT NULL DEFAULT 'present',
            remarks TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
            INDEX idx_student_attendance (student_id),
            INDEX idx_subject_attendance (subject_id),
            INDEX idx_date_attendance (date),
            INDEX idx_class_attendance (class),
            UNIQUE KEY unique_attendance (student_id, subject_id, date)
        )";
        
        if ($conn->query($create_table)) {
            echo "<p style='color: green;'>✅ Attendance table created successfully</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create attendance table: " . $conn->error . "</p>";
        }
    }
    
    // Check attendance_summary table
    $result = $conn->query("SHOW TABLES LIKE 'attendance_summary'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✅ Attendance summary table exists</p>";
    } else {
        echo "<p style='color: red;'>❌ Attendance summary table missing</p>";
        echo "<p>Creating attendance summary table...</p>";
        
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
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
            INDEX idx_student_summary (student_id),
            INDEX idx_subject_summary (subject_id),
            INDEX idx_month_summary (month, year),
            UNIQUE KEY unique_summary (student_id, subject_id, month, year)
        )";
        
        if ($conn->query($create_summary)) {
            echo "<p style='color: green;'>✅ Attendance summary table created successfully</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create attendance summary table: " . $conn->error . "</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

// Test 2: Check if required files exist
echo "<h3>📁 File Check:</h3>";
$required_files = [
    'manage_attendance.php',
    'student_attendance.php',
    'create_attendance_tables.sql'
];

foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✅ $file exists</p>";
    } else {
        echo "<p style='color: red;'>❌ $file missing</p>";
    }
}

// Test 3: Check if students and subjects tables have data
echo "<h3>👥 Data Check:</h3>";
try {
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
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Data check error: " . $e->getMessage() . "</p>";
}

// Test 4: Check session
echo "<h3>🔐 Session Check:</h3>";
session_start();
if (isset($_SESSION['admin_id'])) {
    echo "<p style='color: green;'>✅ Admin session active (ID: " . $_SESSION['admin_id'] . ")</p>";
} else {
    echo "<p style='color: red;'>❌ No admin session found</p>";
    echo "<p><a href='admin_login.php'>Please login as admin</a></p>";
}

echo "<hr>";
echo "<h3>🎯 Quick Actions:</h3>";
echo "<p><a href='create_attendance_tables.sql' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🗄️ Create Tables</a></p>";
echo "<p><a href='manage_attendance.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>👨‍💼 Admin Attendance</a></p>";
echo "<p><a href='student_attendance.php' style='background: #17a2b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>👤 Student Attendance</a></p>";
echo "<p><a href='admin_dashboard.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🏠 Admin Dashboard</a></p>";

echo "<h3>🔧 Common Issues & Solutions:</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
echo "<h4>❌ Table Missing Error:</h4>";
echo "<p><strong>Solution:</strong> Run the SQL script to create attendance tables</p>";
echo "<h4>❌ Session Error:</h4>";
echo "<p><strong>Solution:</strong> Login as admin first</p>";
echo "<h4>❌ No Data Error:</h4>";
echo "<p><strong>Solution:</strong> Add students and subjects first</p>";
echo "</div>";
?>
