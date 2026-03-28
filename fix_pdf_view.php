<?php
echo "<h2>🔧 PDF View Fix Tool</h2>";

// Check uploads directory
$upload_dir = 'uploads/student_documents/';
echo "<h3>📁 Upload Directory Check:</h3>";

if (file_exists($upload_dir)) {
    echo "<p style='color: green;'>✅ Upload directory exists: " . realpath($upload_dir) . "</p>";
    
    if (is_readable($upload_dir)) {
        echo "<p style='color: green;'>✅ Upload directory is readable</p>";
    } else {
        echo "<p style='color: red;'>❌ Upload directory is not readable</p>";
    }
    
    // List files in directory
    $files = scandir($upload_dir);
    if ($files && count($files) > 2) {
        echo "<p style='color: green;'>✅ Files found in upload directory:</p>";
        echo "<ul>";
        foreach ($files as $file) {
            if ($file != '.' && $file != '..') {
                $file_path = $upload_dir . $file;
                echo "<li>";
                echo htmlspecialchars($file) . " (" . round(filesize($file_path) / 1024, 2) . " KB)";
                echo " <a href='$file_path' target='_blank' style='margin-left: 10px; color: #007bff;'>👁️ View</a>";
                echo " <a href='$file_path' download style='margin-left: 5px; color: #28a745;'>⬇️ Download</a>";
                echo "</li>";
            }
        }
        echo "</ul>";
    } else {
        echo "<p style='color: orange;'>⚠️ No files found in upload directory</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Upload directory does not exist</p>";
    if (mkdir($upload_dir, 0777, true)) {
        echo "<p style='color: green;'>✅ Created upload directory</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to create upload directory</p>";
    }
}

// Check database for uploaded documents
echo "<h3>🗄️ Database Documents Check:</h3>";
try {
    require_once 'config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    
    $result = $conn->query("SELECT * FROM student_documents LIMIT 10");
    if ($result && $result->num_rows > 0) {
        echo "<p style='color: green;'>✅ Documents found in database:</p>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Student ID</th><th>Document Type</th><th>File Name</th><th>File Path</th><th>File Exists?</th><th>Actions</th></tr>";
        
        while ($row = $result->fetch_assoc()) {
            $file_exists = file_exists($row['file_path']);
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['student_id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['document_type']) . "</td>";
            echo "<td>" . htmlspecialchars($row['document_name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['file_path']) . "</td>";
            echo "<td style='color: " . ($file_exists ? 'green' : 'red') . ";'>" . ($file_exists ? '✅ Yes' : '❌ No') . "</td>";
            echo "<td>";
            if ($file_exists) {
                echo "<a href='" . $row['file_path'] . "' target='_blank' style='color: #007bff;'>👁️ View</a> ";
                echo "<a href='" . $row['file_path'] . "' download style='color: #28a745;'>⬇️ Download</a>";
            } else {
                echo "<span style='color: red;'>File Missing</span>";
            }
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No documents found in database</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

// Create a simple PDF viewer
echo "<h3>📄 Simple PDF Viewer Test:</h3>";
echo "<p>If you have a PDF file, you can test it here:</p>";
?>
<form method="POST" enctype="multipart/form-data">
    <div style="margin: 10px 0;">
        <label>Select PDF file to test:</label>
        <input type="file" name="test_pdf" accept=".pdf" required>
    </div>
    <button type="submit" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">Test PDF</button>
</form>

<?php
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['test_pdf'])) {
    $file = $_FILES['test_pdf'];
    if ($file['error'] === UPLOAD_ERR_OK) {
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($file_ext == 'pdf') {
            $test_dir = 'uploads/test/';
            if (!file_exists($test_dir)) {
                mkdir($test_dir, 0777, true);
            }
            
            $test_file = $test_dir . 'test_' . time() . '.pdf';
            if (move_uploaded_file($file['tmp_name'], $test_file)) {
                echo "<p style='color: green;'>✅ Test PDF uploaded successfully!</p>";
                echo "<p><a href='$test_file' target='_blank' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>👁️ View Test PDF</a></p>";
                echo "<p><a href='$test_file' download style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>⬇️ Download Test PDF</a></p>";
            } else {
                echo "<p style='color: red;'>❌ Failed to move test PDF</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Only PDF files allowed</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Upload error: " . $file['error'] . "</p>";
    }
}

echo "<hr>";
echo "<h3>🎯 Common PDF View Issues & Solutions:</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
echo "<h4>❌ Issue 1: File Path Problems</h4>";
echo "<p><strong>Solution:</strong> Check if file paths in database match actual file locations</p>";
echo "<h4>❌ Issue 2: File Permissions</h4>";
echo "<p><strong>Solution:</strong> Ensure upload directory has proper read permissions</p>";
echo "<h4>❌ Issue 3: Missing Files</h4>";
echo "<p><strong>Solution:</strong> Files may have been deleted or moved</p>";
echo "<h4>❌ Issue 4: Browser PDF Viewer</h4>";
echo "<p><strong>Solution:</strong> Some browsers block local file viewing, try download instead</p>";
echo "</div>";

echo "<p><a href='student_documents.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📋 Back to Document Upload</a></p>";
?>
