<?php
/**
 * Database Connection Handler using PDO
 * Supports MySQL with automatic SQLite fallback for serverless zero-config dev
 */

require_once __DIR__ . '/config.php';

try {
    $dsn = "mysql:host=" . DB_HOST . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    // Attempt MySQL connection
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
    // Create MySQL database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    // Select the database
    $pdo->exec("USE `" . DB_NAME . "`");
    
    define('DB_TYPE', 'mysql');
    
    // Check if tables exist by querying the 'users' table
    $tableExists = false;
    try {
        $result = $pdo->query("SELECT 1 FROM users LIMIT 1");
        $tableExists = true;
    } catch (Exception $e) {
        $tableExists = false;
    }
    
    // If table doesn't exist, run the schema.sql script automatically
    if (!$tableExists) {
        $sqlPath = __DIR__ . '/schema.sql';
        if (file_exists($sqlPath)) {
            $sql = file_get_contents($sqlPath);
            $pdo->exec($sql);
        }
    }

    // Check if new enterprise tables exist, if not run migrations.sql
    $hospitalsTableExists = false;
    try {
        $pdo->query("SELECT 1 FROM hospitals LIMIT 1");
        $hospitalsTableExists = true;
    } catch (Exception $e) {
        $hospitalsTableExists = false;
    }
    
    if (!$hospitalsTableExists) {
        $migrationPath = __DIR__ . '/migrations.sql';
        if (file_exists($migrationPath)) {
            $sql = file_get_contents($migrationPath);
            $pdo->exec($sql);
        }
    }

    // Check if new advanced tables exist, if not run advanced_migrations.sql
    $queuesTableExists = false;
    try {
        $pdo->query("SELECT 1 FROM queues LIMIT 1");
        $queuesTableExists = true;
    } catch (Exception $e) {
        $queuesTableExists = false;
    }
    
    if (!$queuesTableExists) {
        $advMigrationPath = __DIR__ . '/advanced_migrations.sql';
        if (file_exists($advMigrationPath)) {
            $sql = file_get_contents($advMigrationPath);
            $pdo->exec($sql);
        }
    } else {
        // Run migrations/upgrades if columns are missing
        
        // 1. Check users table columns
        $columns = $pdo->query("DESCRIBE users")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('reset_token', $columns)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) NULL, ADD COLUMN reset_expires DATETIME NULL");
        }

        // 2. Check patients table columns
        $columns = $pdo->query("DESCRIBE patients")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('profile_pic', $columns)) {
            $pdo->exec("ALTER TABLE patients ADD COLUMN profile_pic VARCHAR(255) NULL");
        }

        // 3. Check doctors table columns
        $columns = $pdo->query("DESCRIBE doctors")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('profile_pic', $columns)) {
            $pdo->exec("ALTER TABLE doctors ADD COLUMN profile_pic VARCHAR(255) NULL");
        }
        if (!in_array('available_days', $columns)) {
            $pdo->exec("ALTER TABLE doctors ADD COLUMN available_days VARCHAR(255) DEFAULT 'Monday,Tuesday,Wednesday,Thursday,Friday'");
        }
        if (!in_array('available_from', $columns)) {
            $pdo->exec("ALTER TABLE doctors ADD COLUMN available_from TIME DEFAULT '09:00:00'");
        }
        if (!in_array('available_to', $columns)) {
            $pdo->exec("ALTER TABLE doctors ADD COLUMN available_to TIME DEFAULT '17:00:00'");
        }

        // Apply indexes (wrapped in try-catch to ignore duplicate key errors)
        $indexes = [
            "idx_users_username" => "CREATE INDEX idx_users_username ON users(username)",
            "idx_users_email" => "CREATE INDEX idx_users_email ON users(email)",
            "idx_patients_user_id" => "CREATE INDEX idx_patients_user_id ON patients(user_id)",
            "idx_doctors_user_id" => "CREATE INDEX idx_doctors_user_id ON doctors(user_id)",
            "idx_doctors_clinic_id" => "CREATE INDEX idx_doctors_clinic_id ON doctors(clinic_id)",
            "idx_appointments_patient_id" => "CREATE INDEX idx_appointments_patient_id ON appointments(patient_id)",
            "idx_appointments_doctor_id" => "CREATE INDEX idx_appointments_doctor_id ON appointments(doctor_id)",
            "idx_appointments_clinic_id" => "CREATE INDEX idx_appointments_clinic_id ON appointments(clinic_id)",
            "idx_appointments_date" => "CREATE INDEX idx_appointments_date ON appointments(appointment_date)",
            "idx_medical_records_patient_id" => "CREATE INDEX idx_medical_records_patient_id ON medical_records(patient_id)",
            "idx_medical_records_doctor_id" => "CREATE INDEX idx_medical_records_doctor_id ON medical_records(doctor_id)",
            "idx_prescriptions_appointment_id" => "CREATE INDEX idx_prescriptions_appointment_id ON prescriptions(appointment_id)",
            "idx_prescriptions_patient_id" => "CREATE INDEX idx_prescriptions_patient_id ON prescriptions(patient_id)",
            "idx_prescriptions_doctor_id" => "CREATE INDEX idx_prescriptions_doctor_id ON prescriptions(doctor_id)",
            "idx_notifications_user_id" => "CREATE INDEX idx_notifications_user_id ON notifications(user_id)",
            "idx_payments_appointment_id" => "CREATE INDEX idx_payments_appointment_id ON payments(appointment_id)",
            "idx_payments_patient_id" => "CREATE INDEX idx_payments_patient_id ON payments(patient_id)",
            "idx_reports_generated_by" => "CREATE INDEX idx_reports_generated_by ON reports(generated_by)"
        ];

        foreach ($indexes as $name => $sql) {
            try {
                $pdo->exec($sql);
            } catch (Exception $ex) {
                // Ignore index already exists error
            }
        }
    }
    
} catch (PDOException $e) {
    // MySQL connection failed or not running; fallback to SQLite
    $sqlitePath = __DIR__ . '/healthcare_system.sqlite';
    try {
        $pdo = new PDO("sqlite:" . $sqlitePath, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        
        // Enable foreign key support in SQLite
        $pdo->exec("PRAGMA foreign_keys = ON;");
        define('DB_TYPE', 'sqlite');

        // Create Custom SQL Functions in SQLite to match MySQL compatibility
        $pdo->sqliteCreateFunction('CURDATE', function() {
            return date('Y-m-d');
        });
        $pdo->sqliteCreateFunction('NOW', function() {
            return date('Y-m-d H:i:s');
        });
        $pdo->sqliteCreateFunction('MONTH', function($dateString) {
            if (empty($dateString)) return null;
            return (int)date('m', strtotime($dateString));
        });
        $pdo->sqliteCreateFunction('YEAR', function($dateString) {
            if (empty($dateString)) return null;
            return (int)date('Y', strtotime($dateString));
        });

        // Check if tables exist
        $tableExists = false;
        try {
            $pdo->query("SELECT 1 FROM users LIMIT 1");
            $tableExists = true;
        } catch (Exception $ex) {
            $tableExists = false;
        }

        if (!$tableExists) {
            $sqlPath = __DIR__ . '/schema_sqlite.sql';
            if (file_exists($sqlPath)) {
                $sqlContent = file_get_contents($sqlPath);
                // Strip comments
                $sqlContent = preg_replace('/--.*\n/', '', $sqlContent);
                $queries = explode(';', $sqlContent);
                foreach ($queries as $query) {
                    $query = trim($query);
                    if (!empty($query)) {
                        $pdo->exec($query);
                    }
                }
            }
        }
        
    } catch (PDOException $sqliteException) {
        die("Database Connection Failed.\nMySQL Error: " . $e->getMessage() . "\nSQLite Error: " . $sqliteException->getMessage());
    }
}

/**
 * Helper function to retrieve database connection instance
 */
function getDBConnection() {
    global $pdo;
    return $pdo;
}
