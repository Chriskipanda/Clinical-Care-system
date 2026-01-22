<?php
/**
 * Database Setup Script - Run this once to create all tables
 */

require_once 'database.php';

// SQL to create tables
$tables = [
    // Users/Staff table
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        role ENUM('admin', 'nurse', 'doctor', 'receptionist') DEFAULT 'nurse',
        phone VARCHAR(15),
        is_active BOOLEAN DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",
    
    // Mothers/Patients table
    "CREATE TABLE IF NOT EXISTS mothers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        phone VARCHAR(15) NOT NULL UNIQUE,
        date_of_birth DATE NOT NULL,
        national_id VARCHAR(50),
        rfid_card_number VARCHAR(100) UNIQUE,
        address VARCHAR(255),
        emergency_contact VARCHAR(15),
        marital_status ENUM('single', 'married', 'divorced', 'widowed') DEFAULT 'married',
        is_active BOOLEAN DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_rfid (rfid_card_number),
        INDEX idx_phone (phone)
    )",
    
    // Children/Babies table
    "CREATE TABLE IF NOT EXISTS babies (
        id INT AUTO_INCREMENT PRIMARY KEY,
        mother_id INT NOT NULL,
        baby_name VARCHAR(100) NOT NULL,
        date_of_birth DATE NOT NULL,
        birth_time TIME,
        gender ENUM('Male', 'Female') NOT NULL,
        birth_weight DECIMAL(5, 2),
        birth_height DECIMAL(5, 2),
        delivery_type ENUM('Vaginal', 'Cesarean') NOT NULL,
        complications VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (mother_id) REFERENCES mothers(id) ON DELETE CASCADE,
        INDEX idx_mother (mother_id)
    )",
    
    // Clinical Visits table
    "CREATE TABLE IF NOT EXISTS clinical_visits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        mother_id INT NOT NULL,
        visit_date DATETIME NOT NULL,
        visit_type ENUM('2_weeks', '6_weeks', '3_months', '6_months', 'routine') DEFAULT 'routine',
        staff_id INT NOT NULL,
        bp_systolic INT,
        bp_diastolic INT,
        weight DECIMAL(5, 2),
        temperature DECIMAL(4, 1),
        pulse_rate INT,
        notes TEXT,
        blood_pressure_status VARCHAR(50),
        general_health VARCHAR(255),
        next_visit_date DATE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (mother_id) REFERENCES mothers(id) ON DELETE CASCADE,
        FOREIGN KEY (staff_id) REFERENCES users(id),
        INDEX idx_mother (mother_id),
        INDEX idx_visit_date (visit_date)
    )",
    
    // Postpartum Assessment table
    "CREATE TABLE IF NOT EXISTS postpartum_assessment (
        id INT AUTO_INCREMENT PRIMARY KEY,
        visit_id INT NOT NULL,
        mother_id INT NOT NULL,
        vaginal_bleeding VARCHAR(50),
        lochia_color VARCHAR(50),
        wound_healing_status VARCHAR(100),
        breast_examination VARCHAR(100),
        breastfeeding_status VARCHAR(100),
        emotional_status VARCHAR(100),
        fatigue_level INT,
        pain_level INT,
        sleep_quality VARCHAR(50),
        appetite VARCHAR(50),
        perineal_pain BOOLEAN DEFAULT 0,
        breast_pain BOOLEAN DEFAULT 0,
        signs_infection BOOLEAN DEFAULT 0,
        vaccination_given BOOLEAN DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (visit_id) REFERENCES clinical_visits(id) ON DELETE CASCADE,
        FOREIGN KEY (mother_id) REFERENCES mothers(id) ON DELETE CASCADE,
        INDEX idx_mother (mother_id)
    )",
    
    // SMS Notifications table
    "CREATE TABLE IF NOT EXISTS sms_notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        mother_id INT NOT NULL,
        phone_number VARCHAR(15) NOT NULL,
        message TEXT NOT NULL,
        message_type ENUM('appointment_reminder', 'health_tip', 'urgent_alert') DEFAULT 'health_tip',
        scheduled_date DATETIME,
        sent_date DATETIME,
        status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
        retry_count INT DEFAULT 0,
        error_message TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (mother_id) REFERENCES mothers(id) ON DELETE CASCADE,
        INDEX idx_status (status),
        INDEX idx_scheduled_date (scheduled_date),
        INDEX idx_mother (mother_id)
    )",
    
    // RFID Card Management table
    "CREATE TABLE IF NOT EXISTS rfid_cards (
        id INT AUTO_INCREMENT PRIMARY KEY,
        card_number VARCHAR(100) UNIQUE NOT NULL,
        mother_id INT,
        card_status ENUM('active', 'inactive', 'lost', 'damaged') DEFAULT 'active',
        issued_date DATE NOT NULL,
        expiry_date DATE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (mother_id) REFERENCES mothers(id) ON DELETE SET NULL,
        INDEX idx_card_number (card_number),
        INDEX idx_mother (mother_id)
    )",
    
    // Medicines/Prescriptions table
    "CREATE TABLE IF NOT EXISTS prescriptions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        visit_id INT NOT NULL,
        mother_id INT NOT NULL,
        medicine_name VARCHAR(100) NOT NULL,
        dosage VARCHAR(100) NOT NULL,
        frequency VARCHAR(100) NOT NULL,
        duration VARCHAR(50) NOT NULL,
        prescribed_by INT NOT NULL,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (visit_id) REFERENCES clinical_visits(id) ON DELETE CASCADE,
        FOREIGN KEY (mother_id) REFERENCES mothers(id) ON DELETE CASCADE,
        FOREIGN KEY (prescribed_by) REFERENCES users(id),
        INDEX idx_mother (mother_id)
    )",
    
    // Vaccination Records table
    "CREATE TABLE IF NOT EXISTS vaccination_records (
        id INT AUTO_INCREMENT PRIMARY KEY,
        mother_id INT NOT NULL,
        vaccine_name VARCHAR(100) NOT NULL,
        vaccination_date DATE NOT NULL,
        next_dose_date DATE,
        administered_by INT NOT NULL,
        batch_number VARCHAR(50),
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (mother_id) REFERENCES mothers(id) ON DELETE CASCADE,
        FOREIGN KEY (administered_by) REFERENCES users(id),
        INDEX idx_mother (mother_id)
    )",
    
    // Audit Log table
    "CREATE TABLE IF NOT EXISTS audit_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        action VARCHAR(255) NOT NULL,
        table_name VARCHAR(50),
        record_id INT,
        old_values JSON,
        new_values JSON,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id),
        INDEX idx_created (created_at),
        INDEX idx_user (user_id)
    )"
];

// Execute all CREATE TABLE statements
foreach ($tables as $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "Table created successfully<br>";
    } else {
        echo "Error creating table: " . $conn->error . "<br>";
    }
}

// Create views for compatibility
$views = [
    // Create visits view as alias for clinical_visits with additional columns for status, diagnosis, notes
    "DROP VIEW IF EXISTS visits",
    "CREATE VIEW visits AS 
     SELECT 
        id,
        mother_id,
        visit_date,
        visit_type,
        staff_id as assigned_nurse_id,
        bp_systolic,
        bp_diastolic,
        weight,
        temperature,
        pulse_rate,
        notes,
        blood_pressure_status,
        general_health,
        next_visit_date,
        'completed' as status,
        COALESCE(notes, '') as diagnosis,
        created_at,
        updated_at
     FROM clinical_visits"
];

// Execute view creation
foreach ($views as $sql) {
    if (!empty($sql)) {
        if ($conn->query($sql) === TRUE) {
            echo "View/Configuration executed successfully<br>";
        } else {
            // Continue on error, views might already exist
            echo "View notice: " . $conn->error . "<br>";
        }
    }
}

// Insert default admin user
$default_password = password_hash('admin123', PASSWORD_BCRYPT);
$insert_user = "INSERT INTO users (username, password, email, full_name, role) 
               VALUES ('admin', '$default_password', 'admin@clinicalcare.local', 'Administrator', 'admin')
               ON DUPLICATE KEY UPDATE username=username";

if ($conn->query($insert_user) === TRUE) {
    echo "Default admin user created (username: admin, password: admin123)<br>";
} else {
    echo "Error: " . $conn->error . "<br>";
}

echo "<br><strong>Database setup completed successfully!</strong>";

$conn->close();
?>
