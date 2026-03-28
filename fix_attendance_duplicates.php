<?php
require_once 'config/database.php';

echo "<h2>🔧 Fix Attendance Duplicates - Keep One Per Subject</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    echo "<p style='color: green;'>✅ Database connected successfully</p>";
    
    // Show current attendance status
    echo "<h3>📊 Current Attendance Status</h3>";
    $check_sql = "SELECT s.name as subject_name, COUNT(*) as record_count
                  FROM attendance a 
                  JOIN subjects s ON a.subject_id = s.id 
                  GROUP BY a.subject_id, s.name 
                  ORDER BY s.name";
    $result = $conn->query($check_sql);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #f0f0f0;'><th>Subject</th><th>Current Records</th><th>Target Records</th><th>Status</th></tr>";
    
    $has_duplicates = false;
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['subject_name'] . "</td>";
        echo "<td>" . $row['record_count'] . "</td>";
        echo "<td>1</td>";
        echo "<td>";
        if ($row['record_count'] > 1) {
            echo "<span style='color: red;'>❌ Has Duplicates</span>";
            $has_duplicates = true;
        } else {
            echo "<span style='color: green;'>✅ OK</span>";
        }
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    if ($has_duplicates) {
        echo "<h3>🧹 Fix All Duplicates - Keep Only One Record Per Subject</h3>";
        echo "<p>This will keep the most recent record for each subject and delete all older duplicates.</p>";
        
        if (isset($_GET['fix']) && $_GET['fix'] == 'all') {
            echo "<h3>🔄 Processing...</h3>";
            
            // Get all subjects with duplicates
            $duplicate_sql = "SELECT a.subject_id, s.name as subject_name, COUNT(*) as count
                             FROM attendance a 
                             JOIN subjects s ON a.subject_id = s.id 
                             GROUP BY a.subject_id, s.name 
                             HAVING COUNT(*) > 1";
            $duplicates = $conn->query($duplicate_sql);
            
            $total_deleted = 0;
            
            while ($duplicate = $duplicates->fetch_assoc()) {
                $subject_id = $duplicate['subject_id'];
                $subject_name = $duplicate['subject_name'];
                $record_count = $duplicate['count'];
                
                echo "<p>🔧 Fixing: $subject_name (Current: $record_count records)</p>";
                
                // Keep only the most recent record, delete all others
                $delete_sql = "DELETE FROM attendance 
                              WHERE subject_id = ? 
                              AND id NOT IN (
                                  SELECT * FROM (
                                      SELECT MAX(id) 
                                      FROM attendance 
                                      WHERE subject_id = ? 
                                      GROUP BY subject_id
                                  ) as latest
                              )";
                
                $stmt = $conn->prepare($delete_sql);
                $stmt->bind_param("ii", $subject_id, $subject_id);
                
                if ($stmt->execute()) {
                    $deleted_count = $stmt->affected_rows;
                    $total_deleted += $deleted_count;
                    echo "<p style='color: green;'>✅ Deleted $deleted_count duplicate records for $subject_name</p>";
                } else {
                    echo "<p style='color: red;'>❌ Error fixing $subject_name: " . $conn->error . "</p>";
                }
            }
            
            echo "<h3>🎉 Fix Complete!</h3>";
            echo "<p style='color: green; font-size: 1.2rem;'>Total duplicates deleted: $total_deleted</p>";
            
            // Show final status
            echo "<h3>📊 Final Status</h3>";
            $final_check_sql = "SELECT s.name as subject_name, COUNT(*) as record_count
                               FROM attendance a 
                               JOIN subjects s ON a.subject_id = s.id 
                               GROUP BY a.subject_id, s.name 
                               ORDER BY s.name";
            $final_result = $conn->query($final_check_sql);
            
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr style='background: #f0f0f0;'><th>Subject</th><th>Final Records</th><th>Status</th></tr>";
            
            while ($row = $final_result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['subject_name'] . "</td>";
                echo "<td>" . $row['record_count'] . "</td>";
                echo "<td>";
                if ($row['record_count'] == 1) {
                    echo "<span style='color: green;'>✅ Fixed</span>";
                } else {
                    echo "<span style='color: orange;'>⚠️ Still has issues</span>";
                }
                echo "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            echo "<p><a href='student_attendance_optimized.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>👤 Check Student View</a></p>";
            echo "<p><a href='fix_attendance_duplicates.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔄 Refresh Page</a></p>";
            
        } else {
            echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
            echo "<strong>⚠️ Warning:</strong> This will delete duplicate attendance records and keep only the most recent record for each subject.";
            echo "<br>This action cannot be undone.";
            echo "</div>";
            
            echo "<p><a href='fix_attendance_duplicates.php?fix=all' style='background: #dc3545; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-size: 1.1rem;'>🗑️ Fix All Duplicates Now</a></p>";
        }
    } else {
        echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<strong>✅ Good News:</strong> No duplicates found! All subjects have only one record each.";
        echo "</div>";
        
        echo "<p><a href='student_attendance_optimized.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>👤 Check Student View</a></p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>
