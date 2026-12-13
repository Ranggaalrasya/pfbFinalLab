<?php
// index.php - Halaman utama (landing page) DocHelp
$pageTitle = 'Home';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';

// Ambil 3 dokter secara acak dari database sesuai kriteria soal
$sql = "SELECT d.id, d.doctor_name, d.bio, d.price_rate, d.rating, d.clinic_location, s.specialty_name
        FROM doctors d
        JOIN specialties s ON d.specialty_id = s.id
        ORDER BY RAND()
        LIMIT 3";
$result = $conn->query($sql);

// Ambil statistik dinamis langsung dari database untuk hero banner
$stats = [
    'doctors' => 0,
    'specialties' => 0,
    'appointments' => 0
];
$statsRes = $conn->query("SELECT
    (SELECT COUNT(*) FROM doctors) AS total_doctors,
    (SELECT COUNT(*) FROM specialties) AS total_specialties,
    (SELECT COUNT(*) FROM appointments) AS total_appointments");
if ($statsRes && $rowStats = $statsRes->fetch_assoc()) {
    $stats['doctors'] = intval($rowStats['total_doctors']);
    $stats['specialties'] = intval($rowStats['total_specialties']);
    $stats['appointments'] = intval($rowStats['total_appointments']);
}
?>

<!-- Hero banner atas -->
<section class="hero-banner">
  <div>
    <span class="hero-pill">&#x1FA7A; Trusted Online Doctor Appointment Platform</span>
    <h1 class="page-title" style="margin-bottom: 10px;">DocHelp - Doctor Appointment Booking</h1>
    <p class="section-desc" style="margin-bottom: 0;">Find qualified specialists, view real-time hourly shifts, and manage your medical appointments and payments seamlessly.</p>

    <!-- Statistik dinamis dari database -->
    <div class="hero-stats">
      <div class="stat-box">
        <div class="stat-number"><?php echo $stats['doctors']; ?>+</div>
        <div class="stat-label">Registered Doctors</div>
      </div>
      <div class="stat-box">
        <div class="stat-number"><?php echo $stats['specialties']; ?></div>
        <div class="stat-label">Medical Specialties</div>
      </div>
      <div class="stat-box">
        <div class="stat-number"><?php echo $stats['appointments']; ?>+</div>
        <div class="stat-label">Booked Appointments</div>
      </div>
      <div class="stat-box">
        <div class="stat-number">24/7</div>
        <div class="stat-label">Online Scheduling</div>
      </div>
    </div>
  </div>
</section>

<div class="section-header">
  <div>
    <h2 class="section-heading">Meet some of our doctors!</h2>
    <p class="section-desc" style="margin-bottom: 0;">Featured specialists randomly selected from our verified directory.</p>
  </div>
  <a href="doctors.php" class="btn btn-outline btn-sm">Browse All Doctors</a>
</div>

<!-- Grid 3 kartu dokter acak -->
<div class="cards-grid">
  <?php if ($result && $result->num_rows > 0): ?>
    <?php while ($doctor = $result->fetch_assoc()): ?>
      <div class="card card-hover">
        <div class="card-top-row">
          <div class="doctor-avatar-badge">
            <?php echo strtoupper(substr($doctor['doctor_name'], 0, 1)); ?>
          </div>
          <span class="specialty-pill"><?php echo htmlspecialchars($doctor['specialty_name']); ?></span>
        </div>
        <h2 class="card-title"><?php echo htmlspecialchars($doctor['doctor_name']); ?></h2>
        <p class="card-info"><strong>Specialty:</strong> <?php echo htmlspecialchars($doctor['specialty_name']); ?></p>
        <p class="card-info"><strong>Rating:</strong> &#x2B50; <?php echo number_format($doctor['rating'], 1); ?>/5</p>
        <p class="card-info"><strong>Fee:</strong> Rp <?php echo number_format($doctor['price_rate'], 0, ',', '.'); ?></p>
        <p class="card-info"><strong>Location:</strong> &#x1F4CD; <?php echo htmlspecialchars($doctor['clinic_location']); ?></p>
        <div class="card-actions">
          <a href="doctor-profile.php?id=<?php echo $doctor['id']; ?>" class="btn btn-primary">View Profile</a>
        </div>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <div class="card">
      <p>No doctors are currently registered in the system.</p>
    </div>
  <?php endif; ?>
</div>

<!-- Section keunggulan DocHelp -->
<section class="features-section">
  <div class="features-header">
    <h2 class="section-heading">Why Choose DocHelp?</h2>
    <p class="section-desc" style="margin-bottom: 0;">Modern healthcare scheduling built for clarity, convenience, and reliability.</p>
  </div>

  <div class="features-grid">
    <div class="feature-card">
      <div class="feature-icon">&#x1F6E1;&#xFE0F;</div>
      <h3 class="feature-title">Verified Specialists</h3>
      <p class="feature-text">Browse transparent consultation fees, patient ratings, clinic locations, and full doctor credentials.</p>
    </div>

    <div class="feature-card">
      <div class="feature-icon">&#x1F4C5;</div>
      <h3 class="feature-title">Real-Time Hourly Slots</h3>
      <p class="feature-text">Check live availability based on each doctor's weekly practice schedule without double-booking conflicts.</p>
    </div>

    <div class="feature-card">
      <div class="feature-icon">&#x1F4B3;</div>
      <h3 class="feature-title">Transparent Payment Proof</h3>
      <p class="feature-text">Clear fee breakdowns with direct receipt uploads and admin verification tracking on your dashboard.</p>
    </div>
  </div>
</section>

<!-- Banner Call-To-Action -->
<div class="cta-banner">
  <div class="cta-text">
    <h3>Ready to Book Your Consultation?</h3>
    <p>Create an account or explore our full list of specialists to schedule your visit today.</p>
  </div>
  <div>
    <?php if (isMember()): ?>
      <a href="book-appointment.php" class="btn btn-white">Book Appointment</a>
    <?php elseif (isAdmin()): ?>
      <a href="manage-appointments.php" class="btn btn-white">Manage Appointments</a>
    <?php else: ?>
      <a href="register.php" class="btn btn-white">Register Now</a>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
