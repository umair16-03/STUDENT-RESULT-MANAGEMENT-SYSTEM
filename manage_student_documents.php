<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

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
    } else {
        $error = 'Error updating document status';
    }
}

// Get all student documents
$documents = [];
$sql = "SELECT sd.*, s.name as student_name, s.roll_number, s.class 
        FROM student_documents sd 
        JOIN students s ON sd.student_id = s.id 
        ORDER BY sd.upload_date DESC";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    $documents[] = $row;
}

// Filter by status if specified
$status_filter = $_GET['status'] ?? '';
if ($status_filter && $status_filter != 'all') {
    $documents = array_filter($documents, function($doc) use ($status_filter) {
        return $doc['status'] == $status_filter;
    });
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
        .student-info {
            background: #e9ecef;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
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
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #dee2e6;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #007bff;
        }
        .stat-label {
            color: #6c757d;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📋 Manage Student Documents</h1>
            <p>Review and approve student document uploads</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-secondary">🏠 Dashboard</a></li>
                <li><a href="manage_students.php" class="btn btn-primary">👥 Manage Students</a></li>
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

        <!-- Statistics -->
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($documents); ?></div>
                <div class="stat-label">Total Documents</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($documents, function($d) { return $d['status'] == 'pending'; })); ?></div>
                <div class="stat-label">Pending Review</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($documents, function($d) { return $d['status'] == 'approved'; })); ?></div>
                <div class="stat-label">Approved</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($documents, function($d) { return $d['status'] == 'rejected'; })); ?></div>
                <div class="stat-label">Rejected</div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <h3>🔍 Filter Documents</h3>
            <form method="GET">
                <div style="display: flex; gap: 15px; align-items: center;">
                    <label for="status">Status:</label>
                    <select id="status" name="status" class="form-control" style="width: 200px;">
                        <option value="all">All Documents</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="manage_student_documents.php" class="btn btn-secondary">Clear</a>
                </div>
            </form>
        </div>

        <!-- Documents Grid -->
        <div class="document-grid">
            <?php if (empty($documents)): ?>
                <div style="grid-column: 1/-1; text-align: center; color: #6c757d; padding: 40px;">
                    <p>No documents found matching the current filter.</p>
                </div>
            <?php else: ?>
                <?php foreach ($documents as $doc): ?>
                    <div class="document-card">
                        <div class="student-info">
                            <strong>👤 <?php echo htmlspecialchars($doc['student_name']); ?></strong><br>
                            📊 Class: <?php echo htmlspecialchars($doc['class']); ?> | 
                            🎯 Roll: <?php echo htmlspecialchars($doc['roll_number']); ?>
                        </div>
                        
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
                            <a href="pdf_download.php?file=<?php echo urlencode($doc['file_path']); ?>" class="btn btn-sm btn-primary">� Open PDF</a>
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
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
