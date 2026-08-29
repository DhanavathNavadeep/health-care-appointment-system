-- Database Updates for Deep Technologies Healthcare Solutions Enterprise Platform

-- 1. qr_codes table
CREATE TABLE IF NOT EXISTS qr_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    qr_code_path VARCHAR(255) NULL,
    qr_token VARCHAR(255) NOT NULL UNIQUE,
    scanned_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. attendance_logs table
CREATE TABLE IF NOT EXISTS attendance_logs (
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

-- 3. video_consultations table
CREATE TABLE IF NOT EXISTS video_consultations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    meeting_link VARCHAR(255) NOT NULL,
    meeting_room VARCHAR(100) NOT NULL,
    consultation_notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. whatsapp_notifications table
CREATE TABLE IF NOT EXISTS whatsapp_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_phone VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    sent_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. patient_verifications table (Aadhaar & License encryption logs)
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

-- 6. appointment_tokens table
CREATE TABLE IF NOT EXISTS appointment_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    token_number VARCHAR(50) NOT NULL,
    status ENUM('waiting', 'called', 'serving', 'completed') DEFAULT 'waiting',
    called_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. prescriptions table (E-signatures & QR codes)
CREATE TABLE IF NOT EXISTS prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    medicine_name VARCHAR(100) NOT NULL,
    dosage VARCHAR(50) NOT NULL,
    frequency VARCHAR(50) NOT NULL,
    duration VARCHAR(50) NOT NULL,
    instructions TEXT NULL,
    doctor_signature TEXT NULL,
    qr_verify_code VARCHAR(255) NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. hospital_analytics table
CREATE TABLE IF NOT EXISTS hospital_analytics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hospital_id INT NOT NULL,
    total_patients INT DEFAULT 0,
    total_doctors INT DEFAULT 0,
    total_appointments INT DEFAULT 0,
    total_revenue DECIMAL(12,2) DEFAULT 0.00,
    log_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. audit_logs table
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add performance Indexes
CREATE INDEX IF NOT EXISTS idx_qr_codes_app ON qr_codes(appointment_id);
CREATE INDEX IF NOT EXISTS idx_attendance_logs_doc ON attendance_logs(doctor_id);
CREATE INDEX IF NOT EXISTS idx_video_cons_app ON video_consultations(appointment_id);
CREATE INDEX IF NOT EXISTS idx_wa_notif_phone ON whatsapp_notifications(recipient_phone);
CREATE INDEX IF NOT EXISTS idx_pat_verif_user ON patient_verifications(user_id);
CREATE INDEX IF NOT EXISTS idx_appt_tok_app ON appointment_tokens(appointment_id);
CREATE INDEX IF NOT EXISTS idx_prescr_app ON prescriptions(appointment_id);
CREATE INDEX IF NOT EXISTS idx_hosp_anal_hosp ON hospital_analytics(hospital_id);
CREATE INDEX IF NOT EXISTS idx_audit_logs_user ON audit_logs(user_id);
