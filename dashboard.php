<?php
// dashboard.php - Dashboard pasien untuk melihat riwayat janji temu dan status pembayaran
$pageTitle = 'Patient Dashboard';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireMember();

$memberId = $_SESSION['user_id'];

$sql = "SELECT a.id AS appt_id, a.appointment_date, a.time_slot, a.status AS consultation_status,
               d.doctor_name,
               p.id AS payment_id, p.status AS payment_status
        FROM appointments a
        JOIN doctors d ON a.doctor_id = d.id
        LEFT JOIN payments p ON a.id = p.appointment_id
        WHERE a.user_id = ?
        ORDER BY a.appointment_date DESC, a.time_slot DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $memberId);
$stmt->execute();
$result = $stmt->get_result();

$appointments = [];
$summary = [
    'total' => 0,
    'waiting' => 0,
    'unpaid_or_pending' => 0
];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
        $summary['total']++;
        if (strtolower($row['consultation_status']) === 'waiting') {
            $summary['waiting']++;
        }
        $pStatus = strtolower($row['payment_status'] ?? '');
        if ($pStatus === '' || $pStatus === 'pending' || $pStatus === 'rejected') {
            $summary['unpaid_or_pending']++;
        }
    }
}
$stmt->close();

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Patient Dashboard</h1>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'payment_submitted'): ?>
  <div class="alert alert-success">Payment info submitted successfully! Our admin will review and verify your payment proof shortly.</div>
<?php endif; ?>

<!-- Ringkasan status janji temu member -->
<div class="stats-row">
  <div class="stat-card">
    <span class="stat-card-label">Total Appointments</span>
    <span class="stat-card-value"><?php echo $summary['total']; ?></span>
  </div>
  <div class="stat-card">
    <span class="stat-card-label">Active / Waiting</span>
    <span class="stat-card-value stat-value-warning"><?php echo $summary['waiting']; ?></span>
  </div>
  <div class="stat-card">
    <span class="stat-card-label">Pending / Unpaid</span>
    <span class="stat-card-value stat-value-primary"><?php echo $summary['unpaid_or_pending']; ?></span>
  </div>
</div>

<!-- Tabel daftar janji temu pasien -->
<div class="table-container">
  <table class="custom-table">
    <thead>
      <tr>
        <th>Doctor</th>
        <th>Date</th>
        <th>Time</th>
        <th>Consultation Status</th>
        <th>Payment Status</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($appointments)): ?>
        <?php foreach ($appointments as $row): ?>
          <?php
            $payStatus = !empty($row['payment_status']) ? htmlspecialchars($row['payment_status']) : 'Not Paid';
            $badgeClass = 'badge-' . strtolower(str_replace(' ', '', $payStatus));
          ?>
          <tr>
            <td><strong><?php echo htmlspecialchars($row['doctor_name']); ?></strong></td>
            <td><?php echo htmlspecialchars($row['appointment_date']); ?></td>
            <td><?php echo date('H:i', strtotime($row['time_slot'])); ?></td>
            <td>
              <span class="badge badge-<?php echo strtolower($row['consultation_status']); ?>">
                <?php echo htmlspecialchars($row['consultation_status']); ?>
              </span>
            </td>
            <td>
              <span class="badge <?php echo $badgeClass; ?>">
                <?php echo $payStatus; ?>
              </span>
            </td>
            <td>
              <a href="payment.php?appointment_id=<?php echo $row['appt_id']; ?>" class="btn btn-outline btn-sm">
                Pay / Update Proof
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="6" style="text-align: center; padding: 24px;">
            You have no appointments yet. <a href="book-appointment.php">Book an appointment now</a>.
          </td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
