-- ================================================
-- ELDERCARE PRO - DATABASE ADDITIONS
-- Run this after importing the original database.sql
-- ================================================

USE elderly_care_db;

-- Chat attachments
ALTER TABLE messages ADD COLUMN IF NOT EXISTS attachment VARCHAR(255) DEFAULT NULL AFTER message;
ALTER TABLE messages ADD COLUMN IF NOT EXISTS attachment_type VARCHAR(50) DEFAULT NULL AFTER attachment;

-- Appointment outcome recording
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS outcome TEXT DEFAULT NULL AFTER notes;
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS outcome_recorded_at TIMESTAMP NULL DEFAULT NULL AFTER outcome;
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS reminder_sent TINYINT(1) DEFAULT 0;

-- Patient photo & discharge tracking
ALTER TABLE elderly ADD COLUMN IF NOT EXISTS discharge_date DATE DEFAULT NULL AFTER admission_date;
ALTER TABLE elderly ADD COLUMN IF NOT EXISTS discharge_reason TEXT DEFAULT NULL AFTER discharge_date;
ALTER TABLE elderly ADD COLUMN IF NOT EXISTS discharge_summary TEXT DEFAULT NULL AFTER discharge_reason;

-- BMI tracking (weight/height already in vitals, just add bmi computed reference)
ALTER TABLE vitals ADD COLUMN IF NOT EXISTS bmi DECIMAL(5,2) DEFAULT NULL AFTER height;

-- Family observations table
CREATE TABLE IF NOT EXISTS family_observations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    family_user_id INT NOT NULL,
    observation_type ENUM('Behavior','Physical','Emotional','Medical','Other') DEFAULT 'Other',
    observation TEXT NOT NULL,
    is_urgent TINYINT(1) DEFAULT 0,
    is_reviewed TINYINT(1) DEFAULT 0,
    reviewed_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (family_user_id) REFERENCES users(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Family visit log
CREATE TABLE IF NOT EXISTS visit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    visitor_user_id INT NOT NULL,
    visit_date DATE NOT NULL,
    visit_time TIME DEFAULT NULL,
    duration_minutes INT DEFAULT NULL,
    patient_mood ENUM('Happy','Sad','Anxious','Confused','Calm','Tired','Other') DEFAULT 'Calm',
    visit_notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (visitor_user_id) REFERENCES users(id)
);

-- Caregiver transfer log
CREATE TABLE IF NOT EXISTS caregiver_transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    from_caregiver_id INT DEFAULT NULL,
    to_caregiver_id INT NOT NULL,
    transferred_by INT NOT NULL,
    reason TEXT DEFAULT NULL,
    transfer_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (from_caregiver_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (to_caregiver_id) REFERENCES users(id),
    FOREIGN KEY (transferred_by) REFERENCES users(id)
);

-- Discharge summary records
CREATE TABLE IF NOT EXISTS discharge_summaries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    doctor_id INT NOT NULL,
    admission_date DATE DEFAULT NULL,
    discharge_date DATE DEFAULT NULL,
    primary_diagnosis TEXT DEFAULT NULL,
    treatment_summary TEXT DEFAULT NULL,
    medications_on_discharge TEXT DEFAULT NULL,
    follow_up_instructions TEXT DEFAULT NULL,
    condition_on_discharge ENUM('Improved','Stable','Critical','Deceased','Transferred') DEFAULT 'Stable',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES users(id)
);

-- System settings (dark mode, language, permissions, email config)
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT DEFAULT NULL,
    setting_group VARCHAR(50) DEFAULT 'general',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- User preferences (per-user: dark mode, language, notification prefs)
CREATE TABLE IF NOT EXISTS user_preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    dark_mode TINYINT(1) DEFAULT 0,
    language ENUM('en','sw') DEFAULT 'en',
    notify_email_alerts TINYINT(1) DEFAULT 1,
    notify_email_appointments TINYINT(1) DEFAULT 1,
    notify_email_medications TINYINT(1) DEFAULT 1,
    notify_critical_only TINYINT(1) DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Role permissions table (admin configurable)
CREATE TABLE IF NOT EXISTS role_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role ENUM('admin','doctor','caregiver','family') NOT NULL,
    permission VARCHAR(100) NOT NULL,
    permission_label VARCHAR(150) DEFAULT NULL,
    is_granted TINYINT(1) DEFAULT 1,
    updated_by INT DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_role_perm (role, permission),
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Add permission_label column if the table was already created without it
ALTER TABLE role_permissions ADD COLUMN IF NOT EXISTS permission_label VARCHAR(150) DEFAULT NULL AFTER permission;

-- System backup log
CREATE TABLE IF NOT EXISTS backup_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    backup_file VARCHAR(255) NOT NULL,
    backup_size VARCHAR(50) DEFAULT NULL,
    backup_type ENUM('manual','scheduled') DEFAULT 'manual',
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Email notification queue
CREATE TABLE IF NOT EXISTS email_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    to_email VARCHAR(150) NOT NULL,
    to_name VARCHAR(150) DEFAULT NULL,
    subject VARCHAR(255) NOT NULL,
    body LONGTEXT NOT NULL,
    status ENUM('pending','sent','failed') DEFAULT 'pending',
    attempts TINYINT DEFAULT 0,
    scheduled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    sent_at TIMESTAMP NULL DEFAULT NULL
);

-- Default system settings
INSERT IGNORE INTO system_settings (setting_key, setting_value, setting_group) VALUES
('smtp_host',      'smtp.gmail.com',        'email'),
('smtp_port',      '587',                   'email'),
('smtp_user',      '',                      'email'),
('smtp_pass',      '',                      'email'),
('smtp_from_name', 'ElderCare Pro',         'email'),
('system_name',    'ElderCare Pro',         'general'),
('system_tagline', 'Smarter Elderly Care',  'general'),
('backup_schedule','daily',                 'backup'),
('backup_time',    '02:00',                 'backup'),
('backup_retain',  '7',                     'backup');

-- Default role permissions
INSERT IGNORE INTO role_permissions (role, permission, is_granted) VALUES
('doctor',    'view_all_patients',       1),
('doctor',    'record_vitals',           1),
('doctor',    'prescribe_medications',   1),
('doctor',    'view_reports',            1),
('doctor',    'export_data',             1),
('doctor',    'discharge_patient',       1),
('caregiver', 'record_vitals',           1),
('caregiver', 'view_patients',           1),
('caregiver', 'log_medications',         1),
('caregiver', 'write_progress_notes',    1),
('caregiver', 'export_data',             0),
('caregiver', 'discharge_patient',       0),
('family',    'view_health_data',        1),
('family',    'view_medications',        1),
('family',    'submit_observations',     1),
('family',    'log_visits',              1),
('family',    'export_data',             0),
('family',    'view_reports',            1);

-- Uploads directory marker
CREATE TABLE IF NOT EXISTS chat_uploads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message_id INT DEFAULT NULL,
    uploaded_by INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_type VARCHAR(50) DEFAULT NULL,
    file_size INT DEFAULT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE SET NULL,
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
);