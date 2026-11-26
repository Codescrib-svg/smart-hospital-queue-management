
-- =====================================================
-- SMART HOSPITAL QUEUE MANAGEMENT SYSTEM
-- Database: smart_hospital_db
-- =====================================================

CREATE DATABASE IF NOT EXISTS smart_hospital_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE smart_hospital_db;

-- =====================================================
-- 1. USERS TABLE
-- Central authentication table for all user categories
-- =====================================================

CREATE TABLE IF NOT EXISTS users (
    user_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(190) UNIQUE,
    password_hash VARCHAR(255) NOT NULL,

    role ENUM(
        'patient',
        'doctor',
        'receptionist',
        'administrator'
    ) NOT NULL,

    is_active TINYINT(1) NOT NULL DEFAULT 1,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- 2. PATIENTS TABLE
-- =====================================================

CREATE TABLE IF NOT EXISTS patients (
    patient_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    gender VARCHAR(20),
    phone VARCHAR(25),
    email VARCHAR(190),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_patient_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================
-- 3. DOCTORS TABLE
-- =====================================================

CREATE TABLE IF NOT EXISTS doctors (
    doctor_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    specialization VARCHAR(120) NOT NULL,
    phone VARCHAR(25),
    is_available TINYINT(1) NOT NULL DEFAULT 1,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_doctor_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================
-- 4. ADMINISTRATORS TABLE
-- =====================================================

CREATE TABLE IF NOT EXISTS administrators (
    admin_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_admin_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================
-- 5. DOCTOR SCHEDULES TABLE
-- =====================================================

CREATE TABLE IF NOT EXISTS doctor_schedules (
    schedule_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    doctor_id BIGINT UNSIGNED NOT NULL,
    available_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,

    status ENUM('available', 'unavailable')
        NOT NULL DEFAULT 'available',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_schedule_doctor
        FOREIGN KEY (doctor_id)
        REFERENCES doctors(doctor_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    UNIQUE KEY uq_doctor_schedule (
        doctor_id,
        available_date,
        start_time,
        end_time
    )
) ENGINE=InnoDB;

-- =====================================================
-- 6. APPOINTMENTS TABLE
-- =====================================================

CREATE TABLE IF NOT EXISTS appointments (
    appointment_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id BIGINT UNSIGNED NOT NULL,
    doctor_id BIGINT UNSIGNED NOT NULL,

    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,

    status ENUM(
        'pending',
        'confirmed',
        'cancelled',
        'completed',
        'no_show'
    ) NOT NULL DEFAULT 'pending',

    notes VARCHAR(255),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_appointment_patient
        FOREIGN KEY (patient_id)
        REFERENCES patients(patient_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_appointment_doctor
        FOREIGN KEY (doctor_id)
        REFERENCES doctors(doctor_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    UNIQUE KEY uq_doctor_appointment (
        doctor_id,
        appointment_date,
        appointment_time
    ),

    INDEX idx_patient_date (
        patient_id,
        appointment_date
    ),

    INDEX idx_appointment_status (status)
) ENGINE=InnoDB;

-- =====================================================
-- 7. QUEUE TABLE
-- =====================================================

CREATE TABLE IF NOT EXISTS queue (
    queue_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_id BIGINT UNSIGNED NOT NULL UNIQUE,

    queue_number INT UNSIGNED NOT NULL,
    queue_date DATE NOT NULL,

    queue_status ENUM(
        'waiting',
        'called',
        'in_consultation',
        'completed',
        'skipped'
    ) NOT NULL DEFAULT 'waiting',

    checked_in_at DATETIME NULL,
    called_at DATETIME NULL,
    completed_at DATETIME NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_queue_appointment
        FOREIGN KEY (appointment_id)
        REFERENCES appointments(appointment_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    UNIQUE KEY uq_daily_queue_number (
        queue_date,
        queue_number
    ),

    INDEX idx_queue_status (
        queue_date,
        queue_status
    )
) ENGINE=InnoDB;

-- =====================================================
-- END
-- =====================================================
