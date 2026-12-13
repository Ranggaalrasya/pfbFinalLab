<?php
// doctor-profile.php - Halaman detail profil dokter dan jadwal praktek mingguan
$pageTitle = 'Doctor Profile';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';

$doctorId = intval($_GET['id'] ?? 0);

if ($doctorId <= 0) {
    header("Location: doctors.php");
    exit();
}

// Ambil detail lengkap dokter + nama spesialisasi
$stmt = $conn->prepare("SELECT d.*, s.specialty_name
                        FROM doctors d
                        JOIN specialties s ON d.specialty_id = s.id
                        WHERE d.id = ?");
$stmt->bind_param("i", $doctorId);
$stmt->execute();
$doctorRes = $stmt->get_result();

if (!$doctorRes || $doctorRes->num_rows === 0) {
    echo '<div class="alert alert-danger">Doctor not found. <a href="doctors.php">Back to Doctor Listing</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit();
}

$doctor = $doctorRes->fetch_assoc();
$stmt->close();

// Ambil jadwal praktek dokter urut Senin - Minggu
$stmtSched = $conn->prepare("SELECT day_of_week, start_time, end_time FROM schedules WHERE doctor_id = ? ORDER BY FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')");
$stmtSched->bind_param("i", $doctorId);
$stmtSched->execute();
$schedulesRes = $stmtSched->get_result();
$todayName = date('l');
?>

<h1 class="page-title">Doctor Profile</h1>

<!-- Kartu profil dokter -->
<div class="card" style="margin-bottom: 24px;">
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
  <p class="card-info"><strong>Clinic Location:</strong> &#x1F4CD; <?php echo htmlspecialchars($doctor['clinic_location']); ?></p>
  <p class="card-info"><strong>Experience / Bio:</strong><br><?php echo nl2br(htmlspecialchars(!empty($doctor['bio']) ? $doctor['bio'] : 'No bio provided yet.')); ?></p>
</div>

<!-- Tabel jadwal praktek dokter -->
<div class="card" style="margin-bottom: 24px;">
  <h3 style="margin-bottom: 14px; font-size: 1.15rem;">Practice Schedule</h3>
  <div class="table-container" style="margin-top: 0;">
    <table class="custom-table">
      <thead>
        <tr>
          <th>Day</th>
          <th>Start Time</th>
          <th>End Time</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($schedulesRes && $schedulesRes->num_rows > 0): ?>
          <?php while ($sch = $schedulesRes->fetch_assoc()): ?>
            <?php $isToday = ($sch['day_of_week'] === $todayName); ?>
            <tr class="<?php echo $isToday ? 'schedule-today-row' : ''; ?>">
              <td>
                <strong><?php echo htmlspecialchars($sch['day_of_week']); ?></strong>
                <?php if ($isToday): ?>
                  <span class="badge badge-today">Today</span>
                <?php endif; ?>
              </td>
              <td><?php echo date('H:i', strtotime($sch['start_time'])); ?></td>
              <td><?php echo date('H:i', strtotime($sch['end_time'])); ?></td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr>
            <td colspan="3">This doctor has not set a practice schedule yet.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Tombol Book Appointment sesuai role -->
<div style="margin-bottom: 30px; display: flex; gap: 12px; flex-wrap: wrap;">
  <?php if (isMember()): ?>
    <a href="book-appointment.php?doctor_id=<?php echo $doctor['id']; ?>" class="btn btn-primary">Book Appointment</a>
  <?php elseif (isAdmin()): ?>
    <button class="btn btn-outline" disabled title="Only members can book appointments">Book Appointment (Member Only)</button>
  <?php else: ?>
    <a href="login.php?redirect=<?php echo urlencode('book-appointment.php?doctor_id=' . $doctor['id']); ?>" class="btn btn-primary">Book Appointment</a>
  <?php endif; ?>
  <a href="doctors.php" class="btn btn-outline">Back to Doctors</a>
</div>

<?php
$stmtSched->close();
require_once __DIR__ . '/includes/footer.php';
?>
