# Exam Session Manager (Sesja Egzaminacyjna)

A web application built with **PHP, PostgreSQL / MySQL (PDO), HTML, and CSS** for managing university exam sessions. It supports role-based access for **Students** and **Lecturers**, allowing students to schedule exams within an interactive calendar and lecturers to review scheduled terms and assign grades.

---

## Features

* **Authentication & Role-Based Access (`index.php`):**
  * Separate registration and login flows for **Students** and **Lecturers**.
  * Strong password validation during registration (minimum 8 characters, at least one uppercase letter, one letter, and one special character).
  * Automatic session reset when returning to `index.php` (no separate logout file required).
* **Student Calendar Dashboard (`kalendarz.php`):**
  * Interactive calendar view for adding, editing, and deleting exam entries (subject, date, time, lecturer, and notes).
  * Automatic **Winter / Summer session** toggle and date-range validation based on the selected date.
  * Grade preview for exams graded by lecturers.
* **Lecturer Dashboard (`wykladowca.php`):**
  * Overview of scheduled exams assigned to the lecturer.
  * Dedicated grading interface for entering and saving student grades (`2.0` – `5.0`).
* **Relational Database Structure (`baza_pgsql.sql` / `baza.sql`):**
  * Normalized database schema using PDO, supporting many-to-many relationships between **lecturers** and **subjects**.
  * **PostgreSQL support** with stored procedures (`proc_rejestruj_uzytkownika`, `proc_zapisz_egzamin`, `proc_usun_egzamin`, `proc_wystaw_ocene`, `proc_zapisz_daty_sesji`), triggers (`trg_auto_typ_sesji`, `trg_log_zmiana_oceny`), and cursor-based functions (`fn_raport_studenta`).

---

## Tech Stack

* **Backend:** PHP (with PDO for secure database queries and PHP sessions)
* **Database:** PostgreSQL (pgAdmin) / MySQL (phpMyAdmin)
* **Frontend:** HTML5, CSS3 (self-submitting PHP forms — no external frameworks or JavaScript dependencies required)
* **Local Environment:** XAMPP or Laragon

---

## Project Structure

```text
Projekt_baza/
├── index.php            # Login, registration, and role redirection
├── index.css            # Styles for authentication views
├── kalendarz.php        # Student calendar, session switcher, and exam management
├── kalendarz.css        # Styles for the student calendar view
├── wykladowca.php       # Lecturer panel for viewing exams and assigning grades
├── wykladowca.css       # Styles for the lecturer panel
├── db.php               # Database connection (PDO)
└── baza_pgsql.sql       # PostgreSQL schema, procedures, triggers, and sample data
```

*(Optionally, you can also include `erd.jpg` / `erd.jpeg` for the database diagram.)*

---

## How to Run Locally (XAMPP)

> **Note:** Extensions like VS Code **Live Server** only serve static HTML/CSS/JS files and will not execute PHP or connect to a database. Use a local server stack such as **XAMPP** or **Laragon**.

1. **Clone or copy the project** into your local server's web root directory:
   * **XAMPP:** `C:\xampp\htdocs\Projekt_baza`
   * **Laragon:** `C:\laragon\www\Projekt_baza`

2. **Start the local servers:**
   * Open **XAMPP Control Panel**.
   * Click **Start** next to **Apache** and **MySQL** (or only **Apache** if using PostgreSQL).

3. **Import the database:**
   * **PostgreSQL:** Open **pgAdmin**, create the `sesja_egzaminacyjna` database, and run `baza_pgsql.sql` to set up all tables, functions, triggers, and stored procedures.
   * **MySQL (alternative):** Open `http://localhost/phpmyadmin`, go to the **Import** tab, select `baza.sql`, and click **Import / Go**.

4. **Configure the database connection (`db.php`):**
   * Open `db.php` and verify that the host, port, database name (`sesja_egzaminacyjna`), username, and password match your local database configuration.

5. **Enable PostgreSQL support in PHP (if using PostgreSQL with XAMPP):**
   * Open **XAMPP Control Panel**, click **Config** → **PHP (`php.ini`)** next to **Apache**.
   * Press `Ctrl + F` and search for `pdo_pgsql`.
   * Remove the leading semicolon (`;`) so the line reads:
     ```ini
     extension=pdo_pgsql
     ```
   * Do the same for `extension=pgsql` if it is commented out.
   * Save `php.ini` (`Ctrl + S`), then click **Stop** and **Start** next to **Apache** in XAMPP Control Panel.

6. **Open the application:**
   * Navigate to:
     ```text
     http://localhost/Projekt_baza/
     ```
   * *(Tip: Press `Ctrl + F5` to ensure the latest CSS styles are loaded.)*

---

## Quick Test Workflow

1. Register a **Student** account, log in, and add a test exam to the calendar.
2. Log out, register a **Lecturer** account, locate the scheduled exam, and assign a grade.
3. Log back in as the **Student** to verify that the grade appears in the exam details panel.