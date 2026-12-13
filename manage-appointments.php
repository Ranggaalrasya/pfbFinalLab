<?php
// manage-appointments.php - Panel admin untuk melihat dan mengubah status janji temu pasien
$pageTitle = 'Manage Appointments';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireAdmin();

$errors = [];
$success = '';

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'updated') $success = "Appointment status updated successfully!";
    elseif ($_GET['msg'] === 'deleted') $success = "Appointment record deleted successfully.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $apptId = intval($_POST['appointment_id'] ?? 0);
    $newStatus = trim($_POST['status'] ?? '');
    $allowedStatuses = ['Waiting', 'Completed', 'Canceled'];

    if ($apptId > 0 && in_array($newStatus, $allowedStatuses)) {
        $stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $newStatus, $apptId);
        if ($stmt->execute()) {
            $stmt->close();
            header("Location: manage-appointments.php?msg=updated");
            exit();
        } else {
            $errors[] = "Failed to update appointment status: " . $conn->error;
            $stmt->close();
        }
    } else {
        $errors[] = "Invalid appointment or status selected.";
    }
}

if (isset($_GET['delete'])) {
    $delId = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM appointments WHERE id = ?");
    $stmt->bind_param("i", $delId);
    if ($stmt->execute()) {
        $stmt->close();
        header("Location: manage-appointments.php?msg=deleted");
        exit();
    } else {
        $errors[] = "Failed to delete appointment: " . $conn->error;
        $stmt->close();
    }
}

$sql = "SELECT a.id, a.appointment_date, a.time_slot, a.status,
               u.name AS patient_name,
               d.doctor_name
        FROM appointments a
        JOIN users u ON a.user_id = u.id
        JOIN doctors d ON a.doctor_id = d.id
        ORDER BY a.appointment_date DESC, a.time_slot DESC";
$appointmentsList = $conn->query($sql);

$appointments = [];
$counts = ['total' => 0, 'waiting' => 0, 'completed' => 0, 'canceled' => 0];
if ($appointmentsList) {
    while ($row = $appointmentsList->fetch_assoc()) {
        $appointments[] = $row;
        $counts['total']++;
        $stKey = strtolower($row['status']);
        if (isset($counts[$stKey])) {
            $counts[$stKey]++;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Admin - Appointment List</h1>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <ul style="margin-left: 20px;">
      <?php foreach ($errors as $err): ?>
        <li><?php echo htmlspecialchars($err); ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<?php if (!empty($success)): ?>
  <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<!-- Ringkasan status seluruh appointment -->
<div class="stats-row">
  <div class="stat-card">
    <span class="stat-card-label">Total Appointments</span>
    <span class="stat-card-value"><?php echo $counts['total']; ?></span>
  </div>
  <div class="stat-card">
    <span class="stat-card-label">Waiting</span>
    <span class="stat-card-value stat-value-warning"><?php echo $counts['waiting']; ?></span>
  </div>
  <div class="stat-card">
    <span class="stat-card-label">Completed</span>
    <span class="stat-card-value stat-value-success"><?php echo $counts['completed']; ?></span>
  </div>
  <div class="stat-card">
    <span class="stat-card-label">Canceled</span>
    <span class="stat-card-value stat-value-danger"><?php echo $counts['canceled']; ?></span>
  </div>
</div>

<!-- Tabel appointment -->
<div class="table-container">
  <table class="custom-table">
    <thead>
      <tr>
        <th>ID</th>
        <th>Patient</th>
        <th>Doctor</th>
        <th>Date</th>
        <th>Time</th>
        <th>Status</th>
        <th style="width: 250px;">Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($appointments)): ?>
        <?php foreach ($appointments as $row): ?>
          <tr>
            <td><?php echo $row['id']; ?></td>
            <td><?php echo htmlspecialchars($row['patient_name']); ?></td>
            <td><?php echo htmlspecialchars($row['doctor_name']); ?></td>
            <td><?php echo htmlspecialchars($row['appointment_date']); ?></td>
            <td><?php echo date('H:i', strtotime($row['time_slot'])); ?></td>
            <td>
              <span class="badge badge-<?php echo strtolower($row['status']); ?>">
                <?php echo htmlspecialchars($row['status']); ?>
              </span>
            </td>
            <td>
              <form method="POST" action="manage-appointments.php" style="display: flex; gap: 8px; align-items: center;">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="appointment_id" value="<?php echo $row['id']; ?>">
                <select name="status" class="form-control" style="width: auto; padding: 4px 8px; font-size: 0.85rem;">
                  <option value="Waiting" <?php echo $row['status'] === 'Waiting' ? 'selected' : ''; ?>>Waiting</option>
                  <option value="Completed" <?php echo $row['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                  <option value="Canceled" <?php echo $row['status'] === 'Canceled' ? 'selected' : ''; ?>>Canceled</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Update</button>
                <a href="manage-appointments.php?delete=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" data-confirm="Delete this appointment record permanently?">Delete</a>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="7" style="text-align: center; padding: 20px;">No appointments booked yet.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
