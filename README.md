# ATS Resume Screening System

An Applicant Tracking System (ATS) developed using PHP, MySQL, HTML, CSS, and JavaScript. This web application helps recruiters manage job postings, review candidate applications, extract resume text, and shortlist suitable candidates.

## Project Overview

The ATS Resume Screening System is designed to simplify the recruitment process by providing separate dashboards for administrators, recruiters, and candidates.

Candidates can register, upload resumes, browse available jobs, and apply for suitable positions. Recruiters can post jobs, view applications, review extracted resume information, and shortlist candidates. Administrators can manage the overall system.

## Technologies Used

- **Frontend:** HTML5, CSS3, JavaScript
- **Backend:** PHP 8.2
- **Database:** MySQL
- **Local Server:** XAMPP (Apache)
- **Database Connection:** PHP PDO
- **Resume Processing:** Smalot PDF Parser
- **OCR:** Tesseract OCR
- **PDF Processing:** Poppler
- **Version Control:** Git and GitHub

## Main Features

### 1. Admin Module
- Admin login
- Dashboard overview
- User management
- Manage candidates and recruiters
- Monitor system activities

### 2. Recruiter Module
- Recruiter registration and login
- Recruiter dashboard
- Post and manage job vacancies
- View candidate applications
- Review uploaded resumes
- Automatic resume screening
- Shortlist suitable candidates

### 3. Candidate Module
- Candidate registration and login
- Candidate dashboard
- Manage candidate profile
- Upload PDF resumes
- View available jobs
- Apply for jobs
- Track application status
- View notifications

### 4. Resume Screening
- PDF resume text extraction
- OCR support for scanned resumes
- Extracted resume text storage
- Skill-based matching
- Automatic candidate shortlisting

## Project Structure

```text
ats_resume_screening/
│
├── admin/
├── candidate/
├── recruiter/
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
│
├── config/
├── includes/
├── uploads/
│   └── resumes/
│
├── vendor/
├── login.php
├── register.php
├── index.php
├── logout.php
└── README.md
```
