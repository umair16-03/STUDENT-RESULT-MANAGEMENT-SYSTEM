<?php
require_once 'config/database.php';

echo "<h2>🧹 Clean Duplicate Attendance Records</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    echo "<p style='color: green;'>✅ Database connected successfully</p>";
    
    // Show current attendance records grouped by student and subject
    echo "<h3>📊 Current Attendance Records by Subject</h3>";
    $check_sql = "SELECT s.name as subject_name, COUNT(*) as record_count, 
                  GROUP_CONCAT(DISTINCT a.id) as record_ids,
                  GROUP_CONCAT(DISTINCT a.date) as dates
                  FROM attendance a 
                  JOIN subjects s ON a.subject_id = s.id 
                  GROUP BY a.subject_id, s.name 
                  ORDER BY s.name";
    $result = $conn->query($check_sql);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #f0f0f0;'><th>Subject</th><th>Record Count</th><th>Dates</th><th>Action</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['subject_name'] . "</td>";
        echo "<td>" . $row['record_count'] . "</td>";
        echo "<td>" . $row['dates'] . "</td>";
        echo "<td>";
        if ($row['record_count'] > 1) {
            echo "<a href='clean_attendance.php?action=clean&subject=" . urlencode($row['subject_name']) . "' style='color: red; text-decoration: none;'>🗑️ Clean Duplicates</a>";
        } else {
            echo "<span style='color: green;'>✅ OK</span>";
        }
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Clean duplicates if action is requested
    if (isset($_GET['action']) && $_GET['action'] == 'clean' && isset($_GET['subject'])) {
        $subject_name = $_GET['subject'];
        
        echo "<h3>🧹 Cleaning duplicates for: " . $subject_name . "</h3>";
        
        // Get subject ID
        $subject_sql = "SELECT id FROM subjects WHERE name = ?";
        $stmt = $conn->prepare($subject_sql);
        $stmt->bind_param("s", $subject_name);
        $stmt->execute();
        $subject = $stmt->get_result()->fetch_assoc();
        
        if ($subject) {
            $subject_id = $subject['id'];
            
            // Keep only the latest record for each date, delete others
            $delete_sql = "DELETE a1 FROM attendance a1
                          INNER JOIN attendance a2 
                          WHERE a1.subject_id = ? 
                          AND a1.id < a2.id 
                          AND a1.date = a2.date 
                          AND a1.student_id = a2.student_id";
            
            $stmt = $conn->prepare($delete_sql);
            $stmt->bind_param("i", $subject_id);
            
            if ($stmt->execute()) {
                $deleted_count = $stmt->affected_rows;
                echo "<p style='color: green;'>✅ Deleted $deleted_count duplicate records for $subject_name</p>";
                
                // Show remaining records
                $remaining_sql = "SELECT COUNT(*) as count FROM attendance WHERE subject_id = ?";
                $stmt = $conn->prepare($remaining_sql);
                $stmt->bind_param("i", $subject_id);
                $stmt->execute();
                $remaining = $stmt->get_result()->fetch_assoc();
                
                echo "<p style='color: blue;'>📊 Remaining records for $subject_name: " . $remaining['count'] . "</p>";
                
                echo "<p><a href='clean_attendance.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔄 Refresh Page</a></p>";
                
            } else {
                echo "<p style='color: red;'>❌ Error cleaning duplicates: " . $conn->error . "</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Subject not found: $subject_name</p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>🔧 Manual Clean Options:</h3>";
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
    echo "<p><strong>If automatic cleaning doesn't work:</strong></p>";
    echo "<ol>";
    echo "<li>Go to phpMyAdmin</li>";
    echo "<li>Select your database</li>";
    echo "<li>Click on 'attendance' table</li>";
    echo "<li>Look for duplicate records with same subject, student, and date</li>";
    echo "<li>Delete the older duplicates manually</li>";
    echo "</ol>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>
