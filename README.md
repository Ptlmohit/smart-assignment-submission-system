# 📚 Smart Assignment Submission System

A web-based application that simplifies assignment submission and management for educational institutions. Students can securely upload assignments, while administrators can create, manage, and review submissions through an intuitive dashboard.

## 🌐 Live Project Demo

🚀 **[View Live Project](https://smart-assignment-submission-system.netlify.app/)**

> Note: The live Netlify deployment hosts the frontend landing page. Full login, registration, dashboards, and backend functionality require PHP and MySQL hosting.

## 🚀 Features

- 👨‍🎓 Student Registration & Login
- 🔐 Secure User Authentication
- 📤 Assignment Upload
- 📋 View Assignment Status
- 👨‍💼 Admin Dashboard
- 📝 Create & Manage Assignments
- 📅 Assignment Deadline Management
- 📊 Student Submission Reports
- 📱 Responsive Design

## 🛠️ Tech Stack

- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP
- **Database:** MySQL
- **Server:** XAMPP (Apache)

## 📂 Project Structure

```text
smart-assignment-submission-system/
├── backend/
├── frontend/
├── database/
├── screenshots/
└── README.md
```

## ⚙️ Installation

1. Clone the repository:

```bash
git clone https://github.com/Ptlmohit/smart-assignment-submission-system.git
```

2. Move the project to the `htdocs` folder.

3. Start **Apache** and **MySQL** using XAMPP.

4. Import the database:

```text
database/sass_db.sql
```

5. Open your browser and visit:

```text
http://localhost/smart-assignment-submission-system
```

## ▶️ Running the Project with XAMPP

### Prerequisites

- XAMPP (Apache & MySQL)
- PHP 8.x
- MySQL
- Web Browser

### Steps

1. Clone or download the repository:

```bash
git clone https://github.com/Ptlmohit/smart-assignment-submission-system.git
```

2. Move the project folder to:

```text
C:\xampp\htdocs\
```

3. Open **XAMPP Control Panel** and start:
   - Apache
   - MySQL

4. Import the database:
   - Open `http://localhost/phpmyadmin`
   - Create a database (if needed).
   - Import `database/sass_db.sql`.

5. Open the project in your browser:

```text
http://localhost/smart-assignment-submission-system/
```

## 📂 Project Path

```text
C:\xampp\htdocs\smart-assignment-submission-system
```

## 🌐 Local URL

```text
http://localhost/smart-assignment-submission-system/
```

## 👤 Creating the First Admin Account

Public sign-up only creates **student** and **teacher** accounts.

Create an admin from the command line (XAMPP ships a `php` executable in `C:\xampp\php`):

```bash
php database/create-admin.php "Your Name" admin@example.com "StrongPass1"
```

## 🛡️ Upload Checks (Subject Match + Copy Detection)

When a student uploads a PDF or DOCX, SASS checks that:

1. The same file has not already been submitted by another student for that assignment.
2. The document has readable text and mentions the assignment's title and subject (at least half of the key words).
3. The text is not a copy of another student's submission (60% or more identical 5-word phrases).

Blocked attempts are written to **Activity Logs** (`UPLOAD_BLOCKED`). Accepted text is stored so the **Copy Checker** page can use it.

### Setup

- Run `database/migration_upload_checks.sql` once in phpMyAdmin (new installs already get the columns from `sass_db.sql`).
- DOCX files work out of the box.
- For reliable PDF reading, install Composer, then run:

```bash
composer require smalot/pdfparser
```

- Without it, only simple PDFs can be read.
- Thresholds and allowed file types are constants at the top of `backend/api/content_checks.php`.

## 🌐 Hosting Notes

- **Netlify (or any static host)** can only serve the landing page in `frontend/`. Login, sign-up and all dashboards need PHP + MySQL, so they will not work there.
- The `netlify.toml` in this repo publishes the `frontend` folder.
- To run everything, host the project on a PHP server (XAMPP locally, or any PHP + MySQL host).
- On a real server, set the database details with the environment variables:
  - `SASS_DB_HOST`
  - `SASS_DB_USER`
  - `SASS_DB_PASS`
  - `SASS_DB_NAME`
- If the PHP backend lives on a different domain than the landing page, add the following before the main script in `frontend/index.html`:

```html
<script>
window.SASS_API_BASE = "https://your-php-host/backend";
</script>
```

Enable CORS and cookies on that host.

- Uploads are limited to 5 MB. XAMPP's default `upload_max_filesize` is 2 MB, so increase `upload_max_filesize` and `post_max_size` in `php.ini` if students need to upload larger files.

## 🔮 Future Enhancements

- Email Notifications
- Assignment Grading
- Faculty Feedback
- Plagiarism Detection
- Cloud Storage Integration

## 👨‍💻 Author

**Mohit Patel**

- GitHub: [Ptlmohit](https://github.com/Ptlmohit)
- Live Project: [Smart Assignment Submission System](https://smart-assignment-submission-system.netlify.app/)

---

⭐ If you found this project useful, don't forget to **Star** this repository!
