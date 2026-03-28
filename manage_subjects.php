<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $subject_id = $_GET['delete'];
    
    // Check if subject has marks records
    $check_sql = "SELECT COUNT(*) as count FROM marks WHERE subject_id = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("i", $subject_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    
    if ($count > 0) {
        $error = 'Cannot delete subject. Subject has marks records. Please delete related marks first.';
    } else {
        // Delete subject
        $delete_sql = "DELETE FROM subjects WHERE id = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param("i", $subject_id);
        
        if ($stmt->execute()) {
            $success = 'Subject deleted successfully!';
        } else {
            $error = 'Error deleting subject. Please try again.';
        }
    }
}

// Get all subjects
$subjects = [];
$sql = "SELECT id, name, max_marks, created_at FROM subjects ORDER BY name ASC";
$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subjects - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📚 Manage Subjects</h1>
            <p>Student Result Management System</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-secondary">🏠 Dashboard</a></li>
                <li><a href="add_subject.php" class="btn btn-primary">➕ Add Subject</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>All Subjects</h2>
            </div>
            
            <?php if ($error): ?>
                <?php echo displayError($error); ?>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <?php echo displaySuccess($success); ?>
            <?php endif; ?>
            
            <?php if (empty($subjects)): ?>
                <p style="text-align: center; color: #7f8c8d; padding: 40px;">
                    No subjects found. <a href="add_subject.php">Add your first subject</a>.
                </p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Subject Name</th>
                                <th>Maximum Marks</th>
                                <th>Added Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subjects as $subject): ?>
                                <tr>
                                    <td><?php echo $subject['id']; ?></td>
                                    <td><?php echo htmlspecialchars($subject['name']); ?></td>
                                    <td><?php echo $subject['max_marks']; ?></td>
                                    <td><?php echo formatDate($subject['created_at']); ?></td>
                                    <td>
                                        <a href="edit_subject.php?id=<?php echo $subject['id']; ?>" 
                                           class="btn btn-warning" style="padding: 5px 10px; font-size: 12px;">Edit</a>
                                        <a href="javascript:void(0);" 
                                           onclick="confirmDelete(<?php echo $subject['id']; ?>, '<?php echo htmlspecialchars($subject['name']); ?>')"
                                           class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function confirmDelete(subjectId, subjectName) {
            if (confirm('Are you sure you want to delete subject "' + subjectName + '"? This action cannot be undone.')) {
                window.location.href = 'manage_subjects.php?delete=' + subjectId;
            }
        }
    </script>
</body>
</html>
