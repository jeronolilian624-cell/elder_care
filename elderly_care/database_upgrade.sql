-- ================================================
-- ELDERCARE PRO - DATABASE UPGRADE
-- Run this after the original database.sql
-- ================================================
USE elderly_care_db;

-- ── 1. CHAT ATTACHMENTS ───────────────────────────────────────────────────────
ALTER TABLE messages ADD COLUMN IF NOT EXISTS attachment VARCHAR(255) DEFAULT NULL AFTER message;
ALTER TABLE messages ADD COLUMN IF NOT EXISTS attachment_type ENUM('image','file') DEFAULT NULL AFTER attachment;

-- ── 2. APPOINTMENT OUTCOMES ───────────────────────────────────────────────────
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS outcome TEXT DEFAULT NULL AFTER notes;
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS outcome_recorded_at TIMESTAMP NULL DEFAULT NULL AFTER outcome;
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS outcome_recorded_by INT DEFAULT NULL AFTER outcome_recorded_at;

-- ── 3. PATIENT PHOTO (already in schema — ensure column exists) ───────────────
-- elderly.profile_photo already exists in original schema

-- ── 4. DISCHARGE & READMISSION TRACKING ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS discharge_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    discharged_by INT NOT NULL,
    discharge_date DATE NOT NULL,
    discharge_reason TEXT DEFAULT NULL,
    discharge_summary TEXT DEFAULT NULL,
    discharge_condition ENUM('Good','Fair','Poor','Critical') DEFAULT 'Fair',
    follow_up_date DATE DEFAULT NULL,
    follow_up_notes TEXT DEFAULT NULL,
    is_readmission TINYINT(1) DEFAULT 0,
    readmission_date DATE DEFAULT NULL,
    readmission_reason TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (discharged_by) REFERENCES users(id)
);

-- ── 5. CAREGIVER TRANSFER LOG ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS caregiver_transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    from_caregiver_id INT DEFAULT NULL,
    to_caregiver_id INT NOT NULL,
    transferred_by INT NOT NULL,
    transfer_date DATE NOT NULL,
    reason TEXT DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (to_caregiver_id) REFERENCES users(id),
    FOREIGN KEY (transferred_by) REFERENCES users(id)
);

-- ── 6. FAMILY VISIT LOG ───────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS family_visits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    family_user_id INT NOT NULL,
    visit_date DATE NOT NULL,
    visit_time TIME DEFAULT NULL,
    duration_mins INT DEFAULT NULL,
    visitor_names TEXT DEFAULT NULL,
    patient_mood ENUM('Happy','Sad','Anxious','Confused','Calm','Irritable','Neutral') DEFAULT 'Neutral',
    observations TEXT DEFAULT NULL,
    concerns TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (family_user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── 7. FAMILY OBSERVATIONS (health concerns submitted by family) ──────────────
CREATE TABLE IF NOT EXISTS family_observations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    submitted_by INT NOT NULL,
    observation_type ENUM('Physical','Behavioral','Emotional','Medication','Other') DEFAULT 'Other',
    urgency ENUM('Low','Medium','High','Emergency') DEFAULT 'Low',
    observation TEXT NOT NULL,
    doctor_response TEXT DEFAULT NULL,
    caregiver_response TEXT DEFAULT NULL,
    is_reviewed TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (submitted_by) REFERENCES users(id) ON DELETE CASCADE
);

-- ── 8. EMAIL NOTIFICATION QUEUE ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS email_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_id INT NOT NULL,
    recipient_email VARCHAR(150) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body LONGTEXT NOT NULL,
    type ENUM('alert','appointment','medication','report','general') DEFAULT 'general',
    is_sent TINYINT(1) DEFAULT 0,
    sent_at TIMESTAMP NULL DEFAULT NULL,
    error_msg TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── 9. NOTIFICATION PREFERENCES ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS notification_preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    email_alerts TINYINT(1) DEFAULT 1,
    email_appointments TINYINT(1) DEFAULT 1,
    email_medications TINYINT(1) DEFAULT 1,
    email_reports TINYINT(1) DEFAULT 0,
    alert_critical_only TINYINT(1) DEFAULT 0,
    daily_summary TINYINT(1) DEFAULT 0,
    language ENUM('en','sw') DEFAULT 'en',
    dark_mode TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── 10. ROLE PERMISSIONS ──────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS role_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role ENUM('admin','doctor','caregiver','family') NOT NULL,
    permission VARCHAR(100) NOT NULL,
    is_granted TINYINT(1) DEFAULT 1,
    updated_by INT DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY role_perm (role, permission),
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Default permissions
INSERT IGNORE INTO role_permissions (role, permission, is_granted) VALUES
('doctor','view_vitals',1),('doctor','record_vitals',1),('doctor','view_medications',1),
('doctor','prescribe_medications',1),('doctor','view_reports',1),('doctor','generate_reports',1),
('doctor','view_all_patients',1),('doctor','manage_appointments',1),('doctor','view_analytics',1),
('doctor','discharge_patient',1),('doctor','transfer_caregiver',1),
('caregiver','view_vitals',1),('caregiver','record_vitals',1),('caregiver','view_medications',1),
('caregiver','record_medications',1),('caregiver','view_reports',0),('caregiver','progress_notes',1),
('caregiver','manage_appointments',1),('caregiver','link_family',1),
('family','view_vitals',1),('family','view_medications',1),('family','view_reports',1),
('family','submit_observations',1),('family','view_appointments',1),('family','visit_log',1),
('admin','manage_users',1),('admin','view_logs',1),('admin','backup_system',1),
('admin','manage_permissions',1),('admin','view_all',1);

-- ── 11. BMI / WEIGHT TRACKING (add bmi column to vitals) ─────────────────────
ALTER TABLE vitals ADD COLUMN IF NOT EXISTS bmi DECIMAL(5,2) DEFAULT NULL AFTER height;

-- ── 12. MISSED DOSE TRACKING (add scheduled_time to medications) ──────────────
ALTER TABLE medications ADD COLUMN IF NOT EXISTS reminder_times VARCHAR(255) DEFAULT NULL AFTER instructions;
ALTER TABLE medications ADD COLUMN IF NOT EXISTS next_reminder_at DATETIME DEFAULT NULL AFTER reminder_times;

-- ── 13. DEFAULT NOTIFICATION PREFS for existing users ────────────────────────
INSERT IGNORE INTO notification_preferences (user_id) SELECT id FROM users;

-- ── 14. BACKUP LOG ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS backup_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    size_bytes BIGINT DEFAULT 0,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);