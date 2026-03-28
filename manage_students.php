<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';
$selected_class = isset($_GET['class']) ? cleanInput($_GET['class']) : '';
$selected_student = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $student_id = $_GET['delete'];
    
    // Check if student has marks records
    $check_sql = "SELECT COUNT(*) as count FROM marks WHERE student_id = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    
    if ($count > 0) {
        $error = 'Cannot delete student. Student has marks records. Please delete marks first.';
    } else {
        // Delete student
        $delete_sql = "DELETE FROM students WHERE id = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param("i", $student_id);
        
        if ($stmt->execute()) {
            $success = 'Student deleted successfully!';
        } else {
            $error = 'Error deleting student. Please try again.';
        }
    }
}

// Get all classes
$classes = [];
$sql = "SELECT DISTINCT class FROM students ORDER BY class";
$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row['class'];
    }
}

// Get students from selected class
$students = [];
if ($selected_class) {
    $sql = "SELECT id, name, roll_number, class, email, created_at FROM students WHERE class = ? ORDER BY name ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $selected_class);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $students[] = $row;
        }
    }
}

// Get selected student details
$student_details = null;
if ($selected_student) {
    $sql = "SELECT id, name, roll_number, class, email, created_at FROM students WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $selected_student);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $student_details = $result->fetch_assoc();
    }
}

// Get student statistics
$student_stats = [];
if ($selected_student) {
    // Get marks for this student
    $sql = "SELECT COUNT(*) as marks_count, AVG(marks_obtained) as avg_marks 
             FROM marks WHERE student_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $selected_student);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $student_stats = $result->fetch_assoc();
    }
    
    // Get subjects count
    $sql = "SELECT COUNT(DISTINCT subject_id) as subjects_count FROM marks WHERE student_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $selected_student);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $subjects_count = $result->fetch_assoc()['subjects_count'];
        $student_stats['subjects_count'] = $subjects_count;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .class-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .class-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: var(--border-radius);
            padding: 25px;
            text-align: center;
            box-shadow: var(--card-shadow);
            cursor: pointer;
            transition: var(--transition);
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }
        
        .class-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
            border-color: #667eea;
        }
        
        .class-card.selected {
            border-color: #667eea;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
        }
        
        .class-name {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .class-count {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .student-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .student-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--card-shadow);
            cursor: pointer;
            transition: var(--transition);
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }
        
        .student-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
            border-color: #28a745;
        }
        
        .student-card.selected {
            border-color: #28a745;
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.1), rgba(32, 201, 151, 0.1));
        }
        
        .student-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
        }
        
        .student-details {
            color: #6c757d;
            font-size: 0.9rem;
            line-height: 1.4;
        }
        
        .student-actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: var(--border-radius);
            padding: 25px;
            text-align: center;
            box-shadow: var(--card-shadow);
            border-left: 4px solid #667eea;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: #667eea;
            margin: 10px 0;
        }
        
        .stat-label {
            color: #6c757d;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>👥 Advanced Student Management</h1>
            <p>Class-based Student Organization & Management</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-secondary">🏠 Dashboard</a></li>
                <li><a href="add_student.php" class="btn btn-primary">➕ Add Student</a></li>
                <li><a href="manage_marks.php" class="btn btn-warning">📊 Manage Marks</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <?php if ($error): ?>
            <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <!-- Step 1: Class Selection -->
        <div class="card">
            <div class="card-header">
                <h2>🎓 Step 1: Select Class</h2>
            </div>
            
            <?php if (empty($classes)): ?>
                <p style="text-align: center; color: #7f8c8d; padding: 40px;">
                    No classes found. <a href="add_student.php">Add students first to create classes</a>.
                </p>
            <?php else: ?>
                <div class="class-grid">
                    <?php foreach ($classes as $class_name): ?>
                        <?php 
                        // Get student count for this class
                        $count_sql = "SELECT COUNT(*) as count FROM students WHERE class = ?";
                        $stmt = $conn->prepare($count_sql);
                        $stmt->bind_param("s", $class_name);
                        $stmt->execute();
                        $count_result = $stmt->get_result();
                        $student_count = $count_result->fetch_assoc()['count'];
                        ?>
                        <div class="class-card <?php echo ($selected_class == $class_name) ? 'selected' : ''; ?>" 
                             onclick="selectClass('<?php echo htmlspecialchars($class_name); ?>')">
                            <div class="class-name"><?php echo htmlspecialchars($class_name); ?></div>
                            <div class="class-count"><?php echo $student_count; ?> students</div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($selected_class): ?>
            <!-- Step 2: Student Selection -->
            <div class="card">
                <div class="card-header">
                    <h2>👥 Step 2: Select Student in <?php echo htmlspecialchars($selected_class); ?></h2>
                </div>
                
                <?php if (empty($students)): ?>
                    <p style="text-align: center; color: #7f8c8d; padding: 40px;">
                        No students found in <?php echo htmlspecialchars($selected_class); ?>. 
                        <a href="add_student.php">Add students to this class</a>.
                    </p>
                <?php else: ?>
                    <div class="student-grid">
                        <?php foreach ($students as $student): ?>
                            <div class="student-card <?php echo ($selected_student == $student['id']) ? 'selected' : ''; ?>" 
                                 onclick="selectStudent(<?php echo $student['id']; ?>)">
                                <div class="student-name"><?php echo htmlspecialchars($student['name']); ?></div>
                                <div class="student-details">
                                    📝 Roll: <?php echo htmlspecialchars($student['roll_number']); ?><br>
                                    📧 <?php echo htmlspecialchars($student['email']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($student_details): ?>
            <!-- Step 3: Student Management -->
            <div class="card">
                <div class="card-header">
                    <h2>⚙️ Step 3: Manage <?php echo htmlspecialchars($student_details['name']); ?></h2>
                </div>
                
                <!-- Student Statistics -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div style="font-size: 2rem; margin-bottom: 10px;">📊</div>
                        <div class="stat-number"><?php echo $student_stats['marks_count'] ?? 0; ?></div>
                        <div class="stat-label">Total Records</div>
                    </div>
                    <div class="stat-card">
                        <div style="font-size: 2rem; margin-bottom: 10px;">📚</div>
                        <div class="stat-number"><?php echo $student_stats['subjects_count'] ?? 0; ?></div>
                        <div class="stat-label">Subjects</div>
                    </div>
                    <div class="stat-card">
                        <div style="font-size: 2rem; margin-bottom: 10px;">📈</div>
                        <div class="stat-number"><?php echo round($student_stats['avg_marks'] ?? 0, 1); ?></div>
                        <div class="stat-label">Average Marks</div>
                    </div>
                    <div class="stat-card">
                        <div style="font-size: 2rem; margin-bottom: 10px;">🎓</div>
                        <div class="stat-number"><?php echo htmlspecialchars($student_details['class']); ?></div>
                        <div class="stat-label">Class</div>
                    </div>
                </div>
                
                <!-- Student Information -->
                <div style="background: #f8f9fa; padding: 25px; border-radius: var(--border-radius); margin-bottom: 25px;">
                    <h3 style="margin-bottom: 20px; color: #2c3e50;">📋 Student Information</h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                        <div><strong>Name:</strong> <?php echo htmlspecialchars($student_details['name']); ?></div>
                        <div><strong>Roll Number:</strong> <?php echo htmlspecialchars($student_details['roll_number']); ?></div>
                        <div><strong>Class:</strong> <?php echo htmlspecialchars($student_details['class']); ?></div>
                        <div><strong>Email:</strong> <?php echo htmlspecialchars($student_details['email']); ?></div>
                        <div><strong>Added Date:</strong> <?php echo formatDate($student_details['created_at']); ?></div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="student-actions">
                    <a href="edit_student.php?id=<?php echo $student_details['id']; ?>" 
                       class="btn btn-warning" style="padding: 12px 24px;">
                        ✏️ Edit Student
                    </a>
                    <a href="manage_marks.php?class=<?php echo urlencode($student_details['class']); ?>&student_id=<?php echo $student_details['id']; ?>" 
                       class="btn btn-success" style="padding: 12px 24px;">
                        📊 Manage Marks
                    </a>
                    <a href="all_student_results.php?student_id=<?php echo $student_details['id']; ?>" 
                       class="btn btn-info" style="padding: 12px 24px;">
                        📈 View Results
                    </a>
                    <a href="javascript:void(0);" 
                       onclick="confirmDelete(<?php echo $student_details['id']; ?>, '<?php echo htmlspecialchars($student_details['name']); ?>')"
                       class="btn btn-danger" style="padding: 12px 24px;">
                        🗑️ Delete Student
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function selectClass(className) {
            window.location.href = 'manage_students.php?class=' + encodeURIComponent(className);
        }
        
        function selectStudent(studentId) {
            var selectedClass = '<?php echo $selected_class; ?>';
            if (studentId && selectedClass) {
                window.location.href = 'manage_students.php?class=' + encodeURIComponent(selectedClass) + '&student_id=' + studentId;
            }
        }
        
        function confirmDelete(studentId, studentName) {
            if (confirm('Are you sure you want to delete student "' + studentName + '"? This action cannot be undone.')) {
                window.location.href = 'manage_students.php?delete=' + studentId + '&class=<?php echo urlencode($selected_class); ?>&student_id=<?php echo $selected_student; ?>';
            }
        }
    </script>
</body>
</html>
