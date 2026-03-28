-- Create table for student documents
CREATE TABLE IF NOT EXISTS student_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    document_type VARCHAR(50) NOT NULL,
    document_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_notes TEXT,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_student_documents (student_id),
    INDEX idx_document_type (document_type),
    INDEX idx_status (status)
);

-- Insert sample document types
INSERT IGNORE INTO document_types (document_type, description) VALUES 
('aadhar_card', 'Aadhar Card'),
('student_id', 'Student ID Card'),
('birth_certificate', 'Birth Certificate'),
('passport_photo', 'Passport Size Photo'),
('address_proof', 'Address Proof'),
('other', 'Other Documents');

-- Create document types table if not exists
CREATE TABLE IF NOT EXISTS document_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_type VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
