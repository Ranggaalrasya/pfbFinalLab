<?php
// includes/header.php
// Navbar dan head HTML bersama untuk seluruh halaman DocHelp
require_once __DIR__ . '/auth.php';

// Catat halaman aktif untuk highlight menu navigasi
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - DocHelp' : 'DocHelp - Doctor Appointment Booking'; ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
  <script>
    // Terapkan tema tersimpan sebelum render untuk mencegah flash (FOUC)
    (function () {
      try {
        if (localStorage.getItem('dochelp_theme') === 'dark') {
          document.documentElement.setAttribute('data-theme', 'dark');
        }
      } catch (e) {}
    })();
  </script>
</head>
<body>
<!-- Navbar utama DocHelp -->
<nav class="navbar">
  <div class="nav-container">
    <!-- Logo DocHelp, diklik kembali ke Home -->
    <div class="nav-brand">
      <a href="index.php" class="brand-link">
        <svg class="brand-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <rect x="2" y="2" width="20" height="20" rx="6" fill="currentColor" opacity="0.14"/>
          <path d="M12 6.5V17.5M6.5 12H17.5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
        </svg>
        <span>DocHelp</span>
      </a>
    </div>

    <!-- Link navigasi berdasarkan role user -->
    <div class="nav-links">
      <a href="index.php" class="<?php echo $currentPage === 'index.php' ? 'active' : ''; ?>">Home</a>
      <a href="doctors.php" class="<?php echo $currentPage === 'doctors.php' ? 'active' : ''; ?>">Doctors</a>

      <?php if (isMember()): ?>
        <a href="book-appointment.php" class="<?php echo $currentPage === 'book-appointment.php' ? 'active' : ''; ?>">Book</a>
        <a href="dashboard.php" class="<?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a>
      <?php elseif (isAdmin()): ?>
        <a href="manage-specialties.php" class="<?php echo $currentPage === 'manage-specialties.php' ? 'active' : ''; ?>">Specialty</a>
        <a href="manage-doctors.php" class="<?php echo $currentPage === 'manage-doctors.php' ? 'active' : ''; ?>">Manage Doctors</a>
        <a href="manage-appointments.php" class="<?php echo $currentPage === 'manage-appointments.php' ? 'active' : ''; ?>">Manage Appointments</a>
        <a href="manage-payments.php" class="<?php echo $currentPage === 'manage-payments.php' ? 'active' : ''; ?>">Manage Payments</a>
      <?php endif; ?>
    </div>

    <!-- Aksi auth + tombol dark mode -->
    <div class="nav-auth">
      <button type="button" id="themeToggle" class="theme-toggle-btn" aria-label="Toggle dark mode" title="Toggle Dark / Light Mode">
        <span class="theme-icon-sun" aria-hidden="true">&#x2600;&#xFE0F;</span>
        <span class="theme-icon-moon" aria-hidden="true">&#x1F319;</span>
      </button>

      <?php if (isLoggedIn()): ?>
        <span class="user-greeting">Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
        <a href="logout.php" class="btn btn-outline">Logout</a>
      <?php else: ?>
        <a href="login.php" class="btn btn-outline">Login</a>
        <a href="register.php" class="btn btn-primary">Register</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- Pembungkus konten utama -->
<main class="main-container">
