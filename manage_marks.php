<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireAdminLogin();

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Handle mark deletion with enhanced logging
if (isset($_GET['delete_mark']) && is_numeric($_GET['delete_mark']) && isset($_GET['student_id']) && is_numeric($_GET['student_id'])) {
    $mark_id = $_GET['delete_mark'];
    $student_id = $_GET['student_id'];
    
    // Get mark details for logging
    $mark_sql = "SELECT m.marks_obtained, s.name as subject_name, st.name as student_name 
                 FROM marks m 
                 JOIN subjects s ON m.subject_id = s.id 
                 JOIN students st ON m.student_id = st.id 
                 WHERE m.id = ?";
    $stmt = $conn->prepare($mark_sql);
    $stmt->bind_param("i", $mark_id);
    $stmt->execute();
    $mark_details = $stmt->get_result()->fetch_assoc();
    
    $delete_sql = "DELETE FROM marks WHERE id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $mark_id);
    
    if ($stmt->execute()) {
        $success = "✅ Successfully deleted mark for {$mark_details['subject_name']} ({$mark_details['student_name']}) - {$mark_details['marks_obtained']} marks";
    } else {
        $error = '❌ Error deleting mark. Please try again.';
    }
}

// Handle bulk mark update with validation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_marks'])) {
    $student_id = $_POST['student_id'];
    $updated_count = 0;
    $validation_errors = [];
    
    foreach ($_POST['marks'] as $mark_id => $marks_obtained) {
        // Validate marks
        if (!is_numeric($marks_obtained) || $marks_obtained < 0) {
            $validation_errors[] = "Invalid marks detected. Marks must be positive numbers.";
            continue;
        }
        
        // Get max marks for validation
        $max_sql = "SELECT s.max_marks, s.name as subject_name 
                    FROM marks m 
                    JOIN subjects s ON m.subject_id = s.id 
                    WHERE m.id = ?";
        $stmt = $conn->prepare($max_sql);
        $stmt->bind_param("i", $mark_id);
        $stmt->execute();
        $max_marks_data = $stmt->get_result()->fetch_assoc();
        
        if ($marks_obtained > $max_marks_data['max_marks']) {
            $validation_errors[] = "Marks for {$max_marks_data['subject_name']} cannot exceed {$max_marks_data['max_marks']}.";
            continue;
        }
        
        $update_sql = "UPDATE marks SET marks_obtained = ? WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ii", $marks_obtained, $mark_id);
        
        if ($stmt->execute()) {
            $updated_count++;
        }
    }
    
    if (!empty($validation_errors)) {
        $error = implode('<br>', $validation_errors);
    } elseif ($updated_count > 0) {
        $success = "✅ Successfully updated {$updated_count} mark(s)!";
    } else {
        $error = '❌ No marks were updated. Please check your input.';
    }
}

// Enhanced class statistics
$classes = [];
$class_stats = [];
$classes_sql = "SELECT DISTINCT class FROM students ORDER BY class ASC";
$result = $conn->query($classes_sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row['class'];
        
        // Get class statistics
        $stats_sql = "SELECT COUNT(*) as student_count,
                             AVG((SELECT COALESCE(SUM(m.marks_obtained), 0) 
                                 FROM marks m 
                                 WHERE m.student_id = s.id) / 
                                 (SELECT COALESCE(SUM(sub.max_marks), 0) 
                                  FROM marks m2 
                                  JOIN subjects sub ON m2.subject_id = sub.id 
                                  WHERE m2.student_id = s.id) * 100) as avg_percentage
                      FROM students s 
                      WHERE s.class = ?";
        $stmt = $conn->prepare($stats_sql);
        $stmt->bind_param("s", $row['class']);
        $stmt->execute();
        $stats = $stmt->get_result()->fetch_assoc();
        $class_stats[$row['class']] = $stats;
    }
}

// Get selected class and students
$selected_class = '';
$students = [];
$selected_student = null;
$student_marks = [];

if (isset($_GET['class']) && !empty($_GET['class'])) {
    $selected_class = $_GET['class'];
    
    // Get students from selected class
    $students_sql = "SELECT id, name, roll_number, class FROM students WHERE class = ? ORDER BY name ASC";
    $stmt = $conn->prepare($students_sql);
    $stmt->bind_param("s", $selected_class);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $students[] = $row;
        }
    }
    
    // Get selected student and their marks
    if (isset($_GET['student_id']) && is_numeric($_GET['student_id'])) {
        $student_id = $_GET['student_id'];
        
        // Get student info
        foreach ($students as $student) {
            if ($student['id'] == $student_id) {
                $selected_student = $student;
                break;
            }
        }
        
        // Get student's marks
        if ($selected_student) {
            // Check if class_subjects table exists
            $table_check = $conn->query("SHOW TABLES LIKE 'class_subjects'");
            if ($table_check->num_rows > 0) {
                // Get marks for this student's class subjects
                $marks_sql = "SELECT m.id, m.marks_obtained, s.name as subject_name, s.max_marks 
                             FROM marks m 
                             JOIN subjects s ON m.subject_id = s.id 
                             JOIN class_subjects cs ON s.id = cs.subject_id 
                             WHERE m.student_id = ? AND cs.class = ? 
                             ORDER BY s.name ASC";
                $stmt = $conn->prepare($marks_sql);
                if ($stmt) {
                    $stmt->bind_param("is", $student_id, $selected_class);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result) {
                        while ($row = $result->fetch_assoc()) {
                            $student_marks[] = $row;
                        }
                    }
                }
            } else {
                // Fallback to all marks if class_subjects table doesn't exist
                $marks_sql = "SELECT m.id, m.marks_obtained, s.name as subject_name, s.max_marks 
                             FROM marks m 
                             JOIN subjects s ON m.subject_id = s.id 
                             WHERE m.student_id = ? 
                             ORDER BY s.name ASC";
                $stmt = $conn->prepare($marks_sql);
                if ($stmt) {
                    $stmt->bind_param("i", $student_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result) {
                        while ($row = $result->fetch_assoc()) {
                            $student_marks[] = $row;
                        }
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Marks Management - SRMS</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .advanced-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-left: 4px solid #667eea;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
            margin: 10px 0;
        }
        .class-selector {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .class-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        .class-card {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border: 2px solid transparent;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .class-card:hover {
            border-color: #667eea;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.2);
        }
        .class-card.selected {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-color: #667eea;
        }
        .class-name {
            font-size: 1.3rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .class-stats {
            font-size: 0.9rem;
            opacity: 0.8;
        }
        .student-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .student-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: all 0.3s ease;
            border-left: 4px solid #28a745;
        }
        .student-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            border-left-color: #667eea;
        }
        .student-card.selected {
            border-left-color: #667eea;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        }
        .student-name {
            font-size: 1.2rem;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 8px;
        }
        .student-details {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        .marks-editor {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .marks-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .marks-table th {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 1rem;
        }
        .marks-table td {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
        }
        .marks-table tr:hover {
            background: #f8f9fa;
        }
        .marks-input {
            width: 80px;
            padding: 8px 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
            text-align: center;
            transition: border-color 0.3s ease;
        }
        .marks-input:focus {
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .percentage-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9rem;
        }
        .percentage-excellent { background: #d4edda; color: #155724; }
        .percentage-good { background: #cce5ff; color: #004085; }
        .percentage-average { background: #fff3cd; color: #856404; }
        .percentage-poor { background: #f8d7da; color: #721c24; }
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn-advanced {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-advanced:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
            margin: 10px 0;
        }
        .progress-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
        }
        .progress-excellent { background: linear-gradient(90deg, #28a745, #20c997); }
        .progress-good { background: linear-gradient(90deg, #17a2b8, #007bff); }
        .progress-average { background: linear-gradient(90deg, #ffc107, #fd7e14); }
        .progress-poor { background: linear-gradient(90deg, #dc3545, #e83e8c); }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>✏️ Manage Marks</h1>
            <p>Edit and Delete Student Marks</p>
        </div>
    </div>

    <div class="advanced-header">
        <div class="container">
            <h1 style="font-size: 3rem; margin-bottom: 15px; text-shadow: 2px 2px 4px rgba(0,0,0,0.3);">
                🎯 Advanced Marks Management System
            </h1>
            <p style="font-size: 1.3rem; opacity: 0.9; margin: 0;">
                Professional Grade Control for Student Academic Performance
            </p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="admin_dashboard.php" class="btn btn-secondary">🏠 Dashboard</a></li>
                <li><a href="enter_marks.php" class="btn btn-success">📊 Enter Marks</a></li>
                <li><a href="all_student_results.php" class="btn btn-primary">📊 All Results</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <!-- Statistics Overview -->
        <div class="stats-grid">
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 10px;">📚</div>
                <div class="stat-number"><?php echo count($classes); ?></div>
                <div>Total Classes</div>
            </div>
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 10px;">👥</div>
                <div class="stat-number"><?php 
                    $total_students = 0;
                    foreach ($class_stats as $stats) {
                        $total_students += $stats['student_count'];
                    }
                    echo $total_students;
                ?></div>
                <div>Total Students</div>
            </div>
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 10px;">📊</div>
                <div class="stat-number"><?php 
                    $total_marks = $conn->query("SELECT COUNT(*) as count FROM marks")->fetch_assoc()['count'];
                    echo $total_marks;
                ?></div>
                <div>Total Records</div>
            </div>
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 10px;">🎯</div>
                <div class="stat-number"><?php 
                    $avg_percentage = 0;
                    $count = 0;
                    foreach ($class_stats as $stats) {
                        if ($stats['avg_percentage'] > 0) {
                            $avg_percentage += $stats['avg_percentage'];
                            $count++;
                        }
                    }
                    echo $count > 0 ? round($avg_percentage / $count, 1) . '%' : 'N/A';
                ?></div>
                <div>Average Performance</div>
            </div>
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
        
        <?php if (empty($classes)): ?>
            <div class="class-selector">
                <div style="text-align: center; padding: 60px 20px;">
                    <div style="font-size: 3rem; margin-bottom: 20px;">📚</div>
                    <h3 style="color: #6c757d; margin-bottom: 15px;">No Classes Available</h3>
                    <p style="color: #6c757d; margin-bottom: 25px;">Start by adding students to create classes and manage their marks.</p>
                    <a href="add_student.php" class="btn-advanced" style="background: #667eea; color: white;">
                        ➕ Add First Student
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Advanced Class Selector -->
            <div class="class-selector">
                <h2 style="margin-bottom: 20px; color: #2c3e50;">🎓 Select Class to Manage</h2>
                <div class="class-grid">
                    <?php foreach ($classes as $class_name): ?>
                        <div class="class-card <?php echo ($selected_class == $class_name) ? 'selected' : ''; ?>" 
                             onclick="selectClass('<?php echo htmlspecialchars($class_name); ?>')">
                            <div class="class-name"><?php echo htmlspecialchars($class_name); ?></div>
                            <div class="class-stats">
                                📊 <?php echo $class_stats[$class_name]['student_count']; ?> students<br>
                                📈 <?php echo round($class_stats[$class_name]['avg_percentage'], 1); ?>% avg
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <?php if (empty($students) && $selected_class): ?>
                <div class="class-selector">
                    <div style="text-align: center; padding: 40px 20px;">
                        <div style="font-size: 3rem; margin-bottom: 20px;">👥</div>
                        <h3 style="color: #6c757d; margin-bottom: 15px;">No Students in <?php echo htmlspecialchars($selected_class); ?></h3>
                        <p style="color: #6c757d; margin-bottom: 25px;">Add students to this class to start managing their marks.</p>
                        <a href="add_student.php" class="btn-advanced" style="background: #28a745; color: white;">
                            ➕ Add Students to <?php echo htmlspecialchars($selected_class); ?>
                        </a>
                    </div>
                </div>
            <?php elseif (!empty($students)): ?>
                <!-- Advanced Student Selector -->
                <div class="class-selector">
                    <h2 style="margin-bottom: 20px; color: #2c3e50;">👥 Select Student in <?php echo htmlspecialchars($selected_class); ?></h2>
                    <div class="student-grid">
                        <?php foreach ($students as $student): ?>
                            <div class="student-card <?php echo (isset($_GET['student_id']) && $_GET['student_id'] == $student['id']) ? 'selected' : ''; ?>" 
                                 onclick="selectStudent(<?php echo $student['id']; ?>)">
                                <div class="student-name"><?php echo htmlspecialchars($student['name']); ?></div>
                                <div class="student-details">
                                    📝 Roll: <?php echo htmlspecialchars($student['roll_number']); ?><br>
                                    🎓 Class: <?php echo htmlspecialchars($student['class']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <?php if ($selected_student && !empty($student_marks)): ?>
                    <!-- Advanced Marks Editor -->
                    <div class="marks-editor">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                            <h2 style="color: #2c3e50; margin: 0;">✏️ Edit Marks for <?php echo htmlspecialchars($selected_student['name']); ?></h2>
                            <div style="background: #f8f9fa; padding: 15px 20px; border-radius: 8px; border-left: 4px solid #667eea;">
                                <strong><?php echo htmlspecialchars($selected_student['roll_number']); ?></strong> • 
                                <?php echo htmlspecialchars($selected_student['class']); ?>
                            </div>
                        </div>
                        
                        <!-- Advanced Marks Edit Form -->
                        <form method="POST" action="">
                            <input type="hidden" name="student_id" value="<?php echo $selected_student['id']; ?>">
                            
                            <div class="table-responsive">
                                <table class="marks-table">
                                    <thead>
                                        <tr>
                                            <th>Subject</th>
                                            <th>Maximum Marks</th>
                                            <th>Marks Obtained</th>
                                            <th>Percentage</th>
                                            <th>Performance</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($student_marks as $mark): ?>
                                            <?php 
                                            $percentage = ($mark['marks_obtained'] / $mark['max_marks']) * 100;
                                            
                                            // Determine performance class
                                            if ($percentage >= 90) {
                                                $perf_class = 'excellent';
                                                $perf_text = 'Excellent';
                                            } elseif ($percentage >= 75) {
                                                $perf_class = 'good';
                                                $perf_text = 'Good';
                                            } elseif ($percentage >= 60) {
                                                $perf_class = 'average';
                                                $perf_text = 'Average';
                                            } else {
                                                $perf_class = 'poor';
                                                $perf_text = 'Poor';
                                            }
                                            ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($mark['subject_name']); ?></strong></td>
                                                <td><?php echo $mark['max_marks']; ?></td>
                                                <td>
                                                    <input type="number" 
                                                           name="marks[<?php echo $mark['id']; ?>]" 
                                                           value="<?php echo $mark['marks_obtained']; ?>" 
                                                           min="0" 
                                                           max="<?php echo $mark['max_marks']; ?>"
                                                           class="marks-input"
                                                           onchange="updatePercentage(this, <?php echo $mark['max_marks']; ?>)">
                                                </td>
                                                <td>
                                                    <span class="percentage-badge percentage-<?php echo $perf_class; ?>">
                                                        <?php echo round($percentage, 2); ?>%
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="progress-bar">
                                                        <div class="progress-fill progress-<?php echo $perf_class; ?>" 
                                                             style="width: <?php echo $percentage; ?>%;"
                                                             id="progress-<?php echo $mark['id']; ?>">
                                                        </div>
                                                    </div>
                                                    <small style="color: #6c757d;"><?php echo $perf_text; ?></small>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <a href="javascript:void(0);" 
                                                           onclick="confirmDeleteMark(<?php echo $mark['id']; ?>, <?php echo $selected_student['id']; ?>, '<?php echo htmlspecialchars($mark['subject_name']); ?>')"
                                                           class="btn-advanced" 
                                                           style="background: #dc3545; color: white; padding: 8px 15px; font-size: 0.9rem;">
                                                            🗑️ Delete
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div style="margin-top: 30px; display: flex; gap: 15px; flex-wrap: wrap;">
                                <button type="submit" name="update_marks" class="btn-advanced" style="background: #28a745; color: white;">
                                    💾 Update All Marks
                                </button>
                                <a href="manage_marks.php?class=<?php echo urlencode($selected_class); ?>&student_id=<?php echo $selected_student['id']; ?>" 
                                   class="btn-advanced" style="background: #6c757d; color: white;">
                                    ↺ Reset Changes
                                </a>
                                <a href="all_student_results.php?class=<?php echo urlencode($selected_class); ?>&student_id=<?php echo $selected_student['id']; ?>" 
                                   class="btn-advanced" style="background: #17a2b8; color: white;">
                                    📊 View Results
                                </a>
                            </div>
                        </form>
                    </div>
                    
                <?php elseif ($selected_student && empty($student_marks)): ?>
                    <div class="marks-editor">
                        <div style="text-align: center; padding: 60px 20px;">
                            <div style="font-size: 3rem; margin-bottom: 20px;">📝</div>
                            <h3 style="color: #6c757d; margin-bottom: 15px;">No Marks Found</h3>
                            <p style="color: #6c757d; margin-bottom: 25px;">No marks have been entered for <?php echo htmlspecialchars($selected_student['name']); ?> yet.</p>
                            <a href="enter_marks.php?class=<?php echo urlencode($selected_class); ?>&student_id=<?php echo $selected_student['id']; ?>" 
                               class="btn-advanced" style="background: #ffc107; color: #212529;">
                                📊 Enter Marks for <?php echo htmlspecialchars($selected_student['name']); ?>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
        </div>
    </div>

    <script>
        function selectClass(className) {
            window.location.href = 'manage_marks.php?class=' + encodeURIComponent(className);
        }
        
        function selectStudent(studentId) {
            var selectedClass = '<?php echo $selected_class; ?>';
            if (studentId && selectedClass) {
                window.location.href = 'manage_marks.php?class=' + encodeURIComponent(selectedClass) + '&student_id=' + studentId;
            }
        }
        
        function confirmDeleteMark(markId, studentId, subjectName) {
            if (confirm('Are you sure you want to delete the mark for "' + subjectName + '"?\n\nThis action cannot be undone.')) {
                window.location.href = 'manage_marks.php?delete_mark=' + markId + '&student_id=' + studentId + '&class=<?php echo urlencode($selected_class); ?>';
            }
        }
        
        function updatePercentage(input, maxMarks) {
            var marksObtained = parseFloat(input.value);
            var percentage = (marksObtained / maxMarks) * 100;
            var markId = input.name.match(/\d+/)[0];
            
            // Update progress bar
            var progressBar = document.getElementById('progress-' + markId);
            if (progressBar) {
                progressBar.style.width = percentage + '%';
                
                // Update progress bar color
                progressBar.className = 'progress-fill';
                if (percentage >= 90) {
                    progressBar.classList.add('progress-excellent');
                } else if (percentage >= 75) {
                    progressBar.classList.add('progress-good');
                } else if (percentage >= 60) {
                    progressBar.classList.add('progress-average');
                } else {
                    progressBar.classList.add('progress-poor');
                }
            }
        }
    </script>
</body>
</html>
