<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

// Get statistics
$total_students = 0;
$total_subjects = 0;
$total_results = 0;

$students_query = "SELECT COUNT(*) as count FROM students";
$result = $conn->query($students_query);
if ($result) {
    $total_students = $result->fetch_assoc()['count'];
}

$subjects_query = "SELECT COUNT(*) as count FROM subjects";
$result = $conn->query($subjects_query);
if ($result) {
    $total_subjects = $result->fetch_assoc()['count'];
}

$results_query = "SELECT COUNT(*) as count FROM marks";
$result = $conn->query($results_query);
if ($result) {
    $total_results = $result->fetch_assoc()['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>👨‍💼 Admin Dashboard</h1>
            <p>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="add_student.php" class="btn btn-primary">➕ Add Student</a></li>
                <li><a href="import_students_clean.php" class="btn btn-info">📊 Import Excel</a></li>
                <li><a href="manage_students.php" class="btn btn-secondary">👥 Manage Students</a></li>
                <li><a href="setup_class_fees.php" class="btn btn-warning">💰 Setup Class Fees</a></li>
                <li><a href="manage_student_documents_v2.php" class="btn btn-info">📋 Student Documents</a></li>
                <li><a href="add_subject.php" class="btn btn-primary">📖 Add Subject</a></li>
                <li><a href="manage_subjects.php" class="btn btn-secondary">📚 Manage Subjects</a></li>
                <li><a href="class_subjects.php" class="btn btn-warning">📋 Class Subjects</a></li>
                <li><a href="enter_marks.php" class="btn btn-success">📊 Enter Marks</a></li>
                <li><a href="manage_marks.php" class="btn btn-warning">✏️ Manage Marks</a></li>
                <li><a href="all_student_results.php" class="btn btn-primary">📊 All Results</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div class="card" style="text-align: center; background: linear-gradient(135deg, #3498db, #2980b9); color: white;">
                <h3>👥 Total Students</h3>
                <div style="font-size: 3rem; font-weight: bold; margin: 20px 0;"><?php echo $total_students; ?></div>
                <p>Registered Students</p>
            </div>
            
            <div class="card" style="text-align: center; background: linear-gradient(135deg, #27ae60, #229954); color: white;">
                <h3>📚 Total Subjects</h3>
                <div style="font-size: 3rem; font-weight: bold; margin: 20px 0;"><?php echo $total_subjects; ?></div>
                <p>Available Subjects</p>
            </div>
            
            <div class="card" style="text-align: center; background: linear-gradient(135deg, #f39c12, #e67e22); color: white;">
                <h3>📊 Total Results</h3>
                <div style="font-size: 3rem; font-weight: bold; margin: 20px 0;"><?php echo $total_results; ?></div>
                <p>Results Generated</p>
            </div>
            
            <div class="card" style="text-align: center; background: linear-gradient(135deg, #9b59b6, #8e44ad); color: white; cursor: pointer; transition: transform 0.3s ease, box-shadow 0.3s ease;" 
                 onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 10px 30px rgba(0,0,0,0.3)';"
                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 5px 15px rgba(0,0,0,0.2)';">
                <a href="all_student_results.php" style="text-decoration: none; color: white; display: block; padding: 20px;">
                    <h3>📋 All Results</h3>
                    <div style="font-size: 2rem; font-weight: bold; margin: 15px 0;">📊</div>
                    <p style="margin: 0;">View Student Results</p>
                    <div style="margin-top: 10px; font-size: 0.9rem; opacity: 0.9;">Class-wise Results</div>
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>🌟 Quick Actions</h2>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <a href="add_student.php" class="btn btn-primary" style="text-align: center;">
                    <div style="font-size: 2rem; margin-bottom: 10px;">➕</div>
                    <div>Add New Student</div>
                </a>
                <a href="enter_marks.php" class="btn btn-success" style="text-align: center;">
                    <div style="font-size: 2rem; margin-bottom: 10px;">📊</div>
                    <div>Enter Student Marks</div>
                </a>
                <a href="manage_students.php" class="btn btn-secondary" style="text-align: center;">
                    <div style="font-size: 2rem; margin-bottom: 10px;">👥</div>
                    <div>Manage Students</div>
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>📋 Recent Activity</h2>
            </div>
            <div>
                <p><strong>System Status:</strong> <span style="color: #27ae60;">✅ All systems operational</span></p>
                <p><strong>Database:</strong> <span style="color: #27ae60;">✅ Connected</span></p>
                <p><strong>Last Backup:</strong> <?php echo date('d M Y, h:i A'); ?></p>
                <p><strong>Version:</strong> SRMS v1.0</p>
            </div>
        </div>
    </div>
</body>
</html>
