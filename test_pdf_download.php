<?php
echo "<h2>🧪 PDF Download Test</h2>";

// Test 1: Check if uploads directory exists
$upload_dir = 'uploads/student_documents/';
echo "<h3>📁 Upload Directory Test:</h3>";

if (file_exists($upload_dir)) {
    echo "<p style='color: green;'>✅ Upload directory exists</p>";
    
    // Test 2: List files
    $files = scandir($upload_dir);
    if ($files && count($files) > 2) {
        echo "<p style='color: green;'>✅ Files found:</p>";
        echo "<ul>";
        foreach ($files as $file) {
            if ($file != '.' && $file != '..') {
                $file_path = $upload_dir . $file;
                echo "<li>";
                echo htmlspecialchars($file) . " (" . round(filesize($file_path) / 1024, 2) . " KB)";
                echo " <a href='pdf_download.php?file=" . urlencode($file_path) . "' style='margin-left: 10px; background: #007bff; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px;'>📄 Test Download</a>";
                echo "</li>";
            }
        }
        echo "</ul>";
    } else {
        echo "<p style='color: orange;'>⚠️ No files found. Let's create a test PDF...</p>";
        
        // Create a simple test PDF
        $test_pdf_content = '%PDF-1.4
1 0 obj
<<
/Type /Catalog
/Pages 2 0 R
>>
endobj

2 0 obj
<<
/Type /Pages
/Kids [3 0 R]
/Count 1
>>
endobj

3 0 obj
<<
/Type /Page
/Parent 2 0 R
/MediaBox [0 0 612 792]
/Contents 4 0 R
/Resources <<
/Font <<
/F1 5 0 R
>>
>>
>>
endobj

4 0 obj
<<
/Length 44
>>
stream
BT
/F1 12 Tf
100 700 Td
(Test PDF Document) Tj
ET
endstream
endobj

5 0 obj
<<
/Type /Font
/Subtype /Type1
/BaseFont /Helvetica
>>
endobj

xref
0 6
0000000000 65535 f 
0000000009 00000 n 
0000000058 00000 n 
0000000115 00000 n 
0000000256 00000 n 
0000000345 00000 n 
trailer
<<
/Size 6
/Root 1 0 R
>>
startxref
425
%%EOF';

        $test_file = $upload_dir . 'test_document.pdf';
        if (file_put_contents($test_file, $test_pdf_content)) {
            echo "<p style='color: green;'>✅ Test PDF created successfully!</p>";
            echo "<p><a href='pdf_download.php?file=" . urlencode($test_file) . "' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📄 Download Test PDF</a></p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create test PDF</p>";
        }
    }
} else {
    echo "<p style='color: red;'>❌ Upload directory does not exist</p>";
    if (mkdir($upload_dir, 0777, true)) {
        echo "<p style='color: green;'>✅ Created upload directory</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to create upload directory</p>";
    }
}

// Test 3: Check database
echo "<h3>🗄️ Database Test:</h3>";
try {
    require_once 'config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    
    $result = $conn->query("SELECT * FROM student_documents LIMIT 5");
    if ($result && $result->num_rows > 0) {
        echo "<p style='color: green;'>✅ Documents in database:</p>";
        echo "<ul>";
        while ($row = $result->fetch_assoc()) {
            echo "<li>";
            echo htmlspecialchars($row['document_type']) . " - " . htmlspecialchars($row['document_name']);
            if (file_exists($row['file_path'])) {
                echo " <a href='pdf_download.php?file=" . urlencode($row['file_path']) . "' style='background: #007bff; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px;'>📄 Download</a>";
            } else {
                echo " <span style='color: red;'>❌ File missing</span>";
            }
            echo "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color: orange;'>⚠️ No documents in database</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>🎯 Quick Links:</h3>";
echo "<p><a href='student_documents.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📋 Student Documents</a></p>";
echo "<p><a href='manage_student_documents.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>👨‍💼 Admin Documents</a></p>";
echo "<p><a href='student_result.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📊 Student Portal</a></p>";
?>
