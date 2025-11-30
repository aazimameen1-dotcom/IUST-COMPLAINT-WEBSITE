-- IUST Complaint & Redressal Portal Database Schema
-- MySQL Database

CREATE DATABASE IF NOT EXISTS iust_complaints;
USE iust_complaints;

-- Users Table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    university_id VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    mobile VARCHAR(15),
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'faculty', 'staff', 'category_admin', 'super_admin') DEFAULT 'student',
    department VARCHAR(100),
    course VARCHAR(100),
    semester VARCHAR(20),
    profile_picture VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    email_verified TINYINT(1) DEFAULT 0,
    verification_token VARCHAR(100),
    reset_token VARCHAR(100),
    reset_token_expiry DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Complaint Categories Table
CREATE TABLE complaint_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(50),
    default_admin_id INT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (default_admin_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Complaint Subcategories Table
CREATE TABLE complaint_subcategories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES complaint_categories(id) ON DELETE CASCADE
);

-- Complaints Table
CREATE TABLE complaints (
    id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id VARCHAR(20) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    subcategory_id INT,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(255),
    incident_date DATE,
    status ENUM('pending', 'in_review', 'resolved', 'rejected', 'escalated') DEFAULT 'pending',
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    is_anonymous TINYINT(1) DEFAULT 0,
    assigned_to INT,
    resolution_details TEXT,
    user_satisfied TINYINT(1),
    satisfaction_date DATETIME,
    reopened TINYINT(1) DEFAULT 0,
    reopen_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    resolved_at DATETIME,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES complaint_categories(id),
    FOREIGN KEY (subcategory_id) REFERENCES complaint_subcategories(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
);

-- Complaint Attachments Table
CREATE TABLE complaint_attachments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(50),
    file_size INT,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE
);

-- Complaint Updates / Timeline Table
CREATE TABLE complaint_updates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT NOT NULL,
    user_id INT NOT NULL,
    update_type ENUM('status_change', 'comment', 'assignment', 'info_request', 'user_reply', 'resolution', 'escalation', 'reopen') NOT NULL,
    old_status VARCHAR(50),
    new_status VARCHAR(50),
    comment TEXT,
    is_internal TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Notifications Table
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    complaint_id INT,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('complaint_submitted', 'status_change', 'comment', 'assignment', 'resolution', 'info_request', 'system') NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE
);

-- FAQ Table
CREATE TABLE faq (
    id INT PRIMARY KEY AUTO_INCREMENT,
    question TEXT NOT NULL,
    answer TEXT NOT NULL,
    category VARCHAR(100),
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Settings Table
CREATE TABLE settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('text', 'number', 'boolean', 'json') DEFAULT 'text',
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Contact Messages Table
CREATE TABLE contact_messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    replied TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Admin Category Assignments Table
CREATE TABLE admin_category_assignments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    category_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES complaint_categories(id) ON DELETE CASCADE,
    UNIQUE KEY unique_assignment (admin_id, category_id)
);

-- Insert Default Categories
INSERT INTO complaint_categories (name, description, icon) VALUES
('Academic', 'Issues related to academics, courses, faculty, and teaching', 'fa-graduation-cap'),
('Examination', 'Exam-related grievances, results, evaluation issues', 'fa-file-alt'),
('Hostel', 'Hostel accommodation, facilities, and related issues', 'fa-building'),
('Transport', 'University transport services and related problems', 'fa-bus'),
('Infrastructure', 'Campus facilities, buildings, equipment issues', 'fa-tools'),
('Harassment / Ragging', 'Anti-ragging and harassment complaints', 'fa-shield-alt'),
('Administration', 'Administrative and miscellaneous issues', 'fa-university');

-- Insert Default Settings
INSERT INTO settings (setting_key, setting_value, setting_type, description) VALUES
('university_name', 'Islamic University of Science and Technology', 'text', 'University name'),
('university_short_name', 'IUST', 'text', 'University short name'),
('support_email', 'grievance@iust.ac.in', 'text', 'Support email address'),
('support_phone', '+91-1933-247954', 'text', 'Support phone number'),
('university_address', 'Awantipora, Pulwama, J&K - 192122', 'text', 'University address'),
('allow_anonymous', '1', 'boolean', 'Allow anonymous complaints'),
('max_file_size', '5242880', 'number', 'Maximum file upload size in bytes (5MB)'),
('complaint_sla_days', '15', 'number', 'SLA days for complaint resolution'),
('default_theme', 'light', 'text', 'Default theme (light/dark)');

-- Insert Default FAQ
INSERT INTO faq (question, answer, category, display_order) VALUES
('How do I file a complaint?', 'Login to your account, go to Dashboard, click on "File New Complaint", select the appropriate category, fill in the details, and submit.', 'General', 1),
('Can I file an anonymous complaint?', 'Yes, you can choose to keep your identity anonymous from the accused party. However, the grievance committee will have access to your details for investigation purposes.', 'Privacy', 2),
('What evidence should I provide?', 'Provide any relevant documents, screenshots, photos, or other proof that supports your complaint. This helps in faster resolution.', 'Filing', 3),
('How long does it take to resolve a complaint?', 'Most complaints are resolved within 15 working days. Complex cases may take longer, and you will be notified of any delays.', 'Timeline', 4),
('Can I edit my complaint after submission?', 'You cannot edit the main complaint, but you can add additional information or documents if requested by the committee.', 'Filing', 5),
('What happens if I am not satisfied with the resolution?', 'You can request a reopen within 7 days of resolution if you are not satisfied. The complaint will be reviewed again.', 'Resolution', 6);

-- Insert Default Super Admin (password: NewPassword123)
INSERT INTO users (name, university_id, email, password, role, is_active, email_verified) VALUES
('Super Admin', 'ADMIN001', 'admin@iust.ac.in', '$2y$10$Zg024tWM6ssxZ.AybUdMJeH/GJ//.WCqUOcWxZAz3Z0meRMWUOwqy', 'super_admin', 1, 1);

-- Create indexes for better performance
CREATE INDEX idx_complaints_user ON complaints(user_id);
CREATE INDEX idx_complaints_status ON complaints(status);
CREATE INDEX idx_complaints_category ON complaints(category_id);
CREATE INDEX idx_complaints_created ON complaints(created_at);
CREATE INDEX idx_notifications_user ON notifications(user_id);
CREATE INDEX idx_notifications_read ON notifications(is_read);
CREATE INDEX idx_updates_complaint ON complaint_updates(complaint_id);
