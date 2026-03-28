<?php
echo "<h2>🔍 Quick Error Diagnosis</h2>";

// Test 1: Check database connection
echo "<h3>🗄️ Database Connection:</h3>";
try {
    require_once 'config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    echo "<p style='color: green;'>✅ Database connected successfully</p>";
    
    // Test 2: Check if subjects table exists
    echo "<h3>📚 Subjects Table Check:</h3>";
    $result = $conn->query("SHOW TABLES LIKE 'subjects'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✅ Subjects table exists</p>";
        
        // Check subjects data
        $subjects = $conn->query("SELECT id, name FROM subjects LIMIT 5");
        if ($subjects && $subjects->num_rows > 0) {
            echo "<p style='color: green;'>✅ Subjects data found:</p>";
            echo "<ul>";
            while ($row = $subjects->fetch_assoc()) {
                echo "<li>ID: " . $row['id'] . " - " . htmlspecialchars($row['name']) . "</li>";
            }
            echo "</ul>";
        } else {
            echo "<p style='color: red;'>❌ No subjects data found</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Subjects table missing</p>";
    }
    
    // Test 3: Check if class_subjects table exists
    echo "<h3>📋 Class Subjects Table Check:</h3>";
    $result = $conn->query("SHOW TABLES LIKE 'class_subjects'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✅ Class subjects table exists</p>";
        
        // Check class subjects data
        $class_subjects = $conn->query("SELECT class, COUNT(*) as subject_count FROM class_subjects GROUP BY class LIMIT 5");
        if ($class_subjects && $class_subjects->num_rows > 0) {
            echo "<p style='color: green;'>✅ Class subjects data found:</p>";
            echo "<ul>";
            while ($row = $class_subjects->fetch_assoc()) {
                echo "<li>Class " . htmlspecialchars($row['class']) . " - " . $row['subject_count'] . " subjects</li>";
            }
            echo "</ul>";
        } else {
            echo "<p style='color: red;'>❌ No class subjects data found</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Class subjects table missing</p>";
        echo "<p>Creating class_subjects table...</p>";
        
        $create_table = "CREATE TABLE IF NOT EXISTS class_subjects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            class VARCHAR(20) NOT NULL,
            subject_id INT NOT NULL,
            FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
            UNIQUE KEY unique_class_subject (class, subject_id)
        )";
        
        if ($conn->query($create_table)) {
            echo "<p style='color: green;'>✅ Class subjects table created</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create class subjects table: " . $conn->error . "</p>";
        }
    }
    
    // Test 4: Check if student_documents table exists
    echo "<h3>📁 Student Documents Table Check:</h3>";
    $result = $conn->query("SHOW TABLES LIKE 'student_documents'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✅ Student documents table exists</p>";
    } else {
        echo "<p style='color: red;'>❌ Student documents table missing</p>";
        echo "<p>Creating student_documents table...</p>";
        
        $create_table = "CREATE TABLE IF NOT EXISTS student_documents (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            document_type VARCHAR(50) NOT NULL,
            document_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            file_size INT NOT NULL,
            upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            admin_notes TEXT,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            INDEX idx_student_documents (student_id),
            INDEX idx_document_type (document_type),
            INDEX idx_status (status)
        )";
        
        if ($conn->query($create_table)) {
            echo "<p style='color: green;'>✅ Student documents table created</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create student documents table: " . $conn->error . "</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>🎯 Quick Actions:</h3>";
echo "<p><a href='student_documents_simple.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📋 Test Simple Upload</a></p>";
echo "<p><a href='test_documents.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔍 Full Diagnostics</a></p>";
echo "<p><a href='setup_documents.php' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔧 Setup Documents</a></p>";
echo "<p><a href='student_result.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📊 Student Portal</a></p>";
?>
