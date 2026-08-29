-- Healthcare Appointment System Unified Database Schema for SQLite
-- Developed and Powered by Deep Technologies

-- 1. users table
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL, -- admin, doctor, patient, receptionist
    status VARCHAR(20) DEFAULT 'active',
    reset_token VARCHAR(255) NULL,
    reset_expires DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. admins table
CREATE TABLE IF NOT EXISTS admins (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INT NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 3. hospitals table
CREATE TABLE IF NOT EXISTS hospitals (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(50) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    address TEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'approved', -- approved, pending, rejected
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. clinics table
CREATE TABLE IF NOT EXISTS clinics (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    hospital_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    address TEXT NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    lat DECIMAL(10,8) NULL,
    lng DECIMAL(11,8) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hospital_id) REFERENCES hospitals(id) ON DELETE CASCADE
);

-- 5. departments table
CREATE TABLE IF NOT EXISTS departments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 6. patients table
CREATE TABLE IF NOT EXISTS patients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INT NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    dob DATE NOT NULL,
    gender VARCHAR(20) NOT NULL, -- male, female, other
    address TEXT NOT NULL,
    blood_group VARCHAR(5) NOT NULL,
    profile_pic VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 7. doctors table
CREATE TABLE IF NOT EXISTS doctors (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INT NOT NULL,
    clinic_id INT NOT NULL,
    department_id INT NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    specialization VARCHAR(100) NOT NULL,
    experience_years INT NOT NULL,
    bio TEXT NULL,
    profile_pic VARCHAR(255) NULL,
    consultation_fee DECIMAL(10,2) DEFAULT 100.00,
    available_days VARCHAR(255) DEFAULT 'Monday,Tuesday,Wednesday,Thursday,Friday',
    available_from TIME DEFAULT '09:00:00',
    available_to TIME DEFAULT '17:00:00',
    status VARCHAR(20) DEFAULT 'approved', -- approved, pending, rejected
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (clinic_id) REFERENCES clinics(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
);

-- 8. appointments table
CREATE TABLE IF NOT EXISTS appointments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    clinic_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    consultation_type VARCHAR(20) DEFAULT 'clinic', -- video, clinic
    status VARCHAR(20) DEFAULT 'pending', -- pending, confirmed, completed, cancelled, rescheduled
    reason TEXT NOT NULL,
    notes TEXT NULL,
    video_room VARCHAR(255) NULL,
    token_number VARCHAR(50) NULL,
    qr_token VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    FOREIGN KEY (clinic_id) REFERENCES clinics(id) ON DELETE CASCADE
);

-- 9. appointment_tokens table
CREATE TABLE IF NOT EXISTS appointment_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    appointment_id INT NOT NULL,
    token_number VARCHAR(50) NOT NULL,
    status VARCHAR(20) DEFAULT 'waiting', -- waiting, called, serving, completed
    called_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
);

-- 10. medical_records table
CREATE TABLE IF NOT EXISTS medical_records (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    visit_date DATE NOT NULL,
    diagnosis VARCHAR(255) NOT NULL,
    treatment TEXT NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);

-- 11. prescriptions table
CREATE TABLE IF NOT EXISTS prescriptions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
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
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);

-- 12. medicines table
CREATE TABLE IF NOT EXISTS medicines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL,
    stock_qty INT DEFAULT 0,
    expiry_date DATE NOT NULL,
    supplier_name VARCHAR(100) NULL,
    price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 13. lab_tests table
CREATE TABLE IF NOT EXISTS lab_tests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL,
    cost DECIMAL(10,2) NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 14. lab_reports table
CREATE TABLE IF NOT EXISTS lab_reports (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    patient_id INT NOT NULL,
    test_id INT NOT NULL,
    report_path VARCHAR(255) NOT NULL,
    status VARCHAR(20) DEFAULT 'pending', -- pending, completed
    uploaded_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (test_id) REFERENCES lab_tests(id) ON DELETE CASCADE
);

-- 15. payments table
CREATE TABLE IF NOT EXISTS payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    appointment_id INT NOT NULL,
    patient_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(20) NOT NULL, -- cash, card, upi
    status VARCHAR(20) DEFAULT 'pending', -- pending, completed, failed
    transaction_id VARCHAR(100) NULL UNIQUE,
    paid_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
);

-- 16. reviews table
CREATE TABLE IF NOT EXISTS reviews (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    rating INT NOT NULL CHECK(rating >= 1 AND rating <= 5),
    comment TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);

-- 17. doctor_schedules table
CREATE TABLE IF NOT EXISTS doctor_schedules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    doctor_id INT NOT NULL,
    day_of_week VARCHAR(20) NOT NULL, -- Monday, Tuesday, etc.
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_available BOOLEAN DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);

-- 18. doctor_locations table
CREATE TABLE IF NOT EXISTS doctor_locations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    doctor_id INT NOT NULL,
    area VARCHAR(100) NOT NULL,
    mandal VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    lat DECIMAL(10,8) NOT NULL,
    lng DECIMAL(11,8) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);

-- 19. attendance table
CREATE TABLE IF NOT EXISTS attendance (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    doctor_id INT NOT NULL,
    check_in DATETIME NOT NULL,
    check_out DATETIME NULL,
    lat DECIMAL(10,8) NOT NULL,
    lng DECIMAL(11,8) NOT NULL,
    status VARCHAR(20) DEFAULT 'pending', -- verified, anomalous, pending
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);

-- 20. notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INT NOT NULL,
    type VARCHAR(20) NOT NULL, -- sms, email, push
    recipient VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'pending', -- pending, sent, failed
    sent_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 21. audit_logs table
CREATE TABLE IF NOT EXISTS audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 22. verification_requests table
CREATE TABLE IF NOT EXISTS verification_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INT NOT NULL,
    document_type VARCHAR(50) NOT NULL, -- aadhaar, license, tax
    document_number VARCHAR(100) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    status VARCHAR(20) DEFAULT 'pending', -- approved, pending, rejected
    reviewed_by INT NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES admins(id) ON DELETE SET NULL
);

-- 23. settings table
CREATE TABLE IF NOT EXISTS settings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    value TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 24. system_logs table
CREATE TABLE IF NOT EXISTS system_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    log_level VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create Indexes
CREATE INDEX IF NOT EXISTS idx_users_username ON users(username);
CREATE INDEX IF NOT EXISTS idx_users_email ON users(email);
CREATE INDEX IF NOT EXISTS idx_patients_user_id ON patients(user_id);
CREATE INDEX IF NOT EXISTS idx_doctors_user_id ON doctors(user_id);
CREATE INDEX IF NOT EXISTS idx_appointments_date ON appointments(appointment_date);
CREATE INDEX IF NOT EXISTS idx_payments_appt ON payments(appointment_id);
CREATE INDEX IF NOT EXISTS idx_attendance_doc ON attendance(doctor_id);

-- Seed Data
INSERT OR IGNORE INTO users (id, username, email, password, role, status) VALUES
(1, 'admin', 'admin@deeptech.com', '$2y$10$wO0oH61Z7wFqA/B27/2uUeL1z1lJ1c1R1J9a5jE.GzP9Q/hO8o1bK', 'admin', 'active'),
(2, 'dr_smith', 'smith@deeptech.com', '$2y$10$wO0oH61Z7wFqA/B27/2uUeL1z1lJ1c1R1J9a5jE.GzP9Q/hO8o1bK', 'doctor', 'active'),
(3, 'john_doe', 'john@deeptech.com', '$2y$10$wO0oH61Z7wFqA/B27/2uUeL1z1lJ1c1R1J9a5jE.GzP9Q/hO8o1bK', 'patient', 'active'),
(4, 'receptionist', 'reception@deeptech.com', '$2y$10$wO0oH61Z7wFqA/B27/2uUeL1z1lJ1c1R1J9a5jE.GzP9Q/hO8o1bK', 'receptionist', 'active');

INSERT OR IGNORE INTO admins (id, user_id, first_name, last_name, phone) VALUES
(1, 1, 'System', 'Administrator', '555-0100');

INSERT OR IGNORE INTO hospitals (id, name, code, phone, email, address, status) VALUES
(1, 'Deep Technologies General Hospital', 'DEEP-HOSP-01', '555-9000', 'hospital@deeptech.com', 'Inorbit Colony, Madhapur, Hyderabad, Telangana, 500081, India', 'approved');

INSERT OR IGNORE INTO clinics (id, hospital_id, name, address, phone, email, lat, lng) VALUES
(1, 1, 'Madhapur OPD Branch', 'Madhapur Center, Hyderabad', '555-0190', 'madhapur@deeptech.com', 17.44850000, 78.37410000);

INSERT OR IGNORE INTO departments (id, name, description) VALUES
(1, 'Cardiology', 'Heart health and dynamic vascular care.'),
(2, 'Pediatrics', 'Children wellness and medical health.');

INSERT OR IGNORE INTO patients (id, user_id, first_name, last_name, phone, dob, gender, address, blood_group) VALUES
(1, 3, 'John', 'Doe', '555-1111', '1990-01-01', 'male', '789 Elm St, Hyderabad', 'O+');

INSERT OR IGNORE INTO doctors (id, user_id, clinic_id, department_id, first_name, last_name, phone, specialization, experience_years, bio, consultation_fee) VALUES
(1, 2, 1, 1, 'Sarah', 'Smith', '555-3333', 'Cardiology', 12, 'Board-certified cardiac clinical expert.', 150.00);

INSERT OR IGNORE INTO medicines (id, name, stock_qty, expiry_date, supplier_name, price) VALUES
(1, 'Lisinopril 10mg', 500, '2027-12-31', 'Med Labs Inc', 12.50),
(2, 'Amoxicillin 500mg', 300, '2027-06-30', 'Pharma Suppliers Ltd', 18.00);

INSERT OR IGNORE INTO lab_tests (id, name, cost, description) VALUES
(1, 'Complete Blood Count (CBC)', 45.00, 'Basic routine blood count values.'),
(2, 'Electrocardiogram (ECG)', 75.00, 'Vascular heart rhythm check.');

INSERT OR IGNORE INTO settings (name, value) VALUES
('auto_approve_verifications', '1'),
('sms_alerts_enabled', '1');
