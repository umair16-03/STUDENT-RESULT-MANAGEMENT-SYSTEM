-- Add semester column to marks table
ALTER TABLE marks ADD COLUMN semester ENUM('Semester 1', 'Semester 2') NOT NULL DEFAULT 'Semester 1' AFTER subject_id;

-- Create index for better performance
CREATE INDEX idx_marks_semester ON marks(semester);
