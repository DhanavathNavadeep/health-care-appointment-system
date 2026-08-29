-- =====================================================================
-- Health Care Appointment System - Enterprise Database Schema
-- Technology stack: PHP, MySQL
-- Powered by Deep Technologies
-- Version: v1.0.0 Enterprise Edition
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `healthcare_system` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `healthcare_system`;

-- 1. USERS REGISTRY TABLE
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) UNIQUE NOT NULL,
  `email` VARCHAR(100) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'hospital_admin', 'doctor_admin', 'reception_admin', 'laboratory_admin', 'pharmacy_admin', 'billing_admin', 'hr_admin', 'patient') NOT NULL,
  `status` ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
  `two_factor_enabled` TINYINT(1) DEFAULT 0,
  `two_factor_secret` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. HOSPITALS PROFILE TABLE
CREATE TABLE IF NOT EXISTS `hospitals` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(20) UNIQUE NOT NULL, -- Format: HSP000001
  `name` VARCHAR(150) NOT NULL,
  `license_number` VARCHAR(50) NOT NULL,
  `registration_number` VARCHAR(50) NOT NULL,
  `category` VARCHAR(50) DEFAULT 'Multi-Specialty',
  `type` VARCHAR(50) DEFAULT 'Private',
  `established_year` INT NOT NULL,
  `owner_name` VARCHAR(100) NOT NULL,
  `address` TEXT NOT NULL,
  `colony` VARCHAR(100) DEFAULT NULL,
  `area` VARCHAR(100) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `mandal` VARCHAR(100) NOT NULL,
  `district` VARCHAR(100) NOT NULL,
  `state` VARCHAR(100) NOT NULL,
  `pincode` VARCHAR(10) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `emergency_contact` VARCHAR(20) NOT NULL,
  `website` VARCHAR(100) DEFAULT NULL,
  `lat` DECIMAL(10, 8) DEFAULT NULL,
  `lng` DECIMAL(11, 8) DEFAULT NULL,
  `operating_status` ENUM('Active', 'Inactive') DEFAULT 'Active',
  `logo` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. HOSPITAL BRANCHES TABLE
CREATE TABLE IF NOT EXISTS `hospital_branches` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `hospital_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `address` TEXT NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `lat` DECIMAL(10, 8) DEFAULT NULL,
  `lng` DECIMAL(11, 8) DEFAULT NULL,
  `status` ENUM('Active', 'Inactive') DEFAULT 'Active',
  FOREIGN KEY (`hospital_id`) REFERENCES `hospitals`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. DEPARTMENTS SCHEMA TABLE
CREATE TABLE IF NOT EXISTS `hospital_departments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `hospital_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `type` ENUM('clinical', 'diagnostic', 'support') NOT NULL,
  `description` TEXT DEFAULT NULL,
  `head_of_department` VARCHAR(100) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `rooms_count` INT DEFAULT 5,
  `beds_count` INT DEFAULT 10,
  `status` ENUM('Active', 'Inactive') DEFAULT 'Active',
  FOREIGN KEY (`hospital_id`) REFERENCES `hospitals`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. STAFF LEDGER TABLE
CREATE TABLE IF NOT EXISTS `hospital_staff` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(20) UNIQUE NOT NULL, -- Format: EMP000001
  `hospital_id` INT NOT NULL,
  `user_id` INT DEFAULT NULL,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `role` VARCHAR(50) NOT NULL,
  `status` ENUM('Active', 'Inactive') DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`hospital_id`) REFERENCES `hospitals`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. HOSPITAL DOCUMENTS REGISTRY
CREATE TABLE IF NOT EXISTS `hospital_documents` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `hospital_id` INT NOT NULL,
  `title` VARCHAR(100) NOT NULL,
  `doc_type` VARCHAR(50) NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`hospital_id`) REFERENCES `hospitals`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. PATIENTS PROFILE TABLE
CREATE TABLE IF NOT EXISTS `patients` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNIQUE NOT NULL,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `dob` DATE NOT NULL,
  `gender` ENUM('male', 'female', 'other') NOT NULL,
  `address` TEXT NOT NULL,
  `blood_group` VARCHAR(5) NOT NULL,
  `insurance_num` VARCHAR(50) DEFAULT NULL,
  `emergency_contact` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. DOCTORS PROFILE TABLE
CREATE TABLE IF NOT EXISTS `doctors` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNIQUE NOT NULL,
  `hospital_id` INT DEFAULT 1,
  `clinic_id` INT DEFAULT 1,
  `department_id` INT NOT NULL,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `qualification` VARCHAR(100) NOT NULL,
  `specialization` VARCHAR(100) NOT NULL,
  `experience_years` INT NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `bio` TEXT DEFAULT NULL,
  `consultation_fee` DECIMAL(10, 2) DEFAULT 0.00,
  `available_days` VARCHAR(100) NOT NULL,
  `available_from` TIME NOT NULL,
  `available_to` TIME NOT NULL,
  `room_number` VARCHAR(10) NOT NULL,
  `status` ENUM('Available', 'Busy', 'On Leave') DEFAULT 'Available',
  `reg_num` VARCHAR(50) UNIQUE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. DOCTOR LEAVE MANAGEMENT TABLE
CREATE TABLE IF NOT EXISTS `doctor_leaves` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `doctor_id` INT NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `reason` TEXT NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
  FOREIGN KEY (`doctor_id`) REFERENCES `doctors`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. APPOINTMENTS SCHEDULE TABLE
CREATE TABLE IF NOT EXISTS `appointments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id` INT NOT NULL,
  `doctor_id` INT NOT NULL,
  `hospital_id` INT DEFAULT 1,
  `appointment_date` DATE NOT NULL,
  `appointment_time` TIME NOT NULL,
  `consultation_type` ENUM('clinic', 'video') DEFAULT 'clinic',
  `status` ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
  `reason` VARCHAR(255) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `token_number` VARCHAR(10) DEFAULT NULL,
  `qr_token` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`doctor_id`) REFERENCES `doctors`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. LIVE QUEUES TOKENS TABLE
CREATE TABLE IF NOT EXISTS `queues` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `appointment_id` INT NOT NULL,
  `token_number` VARCHAR(10) NOT NULL,
  `department` VARCHAR(100) NOT NULL,
  `status` ENUM('waiting', 'called', 'serving', 'completed') DEFAULT 'waiting',
  `called_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. PHARMACY MEDICINES INVENTORY
CREATE TABLE IF NOT EXISTS `medicines` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `stock_qty` INT NOT NULL,
  `expiry_date` DATE NOT NULL,
  `supplier_name` VARCHAR(100) NOT NULL,
  `price` DECIMAL(10, 2) NOT NULL,
  `barcode` VARCHAR(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 13. BILLING & GST INVOICES TABLE
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `appointment_id` INT NOT NULL,
  `patient_id` INT NOT NULL,
  `amount` DECIMAL(10, 2) NOT NULL,
  `cgst` DECIMAL(10, 2) NOT NULL, -- 9%
  `sgst` DECIMAL(10, 2) NOT NULL, -- 9%
  `gross` DECIMAL(10, 2) NOT NULL,
  `payment_method` ENUM('Cash', 'UPI', 'Razorpay', 'Card') NOT NULL,
  `status` ENUM('pending', 'completed', 'refunded') DEFAULT 'pending',
  `transaction_id` VARCHAR(100) DEFAULT NULL,
  `paid_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 14. MEDICAL RECORDS TABLE
CREATE TABLE IF NOT EXISTS `medical_records` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id` INT NOT NULL,
  `doctor_id` INT NOT NULL,
  `visit_date` DATE NOT NULL,
  `diagnosis` VARCHAR(255) NOT NULL,
  `treatment` TEXT NOT NULL,
  `notes` TEXT DEFAULT NULL,
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`doctor_id`) REFERENCES `doctors`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 15. DIGITAL PRESCRIPTIONS TABLE
CREATE TABLE IF NOT EXISTS `prescriptions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `appointment_id` INT NOT NULL,
  `patient_id` INT NOT NULL,
  `doctor_id` INT NOT NULL,
  `medicine_name` VARCHAR(150) NOT NULL,
  `dosage` VARCHAR(50) NOT NULL,
  `frequency` VARCHAR(50) NOT NULL,
  `duration` VARCHAR(50) NOT NULL,
  `instructions` TEXT DEFAULT NULL,
  `doctor_signature` LONGTEXT DEFAULT NULL,
  `qr_verify_code` VARCHAR(100) DEFAULT NULL,
  FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`doctor_id`) REFERENCES `doctors`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 16. LAB TEST DIRECTORY TABLE
CREATE TABLE IF NOT EXISTS `lab_tests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `cost` DECIMAL(10, 2) NOT NULL,
  `description` TEXT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 17. LAB REPORTS RECORDS TABLE
CREATE TABLE IF NOT EXISTS `lab_reports` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id` INT NOT NULL,
  `test_id` INT NOT NULL,
  `report_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending', 'completed') DEFAULT 'pending',
  `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`test_id`) REFERENCES `lab_tests`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 18. PROXIMITY ATTENDANCE TRACKER
CREATE TABLE IF NOT EXISTS `doctor_attendance` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `doctor_id` INT NOT NULL,
  `check_in` DATETIME NOT NULL,
  `check_out` DATETIME DEFAULT NULL,
  `lat` DECIMAL(10, 8) DEFAULT NULL,
  `lng` DECIMAL(11, 8) DEFAULT NULL,
  `status` ENUM('verified', 'unverified') DEFAULT 'verified',
  FOREIGN KEY (`doctor_id`) REFERENCES `doctors`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 19. NOTIFICATIONS ARCHIVE LOG
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `type` ENUM('email', 'sms', 'whatsapp', 'push') NOT NULL,
  `recipient` VARCHAR(100) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
  `sent_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 20. IDENTITY VERIFICATION MODULE
CREATE TABLE IF NOT EXISTS `verification_requests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `document_type` VARCHAR(100) NOT NULL,
  `document_number` VARCHAR(100) NOT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
  `reviewed_by` INT DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 21. SYSTEM CONFIGURATION VARIABLES
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) UNIQUE NOT NULL,
  `value` TEXT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 22. BED & ICU WARD INVENTORY
CREATE TABLE IF NOT EXISTS `beds` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `room_number` VARCHAR(20) NOT NULL,
  `type` ENUM('ICU', 'NICU', 'PICU', 'General Ward', 'Private Room') NOT NULL,
  `status` ENUM('available', 'occupied', 'maintenance') DEFAULT 'available',
  `patient_id` INT DEFAULT NULL,
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 23. OPERATION THEATRE SCHEDULING
CREATE TABLE IF NOT EXISTS `ot_schedules` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `room` VARCHAR(20) NOT NULL,
  `surgeon_id` INT NOT NULL,
  `patient_id` INT NOT NULL,
  `operation_time` DATETIME NOT NULL,
  `status` ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
  FOREIGN KEY (`surgeon_id`) REFERENCES `doctors`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 24. EMERGENCY SOS DISPATCH LOGS
CREATE TABLE IF NOT EXISTS `emergencies` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `patient_name` VARCHAR(100) NOT NULL,
  `contact` VARCHAR(20) NOT NULL,
  `location` TEXT NOT NULL,
  `status` ENUM('ambulance_requested', 'ambulance_dispatched', 'admitted', 'resolved') DEFAULT 'ambulance_requested',
  `severity` ENUM('normal', 'moderate', 'critical') DEFAULT 'normal',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 25. SYSTEM SECURITY AUDIT LOGS
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `action` VARCHAR(150) NOT NULL,
  `details` TEXT NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `device` VARCHAR(150) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 26. PATIENT FAMILY ACCOUNTS
CREATE TABLE IF NOT EXISTS `family_members` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `relationship` VARCHAR(50) NOT NULL,
  `dob` DATE NOT NULL,
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 27. PATIENT VACCINATION HISTORY
CREATE TABLE IF NOT EXISTS `vaccinations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id` INT NOT NULL,
  `vaccine_name` VARCHAR(100) NOT NULL,
  `dose_number` INT NOT NULL,
  `date_given` DATE NOT NULL,
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 28. PATIENT ALLERGY REGISTRY
CREATE TABLE IF NOT EXISTS `allergies` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id` INT NOT NULL,
  `allergen` VARCHAR(100) NOT NULL,
  `severity` ENUM('low', 'medium', 'high') DEFAULT 'low',
  `reaction` VARCHAR(255) DEFAULT NULL,
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 29. PATIENT INSURANCE DETAILS
CREATE TABLE IF NOT EXISTS `insurance` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id` INT NOT NULL,
  `policy_number` VARCHAR(50) NOT NULL,
  `provider` VARCHAR(100) NOT NULL,
  `expiry_date` DATE NOT NULL,
  `cover_amount` DECIMAL(12, 2) NOT NULL,
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =====================================================================
-- SEED DATA FOR ENTERPRISE DEMO STAGING
-- =====================================================================

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `status`, `two_factor_enabled`) VALUES
(1, 'admin', 'admin@deeptech.com', 'password123', 'admin', 'active', 0),
(2, 'dr_smith', 'smith@deeptech.com', 'password123', 'doctor_admin', 'active', 0),
(3, 'john_doe', 'john@deeptech.com', 'password123', 'patient', 'active', 0),
(4, 'receptionist', 'reception@deeptech.com', 'password123', 'reception_admin', 'active', 0),
(5, 'pharmacy_admin', 'pharm@deeptech.com', 'password123', 'pharmacy_admin', 'active', 0),
(6, 'billing_admin', 'bill@deeptech.com', 'password123', 'billing_admin', 'active', 0),
(7, 'laboratory_admin', 'lab@deeptech.com', 'password123', 'laboratory_admin', 'active', 0),
(8, 'hr_admin', 'hr@deeptech.com', 'password123', 'hr_admin', 'active', 0);

INSERT INTO `hospitals` (`id`, `code`, `name`, `license_number`, `registration_number`, `established_year`, `owner_name`, `address`, `area`, `city`, `mandal`, `district`, `state`, `pincode`, `email`, `phone`, `emergency_contact`, `logo`, `operating_status`) VALUES
(1, 'HSP000001', 'Deep Technologies General Hospital', 'LIC-90284', 'REG-812739', 2018, 'Deep Technologies Pvt Ltd', 'Inorbit Colony, Madhapur, Hyderabad, Telangana, 500081, India', 'Madhapur', 'Hyderabad', 'Serilingampally', 'Rangareddy', 'Telangana', '500081', 'hospital@deeptech.com', '555-9000', '555-9988', 'favicon.ico', 'Active');

INSERT INTO `hospital_branches` (`id`, `hospital_id`, `name`, `address`, `phone`, `email`, `lat`, `lng`, `status`) VALUES
(1, 1, 'Madhapur OPD Branch', 'Madhapur Center, Hyderabad', '555-0190', 'madhapur@deeptech.com', 17.44850000, 78.37410000, 'Active'),
(2, 1, 'Kondapur General OPD', 'Kondapur Main Road, Hyderabad', '555-0195', 'kondapur@deeptech.com', 17.46220000, 78.35680000, 'Active');

INSERT INTO `patients` (`id`, `user_id`, `first_name`, `last_name`, `phone`, `dob`, `gender`, `address`, `blood_group`, `insurance_num`, `emergency_contact`) VALUES
(1, 3, 'John', 'Doe', '555-1111', '1990-01-01', 'male', '789 Elm St, Hyderabad', 'O+', 'INS-90184-22', 'Mary Doe (555-2222)');

INSERT INTO `doctors` (`id`, `user_id`, `hospital_id`, `clinic_id`, `department_id`, `first_name`, `last_name`, `qualification`, `specialization`, `experience_years`, `phone`, `email`, `consultation_fee`, `available_days`, `available_from`, `available_to`, `room_number`, `reg_num`, `status`) VALUES
(1, 2, 1, 1, 4, 'Sarah', 'Smith', 'MBBS, MD (Cardiology)', 'Cardiology', 12, '555-3333', 'smith@deeptech.com', 150.00, 'Monday,Tuesday,Wednesday,Thursday,Friday', '09:00:00', '17:00:00', 'RM-304', 'MCI-89201', 'Available');

INSERT INTO `medicines` (`id`, `name`, `stock_qty`, `expiry_date`, `supplier_name`, `price`) VALUES
(1, 'Lisinopril 10mg', 480, '2027-12-31', 'Med Labs Inc', 12.50),
(2, 'Amoxicillin 500mg', 12, '2026-07-15', 'Pharma Suppliers Ltd', 18.00),
(3, 'Metformin 500mg', 600, '2026-08-15', 'Astra Biotech', 8.20);

INSERT INTO `lab_tests` (`id`, `name`, `cost`, `description`) VALUES
(1, 'Complete Blood Count (CBC)', 45.00, 'Basic routine blood count values.'),
(2, 'Electrocardiogram (ECG)', 75.00, 'Vascular heart rhythm check.');

INSERT INTO `beds` (`id`, `room_number`, `type`, `status`, `patient_id`) VALUES
(1, 'RM-301', 'ICU', 'occupied', 1),
(2, 'RM-302', 'ICU', 'available', NULL),
(3, 'RM-105', 'General Ward', 'available', NULL);

INSERT INTO `settings` (`id`, `name`, `value`) VALUES
(1, 'auto_approve_verifications', '1'),
(2, 'sms_alerts_enabled', '1');

INSERT INTO `family_members` (`id`, `patient_id`, `name`, `relationship`, `dob`) VALUES
(1, 1, 'Mary Doe', 'Spouse', '1992-05-15');

INSERT INTO `vaccinations` (`id`, `patient_id`, `vaccine_name`, `dose_number`, `date_given`) VALUES
(1, 1, 'Covid-19 Booster', 3, '2026-01-10'),
(2, 1, 'Hepatitis B', 1, '2025-11-20');

INSERT INTO `allergies` (`id`, `patient_id`, `allergen`, `severity`, `reaction`) VALUES
(1, 1, 'Penicillin', 'high', 'Skin rashes & hives');

INSERT INTO `insurance` (`id`, `patient_id`, `policy_number`, `provider`, `expiry_date`, `cover_amount`) VALUES
(1, 1, 'INS-90184-22', 'Star Health Care Ltd', '2028-12-31', 50000.00);
