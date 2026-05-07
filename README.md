ElderCare Pro - Elderly Care Management System:

An AI-powered, web-based elderly care management platform designed specifically for the Kenyan healthcare context, integrating real-time vital signs monitoring, clinical decision support, and family engagement tools.

Overview:

ElderCare Pro addresses critical gaps in elderly care management in Kenya: fragmented manual processes, absence of AI-driven clinical decision support, limited family engagement, poor care coordination, and lack of automated documentation. The system provides a centralized, secure platform for healthcare professionals, caregivers, and family members to collaborate effectively in elderly patient care.

Key Features:

Role-Based Access Control

Four distinct user roles with tailored dashboards:

Role	Primary Responsibilities:

Administrator	User management, system configuration, SMTP setup, backup scheduling, audit log review
Doctor	Patient registration, vital review, AI medication recommendations, AI meal plans, appointment management, discharge/transfer management, PDF reports
Caregiver	Daily vital recording, medication logging, progress notes, appointment management, messaging
Family Member	Health monitoring, meal plan viewing, observation submission, visit logging, messaging
Core Functionality

Clinical Features:

Vital Signs Monitoring - Record and track BP, heart rate, glucose, temperature, SpO₂, weight/BMI

Threshold-Based Alerts - Automated detection of abnormal readings with severity levels (Normal/Warning/Critical)

Trend Analysis - 7-day rolling average deviation detection (alerts at >20% deviation)

Medication Management - Prescription tracking, administration logging, missed-dose monitoring

Appointment Management - Calendar view, automated email reminders, outcome recording

AI-Powered Modules:

AI Medication Recommender - Powered by Groq LLaMA 3.3-70B, generates structured recommendations including:

Clinical assessment

Recommended medications with prescribing details

Drug interaction checking

Medications to avoid

Monitoring plan

AI Meal Plan Generator - Creates personalized nutritional plans using locally available Kenyan foods with:

Cultural appropriateness (ugali, sukuma wiki, tilapia, etc.)

Drug-nutrient interaction awareness

Dietary preferences (Standard, Soft, Liquid, High-Protein, Low-Sodium, Diabetic-Friendly)

Practical preparation tips for caregivers

Communication & Engagement:

Integrated Messaging - Real-time chat with file/image attachments across all roles

Family Observations - Structured submission with severity levels (urgent triggers email alerts)

Visit Logging - Track family visits with duration and patient mood

Notification Preferences - Granular control per user

Reporting & Administration:

PDF Health Reports - Comprehensive clinical summaries with all patient data

CSV Export - Data export for patients, vitals, medications, appointments

Audit Logging - Complete activity trail with IP recording

Automated Backups - Scheduled database backups via admin configuration

Doctor Performance Analytics - Dashboard with metrics and export

User Experience:

Dark Mode - Toggle interface theme

Bilingual Support - Swahili/English language toggle

Responsive Design - Works on 360px mobile screens to desktop

Role-Specific Color Schemes - Visual differentiation (Admin: dark green, Doctor: navy, Caregiver: forest green, Family: purple)

Technology Stack:

Layer	Technology	Version
Frontend	HTML5, CSS3, JavaScript (Vanilla ES6+)	-
Visualization	Chart.js	4.4.0
Backend	PHP	8.x
Database	MySQL	8.0
AI API	Groq Cloud (LLaMA 3.3-70B-Versatile)	-
Email	PHPMailer with SMTP	-
Server	Apache (XAMPP/LAMP/LEMP)	2.4+
System Requirements
Server Requirements
PHP 8.x with MySQLi and cURL extensions

MySQL 8.0 database server

Apache 2.4+ web server

SMTP-capable email account

Internet connection (2+ Mbps recommended for AI API calls)

Groq Cloud API key

Client Requirements:

Modern web browser (Chrome 90+, Firefox 88+, Edge 90+, Safari 14+)

JavaScript enabled

Internet connection

Responsive design supports all screen sizes

Installation:

1. Clone the repository
bash
git clone https://github.com/yourusername/eldercare-pro.git
2. Database setup
sql
CREATE DATABASE eldercare_pro;
USE eldercare_pro;
-- Import database schema from database/schema.sql
   
4. Configure database connection
Copy config/db.example.php to config/db.php and update credentials:

php
define('DB_HOST', 'localhost');
define('DB_NAME', 'eldercare_pro');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
4. Configure Groq API
Add your API key to includes/groq.php:

php
define('GROQ_API_KEY', 'your-api-key-here');
5. Configure SMTP email
Set up email settings via the admin panel or directly in includes/email_config.php

6. Set file permissions
bash
chmod 755 assets/uploads/
chmod 755 assets/uploads/chat/
chmod 644 config/db.php
7. Access the application
Navigate to http://localhost/eldercare-pro in your browser

Database Schema
16 normalized tables across five functional groups:

User Management

users - Authentication (bcrypt passwords, roles, preferences)

role_permissions - Configurable feature access per role

Patient Care

elderly - Patient profiles, medical history, care team assignments

vitals - Health measurements with BMI and alert level

alerts - Threshold and trend alerts with severity/resolution status

medications - Prescriptions with dosage, frequency, reminders

medication_logs - Dose administration tracking

Clinical Activities:

appointments - Scheduling with outcomes

meal_plans - AI-generated and manual nutritional plans

discharge_records - Discharge summaries and readmissions

caregiver_transfers - Patient reassignment history

Communication & Engagement:

messages - Chat with file attachments

visit_logs - Family visit documentation

family_observations - Structured health observations

System Administration

system_settings - SMTP, backup configuration

activity_logs - Complete audit trail with IP addresses

Security Features:

bcrypt password hashing (cost factor 12)

MySQLi prepared statements - SQL injection prevention

Session-based authentication with 30-minute timeout

Session regeneration on login (prevents fixation)

RBAC enforcement on every server request via requireRole()

XSS prevention - htmlspecialchars(strip_tags())

File upload validation - Extension whitelist, size limits, MIME verification

HTTPS enforcement for production

Comprehensive audit logging - All significant actions with IP recording

Compliance - Kenya Data Protection Act 2019

Testing Results:

Unit & Integration Testing

100% pass rate across 140+ test cases

Authentication, RBAC, alert generation, AI modules, messaging, reporting all verified

SQL injection prevention confirmed

Cross-module data flow validated

User Acceptance Testing (UAT)

13 participants (3 doctors, 4 caregivers, 3 family members, 3 administrators):

Role	Key Metric	Rating (1-5)
Doctors	AI recommendations	4.7
Doctors	Report generation	4.3
Caregivers	Vital recording	4.8
Caregivers	Meal plans	4.6
Family	Health visibility	4.9
Family	Observation submission	4.5
Administrators	Security	5.0
Administrators	Backup/audit	4.8
Overall satisfaction mean: 4.4/5 (88%)

Project Structure

eldercare-pro/

├── index.php                     # Entry point / login

├── admin/                        # Administrator dashboard

│   ├── dashboard.php

│   ├── users.php

│   ├── permissions.php

│   ├── settings.php

│   ├── backup.php

│   └── audit_log.php

├── doctor/                       # Doctor dashboard

│   ├── dashboard.php

│   ├── patients.php

│   ├── register_patient.php

│   ├── vitals.php

│   ├── medication_ai.php

│   ├── meal_plan_ai.php

│   ├── appointments.php

│   ├── calendar.php

│   ├── discharge.php

│   └── generate_report.php

├── caregiver/                    # Caregiver dashboard

│   ├── dashboard.php

│   ├── record_vitals.php

│   ├── medications.php

│   └── notes.php

├── family/                       # Family portal

│   ├── dashboard.php

│   ├── observations.php

│   ├── visit_log.php

│   └── profile.php

├── includes/    

│   ├── db.php

│   ├── session.php

│   ├── groq.php

│   ├── helpers.php

│   ├── header.php

│   ├── footer.php

│   └── lang/                     # Language files

│       ├── en.php

│       └── sw.php

├── assets/                       # Static assets

│   ├── css/

│   ├── js/

│   ├── images/

│   └── uploads/

├── database/                     # Database scripts

│   └── schema.sql

└── docs/                         # Documentation

    └── user-manual.pdf
    
    
Usage Guide

Getting Started

Administrator creates user accounts with role-specific access codes

Users receive login credentials via email

First login: complete profile and set preferences (dark mode, language)

Administrator configures SMTP and backup schedule

Typical Workflows

Doctor Workflow:

Register patient → Record medical history

Use AI Medication Recommender → Save selected prescriptions

Use AI Meal Plan Generator → Save for caregiver/family access

Schedule appointments → Automated reminders

Monitor vitals → Respond to critical alerts

Generate PDF reports for clinical documentation

Caregiver Workflow:

View assigned patients on dashboard

Record daily vital signs → Auto-triggers alerts if abnormal

Log medication administration

Review AI meal plans for meal preparation

Communicate with doctors/families via messaging

Family Workflow:

Monitor patient health summary

Submit observations (set urgent if needed)

Log visit details

View medications and meal plans

Receive notifications about patient status
