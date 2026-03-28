<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

requireStudentLogin();

$student_id = $_SESSION['student_id'];
$db = new Database();
$conn = $db->getConnection();

// Get student information
$student = $conn->query("SELECT name, roll_number, class FROM students WHERE id = $student_id")->fetch_assoc();

// Get attendance records with subject details
$attendance_sql = "SELECT a.*, s.name as subject_name, s.max_marks 
                   FROM attendance a 
                   JOIN subjects s ON a.subject_id = s.id 
                   WHERE a.student_id = $student_id 
                   GROUP BY a.subject_id, s.name, s.max_marks
                   ORDER BY s.name";
$attendance_records = $conn->query($attendance_sql)->fetch_all(MYSQLI_ASSOC);

// Calculate attendance statistics
$attendance_stats = [];
$total_lectures = 0;
$total_attended = 0;
$total_subjects = 0;

foreach ($attendance_records as $record) {
    $subject_id = $record['subject_id'];
    
    if (!isset($attendance_stats[$subject_id])) {
        // Get detailed statistics for each subject
        $stats_sql = "SELECT 
                        COUNT(*) as total_lectures,
                        SUM(CASE WHEN status IN ('present', 'late') THEN 1 ELSE 0 END) as attended_lectures,
                        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_lectures,
                        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_lectures
                      FROM attendance 
                      WHERE student_id = $student_id AND subject_id = $subject_id";
        $stats_result = $conn->query($stats_sql)->fetch_assoc();
        
        // Get all records for this subject
        $records_sql = "SELECT a.*, s.name as subject_name 
                       FROM attendance a 
                       JOIN subjects s ON a.subject_id = s.id 
                       WHERE a.student_id = $student_id AND a.subject_id = $subject_id 
                       ORDER BY a.date DESC";
        $subject_records = $conn->query($records_sql)->fetch_all(MYSQLI_ASSOC);
        
        $attendance_stats[$subject_id] = [
            'subject_name' => $record['subject_name'],
            'total_lectures' => $stats_result['total_lectures'],
            'attended_lectures' => $stats_result['attended_lectures'],
            'absent_lectures' => $stats_result['absent_lectures'],
            'late_lectures' => $stats_result['late_lectures'],
            'attendance_percentage' => 0,
            'records' => $subject_records
        ];
        
        $total_subjects++;
        $total_lectures += $stats_result['total_lectures'];
        $total_attended += $stats_result['attended_lectures'];
    }
}

// Calculate percentages
foreach ($attendance_stats as $subject_id => &$stats) {
    if ($stats['total_lectures'] > 0) {
        $stats['attendance_percentage'] = round(($stats['attended_lectures'] / $stats['total_lectures']) * 100, 2);
    }
}

// Calculate overall percentage
$overall_percentage = $total_lectures > 0 ? round(($total_attended / $total_lectures) * 100, 2) : 0;

// Get grade based on percentage
function getAttendanceGrade($percentage) {
    if ($percentage >= 95) return 'Excellent';
    if ($percentage >= 85) return 'Very Good';
    if ($percentage >= 75) return 'Good';
    if ($percentage >= 65) return 'Average';
    if ($percentage >= 50) return 'Below Average';
    return 'Poor';
}

$overall_grade = getAttendanceGrade($overall_percentage);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Attendance</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .overall-stats {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .overall-percentage {
            font-size: 3rem;
            font-weight: bold;
            margin: 10px 0;
        }
        .overall-grade {
            font-size: 1.5rem;
            padding: 10px 20px;
            background: rgba(255,255,255,0.2);
            border-radius: 25px;
            display: inline-block;
        }
        .attendance-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .subject-card {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.2s ease;
            cursor: pointer;
        }
        .subject-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .subject-header {
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 15px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .subject-name {
            font-size: 1.3rem;
            font-weight: bold;
            color: #2c3e50;
        }
        .subject-percentage {
            font-size: 1.2rem;
            font-weight: bold;
            padding: 8px 16px;
            border-radius: 20px;
            background: #007bff;
            color: white;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }
        .stat-item {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .stat-number {
            font-size: 1.8rem;
            font-weight: bold;
            color: #007bff;
        }
        .stat-label {
            font-size: 0.9rem;
            color: #6c757d;
            margin-top: 5px;
        }
        .progress-bar {
            width: 100%;
            height: 12px;
            background: #e9ecef;
            border-radius: 6px;
            overflow: hidden;
            margin-top: 15px;
        }
        .progress-fill {
            height: 100%;
            transition: width 0.3s ease;
        }
        .percentage-excellent { background: #28a745; }
        .percentage-very-good { background: #17a2b8; }
        .percentage-good { background: #ffc107; }
        .percentage-average { background: #fd7e14; }
        .percentage-below-average { background: #e83e8c; }
        .percentage-poor { background: #dc3545; }
        
        .detail-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            overflow-y: auto;
        }
        .modal-content {
            background: white;
            margin: 50px auto;
            padding: 30px;
            border-radius: 15px;
            max-width: 800px;
            position: relative;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .close-modal {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 2rem;
            cursor: pointer;
            color: #6c757d;
            transition: color 0.3s ease;
        }
        .close-modal:hover {
            color: #dc3545;
        }
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .attendance-table th, .attendance-table td {
            padding: 12px;
            text-align: left;
            border: 1px solid #dee2e6;
        }
        .attendance-table th {
            background: #007bff;
            color: white;
            font-weight: 600;
        }
        .attendance-table tr:nth-child(even) {
            background: #f8f9fa;
        }
        .status-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-present { background: #28a745; color: white; }
        .status-absent { background: #dc3545; color: white; }
        .status-late { background: #ffc107; color: #856404; }
        
        .no-attendance {
            text-align: center;
            padding: 60px 20px;
            background: #f8f9fa;
            border-radius: 10px;
            color: #6c757d;
        }
        
        .click-hint {
            font-size: 0.9rem;
            color: #6c757d;
            text-align: center;
            margin-top: 10px;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 My Attendance</h1>
            <p>Click on any subject to view detailed records</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-menu">
            <ul>
                <li><a href="student_dashboard_working.php" class="btn btn-primary">🏠 Dashboard</a></li>
                <li><a href="student_attendance_optimized.php" class="btn btn-warning">📊 My Attendance</a></li>
                <li><a href="student_result.php" class="btn btn-success">📊 My Results</a></li>
                <li><a href="student_documents_fixed.php" class="btn btn-info">📋 My Documents</a></li>
                <li><a href="generate_result_pdf_compact.php" class="btn btn-secondary">📥 Download PDF</a></li>
                <li><a href="logout.php" class="btn btn-danger">🚪 Logout</a></li>
            </ul>
        </div>

        <!-- Student Information -->
        <div class="card">
            <div class="card-header">
                <h2>👤 Student Information</h2>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; padding: 20px;">
                <div>
                    <strong>Name:</strong> <?php echo htmlspecialchars($student['name']); ?>
                </div>
                <div>
                    <strong>Roll Number:</strong> <?php echo htmlspecialchars($student['roll_number']); ?>
                </div>
                <div>
                    <strong>Class:</strong> <?php echo htmlspecialchars($student['class']); ?>
                </div>
            </div>
        </div>

        <!-- Overall Statistics -->
        <div class="overall-stats">
            <h2>📈 Overall Attendance Performance</h2>
            <div class="overall-percentage"><?php echo $overall_percentage; ?>%</div>
            <div class="overall-grade">Grade: <?php echo $overall_grade; ?></div>
            <div style="margin-top: 20px; font-size: 1.1rem;">
                <div>Total Lectures: <strong><?php echo $total_lectures; ?></strong></div>
                <div>Attended: <strong><?php echo $total_attended; ?></strong></div>
                <div>Absent: <strong><?php echo $total_lectures - $total_attended; ?></strong></div>
            </div>
        </div>

        <!-- Subject-wise Percentages Only -->
        <div class="card">
            <div class="card-header">
                <h2>📚 Subject-wise Attendance</h2>
            </div>
            <?php if (!empty($attendance_stats)): ?>
                <div class="attendance-grid">
                    <?php foreach ($attendance_stats as $subject_id => $stats): ?>
                        <div class="subject-card" onclick="showSubjectDetails(<?php echo $subject_id; ?>)">
                            <div class="subject-header">
                                <div class="subject-name"><?php echo htmlspecialchars($stats['subject_name']); ?></div>
                                <div class="subject-percentage"><?php echo $stats['attendance_percentage']; ?>%</div>
                            </div>
                            
                            <div class="stats-grid">
                                <div class="stat-item">
                                    <div class="stat-number"><?php echo $stats['total_lectures']; ?></div>
                                    <div class="stat-label">Total Lectures</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-number"><?php echo $stats['attended_lectures']; ?></div>
                                    <div class="stat-label">Attended</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-number"><?php echo $stats['absent_lectures']; ?></div>
                                    <div class="stat-label">Absent</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-number"><?php echo $stats['late_lectures']; ?></div>
                                    <div class="stat-label">Late</div>
                                </div>
                            </div>
                            
                            <div class="progress-bar">
                                <?php 
                                $percentage_class = 'percentage-poor';
                                if ($stats['attendance_percentage'] >= 95) $percentage_class = 'percentage-excellent';
                                elseif ($stats['attendance_percentage'] >= 85) $percentage_class = 'percentage-very-good';
                                elseif ($stats['attendance_percentage'] >= 75) $percentage_class = 'percentage-good';
                                elseif ($stats['attendance_percentage'] >= 65) $percentage_class = 'percentage-average';
                                elseif ($stats['attendance_percentage'] >= 50) $percentage_class = 'percentage-below-average';
                                ?>
                                <div class="progress-fill <?php echo $percentage_class; ?>" 
                                     style="width: <?php echo $stats['attendance_percentage']; ?>%;"></div>
                            </div>
                            
                            <div class="click-hint">
                                📅 Click to view detailed records
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-attendance">
                    <h3>📝 No Attendance Records</h3>
                    <p>Your attendance has not been recorded yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Detail Modal -->
    <div id="detailModal" class="detail-modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <div id="modalContent">
                <!-- Content will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        // Store attendance data in JavaScript
        const attendanceData = <?php echo json_encode($attendance_stats); ?>;
        
        function showSubjectDetails(subjectId) {
            const stats = attendanceData[subjectId];
            if (!stats) return;
            
            let modalContent = `
                <h2>📅 Detailed Attendance Records</h2>
                <h3 style="color: #2c3e50; margin-bottom: 20px;">${stats.subject_name}</h3>
                
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px;">
                    <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                        <div style="font-size: 1.8rem; font-weight: bold; color: #007bff;">${stats.total_lectures}</div>
                        <div style="color: #6c757d; margin-top: 5px;">Total Lectures</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                        <div style="font-size: 1.8rem; font-weight: bold; color: #28a745;">${stats.attended_lectures}</div>
                        <div style="color: #6c757d; margin-top: 5px;">Attended</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                        <div style="font-size: 1.8rem; font-weight: bold; color: #dc3545;">${stats.absent_lectures}</div>
                        <div style="color: #6c757d; margin-top: 5px;">Absent</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                        <div style="font-size: 1.8rem; font-weight: bold; color: #ffc107;">${stats.late_lectures}</div>
                        <div style="color: #6c757d; margin-top: 5px;">Late</div>
                    </div>
                </div>
                
                <table class="attendance-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
            `;
            
            // Sort records by date (newest first)
            const sortedRecords = stats.records.sort((a, b) => new Date(b.date) - new Date(a.date));
            
            sortedRecords.forEach(record => {
                const statusIcons = {
                    'present': '✅ Present',
                    'absent': '❌ Absent',
                    'late': '⏰ Late'
                };
                const statusIcon = statusIcons[record.status] || record.status;
                const date = new Date(record.date).toLocaleDateString('en-US', { 
                    year: 'numeric', 
                    month: 'short', 
                    day: 'numeric' 
                });
                const remarks = record.remarks || '-';
                
                modalContent += `
                    <tr>
                        <td>${date}</td>
                        <td>
                            <span class="status-badge status-${record.status}">
                                ${statusIcon}
                            </span>
                        </td>
                        <td>${remarks}</td>
                    </tr>
                `;
            });
            
            modalContent += `
                    </tbody>
                </table>
            `;
            
            document.getElementById('modalContent').innerHTML = modalContent;
            document.getElementById('detailModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('detailModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('detailModal');
            if (event.target == modal) {
                closeModal();
            }
        }
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>
