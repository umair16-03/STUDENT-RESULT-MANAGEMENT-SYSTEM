<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$file_path = $_GET['file'] ?? '';
$file_name = $_GET['name'] ?? 'document';

if (empty($file_path) || !file_exists($file_path)) {
    die('File not found');
}

$file_extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));

if ($file_extension == 'pdf') {
    // For PDF files, display inline
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . $file_name . '"');
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    readfile($file_path);
} else {
    // For other files, let browser handle
    $mime_types = [
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'txt' => 'text/plain'
    ];
    
    $content_type = $mime_types[$file_extension] ?? 'application/octet-stream';
    header('Content-Type: ' . $content_type);
    header('Content-Disposition: inline; filename="' . $file_name . '"');
    readfile($file_path);
}
?>
