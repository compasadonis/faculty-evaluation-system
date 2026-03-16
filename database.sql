-- database.sql
CREATE DATABASE IF NOT EXISTS faculty_evaluation_system;
USE faculty_evaluation_system;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_type ENUM('student', 'faculty', 'admin') NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    profile_image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Faculty details table
CREATE TABLE faculty (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE,
    department VARCHAR(100) NOT NULL,
    subject VARCHAR(100) NOT NULL,
    bio TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Student details table
CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE,
    course VARCHAR(100) NOT NULL,
    year_level INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Evaluation criteria table
CREATE TABLE evaluation_criteria (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category VARCHAR(50) NOT NULL,
    label VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    is_active BOOLEAN DEFAULT TRUE
);

-- Evaluations table
CREATE TABLE evaluations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    faculty_id INT NOT NULL,
    semester VARCHAR(50) NOT NULL,
    academic_year VARCHAR(20) NOT NULL,
    comments TEXT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
);

-- Evaluation ratings table
CREATE TABLE evaluation_ratings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    evaluation_id INT NOT NULL,
    criteria_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    FOREIGN KEY (evaluation_id) REFERENCES evaluations(id) ON DELETE CASCADE,
    FOREIGN KEY (criteria_id) REFERENCES evaluation_criteria(id) ON DELETE CASCADE
);

-- Certificates table
CREATE TABLE certificates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    faculty_id INT NOT NULL,
    semester VARCHAR(50) NOT NULL,
    academic_year VARCHAR(20) NOT NULL,
    rating DECIMAL(3,2) NOT NULL,
    status ENUM('passed', 'failed') DEFAULT 'passed',
    issue_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    pdf_path VARCHAR(255),
    FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
);

-- Insert default evaluation criteria
INSERT INTO evaluation_criteria (category, label, description) VALUES
('teaching', 'Teaching Effectiveness', 'Ability to deliver lessons clearly and effectively'),
('knowledge', 'Subject Matter Expertise', 'Depth of knowledge in the subject area'),
('communication', 'Communication Skills', 'Ability to communicate ideas clearly'),
('management', 'Classroom Management', 'Effectiveness in managing classroom environment'),
('professionalism', 'Professionalism', 'Demonstrates professional conduct and ethics');

-- Insert sample users (passwords are hashed - use 'password123' for testing)
INSERT INTO users (user_type, email, password, first_name, last_name, profile_image) VALUES
('admin', 'admin@onecainta.edu.ph', '$2y$10$YourHashedPasswordHere', 'Admin', 'User', 'admin.jpg'),
('faculty', 'maria.santos@onecainta.edu.ph', '$2y$10$YourHashedPasswordHere', 'Maria', 'Santos', 'faculty1.jpg'),
('faculty', 'john.doe@onecainta.edu.ph', '$2y$10$YourHashedPasswordHere', 'John', 'Doe', 'faculty2.jpg'),
('student', 'juan.delacruz@onecainta.edu.ph', '$2y$10$YourHashedPasswordHere', 'Juan', 'Dela Cruz', 'student1.jpg');

-- Insert faculty details
INSERT INTO faculty (user_id, department, subject, bio) VALUES
(2, 'Information Technology', 'Web Development', 'Experienced web developer with 10 years in industry'),
(3, 'Computer Science', 'Data Structures', 'PhD in Computer Science, specializing in algorithms');

-- Insert student details
INSERT INTO students (user_id, course, year_level) VALUES
(4, 'BS Information Technology', 3);