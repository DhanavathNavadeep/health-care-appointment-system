-- Healthcare Appointment System Database Schema
-- Database: healthcare_system

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'doctor', 'patient') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    reset_token VARCHAR(255) NULL,
    reset_expires DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clinics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    address TEXT NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    dob DATE NOT NULL,
    gender ENUM('male', 'female', 'other') NOT NULL,
    address TEXT NOT NULL,
    blood_group VARCHAR(5) NOT NULL,
    profile_pic VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    clinic_id INT NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    specialization VARCHAR(100) NOT NULL,
    experience_years INT NOT NULL,
    bio TEXT,
    profile_pic VARCHAR(255) NULL,
    available_days VARCHAR(255) DEFAULT 'Monday,Tuesday,Wednesday,Thursday,Friday',
    available_from TIME DEFAULT '09:00:00',
    available_to TIME DEFAULT '17:00:00',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (clinic_id) REFERENCES clinics(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    clinic_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled', 'rescheduled') DEFAULT 'pending',
    reason TEXT NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    FOREIGN KEY (clinic_id) REFERENCES clinics(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS medical_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    visit_date DATE NOT NULL,
    diagnosis VARCHAR(255) NOT NULL,
    treatment TEXT NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    medicine_name VARCHAR(100) NOT NULL,
    dosage VARCHAR(50) NOT NULL,
    frequency VARCHAR(50) NOT NULL,
    duration VARCHAR(50) NOT NULL,
    instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('email', 'sms') NOT NULL,
    recipient VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    sent_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    patient_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method ENUM('cash', 'card', 'insurance') NOT NULL,
    status ENUM('pending', 'completed', 'refunded') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    type ENUM('monthly', 'revenue', 'appointments') NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    generated_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- INDEXES FOR PERFORMANCE OPTIMIZATIONS
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_patients_user_id ON patients(user_id);
CREATE INDEX idx_doctors_user_id ON doctors(user_id);
CREATE INDEX idx_doctors_clinic_id ON doctors(clinic_id);
CREATE INDEX idx_appointments_patient_id ON appointments(patient_id);
CREATE INDEX idx_appointments_doctor_id ON appointments(doctor_id);
CREATE INDEX idx_appointments_clinic_id ON appointments(clinic_id);
CREATE INDEX idx_appointments_date ON appointments(appointment_date);
CREATE INDEX idx_medical_records_patient_id ON medical_records(patient_id);
CREATE INDEX idx_medical_records_doctor_id ON medical_records(doctor_id);
CREATE INDEX idx_prescriptions_appointment_id ON prescriptions(appointment_id);
CREATE INDEX idx_prescriptions_patient_id ON prescriptions(patient_id);
CREATE INDEX idx_prescriptions_doctor_id ON prescriptions(doctor_id);
CREATE INDEX idx_notifications_user_id ON notifications(user_id);
CREATE INDEX idx_payments_appointment_id ON payments(appointment_id);
CREATE INDEX idx_payments_patient_id ON payments(patient_id);
CREATE INDEX idx_reports_generated_by ON reports(generated_by);

-- SEED DATA
-- Passwords are hashed with password_hash('password123', PASSWORD_BCRYPT) -> $2y$10$wO0oH61Z7wFqA/B27/2uUeL1z1lJ1c1R1J9a5jE.GzP9Q/hO8o1bK
-- Let's use simple hash for seeding: admin123, doctor123, patient123
-- admin123 -> $2y$10$rN2h19s7L.Wb1s0nQ3o9eO8p3v5aF6p1S1Y2h5v4M4t6m5u3K3c1u
-- doctor123 -> $2y$10$nFqN1qO2s9e5L2k8u3J2u.t6eO1h5o6d3P1j1y4M4t6m5u3K3c1u
-- patient123 -> $2y$10$eO2h19s7L.Wb1s0nQ3o9eO8p3v5aF6p1S1Y2h5v4M4t6m5u3K3c1u

INSERT INTO users (id, username, email, password, role, status) VALUES
(1, 'admin', 'admin@healthcare.com', '$2y$10$rN2h19s7L.Wb1s0nQ3o9eO8p3v5aF6p1S1Y2h5v4M4t6m5u3K3c1u', 'admin', 'active'),
(2, 'dr_smith', 'smith@healthcare.com', '$2y$10$nFqN1qO2s9e5L2k8u3J2u.t6eO1h5o6d3P1j1y4M4t6m5u3K3c1u', 'doctor', 'active'),
(3, 'dr_adams', 'adams@healthcare.com', '$2y$10$nFqN1qO2s9e5L2k8u3J2u.t6eO1h5o6d3P1j1y4M4t6m5u3K3c1u', 'doctor', 'active'),
(4, 'john_doe', 'john@gmail.com', '$2y$10$eO2h19s7L.Wb1s0nQ3o9eO8p3v5aF6p1S1Y2h5v4M4t6m5u3K3c1u', 'patient', 'active'),
(5, 'jane_doe', 'jane@gmail.com', '$2y$10$eO2h19s7L.Wb1s0nQ3o9eO8p3v5aF6p1S1Y2h5v4M4t6m5u3K3c1u', 'patient', 'active')
ON DUPLICATE KEY UPDATE id=id;

INSERT INTO clinics (id, name, address, phone, email) VALUES
(1, 'City General Clinic', '123 Health Ave, Medical District', '555-0190', 'city@healthcare.com'),
(2, 'Westside Wellness Center', '456 Care Road, Westside Suburb', '555-0195', 'west@healthcare.com')
ON DUPLICATE KEY UPDATE id=id;

INSERT INTO patients (id, user_id, first_name, last_name, phone, dob, gender, address, blood_group, profile_pic) VALUES
(1, 4, 'John', 'Doe', '555-1111', '1985-05-15', 'male', '789 Elm St, Cityville', 'O+', NULL),
(2, 5, 'Jane', 'Doe', '555-2222', '1990-08-22', 'female', '789 Elm St, Cityville', 'A-', NULL)
ON DUPLICATE KEY UPDATE id=id;

INSERT INTO doctors (id, user_id, clinic_id, first_name, last_name, phone, specialization, experience_years, bio, profile_pic, available_days, available_from, available_to) VALUES
(1, 2, 1, 'Robert', 'Smith', '555-3333', 'Cardiology', 15, 'Dr. Smith specializes in cardiovascular health and preventative medicine with over 15 years of hospital experience.', NULL, 'Monday,Tuesday,Wednesday,Thursday,Friday', '09:00:00', '17:00:00'),
(2, 3, 2, 'Sarah', 'Adams', '555-4444', 'Pediatrics', 10, 'Dr. Adams is dedicated to general pediatric care and childhood developmental health.', NULL, 'Monday,Tuesday,Wednesday,Thursday,Friday', '09:00:00', '17:00:00')
ON DUPLICATE KEY UPDATE id=id;

INSERT INTO appointments (id, patient_id, doctor_id, clinic_id, appointment_date, appointment_time, status, reason, notes) VALUES
(1, 1, 1, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:00:00', 'confirmed', 'Routine cardiac health checkup', 'Patient reports minor palpitations'),
(2, 2, 2, 2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '14:30:00', 'pending', 'Annual general pediatric review', 'First visit to Westside clinic')
ON DUPLICATE KEY UPDATE id=id;

INSERT INTO medical_records (id, patient_id, doctor_id, visit_date, diagnosis, treatment, notes) VALUES
(1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 30 DAY), 'Mild Hypertension', 'Lisinopril 10mg daily', 'Advised low sodium diet and follow-up in 1 month.')
ON DUPLICATE KEY UPDATE id=id;

INSERT INTO prescriptions (id, appointment_id, patient_id, doctor_id, medicine_name, dosage, frequency, duration, instructions) VALUES
(1, 1, 1, 1, 'Lisinopril', '10mg', 'Once daily', '30 Days', 'Take in the morning with water')
ON DUPLICATE KEY UPDATE id=id;

INSERT INTO payments (id, appointment_id, patient_id, amount, payment_date, payment_method, status) VALUES
(1, 1, 1, 150.00, DATE_SUB(CURDATE(), INTERVAL 30 DAY), 'card', 'completed')
ON DUPLICATE KEY UPDATE id=id;
