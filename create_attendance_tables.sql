-- Create attendance tables for Student Result Management System

-- Create attendance table
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    class VARCHAR(20) NOT NULL,
    date DATE NOT NULL,
    status ENUM('present', 'absent', 'late') NOT NULL DEFAULT 'present',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    INDEX idx_student_attendance (student_id),
    INDEX idx_subject_attendance (subject_id),
    INDEX idx_date_attendance (date),
    INDEX idx_class_attendance (class),
    UNIQUE KEY unique_attendance (student_id, subject_id, date)
);

-- Create attendance_summary table for quick statistics
CREATE TABLE IF NOT EXISTS attendance_summary (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    class VARCHAR(20) NOT NULL,
    total_classes INT DEFAULT 0,
    present_count INT DEFAULT 0,
    absent_count INT DEFAULT 0,
    late_count INT DEFAULT 0,
    attendance_percentage DECIMAL(5,2) DEFAULT 0.00,
    month VARCHAR(7) NOT NULL,
    year VARCHAR(4) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    INDEX idx_student_summary (student_id),
    INDEX idx_subject_summary (subject_id),
    INDEX idx_month_summary (month, year),
    UNIQUE KEY unique_summary (student_id, subject_id, month, year)
);

-- Insert sample attendance data (optional)
-- This section can be uncommented for testing purposes

/*
-- Sample attendance data for testing
INSERT IGNORE INTO attendance (student_id, subject_id, class, date, status, remarks) 
SELECT s.id as student_id, sub.id as subject_id, s.class, 
       DATE_ADD(CURRENT_DATE(), INTERVAL - (FLOOR(RAND() * 30)) DAY) as date,
       CASE WHEN RAND() > 0.2 THEN 'present' WHEN RAND() > 0.1 THEN 'late' ELSE 'absent' END as status,
       CASE WHEN RAND() > 0.2 THEN 'Good' WHEN RAND() > 0.1 THEN 'Late' ELSE 'Absent' END as remarks
FROM students s 
CROSS JOIN subjects sub 
WHERE s.class IN ('8', '9', '10') 
LIMIT 50;
*/
