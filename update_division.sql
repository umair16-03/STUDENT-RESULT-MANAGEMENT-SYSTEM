-- Add division column to students table
-- Run this in phpMyAdmin or your database management tool

-- Check if column exists and add if not
ALTER TABLE students ADD COLUMN division VARCHAR(10) DEFAULT 'A' AFTER class;

-- Verify the column was added
DESCRIBE students;

-- Test insert with division
INSERT INTO students (name, roll_number, class, division, email) 
VALUES ('Test Student', '999', '10A', 'A', 'test@email.com');
