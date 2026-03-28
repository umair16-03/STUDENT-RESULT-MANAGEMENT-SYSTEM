<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Handle document deletion
if ($_GET && isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    
    // Get file path before deleting
    $file_sql = "SELECT file_path FROM student_documents WHERE id = ?";
    $stmt = $conn->prepare($file_sql);
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $file_result = $stmt->get_result();
    
    if ($file_result->num_rows > 0) {
        $file_data = $file_result->fetch_assoc();
        $file_path = $file_data['file_path'];
        
        // Delete from database
        $delete_sql = "DELETE FROM student_documents WHERE id = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param("i", $delete_id);
        
        if ($stmt->execute()) {
            // Delete actual file
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            $success = 'Document deleted successfully!';
        } else {
            $error = 'Error deleting document: ' . $conn->error;
        }
    }
}

// Get filter values
$selected_class = $_GET['class'] ?? '';
$selected_student = $_GET['student'] ?? '';

// Get classes
$classes = $conn->query("SELECT DISTINCT class FROM students ORDER BY class")->fetch_all(MYSQLI_ASSOC);

// Build WHERE clause for filtering
$where_conditions = [];
$params = [];

if ($selected_class) {
    $where_conditions[] = "s.class = ?";
    $params[] = $selected_class;
}

if ($selected_student) {
    $where_conditions[] = "sd.student_id = ?";
    $params[] = $selected_student;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get student documents
$documents_sql = "SELECT sd.*, s.name as student_name, s.roll_number, s.class
                 FROM student_documents sd 
                 JOIN students s ON sd.student_id = s.id 
                 $where_clause
                 ORDER BY sd.upload_date DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($documents_sql);
    $stmt->bind_param(str_repeat("i", count($params)), ...$params);
    $stmt->execute();
    $documents = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $documents = $conn->query($documents_sql)->fetch_all(MYSQLI_ASSOC);
}

// Get students for selected class
$students = [];
if ($selected_class) {
    $students = $conn->query("SELECT id, name, roll_number FROM students WHERE class = '$selected_class' ORDER BY name")->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Documents</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📋 Student Documents</h1>
            <p>View and manage student uploaded documents</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard_clean.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="admin_student_documents.php" class="btn btn-warning">📋 Student Documents</a></li>
                <li><a href="manage_students.php" class="btn btn-info">👥 Manage Students</a></li>
                <li><a href="manage_subjects.php" class="btn btn-secondary">📚 Manage Subjects</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <?php if ($success): ?>
            <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Filter Section -->
        <div class="card">
            <div class="card-header">
                <h2>🔍 Filter Documents</h2>
            </div>
            <div style="padding: 20px;">
                <form method="GET">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                        <div class="form-group">
                            <label>📚 Class:</label>
                            <select name="class" class="form-control" onchange="this.form.submit()">
                                <option value="">All Classes</option>
                                <?php foreach($classes as $class): ?>
                                    <option value="<?php echo $class['class']; ?>" <?php echo $selected_class == $class['class'] ? 'selected' : ''; ?>>
                                        Class <?php echo $class['class']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>👤 Student:</label>
                            <select name="student" class="form-control" onchange="this.form.submit()">
                                <option value="">All Students</option>
                                <?php foreach($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>" <?php echo $selected_student == $student['id'] ? 'selected' : ''; ?>>
                                        <?php echo $student['name'] . " (Roll: " . $student['roll_number'] . ")"; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Documents List -->
        <?php if ($documents): ?>
            <div class="card">
                <div class="card-header">
                    <h2>📁 Uploaded Documents</h2>
                </div>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Roll Number</th>
                                <th>Class</th>
                                <th>Document Type</th>
                                <th>File Name</th>
                                <th>Upload Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($documents as $doc): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($doc['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($doc['roll_number']); ?></td>
                                    <td><?php echo htmlspecialchars($doc['class']); ?></td>
                                    <td><?php echo htmlspecialchars($doc['document_type']); ?></td>
                                    <td><?php echo htmlspecialchars($doc['file_name']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($doc['upload_date'])); ?></td>
                                    <td>
                                        <div style="display: flex; gap: 5px;">
                                            <?php
                                            $file_extension = strtolower(pathinfo($doc['file_name'], PATHINFO_EXTENSION));
                                            if ($file_extension == 'pdf') {
                                                echo '<a href="view_pdf_embed.php?file=' . urlencode($doc['file_path']) . '&name=' . urlencode($doc['file_name']) . '" target="_blank" style="background: #007bff; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px;">👁️ View</a>';
                                            } elseif (in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif'])) {
                                                echo '<a href="view_document_inline.php?file=' . urlencode($doc['file_path']) . '&name=' . urlencode($doc['file_name']) . '" target="_blank" style="background: #007bff; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px;">👁️ View</a>';
                                            } else {
                                                echo '<a href="' . htmlspecialchars($doc['file_path']) . '" target="_blank" style="background: #007bff; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px;">👁️ View</a>';
                                            }
                                            ?>
                                            <a href="<?php echo htmlspecialchars($doc['file_path']); ?>" download style="background: #28a745; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px;">⬇️ Download</a>
                                            <a href="admin_student_documents.php?delete_id=<?php echo $doc['id']; ?>" onclick="return confirm('Are you sure you want to delete this document?')" style="background: #dc3545; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px;">🗑️ Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div style="text-align: center; padding: 40px; color: #666;">
                    <h3>📝 No Documents Found</h3>
                    <p>No student documents have been uploaded yet.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
