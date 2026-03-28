<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Get all classes for dropdown
$classes = [];
$classes_sql = "SELECT DISTINCT class FROM students ORDER BY class ASC";
$result = $conn->query($classes_sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row['class'];
    }
}

// Get selected class and student from URL
$selected_class = $_GET['class'] ?? '';
$selected_student_id = $_GET['student_id'] ?? '';

// Get students for selected class
$students = [];
if ($selected_class) {
    $students_sql = "SELECT id, name, roll_number FROM students WHERE class = ? ORDER BY name ASC";
    $stmt = $conn->prepare($students_sql);
    $stmt->bind_param("s", $selected_class);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
}

// Get documents for selected student
$student_documents = [];
$student_info = null;
if ($selected_student_id) {
    // Get student info
    $student_sql = "SELECT id, name, roll_number, class, email FROM students WHERE id = ?";
    $stmt = $conn->prepare($student_sql);
    $stmt->bind_param("i", $selected_student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $student_info = $result->fetch_assoc();
    }
    
    // Get student's documents
    $docs_sql = "SELECT * FROM student_documents WHERE student_id = ? ORDER BY upload_date DESC";
    $stmt = $conn->prepare($docs_sql);
    $stmt->bind_param("i", $selected_student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $student_documents[] = $row;
    }
}

// Handle document status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $document_id = $_POST['document_id'];
    $action = $_POST['action'];
    $admin_notes = $_POST['admin_notes'] ?? '';
    
    if ($action == 'approve') {
        $status = 'approved';
    } elseif ($action == 'reject') {
        $status = 'rejected';
    } else {
        $status = 'pending';
    }
    
    $sql = "UPDATE student_documents SET status = ?, admin_notes = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $status, $admin_notes, $document_id);
    
    if ($stmt->execute()) {
        $success = 'Document status updated successfully!';
        // Refresh to show updated data
        header("Location: manage_student_documents_v2.php?class=" . urlencode($selected_class) . "&student_id=" . urlencode($selected_student_id));
        exit;
    } else {
        $error = 'Error updating document status';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Student Documents - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .filter-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .student-info-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        .student-info-card h3 {
            margin: 0 0 10px 0;
            font-size: 1.5rem;
        }
        .document-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .document-card {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.2s ease;
        }
        .document-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .document-info {
            margin-bottom: 15px;
        }
        .document-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
            margin-bottom: 10px;
        }
        .status-pending { background: #ffc107; color: #856404; }
        .status-approved { background: #28a745; color: white; }
        .status-rejected { background: #dc3545; color: white; }
        .admin-notes {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
            font-style: italic;
            color: #6c757d;
        }
        .btn-sm {
            padding: 8px 15px;
            font-size: 14px;
        }
        .no-documents {
            text-align: center;
            color: #6c757d;
            padding: 40px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .selection-flow {
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
        }
        .selection-flow > div {
            flex: 1;
            min-width: 200px;
        }
        .arrow {
            font-size: 24px;
            color: #007bff;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📋 Manage Student Documents</h1>
            <p>Review and approve student document submissions</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-secondary">🏠 Dashboard</a></li>
                <li><a href="manage_students.php" class="btn btn-primary">👥 Manage Students</a></li>
                <li><a href="manage_student_documents.php" class="btn btn-warning">📋 All Documents</a></li>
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

        <!-- Selection Section -->
        <div class="filter-section">
            <h3>🔍 Select Student to View Documents</h3>
            <div class="selection-flow">
                <div>
                    <label for="class">📚 Select Class:</label>
                    <form method="GET" style="display: flex; gap: 10px; align-items: end;">
                        <select id="class" name="class" class="form-control" onchange="this.form.submit()">
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo htmlspecialchars($class); ?>" <?php echo $selected_class == $class ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                
                <?php if ($selected_class): ?>
                    <div class="arrow">→</div>
                    <div>
                        <label for="student">👤 Select Student:</label>
                        <form method="GET" style="display: flex; gap: 10px; align-items: end;">
                            <input type="hidden" name="class" value="<?php echo htmlspecialchars($selected_class); ?>">
                            <select id="student" name="student_id" class="form-control" onchange="this.form.submit()">
                                <option value="">-- Select Student --</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>" <?php echo $selected_student_id == $student['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($student['name'] . ' (Roll: ' . $student['roll_number'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Student Documents Section -->
        <?php if ($student_info): ?>
            <div class="student-info-card">
                <h3>👤 <?php echo htmlspecialchars($student_info['name']); ?></h3>
                <p>📚 Class: <?php echo htmlspecialchars($student_info['class']); ?> | 🎯 Roll: <?php echo htmlspecialchars($student_info['roll_number']); ?></p>
                <p>📧 Email: <?php echo htmlspecialchars($student_info['email']); ?></p>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>📋 Documents Submitted</h2>
                </div>
                
                <?php if (empty($student_documents)): ?>
                    <div class="no-documents">
                        <h3>📝 No Documents Submitted</h3>
                        <p>This student has not submitted any documents yet.</p>
                    </div>
                <?php else: ?>
                    <div class="document-grid">
                        <?php foreach ($student_documents as $doc): ?>
                            <div class="document-card">
                                <div class="document-info">
                                    <span class="status-badge status-<?php echo $doc['status']; ?>">
                                        <?php echo ucfirst($doc['status']); ?>
                                    </span>
                                    <h4><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $doc['document_type']))); ?></h4>
                                    <p><strong>File:</strong> <?php echo htmlspecialchars($doc['document_name']); ?></p>
                                    <p><strong>Size:</strong> <?php echo round($doc['file_size'] / 1024, 2); ?> KB</p>
                                    <p><strong>Uploaded:</strong> <?php echo date('d M Y, h:i A', strtotime($doc['upload_date'])); ?></p>
                                </div>
                                
                                <?php if ($doc['admin_notes']): ?>
                                    <div class="admin-notes">
                                        <strong>Admin Notes:</strong> <?php echo htmlspecialchars($doc['admin_notes']); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="document-actions">
                                    <a href="pdf_download.php?file=<?php echo urlencode($doc['file_path']); ?>" class="btn btn-sm btn-primary">📄 Open PDF</a>
                                    <a href="<?php echo $doc['file_path']; ?>" download class="btn btn-sm btn-secondary">⬇️ Download</a>
                                    
                                    <?php if ($doc['status'] == 'pending'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="document_id" value="<?php echo $doc['id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-sm btn-success">✅ Approve</button>
                                        </form>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="document_id" value="<?php echo $doc['id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-sm btn-danger">❌ Reject</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($doc['status'] == 'pending'): ?>
                                    <form method="POST" style="margin-top: 10px;">
                                        <input type="hidden" name="document_id" value="<?php echo $doc['id']; ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <div style="display: flex; gap: 10px;">
                                            <input type="text" name="admin_notes" placeholder="Add admin notes (optional)" class="form-control">
                                            <button type="submit" class="btn btn-sm btn-success">✅ Approve</button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php elseif ($selected_class): ?>
            <div class="no-documents">
                <h3>👤 Please Select a Student</h3>
                <p>Select a student from <?php echo htmlspecialchars($selected_class); ?> to view their submitted documents.</p>
            </div>
        <?php else: ?>
            <div class="no-documents">
                <h3>📚 Please Select a Class</h3>
                <p>Select a class first, then choose a student to view their documents.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
