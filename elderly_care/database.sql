-- ================================================
-- ELDERLY CARE MANAGEMENT SYSTEM - DATABASE
-- Meru University of Science and Technology
-- Student: Lilian Jerono | CT203/109369/22
-- ================================================

CREATE DATABASE IF NOT EXISTS elderly_care_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE elderly_care_db;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','doctor','caregiver','family') NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    gender ENUM('Male','Female','Other') DEFAULT NULL,
    address TEXT DEFAULT NULL,
    specialization VARCHAR(100) DEFAULT NULL,
    profile_photo VARCHAR(255) DEFAULT NULL,
    access_code VARCHAR(50) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL DEFAULT NULL
);

-- Elderly Patients Table
CREATE TABLE IF NOT EXISTS elderly (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('Male','Female','Other') NOT NULL,
    profile_photo VARCHAR(255) DEFAULT NULL,
    blood_type ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') DEFAULT NULL,
    address TEXT DEFAULT NULL,
    room_number VARCHAR(20) DEFAULT NULL,
    admission_date DATE DEFAULT NULL,
    medical_conditions TEXT DEFAULT NULL,
    allergies TEXT DEFAULT NULL,
    emergency_contact_name VARCHAR(100) DEFAULT NULL,
    emergency_contact_phone VARCHAR(20) DEFAULT NULL,
    assigned_doctor_id INT DEFAULT NULL,
    assigned_caregiver_id INT DEFAULT NULL,
    family_user_id INT DEFAULT NULL,
    status ENUM('Active','Stable','Critical','Discharged') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_doctor_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_caregiver_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (family_user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Vital Signs Records
CREATE TABLE IF NOT EXISTS vitals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    recorded_by INT NOT NULL,
    bp_systolic INT DEFAULT NULL,
    bp_diastolic INT DEFAULT NULL,
    heart_rate INT DEFAULT NULL,
    glucose_level DECIMAL(6,2) DEFAULT NULL,
    temperature DECIMAL(4,2) DEFAULT NULL,
    oxygen_saturation INT DEFAULT NULL,
    weight DECIMAL(5,2) DEFAULT NULL,
    height DECIMAL(5,2) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    alert_level ENUM('normal','warning','critical') DEFAULT 'normal',
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id)
);

-- Health Alerts
CREATE TABLE IF NOT EXISTS alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    vital_id INT DEFAULT NULL,
    alert_type VARCHAR(80) NOT NULL,
    severity ENUM('low','medium','high','critical') DEFAULT 'medium',
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    is_resolved TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (vital_id) REFERENCES vitals(id) ON DELETE SET NULL
);

-- Medications
CREATE TABLE IF NOT EXISTS medications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    prescribed_by INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    dosage VARCHAR(80) DEFAULT NULL,
    frequency VARCHAR(80) DEFAULT NULL,
    route ENUM('Oral','Injection','Topical','Inhaled','IV','Other') DEFAULT 'Oral',
    start_date DATE DEFAULT NULL,
    end_date DATE DEFAULT NULL,
    instructions TEXT DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (prescribed_by) REFERENCES users(id)
);

-- Medication Logs
CREATE TABLE IF NOT EXISTS medication_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medication_id INT NOT NULL,
    elderly_id INT NOT NULL,
    administered_by INT NOT NULL,
    status ENUM('given','missed','refused','late') DEFAULT 'given',
    notes TEXT DEFAULT NULL,
    given_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (administered_by) REFERENCES users(id)
);

-- Treatments / Doctor Plans
CREATE TABLE IF NOT EXISTS treatments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    doctor_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    diagnosis TEXT DEFAULT NULL,
    treatment_plan TEXT DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    follow_up_date DATE DEFAULT NULL,
    status ENUM('Ongoing','Completed','Pending','Cancelled') DEFAULT 'Ongoing',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES users(id)
);

-- Caregiver Progress Notes
CREATE TABLE IF NOT EXISTS progress_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    caregiver_id INT NOT NULL,
    mood ENUM('Happy','Sad','Anxious','Confused','Calm','Irritable','Neutral') DEFAULT 'Neutral',
    activity_level ENUM('Active','Moderate','Low','Bedridden') DEFAULT 'Moderate',
    appetite ENUM('Good','Fair','Poor','None') DEFAULT 'Good',
    sleep_quality ENUM('Good','Fair','Poor','Insomnia') DEFAULT 'Good',
    pain_level TINYINT DEFAULT 0,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (caregiver_id) REFERENCES users(id)
);

-- Meal Plans
CREATE TABLE IF NOT EXISTS meal_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    created_by INT NOT NULL,
    plan_date DATE NOT NULL,
    breakfast TEXT DEFAULT NULL,
    lunch TEXT DEFAULT NULL,
    dinner TEXT DEFAULT NULL,
    snacks TEXT DEFAULT NULL,
    dietary_notes TEXT DEFAULT NULL,
    calories_target INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Appointments
CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    doctor_id INT NOT NULL,
    scheduled_by INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    appointment_datetime DATETIME NOT NULL,
    duration_mins INT DEFAULT 30,
    type ENUM('Checkup','Emergency','Follow-up','Specialist','Other') DEFAULT 'Checkup',
    status ENUM('Scheduled','Completed','Cancelled','No-show') DEFAULT 'Scheduled',
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES users(id),
    FOREIGN KEY (scheduled_by) REFERENCES users(id)
);

-- Chat Messages
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Activity Logs
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(200) NOT NULL,
    details TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- System Reports
CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    generated_by INT NOT NULL,
    report_type VARCHAR(80) DEFAULT 'Health Summary',
    period_start DATE DEFAULT NULL,
    period_end DATE DEFAULT NULL,
    content LONGTEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly(id) ON DELETE CASCADE,
    FOREIGN KEY (generated_by) REFERENCES users(id)
);

-- ================================================
-- DEFAULT DATA - Passwords are all: Password@123
-- ================================================

INSERT INTO users (full_name, email, password, role, phone, specialization, access_code) VALUES
('System Administrator', 'admin@eldercare.com', '$2y$10$TKh8H1.PfkBH8A.1bOjFve0iVhC5C4yVXbYHdH5NfYCFMqPTRqfGm', 'admin', '+254700100001', NULL, 'ADMIN2024'),
('Dr. James Mwangi', 'doctor@eldercare.com', '$2y$10$TKh8H1.PfkBH8A.1bOjFve0iVhC5C4yVXbYHdH5NfYCFMqPTRqfGm', 'doctor', '+254700100002', 'Geriatric Medicine', 'DOC2024'),
('Mary Wanjiku', 'caregiver@eldercare.com', '$2y$10$TKh8H1.PfkBH8A.1bOjFve0iVhC5C4yVXbYHdH5NfYCFMqPTRqfGm', 'caregiver', '+254700100003', NULL, 'CARE2024'),
('Peter Kamau', 'family@eldercare.com', '$2y$10$TKh8H1.PfkBH8A.1bOjFve0iVhC5C4yVXbYHdH5NfYCFMqPTRqfGm', 'family', '+254700100004', NULL, NULL);

-- Sample Elderly Patients
INSERT INTO elderly (full_name, date_of_birth, gender, blood_type, address, room_number, admission_date, medical_conditions, allergies, emergency_contact_name, emergency_contact_phone, assigned_doctor_id, assigned_caregiver_id, family_user_id, status) VALUES
('Grace Njeri Kamau', '1948-03-15', 'Female', 'O+', 'Meru Town, Kenya', 'A101', '2024-01-10', 'Hypertension, Type 2 Diabetes, Mild Arthritis', 'Penicillin', 'Peter Kamau', '+254700100004', 2, 3, 4, 'Stable'),
('John Muthee Kariuki', '1942-07-22', 'Male', 'B+', 'Isiolo Road, Kenya', 'B205', '2024-02-05', 'Cardiovascular Disease, Early Dementia', 'Sulfa drugs', 'Jane Kariuki', '+254711000001', 2, 3, NULL, 'Active'),
('Rose Wambua Kinyua', '1950-11-08', 'Female', 'A+', 'Nkubu, Meru County', 'A103', '2024-03-01', 'COPD, Hypertension, Osteoporosis', 'None known', 'Samuel Kinyua', '+254722000002', 2, 3, NULL, 'Critical');

-- Sample Vitals
INSERT INTO vitals (elderly_id, recorded_by, bp_systolic, bp_diastolic, heart_rate, glucose_level, temperature, oxygen_saturation, weight, alert_level) VALUES
(1, 3, 118, 75, 72, 105.5, 36.8, 98, 62.5, 'normal'),
(1, 3, 135, 88, 88, 145.0, 37.1, 97, 62.5, 'warning'),
(1, 3, 122, 78, 75, 112.0, 36.9, 99, 62.3, 'normal'),
(1, 3, 128, 80, 78, 118.0, 36.7, 98, 62.0, 'normal'),
(2, 3, 155, 95, 95, 180.0, 37.5, 94, 75.0, 'critical'),
(2, 3, 148, 92, 90, 165.5, 37.2, 96, 75.0, 'warning'),
(2, 3, 150, 90, 88, 158.0, 37.3, 95, 74.8, 'warning'),
(3, 3, 140, 85, 82, 125.0, 36.6, 92, 58.0, 'warning'),
(3, 3, 145, 88, 85, 130.0, 36.8, 91, 57.8, 'critical'),
(3, 3, 138, 84, 80, 120.0, 36.5, 93, 58.2, 'warning');

-- Sample Alerts
INSERT INTO alerts (elderly_id, vital_id, alert_type, severity, message) VALUES
(1, 2, 'High Blood Glucose', 'medium', 'Blood glucose 145 mg/dL - above normal range (70-140)'),
(2, 5, 'Hypertensive Crisis', 'critical', 'BP 155/95 mmHg - critically elevated! Immediate attention required'),
(2, 5, 'High Blood Glucose', 'high', 'Blood glucose 180 mg/dL - significantly elevated'),
(3, 8, 'Low Oxygen Saturation', 'high', 'Oxygen saturation 92% - below safe range. Monitor breathing closely'),
(3, 9, 'Low Oxygen Saturation', 'critical', 'Oxygen saturation 91% - critically low! Immediate intervention needed');

-- Sample Medications
INSERT INTO medications (elderly_id, prescribed_by, name, dosage, frequency, route, start_date, instructions, is_active) VALUES
(1, 2, 'Amlodipine', '5mg', 'Once daily (morning)', 'Oral', '2024-01-10', 'Take with or without food in the morning', 1),
(1, 2, 'Metformin', '500mg', 'Twice daily with meals', 'Oral', '2024-01-10', 'Take with breakfast and dinner', 1),
(1, 2, 'Aspirin', '75mg', 'Once daily', 'Oral', '2024-01-10', 'Take after breakfast', 1),
(2, 2, 'Atorvastatin', '20mg', 'Once daily at bedtime', 'Oral', '2024-02-05', 'Take at bedtime for best effect', 1),
(2, 2, 'Donepezil', '10mg', 'Once daily at bedtime', 'Oral', '2024-02-05', 'Take at bedtime. Report any unusual behavior', 1),
(2, 2, 'Ramipril', '5mg', 'Once daily', 'Oral', '2024-02-05', 'Take in the morning. Monitor BP regularly', 1),
(3, 2, 'Salbutamol Inhaler', '100mcg/puff', '2 puffs as needed', 'Inhaled', '2024-03-01', 'Use during shortness of breath. Max 8 puffs/day', 1),
(3, 2, 'Prednisolone', '10mg', 'Once daily (morning)', 'Oral', '2024-03-01', 'Take with food. Do not stop abruptly', 1),
(3, 2, 'Amlodipine', '10mg', 'Once daily', 'Oral', '2024-03-01', 'Monitor BP twice daily', 1);

-- Sample Treatments
INSERT INTO treatments (elderly_id, doctor_id, title, diagnosis, treatment_plan, notes, follow_up_date, status) VALUES
(1, 2, 'Hypertension & Diabetes Management', 'Stage 1 Hypertension with Type 2 Diabetes Mellitus', 'Continue current antihypertensive (Amlodipine 5mg) and metformin therapy. Low-sodium, low-sugar diet. Regular BP monitoring twice daily. Exercise 30 min/day as tolerated. HbA1c check in 3 months.', 'Patient responding well to current regimen. Good medication compliance.', DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'Ongoing'),
(2, 2, 'Cardiovascular & Cognitive Care', 'Coronary Artery Disease with Early-Stage Vascular Dementia', 'Cardiac medications as prescribed. Cognitive stimulation exercises. Structured daily routine. Fall prevention measures. Family counseling on dementia management. Monthly neurology consultation.', 'Family has been educated on dementia care techniques. Environment safety check completed.', DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'Ongoing'),
(3, 2, 'COPD Exacerbation Management', 'Moderate-to-Severe COPD with Acute Exacerbation', 'Bronchodilator therapy (Salbutamol inhaler PRN). Short-course prednisolone. Pulmonary physiotherapy twice daily. Supplemental O2 if SpO2 <92%. Monitor O2 saturation 4-hourly. Smoking cessation if applicable.', 'Patient in critical condition. Requires close monitoring every 4 hours.', DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'Ongoing');

-- Sample Progress Notes
INSERT INTO progress_notes (elderly_id, caregiver_id, mood, activity_level, appetite, sleep_quality, pain_level, notes) VALUES
(1, 3, 'Happy', 'Moderate', 'Good', 'Good', 2, 'Patient was cheerful and talkative today. Completed morning walk in the garden. Ate full meals. BP check at 8am was 118/75 - normal. Evening BP 122/78 - also normal. Complained of mild knee pain.'),
(2, 3, 'Confused', 'Low', 'Fair', 'Poor', 3, 'Patient showed signs of confusion in the afternoon. Did not recognize daughter during visit. Refused lunch initially but ate half portion. Slept poorly - woke up 3 times. BP elevated at 152/93. Doctor notified.'),
(3, 3, 'Anxious', 'Bedridden', 'Poor', 'Poor', 5, 'Significant respiratory distress noted during morning routine. Salbutamol inhaler administered - partial relief. SpO2 dropped to 91% at 10am, notified doctor immediately. Patient anxious and struggling to breathe. Eating very little.');

-- Sample Meal Plans
INSERT INTO meal_plans (elderly_id, created_by, plan_date, breakfast, lunch, dinner, snacks, dietary_notes, calories_target) VALUES
(1, 2, CURDATE(), 'Oatmeal porridge with low-fat milk, 1 banana, Green tea (unsweetened)', 'Brown rice (small), steamed vegetables, grilled tilapia, Water', 'Ugali (small), sukuma wiki with tomatoes, boiled egg, Herbal tea', 'Low-sugar yogurt (3pm), Apple (5pm)', 'Diabetic-friendly diet. Low sodium (<1500mg/day). Avoid refined sugars. High fiber foods recommended.', 1800),
(2, 2, CURDATE(), 'Whole grain toast, scrambled eggs, Orange juice (small), Warm milk', 'Rice, chicken stew (low sodium), green salad, Water', 'Chapati (1 piece), lean meat stew, steamed broccoli', 'Avocado (3pm), Nuts (5pm)', 'Low sodium, heart-healthy diet. Omega-3 rich foods. Antioxidants for brain health. Ensure adequate hydration.', 2000),
(3, 2, CURDATE(), 'Soft porridge, mashed banana, Warm water with honey', 'Soft cooked rice, fish soup, mashed potatoes', 'Soft ugali, well-cooked vegetables, chicken broth', 'Yogurt (3pm), Soft fruits (5pm)', 'Easy-to-eat soft foods due to breathing difficulties. High protein for muscle maintenance. Avoid gas-producing foods. Small frequent meals.', 1600);

-- Sample Appointments
INSERT INTO appointments (elderly_id, doctor_id, scheduled_by, title, appointment_datetime, type, status, notes) VALUES
(1, 2, 3, 'Monthly BP & Diabetes Review', DATE_ADD(NOW(), INTERVAL 7 DAY), 'Checkup', 'Scheduled', 'Regular monthly review of hypertension and diabetes management. Bring medication list.'),
(2, 2, 3, 'Neurology Consultation', DATE_ADD(NOW(), INTERVAL 14 DAY), 'Specialist', 'Scheduled', 'Dementia progression assessment. Family member should accompany patient.'),
(3, 2, 3, 'Emergency COPD Follow-up', DATE_ADD(NOW(), INTERVAL 2 DAY), 'Follow-up', 'Scheduled', 'Urgent follow-up for COPD exacerbation. Review O2 saturation trends.');

-- Sample Messages
INSERT INTO messages (sender_id, receiver_id, message, is_read) VALUES
(3, 2, 'Dr. Mwangi, good morning. Mrs. Grace Njeri blood pressure was slightly elevated this morning at 135/88. Should I adjust her morning medication timing?', 1),
(2, 3, 'Good morning Mary. Thank you for the update. Please ensure she takes Amlodipine at exactly 8am and reduce salt in her meals today. Monitor BP again at 2pm and report back.', 1),
(3, 2, 'Noted Doctor. Will do. Also, Mr. John Muthee refused his evening medications again. He was very agitated. What should I do?', 0),
(4, 2, 'Good afternoon Doctor. This is Peter Kamau, Grace Njeri is my mother. How is she doing? We are coming to visit this Saturday. Can we meet with you?', 0),
(2, 4, 'Good afternoon Mr. Peter. Your mother is doing well overall. Her diabetes is under good control. Saturday visit is welcome - please come at 10am and we can have a proper discussion.', 0);
