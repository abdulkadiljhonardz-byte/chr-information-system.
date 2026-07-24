CREATE DATABASE IF NOT EXISTS hrmis CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hrmis;

-- Users table
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  full_name VARCHAR(150) NOT NULL,
  contact_number VARCHAR(50) NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin','super_admin') NOT NULL DEFAULT 'user',
  suspended TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Personnel table
CREATE TABLE IF NOT EXISTS personnel (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizational_unit VARCHAR(150) NULL,
  item_number VARCHAR(50) NULL,
  employee_number VARCHAR(50) NULL,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  middle_name VARCHAR(100) NULL,
  employment_type ENUM('teaching','non_teaching') NOT NULL,
  position VARCHAR(150) NOT NULL,
  related_teaching VARCHAR(255) NULL,
  salary_grade VARCHAR(10) NULL,
  authorized_annual_salary DECIMAL(15,2) NULL,
  actual_annual_salary DECIMAL(15,2) NULL,
  step_no VARCHAR(10) NULL,
  area_code VARCHAR(10) NULL,
  department VARCHAR(150) NOT NULL,
  contact_number VARCHAR(50),
  atm_account_number VARCHAR(50) NULL,
  email VARCHAR(150),
  sex ENUM('M','F','N') NULL,
  date_of_birth DATE NULL,
  tin VARCHAR(20) NULL,
  gsis_bp_number VARCHAR(50) NULL,
  philhealth_number VARCHAR(50) NULL,
  pagibig_number VARCHAR(50) NULL,
  date_original_appointment DATE NULL,
  date_last_promotion DATE NULL,
  vice_of_item VARCHAR(255) NULL,
  status ENUM('single','married') NOT NULL DEFAULT 'single',
  civil_service_eligibility VARCHAR(255) NULL,
  comment_annotation TEXT NULL,
  is_retired TINYINT(1) NOT NULL DEFAULT 0,
  deleted_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hero content
CREATE TABLE IF NOT EXISTS hero_content (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  subtitle VARCHAR(500) NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  box_image_path VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Announcements
CREATE TABLE IF NOT EXISTS announcements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  body TEXT NOT NULL,
  image_path VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guidelines
CREATE TABLE IF NOT EXISTS guidelines (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  description TEXT,
  file_path VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Personnel documents (per-person PDF files)
CREATE TABLE IF NOT EXISTS personnel_documents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  personnel_id INT UNSIGNED NOT NULL,
  category ENUM('APPOINTMENT','BIRTH CERTIFICATE','MARRIAGE CERTIFICATE','PDS','OTHERS') NOT NULL DEFAULT 'OTHERS',
  original_name VARCHAR(255) NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_personnel_documents_personnel
    FOREIGN KEY (personnel_id) REFERENCES personnel(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Leave reports
CREATE TABLE IF NOT EXISTS leave_reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  personnel_id INT UNSIGNED NOT NULL,
  leave_type VARCHAR(100) NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  reason TEXT NULL,
  reported_by INT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_leave_reports_personnel
    FOREIGN KEY (personnel_id) REFERENCES personnel(id) ON DELETE CASCADE,
  CONSTRAINT fk_leave_reports_user
    FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin file uploads
CREATE TABLE IF NOT EXISTS admin_files (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category VARCHAR(100) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  uploaded_by INT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_admin_files_user
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit logs for admin/super_admin actions
CREATE TABLE IF NOT EXISTS audit_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  username VARCHAR(100) NOT NULL,
  action VARCHAR(255) NOT NULL,
  details TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_logs_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed data
INSERT INTO users (username, full_name, contact_number, email, password_hash, role, suspended) VALUES
  ('admin', 'Admin User', NULL, 'admin@local', '$2y$10$Ms71iNe5Zky39jtGTcA3YuijP.E/IStmnSVzTs/GD6KWM4/ZFyYz2', 'admin', 0),
  ('superadmin', 'Super Admin', NULL, 'superadmin@local', '$2y$10$0M3ZzPrRCT2SlXXnmp22aOGjk6FrabmaDbwfg85hPE36loz8sHLia', 'super_admin', 0),
  ('user', 'Standard User', NULL, 'user@local', '$2y$10$ZVyRyssG3Qwg/3QAiE0qPut4Cvs2QFUzx1T2xZ4j5lq0KPB9z4btu', 'user', 0);

INSERT INTO hero_content (title, subtitle, image_path, box_image_path) VALUES
  (
    'Human Resource Management Information System',
    'A focused portal for managing personnel and HR content.',
    'uploads/hero-default.jpg',
    NULL
  );

INSERT INTO announcements (title, body) VALUES
  ('Welcome to the HRMIS Portal', 'You are viewing a demo instance of the HRMIS. Use the sidebar to navigate between modules.'),
  ('Profile Updates', 'Please review your personal information and contact HR for corrections.');

INSERT INTO guidelines (title, description, file_path) VALUES
  ('Employee Handbook', 'General guidelines and policies for all employees.', NULL),
  ('Leave Application Process', 'Step-by-step reference for filing leave requests.', NULL);

INSERT INTO personnel (first_name, last_name, middle_name, employment_type, position, department, contact_number, email, status) VALUES
  ('Maria', 'Santos', 'L', 'teaching', 'Teacher I', 'Mathematics Department', '09171234567', 'maria.santos@example.com', 'single'),
  ('Jose', 'Cruz', NULL, 'teaching', 'Master Teacher II', 'Science Department', '09181234567', 'jose.cruz@example.com', 'married'),
  ('Ana', 'Reyes', 'D', 'non_teaching', 'Administrative Assistant', 'Registrar''s Office', '09191234567', 'ana.reyes@example.com', 'single'),
  ('Mark', 'Lopez', NULL, 'non_teaching', 'IT Support Staff', 'ICT Office', '09201234567', 'mark.lopez@example.com', 'married');
