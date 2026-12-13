# DocHelp - Doctor Appointment Booking & Management System

> **COSC6050 – Programming for Business (Final Lab Project)**  
> Built with Pure PHP (no frameworks), MySQLi, HTML5, CSS3, and Vanilla JavaScript (XAMPP 8.2.12).

---

## Features Overview

### 1. Guest
* **Landing Page (`index.php`)**: Displays role-aware navigation bar, branding, live platform statistics, and **3 random doctors** from the database (`name`, `specialty`, `rating`, `fee`, `location`, and `View Profile` button).
* **Doctor Listing (`doctors.php`)**: Search doctors by name and filter by medical specialty using HTTP `GET`, displaying `name`, `specialty`, `rating`, `fee`, `location`, `bio`, and `Doctor Details`.
* **Doctor Profile (`doctor-profile.php`)**: View full doctor credentials (`name`, `specialty`, `rating`, `fee`, `location`, `bio`) and weekly practice schedule (with today's shift highlighted). Redirects guests to login when clicking **Book Appointment**.
* **Authentication**:
  * **Register (`register.php`)**: Validates letters-only unique username, unique `@gmail.com` email, numeric 10–13 digit phone number, password (min 8 chars) hashed with Salted BCrypt (`password_hash`), and matching confirm password. Redirects to login on success.
  * **Login (`login.php`)**: Authenticates against database records; includes a **1-week "Remember Me" Cookie** (`dochelp_user_id`) option.

### 2. Member
* **Appointment Booking (`book-appointment.php`)**:
  * Select doctor and appointment date (present or future dates only).
  * **Show Slots** computes available 1-hour slots matching the doctor's shift for that day, automatically excluding already booked slots.
  * Redirects to `payment.php` upon booking.
* **Payment Page (`payment.php`)**:
  * Clear breakdown: Consultation Fee + Rp 10.000 Administration Fee = Grand Total.
  * Transfer amount validation (required, numeric, > 0) and payment proof upload (`.jpg` / `.png`).
  * Redirects to `dashboard.php` after saving payment proof.
* **Patient Dashboard (`dashboard.php`)**:
  * Summary cards + appointment table showing Doctor, Date, Time, Consultation Status (`Waiting`, `Completed`, `Canceled`), Payment Status (`pending`, `approved`, `rejected`, `Not Paid`), and **Pay / Update Proof** action button.

### 3. Admin
* **Specialty Listing (`manage-specialties.php`)**: View, add, edit, and delete doctor specialties.
* **Manage Doctors (`manage-doctors.php`)**: Add, edit, and delete doctors (unique name, specialty, bio, numeric service fee, rating, clinic location, and weekly Monday–Sunday start/end schedule).
* **Manage Appointments (`manage-appointments.php`)**: View all appointments with status summary cards, update status (`Waiting`, `Completed`, `Canceled`), or delete appointments.
* **Manage Payments (`manage-payments.php`)**: View all payment submissions with status summary cards, preview payment proof images in a lightbox modal, and update status (`pending`, `approved`, `rejected`).

---

## Bonus Style Points & Hidden Creativities

1. **Dark / Light Mode with Persistence**: Accessible from the navbar toggle button (`#themeToggle`) and saved in `localStorage` with an anti-FOUC inline script in `includes/header.php`.
2. **Glassmorphic Sticky Navbar & Custom SVG Logo**: Modern `Plus Jakarta Sans` typography, sticky translucent navigation bar, and crisp inline SVG medical-cross branding.
3. **Live Database Statistics**: Hero section on `index.php` dynamically queries registered doctors, specialties, and appointments; summary stat cards on `dashboard.php`, `manage-appointments.php`, and `manage-payments.php`.
4. **Payment Proof Lightbox Modal**: Clicking any payment proof thumbnail on `manage-payments.php` opens a clean full-size preview modal with `Esc` and backdrop-close support.
5. **Custom Delete Confirmation Modal**: Styled confirmation dialog replacing native browser `confirm()` popups across all admin delete actions.
6. **Real-Time Password Strength Meter & Visibility Toggle**: Non-blocking password strength indicator and Show/Hide toggles on `login.php` and `register.php`.
7. **Instant Payment Proof Image Preview & Grand Total Quick-Fill**: Client-side file preview (`FileReader`) and one-click `Use Grand Total` helper on `payment.php`.
8. **Today's Practice Schedule Highlight**: Highlights the current weekday with a `Today` badge on `doctor-profile.php`.
9. **Dismissible Animated Alerts**: Slide-in success/error banners with a close (`×`) button.

---

## Database Setup (`dochelp.sql`)

1. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
2. Open **phpMyAdmin** (`http://localhost/phpmyadmin`) or MySQL CLI and import [`dochelp.sql`](dochelp.sql).
3. It creates `dochelp_db` with all 6 ERD tables (`users`, `specialties`, `doctors`, `schedules`, `appointments`, `payments`) and pre-populated seed data (5 doctors across 5 specialties, schedules, appointments, and sample payment proof).

---

## Default Test Accounts

| Role | Email | Password |
|---|---|---|
| **Admin** | `admin@gmail.com` | `password123` |
| **Member** | `devon@gmail.com` | `password123` |

---

## Project Directory Structure

```text
pfbFinalLab/
├── config/
│   └── db.php                      # MySQLi connection handler
├── includes/
│   ├── auth.php                    # Session management, role guards & 1-week Remember Me cookie
│   ├── header.php                  # Dynamic role-based navbar, dark mode init & head
│   └── footer.php                  # Footer + shared confirmation & lightbox modals
├── uploads/
│   ├── .gitkeep
│   └── sample_receipt.jpg          # Sample payment proof image
├── index.php                       # Home landing page (3 random doctors + live stats)
├── doctors.php                     # Doctor listing with search & specialty filter
├── doctor-profile.php              # Doctor details & weekly practice schedule
├── login.php                       # Login page with Remember Me cookie
├── register.php                    # Member registration with full PHP validation & BCrypt
├── logout.php                      # Session and Remember Me cookie cleanup
├── book-appointment.php            # Dynamic 1-hour slot booking
├── payment.php                     # Fee review, transfer amount & proof upload
├── dashboard.php                   # Patient dashboard
├── manage-specialties.php          # Admin: Specialty CRUD
├── manage-doctors.php              # Admin: Doctor & weekly schedule CRUD
├── manage-appointments.php         # Admin: Appointment status management & delete
├── manage-payments.php             # Admin: Payment proof verification & lightbox
├── dochelp.sql                     # Full database schema + seed data
├── style.css                       # Responsive stylesheet with light & dark mode themes
├── script.js                       # Client-side UI enhancements & modals
├── README.md                       # Markdown project overview
└── DocHelp_Documentation.doc       # Word-compatible project documentation
```
