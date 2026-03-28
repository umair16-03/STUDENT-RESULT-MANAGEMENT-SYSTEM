<?php
require_once 'config/database.php';

echo "<h2>🔧 Setting up Student Documents System</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<p>✅ Database connection successful!</p>";
    
    // Create student_documents table
    $create_documents_sql = "CREATE TABLE IF NOT EXISTS student_documents (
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
    
    if ($conn->query($create_documents_sql)) {
        echo "<p style='color: green;'>✅ student_documents table created successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating student_documents table: " . $conn->error . "</p>";
    }
    
    // Create document_types table
    $create_types_sql = "CREATE TABLE IF NOT EXISTS document_types (
        id INT AUTO_INCREMENT PRIMARY KEY,
        document_type VARCHAR(50) UNIQUE NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($create_types_sql)) {
        echo "<p style='color: green;'>✅ document_types table created successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating document_types table: " . $conn->error . "</p>";
    }
    
    // Insert document types
    $insert_types_sql = "INSERT IGNORE INTO document_types (document_type, description) VALUES 
        ('aadhar_card', 'Aadhar Card'),
        ('student_id', 'Student ID Card'),
        ('birth_certificate', 'Birth Certificate'),
        ('passport_photo', 'Passport Size Photo'),
        ('address_proof', 'Address Proof'),
        ('other', 'Other Documents')";
    
    if ($conn->query($insert_types_sql)) {
        echo "<p style='color: green;'>✅ Document types inserted successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Error inserting document types: " . $conn->error . "</p>";
    }
    
    // Create uploads directory
    $upload_dir = 'uploads/student_documents/';
    if (!file_exists($upload_dir)) {
        if (mkdir($upload_dir, 0777, true)) {
            echo "<p style='color: green;'>✅ Uploads directory created successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Error creating uploads directory</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ Uploads directory already exists!</p>";
    }
    
    // Check tables
    echo "<h3>📊 Database Tables Status:</h3>";
    
    $tables = ['students', 'student_documents', 'document_types'];
    foreach ($tables as $table) {
        $check = $conn->query("SHOW TABLES LIKE '$table'");
        if ($check->num_rows > 0) {
            echo "<p style='color: green;'>✅ Table '$table' exists</p>";
            
            // Show table structure
            $result = $conn->query("DESCRIBE $table");
            echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
            echo "<tr style='background: #f0f0f0;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
            
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['Field'] . "</td>";
                echo "<td>" . $row['Type'] . "</td>";
                echo "<td>" . $row['Null'] . "</td>";
                echo "<td>" . $row['Key'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color: red;'>❌ Table '$table' does not exist</p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>🎯 Next Steps:</h3>";
    echo "<ol>";
    echo "<li><a href='student_documents.php' style='color: #007bff;'>Test Student Document Upload</a></li>";
    echo "<li><a href='manage_student_documents.php' style='color: #007bff;'>Test Admin Document Management</a></li>";
    echo "<li><a href='admin_dashboard.php' style='color: #007bff;'>Go to Admin Dashboard</a></li>";
    echo "<li><a href='student_result.php' style='color: #007bff;'>Go to Student Portal</a></li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>
