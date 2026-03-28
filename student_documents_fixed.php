<?php
// Start session first
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/functions.php';
require_once 'config/database.php';

// Check student login
if (!isset($_SESSION['student_id'])) {
    header('Location: student_login.php');
    exit;
}

$student_id = $_SESSION['student_id'];
$success = '';
$error = '';

// Initialize database connection
try {
    $db = new Database();
    $conn = $db->getConnection();
} catch (Exception $e) {
    $error = 'Database connection failed. Please try again.';
}

// Handle document deletion
if (isset($_GET['delete_doc']) && is_numeric($_GET['delete_doc']) && $conn) {
    $document_id = $_GET['delete_doc'];
    
    // Get file path before deleting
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
            // Delete physical file
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            $success = 'Document deleted successfully!';
        } else {
            $error = 'Error deleting document';
        }
    }
}

// Handle document upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['document']) && $conn) {
    $document_type = $_POST['document_type'];
    
    if (empty($document_type)) {
        $error = 'Please select a document type';
    } else {
        $file = $_FILES['document'];
        
        if ($file['error'] === UPLOAD_ERR_OK) {
            $file_name = $file['name'];
            $file_tmp = $file['tmp_name'];
            $file_size = $file['size'];
            
            // Check if PDF
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            if ($file_ext != 'pdf') {
                $error = 'Only PDF files are allowed';
            } else {
                // Create uploads directory if not exists
                $upload_dir = 'uploads/student_documents/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Generate unique filename
                $unique_name = $student_id . '_' . $document_type . '_' . time() . '.pdf';
                $file_path = $upload_dir . $unique_name;
                
                // Move uploaded file
                if (move_uploaded_file($file_tmp, $file_path)) {
                    // Insert into database
                    $sql = "INSERT INTO student_documents (student_id, document_type, document_name, file_path, file_size) VALUES (?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("isssi", $student_id, $document_type, $file_name, $file_path, $file_size);
                    
                    if ($stmt->execute()) {
                        $success = 'Document uploaded successfully!';
                    } else {
                        $error = 'Error saving document to database';
                        unlink($file_path); // Remove uploaded file
                    }
                } else {
                    $error = 'Error uploading file';
                }
            }
        } else {
            $error = 'Error uploading file';
        }
    }
}

// Get student's uploaded documents
$documents = [];
if ($conn) {
    $sql = "SELECT * FROM student_documents WHERE student_id = ? ORDER BY upload_date DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $documents[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Documents - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .upload-area {
            border: 2px dashed #007bff;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            background: #f8f9fa;
            margin: 20px 0;
            transition: all 0.3s ease;
        }
        .upload-area:hover {
            border-color: #0056b3;
            background: #e3f2fd;
        }
        .document-list {
            margin-top: 30px;
        }
        .document-item {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .document-info {
            flex: 1;
        }
        .document-actions {
            display: flex;
            gap: 10px;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-pending { background: #ffc107; color: #856404; }
        .status-approved { background: #28a745; color: white; }
        .status-rejected { background: #dc3545; color: white; }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📋 My Documents</h1>
            <p>Upload and manage your documents</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="student_dashboard_working.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="student_result.php" class="btn btn-success">📊 My Results</a></li>
                <li><a href="student_documents_fixed.php" class="btn btn-info">📋 My Documents</a></li>
                <li><a href="generate_result_pdf_compact.php" class="btn btn-warning">📥 Download PDF</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <?php if ($error): ?>
            <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h2>📤 Upload New Document</h2>
            </div>
            
            <?php if (!$conn): ?>
                <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    Database connection failed. Please try again later.
                </div>
            <?php else: ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="document_type">📄 Document Type:</label>
                        <select id="document_type" name="document_type" class="form-control" required>
                            <option value="">-- Select Document Type --</option>
                            <option value="aadhar_card">Aadhar Card</option>
                            <option value="student_id">Student ID Card</option>
                            <option value="birth_certificate">Birth Certificate</option>
                            <option value="passport_photo">Passport Size Photo</option>
                            <option value="address_proof">Address Proof</option>
                            <option value="other">Other Documents</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="document">📁 Upload Document (PDF only):</label>
                        <div class="upload-area">
                            <input type="file" id="document" name="document" class="form-control" accept=".pdf" required>
                            <p style="margin-top: 10px; color: #6c757d;">
                                📋 Only PDF files are allowed<br>
                                📊 Maximum file size: 5MB<br>
                                💡 Make sure your document is clear and readable
                            </p>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">📤 Upload Document</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <div class="card document-list">
            <div class="card-header">
                <h2>📋 My Uploaded Documents</h2>
            </div>
            
            <?php if (empty($documents)): ?>
                <div style="text-align: center; color: #6c757d; padding: 40px;">
                    <p>No documents uploaded yet. Upload your first document above.</p>
                </div>
            <?php else: ?>
                <?php foreach ($documents as $doc): ?>
                    <div class="document-item">
                        <div class="document-info">
                            <h4><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $doc['document_type']))); ?></h4>
                            <p><strong>File:</strong> <?php echo htmlspecialchars($doc['document_name']); ?></p>
                            <p><strong>Size:</strong> <?php echo round($doc['file_size'] / 1024, 2); ?> KB</p>
                            <p><strong>Uploaded:</strong> <?php echo date('d M Y, h:i A', strtotime($doc['upload_date'])); ?></p>
                            <span class="status-badge status-<?php echo $doc['status']; ?>">
                                <?php echo ucfirst($doc['status']); ?>
                            </span>
                        </div>
                        <div class="document-actions">
                            <a href="pdf_download.php?file=<?php echo urlencode($doc['file_path']); ?>" class="btn btn-sm btn-primary">📄 Open PDF</a>
                            <a href="<?php echo $doc['file_path']; ?>" download class="btn btn-sm btn-secondary">⬇️ Download</a>
                            <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $doc['id']; ?>, '<?php echo htmlspecialchars($doc['document_name']); ?>')" class="btn btn-sm btn-danger">🗑️ Delete</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function confirmDelete(docId, docName) {
            if (confirm('Are you sure you want to delete "' + docName + '"?\n\nThis action cannot be undone.')) {
                window.location.href = 'student_documents_fixed.php?delete_doc=' + docId;
            }
        }
    </script>
</body>
</html>
