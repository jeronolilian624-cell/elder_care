-- ================================================
-- ELDERCARE PRO - DATABASE UPDATES
-- Run this AFTER importing the original database.sql
-- ================================================

USE elderly_care_db;

-- Add new columns to existing tables
ALTER TABLE appointments
  ADD COLUMN IF NOT EXISTS outcome TEXT DEFAULT NULL AFTER notes,
  ADD COLUMN IF NOT EXISTS outcome_recorded_at TIMESTAMP NULL DEFAULT NULL AFTER outcome,
  ADD COLUMN IF NOT EXISTS reminder_sent TINYINT(1) DEFAULT 0 AFTER outcome_recorded_at;

ALTER TABLE elderly
  ADD COLUMN IF NOT EXISTS discharge_date DATE DEFAULT NULL AFTER admission_date,
  ADD COLUMN IF NOT EXISTS discharge_reason TEXT DEFAULT NULL AFTER discharge_date,
  ADD COLUMN IF NOT EXISTS discharge_summary TEXT DEFAULT NULL AFTER discharge_reason,
  ADD COLUMN IF NOT EXISTS weight DECIMAL(5,2) DEFAULT NULL AFTER allergies,
  ADD COLUMN IF NOT EXISTS height DECIMAL(5,2) DEFAULT NULL AFTER weight;

ALTER TABLE medications
  ADD COLUMN IF NOT EXISTS reminder_time TIME DEFAULT NULL AFTER instructions,
  ADD COLUMN IF NOT EXISTS reminder_enabled TINYINT(1) DEFAULT 0 AFTER reminder_time;

ALTER TABLE messages
  ADD COLUMN IF NOT EXISTS attachment VARCHAR(255) DEFAULT NULL AFTER message,
  ADD COLUMN IF NOT EXISTS attachment_type VARCHAR(50) DEFAULT NULL AFTER attachment;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS language ENUM('en','sw') DEFAULT 'en' AFTER profile_photo,
  ADD COLUMN IF NOT EXISTS dark_mode TINYINT(1) DEFAULT 0 AFTER language,
  ADD COLUMN IF NOT EXISTS notify_alerts TINYINT(1) DEFAULT 1 AFTER dark_mode,
  ADD COLUMN IF NOT EXISTS notify_appointments TINYINT(1) DEFAULT 1 AFTER notify_alerts,
  ADD COLUMN IF NOT EXISTS notify_messages TINYINT(1) DEFAULT 1 AFTER notify_appointments,
  ADD COLUMN IF NOT EXISTS notify_vitals TINYINT(1) DEFAULT 1 AFTER notify_messages,
  ADD COLUMN IF NOT EXISTS notify_medications TINYINT(1) DEFAULT 1 AFTER notify_vitals;

-- Family observations submitted by family members
CREATE TABLE IF NOT EXISTS family_observations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    family_user_id INT NOT NULL,
    observation_type ENUM('Behavior','Physical','Mood','Eating','Sleep','Other') DEFAULT 'Other',
    description TEXT NOT NULL,
    severity ENUM('normal','concern','urgent') DEFAULT 'normal',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (family_user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Visit log by family members
CREATE TABLE IF NOT EXISTS visit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    visitor_id INT NOT NULL,
    visit_date DATE NOT NULL,
    visit_time TIME DEFAULT NULL,
    duration_mins INT DEFAULT NULL,
    patient_mood ENUM('Happy','Sad','Anxious','Confused','Calm','Tired','Other') DEFAULT 'Calm',
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (visitor_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Discharge records history
CREATE TABLE IF NOT EXISTS discharge_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    doctor_id INT NOT NULL,
    discharge_date DATE NOT NULL,
    discharge_reason TEXT DEFAULT NULL,
    discharge_summary TEXT DEFAULT NULL,
    readmission_date DATE DEFAULT NULL,
    readmission_reason TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES users(id)
);

-- Caregiver transfer history
CREATE TABLE IF NOT EXISTS caregiver_transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    from_caregiver_id INT DEFAULT NULL,
    to_caregiver_id INT NOT NULL,
    transferred_by INT NOT NULL,
    reason TEXT DEFAULT NULL,
    transfer_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (to_caregiver_id) REFERENCES users(id),
    FOREIGN KEY (transferred_by) REFERENCES users(id)
);

-- Role permissions (admin customizable)
-- NOTE: Uses column names matching database_upgrade.sql (permission, is_granted).
-- The extra label is stored via INSERT IGNORE using the 'permission' column as the key.
CREATE TABLE IF NOT EXISTS role_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role ENUM('admin','doctor','caregiver','family') NOT NULL,
    permission VARCHAR(100) NOT NULL,
    permission_label VARCHAR(150) DEFAULT NULL,
    is_granted TINYINT(1) DEFAULT 1,
    updated_by INT DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY role_perm (role, permission),
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Add permission_label column if the table was already created without it
ALTER TABLE role_permissions ADD COLUMN IF NOT EXISTS permission_label VARCHAR(150) DEFAULT NULL AFTER permission;

-- Seed default permissions
INSERT IGNORE INTO role_permissions (role, permission, permission_label, is_granted) VALUES
('doctor','view_vitals','View Vital Records',1),
('doctor','record_vitals','Record Vitals',1),
('doctor','manage_medications','Manage Medications',1),
('doctor','manage_appointments','Manage Appointments',1),
('doctor','view_reports','View Reports',1),
('doctor','generate_reports','Generate PDF Reports',1),
('doctor','view_analytics','View Analytics',1),
('doctor','discharge_patient','Discharge / Readmit Patients',1),
('doctor','transfer_caregiver','Transfer Caregiver',1),
('caregiver','record_vitals','Record Vitals',1),
('caregiver','progress_notes','Add Progress Notes',1),
('caregiver','view_medications','View Medications',1),
('caregiver','log_medications','Log Medication Administration',1),
('caregiver','view_appointments','View Appointments',1),
('caregiver','link_family','Link Family Members',1),
('caregiver','view_reports','View Reports',1),
('family','view_vitals','View Vital Records',1),
('family','view_medications','View Medications',1),
('family','view_appointments','View Appointments',1),
('family','view_reports','View Reports',1),
('family','submit_observations','Submit Observations',1),
('family','log_visits','Log Visits',1),
('family','chat','Send Messages',1);

-- System settings (for backup scheduler, email config etc)
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT DEFAULT NULL,
    setting_label VARCHAR(200) DEFAULT NULL,
    setting_group VARCHAR(80) DEFAULT 'general',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Add setting_label column if the table was already created without it
ALTER TABLE system_settings ADD COLUMN IF NOT EXISTS setting_label VARCHAR(200) DEFAULT NULL AFTER setting_value;

INSERT IGNORE INTO system_settings (setting_key, setting_value, setting_label, setting_group) VALUES
('smtp_host','smtp.gmail.com','SMTP Host','email'),
('smtp_port','587','SMTP Port','email'),
('smtp_user','','SMTP Username/Email','email'),
('smtp_pass','','SMTP Password/App Password','email'),
('smtp_from_name','ElderCare Pro','From Name','email'),
('email_alerts_enabled','1','Enable Email Alerts','email'),
('email_appointments_enabled','1','Enable Appointment Reminders','email'),
('email_meds_enabled','1','Enable Medication Reminders','email'),
('backup_enabled','1','Enable Auto Backup','backup'),
('backup_path','backups/','Backup Directory','backup'),
('backup_frequency','daily','Backup Frequency','backup'),
('backup_last_run','','Last Backup Run','backup'),
('site_name','ElderCare Pro','Site Name','general'),
('site_language','en','Default Language','general'),
('appointment_reminder_hours','24','Appointment Reminder Hours Before','email');