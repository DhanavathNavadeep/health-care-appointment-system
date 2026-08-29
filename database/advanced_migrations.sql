-- Advanced Healthcare Platform Migrations
-- Database: healthcare_system

-- Create doctor_attendance table
CREATE TABLE IF NOT EXISTS doctor_attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    check_in DATETIME NOT NULL,
    check_out DATETIME NULL,
    lat DECIMAL(10,8) NULL,
    lng DECIMAL(11,8) NULL,
    gps_verified TINYINT DEFAULT 1,
    total_hours DECIMAL(5,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create patient_verifications table (Aadhaar & Doctor license verify)
CREATE TABLE IF NOT EXISTS patient_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    aadhaar_encrypted TEXT NULL,
    document_path VARCHAR(255) NULL,
    license_number VARCHAR(100) NULL,
    status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
    verified_by INT NULL,
    verified_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create queues table for reception digital queue management
CREATE TABLE IF NOT EXISTS queues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    token_number VARCHAR(50) NOT NULL,
    department VARCHAR(100) NOT NULL,
    status ENUM('waiting', 'called', 'serving', 'completed') DEFAULT 'waiting',
    called_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Alter appointments table to support tokens and video rooms
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS qr_token VARCHAR(255) NULL UNIQUE;
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS token_number VARCHAR(50) NULL;
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS consultation_type ENUM('in-person', 'video') DEFAULT 'in-person';
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS video_room VARCHAR(100) NULL;

-- Alter prescriptions table to support e-signatures and QR verification
ALTER TABLE prescriptions ADD COLUMN IF NOT EXISTS doctor_signature TEXT NULL;
ALTER TABLE prescriptions ADD COLUMN IF NOT EXISTS qr_verify_code VARCHAR(255) NULL UNIQUE;

-- Alter doctors table to support license verification
ALTER TABLE doctors ADD COLUMN IF NOT EXISTS license_number VARCHAR(100) NULL;
ALTER TABLE doctors ADD COLUMN IF NOT EXISTS verification_status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending';

-- Apply performance Indexes
CREATE INDEX idx_doctor_attendance_doc ON doctor_attendance(doctor_id);
CREATE INDEX idx_patient_verifications_user ON patient_verifications(user_id);
CREATE INDEX idx_queues_app_id ON queues(appointment_id);
