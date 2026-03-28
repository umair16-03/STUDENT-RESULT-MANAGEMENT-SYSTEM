-- Update database for class-based subjects
USE srms_db;

-- Create class_subjects table (junction table)
CREATE TABLE IF NOT EXISTS class_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class VARCHAR(20) NOT NULL,
    subject_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_class_subject (class, subject_id)
);

-- Optional: Drop student_subjects table if it exists (since we're using class-based now)
-- DROP TABLE IF EXISTS student_subjects;

-- Insert some default class-subject assignments (you can modify these)
-- Class 10
INSERT IGNORE INTO class_subjects (class, subject_id) VALUES 
('10', (SELECT id FROM subjects WHERE name = 'Maths')),
('10', (SELECT id FROM subjects WHERE name = 'Physics')),
('10', (SELECT id FROM subjects WHERE name = 'Chemistry')),
('10', (SELECT id FROM subjects WHERE name = 'English')),
('10', (SELECT id FROM subjects WHERE name = 'Computer'));

-- Class 12
INSERT IGNORE INTO class_subjects (class, subject_id) VALUES 
('12', (SELECT id FROM subjects WHERE name = 'Maths')),
('12', (SELECT id FROM subjects WHERE name = 'Physics')),
('12', (SELECT id FROM subjects WHERE name = 'Chemistry')),
('12', (SELECT id FROM subjects WHERE name = 'English')),
('12', (SELECT id FROM subjects WHERE name = 'Computer'));

-- Class 8
INSERT IGNORE INTO class_subjects (class, subject_id) VALUES 
('8', (SELECT id FROM subjects WHERE name = 'Maths')),
('8', (SELECT id FROM subjects WHERE name = 'English')),
('8', (SELECT id FROM subjects WHERE name = 'Computer'));

-- Primary classes (example: Class 5)
INSERT IGNORE INTO class_subjects (class, subject_id) VALUES 
('5', (SELECT id FROM subjects WHERE name = 'Maths')),
('5', (SELECT id FROM subjects WHERE name = 'English'));
