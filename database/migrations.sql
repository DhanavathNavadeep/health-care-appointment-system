-- Enterprise Healthcare System Migrations
-- Database: healthcare_system

-- Create hospitals table
CREATE TABLE IF NOT EXISTS hospitals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(50) NOT NULL UNIQUE,
    address TEXT NOT NULL,
    colony VARCHAR(100) NULL,
    area VARCHAR(100) NULL,
    village_town_city VARCHAR(100) NULL,
    mandal VARCHAR(100) NULL,
    district VARCHAR(100) NULL,
    state VARCHAR(100) NULL,
    pincode VARCHAR(15) NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    website VARCHAR(100) NULL,
    departments TEXT NULL, -- comma-separated values
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create doctor_locations table
CREATE TABLE IF NOT EXISTS doctor_locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    colony VARCHAR(100) NULL,
    area VARCHAR(100) NULL,
    village_town_city VARCHAR(100) NULL,
    mandal VARCHAR(100) NULL,
    district VARCHAR(100) NULL,
    state VARCHAR(100) NULL,
    pincode VARCHAR(15) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create patient_locations table
CREATE TABLE IF NOT EXISTS patient_locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    colony VARCHAR(100) NULL,
    area VARCHAR(100) NULL,
    village_town_city VARCHAR(100) NULL,
    mandal VARCHAR(100) NULL,
    district VARCHAR(100) NULL,
    state VARCHAR(100) NULL,
    pincode VARCHAR(15) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create excel_import_logs table
CREATE TABLE IF NOT EXISTS excel_import_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    import_type ENUM('hospitals', 'doctors', 'patients') NOT NULL,
    imported_by INT NOT NULL,
    records_count INT DEFAULT 0,
    errors_count INT DEFAULT 0,
    error_details LONGTEXT NULL, -- JSON string of detailed row errors
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create oauth_users table
CREATE TABLE IF NOT EXISTS oauth_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    provider VARCHAR(50) DEFAULT 'google',
    provider_user_id VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY provider_user (provider, provider_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create audit_logs table
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create user_tokens table for Remember Me option
CREATE TABLE IF NOT EXISTS user_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    selector VARCHAR(255) NOT NULL UNIQUE,
    hashed_validator VARCHAR(255) NOT NULL,
    expires DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Alter users table
ALTER TABLE users ADD COLUMN IF NOT EXISTS google_id VARCHAR(255) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS otp_code VARCHAR(10) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS otp_expires DATETIME NULL;

-- Alter patients table
ALTER TABLE patients ADD COLUMN IF NOT EXISTS alt_phone VARCHAR(20) NULL;
ALTER TABLE patients ADD COLUMN IF NOT EXISTS emergency_contact VARCHAR(100) NULL;

-- Alter doctors table
ALTER TABLE doctors ADD COLUMN IF NOT EXISTS qualification VARCHAR(255) NULL;
ALTER TABLE doctors ADD COLUMN IF NOT EXISTS registration_number VARCHAR(100) NULL;
ALTER TABLE doctors ADD COLUMN IF NOT EXISTS consultation_fee DECIMAL(10,2) DEFAULT 150.00;
ALTER TABLE doctors ADD COLUMN IF NOT EXISTS hospital_id INT NULL;
ALTER TABLE doctors ADD COLUMN IF NOT EXISTS status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved';

-- Apply Indexes for Locations & Audits
CREATE INDEX idx_doctor_locations_id ON doctor_locations(doctor_id);
CREATE INDEX idx_patient_locations_id ON patient_locations(patient_id);
CREATE INDEX idx_audit_logs_user_id ON audit_logs(user_id);
CREATE INDEX idx_user_tokens_user_id ON user_tokens(user_id);

-- Insert Default Demo Hospital
INSERT INTO hospitals (id, name, code, address, colony, area, village_town_city, mandal, district, state, pincode, phone, email, website, departments, status)
VALUES (1, 'Deep Technologies General Hospital', 'DEEP-HOSP-01', '100 Innovation Way, Tech District', 'Inorbit Colony', 'Madhapur', 'Hyderabad', 'Serilingampally', 'Rangareddy', 'Telangana', '500081', '555-9000', 'hospital@deeptech.com', 'https://deeptech.com', 'Cardiology,Pediatrics,Orthopedics,Neurology', 'approved')
ON DUPLICATE KEY UPDATE id=id;
