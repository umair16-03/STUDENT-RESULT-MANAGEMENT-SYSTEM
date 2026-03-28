<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$file_path = $_GET['file'] ?? '';
$file_name = $_GET['name'] ?? 'document';

if (empty($file_path) || !file_exists($file_path)) {
    die('File not found');
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>PDF Viewer - <?php echo htmlspecialchars($file_name); ?></title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }
        .viewer-header {
            background: #007bff;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .viewer-header h1 {
            margin: 0;
            font-size: 1.5rem;
        }
        .viewer-header .actions {
            display: flex;
            gap: 10px;
        }
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-download {
            background: #28a745;
            color: white;
        }
        .btn-back {
            background: #6c757d;
            color: white;
        }
        .btn:hover {
            opacity: 0.9;
        }
        .viewer-container {
            width: 100%;
            height: calc(100vh - 70px);
            background: white;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .pdf-embed {
            width: 100%;
            height: 100%;
            border: none;
        }
        .fallback-message {
            text-align: center;
            padding: 50px;
            color: #666;
        }
        .fallback-message h3 {
            color: #007bff;
        }
    </style>
</head>
<body>
    <div class="viewer-header">
        <h1>📄 PDF Viewer</h1>
        <div class="actions">
            <span style="margin-right: 15px;"><?php echo htmlspecialchars($file_name); ?></span>
            <a href="<?php echo htmlspecialchars($file_path); ?>" download class="btn btn-download">⬇️ Download</a>
            <a href="javascript:history.back()" class="btn btn-back">🔙 Back</a>
        </div>
    </div>
    
    <div class="viewer-container">
        <object data="<?php echo htmlspecialchars($file_path); ?>" 
                type="application/pdf" 
                class="pdf-embed"
                internalinstanceid="34">
            <div class="fallback-message">
                <h3>📄 PDF Viewer</h3>
                <p>Your browser doesn't support inline PDF viewing.</p>
                <p>Please use the download button to view this file.</p>
                <br>
                <a href="<?php echo htmlspecialchars($file_path); ?>" download class="btn btn-download">⬇️ Download PDF</a>
            </div>
        </object>
    </div>
</body>
</html>
