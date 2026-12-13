<?php
// book-appointment.php - Halaman reservasi janji temu dokter untuk Member
$pageTitle = 'Appointment Booking';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireMember();

$memberId = $_SESSION['user_id'];
$errors = [];
$availableSlots = [];
$slotsChecked = false;

$selectedDoctorId = intval($_GET['doctor_id'] ?? ($_POST['doctor_id'] ?? 0));
$selectedDate = trim($_POST['appointment_date'] ?? ($_GET['date'] ?? ''));
$selectedSlot = trim($_POST['time_slot'] ?? '');

$allDoctors = $conn->query("SELECT id, doctor_name FROM doctors ORDER BY doctor_name ASC");

// Menghitung slot 1 jam yang masih tersedia sesuai jadwal praktek dokter pada hari tersebut
function getDoctorAvailableSlots($conn, $doctorId, $date) {
    if ($doctorId <= 0 || empty($date)) return [];

    $dayOfWeek = date('l', strtotime($date));

    $stmt = $conn->prepare("SELECT start_time, end_time FROM schedules WHERE doctor_id = ? AND day_of_week = ?");
    $stmt->bind_param("is", $doctorId, $dayOfWeek);
    $stmt->execute();
    $schRes = $stmt->get_result();

    if (!$schRes || $schRes->num_rows === 0) {
        $stmt->close();
        return [];
    }

    $schedule = $schRes->fetch_assoc();
    $stmt->close();

    $startTime = strtotime($schedule['start_time']);
    $endTime = strtotime($schedule['end_time']);

    $allSlots = [];
    $curr = $startTime;
    while ($curr < $endTime) {
        $allSlots[] = date('H:i:00', $curr);
        $curr = strtotime('+1 hour', $curr);
    }

    $stmtBooked = $conn->prepare("SELECT time_slot FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND status != 'Canceled'");
    $stmtBooked->bind_param("is", $doctorId, $date);
    $stmtBooked->execute();
    $bookedRes = $stmtBooked->get_result();

    $bookedSlots = [];
    while ($row = $bookedRes->fetch_assoc()) {
        $bookedSlots[] = date('H:i:00', strtotime($row['time_slot']));
    }
    $stmtBooked->close();

    return array_values(array_diff($allSlots, $bookedSlots));
}

// Tombol Show Slots diklik
if (isset($_POST['action']) && $_POST['action'] === 'show_slots') {
    $slotsChecked = true;
    if ($selectedDoctorId <= 0) {
        $errors[] = "Please select a doctor.";
    }
    if (empty($selectedDate)) {
        $errors[] = "Appointment date is required.";
    } elseif ($selectedDate < date('Y-m-d')) {
        $errors[] = "Appointment date must be today or a future date.";
    } elseif ($selectedDoctorId > 0) {
        $availableSlots = getDoctorAvailableSlots($conn, $selectedDoctorId, $selectedDate);
        if (empty($availableSlots)) {
            $errors[] = "No available time slots on the selected date (the doctor may not practice on this day or all slots are booked).";
        }
    }
}

// Tombol Book Now diklik
if (isset($_POST['action']) && $_POST['action'] === 'book_now') {
    if ($selectedDoctorId <= 0) {
        $errors[] = "Please select a doctor.";
    }
    if (empty($selectedDate)) {
        $errors[] = "Appointment date is required.";
    } elseif ($selectedDate < date('Y-m-d')) {
        $errors[] = "Appointment date must be today or a future date.";
    }

    if (empty($selectedSlot)) {
        $errors[] = "Please select an available time slot.";
    } else {
        $validSlots = getDoctorAvailableSlots($conn, $selectedDoctorId, $selectedDate);
        $normalizedSlot = date('H:i:00', strtotime($selectedSlot));
        if (!in_array($normalizedSlot, $validSlots)) {
            $errors[] = "Selected time slot is unavailable or outside the doctor's practice shift.";
        }
    }

    if (empty($errors)) {
        $status = 'Waiting';
        $normalizedSlot = date('H:i:00', strtotime($selectedSlot));
        $stmtInsert = $conn->prepare("INSERT INTO appointments (user_id, doctor_id, appointment_date, time_slot, status) VALUES (?, ?, ?, ?, ?)");
        $stmtInsert->bind_param("iisss", $memberId, $selectedDoctorId, $selectedDate, $normalizedSlot, $status);

        if ($stmtInsert->execute()) {
            $newAppointmentId = $stmtInsert->insert_id;
            $stmtInsert->close();
            header("Location: payment.php?appointment_id=" . $newAppointmentId);
            exit();
        } else {
            $errors[] = "Failed to book appointment: " . $conn->error;
        }
    } else {
        // Pertahankan dropdown slot saat terjadi error agar member tidak perlu klik Show Slots ulang
        if ($selectedDoctorId > 0 && !empty($selectedDate) && $selectedDate >= date('Y-m-d')) {
            $availableSlots = getDoctorAvailableSlots($conn, $selectedDoctorId, $selectedDate);
            $slotsChecked = !empty($availableSlots);
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Appointment Booking</h1>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <ul style="margin-left: 20px;">
      <?php foreach ($errors as $err): ?>
        <li><?php echo htmlspecialchars($err); ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<!-- KARTU 1: Pilih dokter & tanggal -->
<div class="form-card">
  <form method="POST" action="book-appointment.php" id="slotsForm" novalidate>
    <div class="form-group">
      <label for="doctor_id" class="form-label">Select Doctor</label>
      <select id="doctor_id" name="doctor_id" class="form-control" required>
        <option value="">-- Choose Doctor --</option>
        <?php if ($allDoctors): ?>
          <?php while ($d = $allDoctors->fetch_assoc()): ?>
            <option value="<?php echo $d['id']; ?>" <?php echo $selectedDoctorId == $d['id'] ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($d['doctor_name']); ?>
            </option>
          <?php endwhile; ?>
        <?php endif; ?>
      </select>
    </div>

    <div class="form-group">
      <label for="appointment_date" class="form-label">Date Appointment</label>
      <input type="date" id="appointment_date" name="appointment_date" class="form-control"
             value="<?php echo htmlspecialchars($selectedDate); ?>"
             min="<?php echo date('Y-m-d'); ?>" required>
    </div>

    <button type="submit" name="action" value="show_slots" class="btn btn-primary">Show Slots</button>
  </form>
</div>

<!-- KARTU 2: Dropdown slot jam tersedia -->
<?php if ($slotsChecked && !empty($availableSlots)): ?>
  <div class="form-card">
    <form method="POST" action="book-appointment.php" id="bookingForm" novalidate>
      <input type="hidden" name="doctor_id" value="<?php echo $selectedDoctorId; ?>">
      <input type="hidden" name="appointment_date" value="<?php echo htmlspecialchars($selectedDate); ?>">

      <div class="form-group">
        <label for="time_slot" class="form-label">Available Time Slots</label>
        <select id="time_slot" name="time_slot" class="form-control" required>
          <option value="">-- Select Time Slot --</option>
          <?php foreach ($availableSlots as $slot): ?>
            <option value="<?php echo $slot; ?>" <?php echo $selectedSlot === $slot ? 'selected' : ''; ?>>
              <?php echo date('H:i', strtotime($slot)); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <button type="submit" name="action" value="book_now" class="btn btn-primary">Book Now</button>
    </form>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
