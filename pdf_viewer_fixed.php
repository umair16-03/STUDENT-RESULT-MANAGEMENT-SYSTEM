<?php
// Enhanced PDF Viewer with comprehensive error handling
$file = $_GET['file'] ?? '';

if (empty($file)) {
    header('Content-Type: text/html');
    echo '<html><body style="font-family: Arial; text-align: center; margin-top: 50px;">';
    echo '<h2 style="color: red;">❌ Error: No file specified</h2>';
    echo '<p>Please provide a file path.</p>';
    echo '<a href="javascript:history.back()" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Go Back</a>';
    echo '</body></html>';
    exit;
}

// Security: Only allow files from uploads directory
$upload_dir = 'uploads/student_documents/';
$real_upload_dir = realpath($upload_dir);

if (!$real_upload_dir) {
    header('Content-Type: text/html');
    echo '<html><body style="font-family: Arial; text-align: center; margin-top: 50px;">';
    echo '<h2 style="color: red;">❌ Error: Upload directory not found</h2>';
    echo '<p>The uploads directory does not exist.</p>';
    echo '<a href="javascript:history.back()" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Go Back</a>';
    echo '</body></html>';
    exit;
}

$real_file_path = realpath($file);

// Check if file is within uploads directory
if (!$real_file_path || strpos($real_file_path, $real_upload_dir) !== 0) {
    header('Content-Type: text/html');
    echo '<html><body style="font-family: Arial; text-align: center; margin-top: 50px;">';
    echo '<h2 style="color: red;">❌ Error: Access denied</h2>';
    echo '<p>You can only access files from the uploads directory.</p>';
    echo '<p><strong>Requested:</strong> ' . htmlspecialchars($file) . '</p>';
    echo '<p><strong>Allowed:</strong> ' . htmlspecialchars($real_upload_dir) . '</p>';
    echo '<a href="javascript:history.back()" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Go Back</a>';
    echo '</body></html>';
    exit;
}

// Check if file exists
if (!file_exists($real_file_path)) {
    header('Content-Type: text/html');
    echo '<html><body style="font-family: Arial; text-align: center; margin-top: 50px;">';
    echo '<h2 style="color: red;">❌ Error: File not found</h2>';
    echo '<p>The requested file does not exist.</p>';
    echo '<p><strong>File:</strong> ' . htmlspecialchars($file) . '</p>';
    echo '<p><strong>Real path:</strong> ' . htmlspecialchars($real_file_path) . '</p>';
    echo '<a href="javascript:history.back()" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Go Back</a>';
    echo '</body></html>';
    exit;
}

// Check if it's a PDF file
$file_info = pathinfo($real_file_path);
if (strtolower($file_info['extension']) != 'pdf') {
    header('Content-Type: text/html');
    echo '<html><body style="font-family: Arial; text-align: center; margin-top: 50px;">';
    echo '<h2 style="color: red;">❌ Error: Not a PDF file</h2>';
    echo '<p>Only PDF files can be viewed.</p>';
    echo '<p><strong>File type:</strong> ' . htmlspecialchars($file_info['extension']) . '</p>';
    echo '<a href="javascript:history.back()" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Go Back</a>';
    echo '</body></html>';
    exit;
}

// Check file size
$file_size = filesize($real_file_path);
if ($file_size === false || $file_size == 0) {
    header('Content-Type: text/html');
    echo '<html><body style="font-family: Arial; text-align: center; margin-top: 50px;">';
    echo '<h2 style="color: red;">❌ Error: Empty or corrupted file</h2>';
    echo '<p>The file is empty or cannot be read.</p>';
    echo '<p><strong>File size:</strong> ' . $file_size . ' bytes</p>';
    echo '<a href="javascript:history.back()" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Go Back</a>';
    echo '</body></html>';
    exit;
}

// Try to serve the PDF
try {
    // Clear any previous output
    if (ob_get_level()) {
        ob_end_clean();
    }
    
    // Set headers for PDF viewing
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . basename($real_file_path) . '"');
    header('Content-Length: ' . $file_size);
    header('Cache-Control: public, max-age=3600');
    header('Pragma: public');
    header('Expires: 0');
    
    // Output the file
    $handle = fopen($real_file_path, 'rb');
    if ($handle) {
        while (!feof($handle)) {
            echo fread($handle, 8192);
            flush();
        }
        fclose($handle);
        exit;
    } else {
        throw new Exception('Cannot open file for reading');
    }
    
} catch (Exception $e) {
    header('Content-Type: text/html');
    echo '<html><body style="font-family: Arial; text-align: center; margin-top: 50px;">';
    echo '<h2 style="color: red;">❌ Error: Cannot read file</h2>';
    echo '<p>The file could not be read.</p>';
    echo '<p><strong>Error:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<a href="' . $file . '" download style="background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;">⬇️ Download Instead</a>';
    echo '<a href="javascript:history.back()" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;">Go Back</a>';
    echo '</body></html>';
    exit;
}
?>
