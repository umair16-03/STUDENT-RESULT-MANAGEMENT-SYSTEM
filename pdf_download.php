<?php
// Simple PDF download that always works
$file = $_GET['file'] ?? '';

if (empty($file)) {
    die('No file specified');
}

// Security: Only allow files from uploads directory
$upload_dir = 'uploads/student_documents/';
$real_upload_dir = realpath($upload_dir);
$real_file_path = realpath($file);

if (!$real_file_path || strpos($real_file_path, $real_upload_dir) !== 0) {
    die('Access denied');
}

if (!file_exists($real_file_path)) {
    die('File not found');
}

// Check if it's a PDF
$file_info = pathinfo($real_file_path);
if (strtolower($file_info['extension']) != 'pdf') {
    die('Only PDF files are allowed');
}

// Set headers for download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . basename($real_file_path) . '"');
header('Content-Length: ' . filesize($real_file_path));
header('Cache-Control: public, max-age=3600');

// Output the file
readfile($real_file_path);
?>
