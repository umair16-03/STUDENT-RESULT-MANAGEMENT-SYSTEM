<?php
echo "<h2>🔍 Document Delete Debug Tool</h2>";

// Test 1: Check if student is logged in
echo "<h3>🔐 Session Check:</h3>";
session_start();
if (isset($_SESSION['student_id'])) {
    echo "<p style='color: green;'>✅ Student logged in (ID: " . $_SESSION['student_id'] . ")</p>";
    $student_id = $_SESSION['student_id'];
} else {
    echo "<p style='color: red;'>❌ No student session found</p>";
    echo "<p><a href='student_login.php'>Please login first</a></p>";
    exit;
}

// Test 2: Check database connection
echo "<h3>🗄️ Database Connection:</h3>";
try {
    require_once 'config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    echo "<p style='color: green;'>✅ Database connected successfully</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
    exit;
}

// Test 3: Check student_documents table
echo "<h3>📋 Student Documents Table Check:</h3>";
$result = $conn->query("SHOW TABLES LIKE 'student_documents'");
if ($result->num_rows > 0) {
    echo "<p style='color: green;'>✅ Student documents table exists</p>";
    
    // Show table structure
    $structure = $conn->query("DESCRIBE student_documents");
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
    echo "<p style='color: red;'>❌ Student documents table missing</p>";
}

// Test 4: Check student's documents
echo "<h3>📁 Student's Documents:</h3>";
$docs_sql = "SELECT id, document_type, document_name, file_path, status FROM student_documents WHERE student_id = ?";
$stmt = $conn->prepare($docs_sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<p style='color: green;'>✅ Found " . $result->num_rows . " documents:</p>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Type</th><th>Name</th><th>File Path</th><th>Status</th><th>File Exists?</th><th>Test Delete</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        $file_exists = file_exists($row['file_path']);
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['document_type']) . "</td>";
        echo "<td>" . htmlspecialchars($row['document_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['file_path']) . "</td>";
        echo "<td>" . htmlspecialchars($row['status']) . "</td>";
        echo "<td style='color: " . ($file_exists ? 'green' : 'red') . ";'>" . ($file_exists ? '✅ Yes' : '❌ No') . "</td>";
        echo "<td><a href='javascript:void(0)' onclick='testDelete(" . $row['id'] . ", \"" . htmlspecialchars($row['document_name']) . "\")' style='color: red;'>🗑️ Test</a></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: orange;'>⚠️ No documents found for this student</p>";
}

// Test 5: Check uploads directory
echo "<h3>📁 Uploads Directory Check:</h3>";
$upload_dir = 'uploads/student_documents/';
if (file_exists($upload_dir)) {
    echo "<p style='color: green;'>✅ Uploads directory exists</p>";
    if (is_writable($upload_dir)) {
        echo "<p style='color: green;'>✅ Uploads directory is writable</p>";
    } else {
        echo "<p style='color: red;'>❌ Uploads directory is not writable</p>";
    }
    
    // List files
    $files = scandir($upload_dir);
    if (count($files) > 2) {
        echo "<p style='color: green;'>✅ Files in directory:</p>";
        echo "<ul>";
        foreach ($files as $file) {
            if ($file != '.' && $file != '..') {
                echo "<li>" . htmlspecialchars($file) . " (" . round(filesize($upload_dir . $file) / 1024, 2) . " KB)</li>";
            }
        }
        echo "</ul>";
    }
} else {
    echo "<p style='color: red;'>❌ Uploads directory does not exist</p>";
    if (mkdir($upload_dir, 0777, true)) {
        echo "<p style='color: green;'>✅ Created uploads directory</p>";
    }
}

// Test 6: Simulate delete operation
echo "<h3>🧪 Delete Operation Test:</h3>";
if (isset($_GET['test_delete']) && is_numeric($_GET['test_delete'])) {
    $document_id = $_GET['test_delete'];
    
    echo "<p>Testing delete for document ID: " . $document_id . "</p>";
    
    // Get file path first
    $get_file_sql = "SELECT file_path FROM student_documents WHERE id = ? AND student_id = ?";
    $stmt = $conn->prepare($get_file_sql);
    $stmt->bind_param("ii", $document_id, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $file_path = $result->fetch_assoc()['file_path'];
        echo "<p style='color: green;'>✅ Document found: " . htmlspecialchars($file_path) . "</p>";
        
        // Test delete (without actually deleting)
        echo "<p style='color: blue;'>ℹ️ Delete operation would:</p>";
        echo "<ul>";
        echo "<li>Delete database record for document ID " . $document_id . "</li>";
        echo "<li>Delete physical file: " . htmlspecialchars($file_path) . "</li>";
        echo "<li>File exists: " . (file_exists($file_path) ? 'Yes' : 'No') . "</li>";
        echo "</ul>";
        
        echo "<p><a href='?test_delete=" . $document_id . "&confirm=1' style='background: red; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🗑️ Actually Delete This Document</a></p>";
        
    } else {
        echo "<p style='color: red;'>❌ Document not found or doesn't belong to this student</p>";
    }
}

if (isset($_GET['confirm']) && $_GET['confirm'] == 1) {
    $document_id = $_GET['test_delete'];
    
    // Get file path
    $get_file_sql = "SELECT file_path FROM student_documents WHERE id = ? AND student_id = ?";
    $stmt = $conn->prepare($get_file_sql);
    $stmt->bind_param("ii", $document_id, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $file_path = $result->fetch_assoc()['file_path'];
        
        // Delete from database
        $delete_sql = "DELETE FROM student_documents WHERE id = ? AND student_id = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param("ii", $document_id, $student_id);
        
        if ($stmt->execute()) {
            echo "<p style='color: green;'>✅ Database record deleted successfully</p>";
            
            // Delete physical file
            if (file_exists($file_path)) {
                if (unlink($file_path)) {
                    echo "<p style='color: green;'>✅ Physical file deleted successfully</p>";
                } else {
                    echo "<p style='color: orange;'>⚠️ Database record deleted but file deletion failed</p>";
                }
            } else {
                echo "<p style='color: blue;'>ℹ️ File didn't exist, only database record deleted</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Database deletion failed: " . $conn->error . "</p>";
        }
    }
}

echo "<hr>";
echo "<h3>🎯 Quick Actions:</h3>";
echo "<p><a href='student_documents.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📋 Student Documents</a></p>";
echo "<p><a href='student_result.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📊 Student Portal</a></p>";
echo "<p><a href='logout.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🚪 Logout</a></p>";
?>

<script>
function testDelete(docId, docName) {
    if (confirm('Test delete operation for "' + docName + '" (ID: ' + docId + ')?\n\nThis will show what would happen during deletion.')) {
        window.location.href = '?test_delete=' + docId;
    }
}
</script>
