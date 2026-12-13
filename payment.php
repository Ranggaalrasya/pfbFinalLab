<?php
// payment.php - Halaman pembayaran dan upload bukti transfer untuk Member
$pageTitle = 'Payment Page';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireMember();

$memberId = $_SESSION['user_id'];
$appointmentId = intval($_GET['appointment_id'] ?? ($_POST['appointment_id'] ?? 0));

if ($appointmentId <= 0) {
    header("Location: dashboard.php");
    exit();
}

// Ambil data janji temu & dokter, pastikan milik member yang login
$stmt = $conn->prepare("SELECT a.id, a.user_id, a.appointment_date, a.time_slot, a.status,
                               d.doctor_name, d.price_rate,
                               p.id AS payment_id, p.amount, p.proof_image, p.status AS payment_status
                        FROM appointments a
                        JOIN doctors d ON a.doctor_id = d.id
                        LEFT JOIN payments p ON a.id = p.appointment_id
                        WHERE a.id = ? AND a.user_id = ?");
$stmt->bind_param("ii", $appointmentId, $memberId);
$stmt->execute();
$res = $stmt->get_result();

if (!$res || $res->num_rows === 0) {
    $stmt->close();
    require_once __DIR__ . '/includes/header.php';
    echo '<h1 class="page-title">Payment Page</h1>';
    echo '<div class="alert alert-danger">Appointment not found or you do not have permission to view this payment. <a href="dashboard.php">Back to Patient Dashboard</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit();
}

$appt = $res->fetch_assoc();
$stmt->close();

$consultationFee = floatval($appt['price_rate']);
$adminFee = 10000;
$grandTotal = $consultationFee + $adminFee;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transferAmount = trim($_POST['transfer_amount'] ?? '');

    // Validasi Transfer Amount: wajib diisi, numerik, dan lebih dari 0
    if ($transferAmount === '') {
        $errors[] = "Transfer Amount is required.";
    } elseif (!is_numeric($transferAmount)) {
        $errors[] = "Transfer Amount must be numeric.";
    } elseif (floatval($transferAmount) <= 0) {
        $errors[] = "Transfer Amount must be greater than 0.";
    }

    // Validasi Upload Payment Proof: wajib diisi dan hanya .jpg / .png
    $uploadedFileName = '';
    if (!isset($_FILES['proof_image']) || $_FILES['proof_image']['error'] === UPLOAD_ERR_NO_FILE) {
        if (empty($appt['proof_image'])) {
            $errors[] = "Payment Proof file is required.";
        } else {
            $uploadedFileName = $appt['proof_image'];
        }
    } else {
        $file = $_FILES['proof_image'];
        $allowedExtensions = ['jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExtensions)) {
            $errors[] = "Payment Proof must be a .jpg or .png file.";
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "An error occurred while uploading the payment proof file.";
        } else {
            $newFileName = 'proof_' . $appointmentId . '_' . time() . '.' . $ext;
            $uploadTarget = __DIR__ . '/uploads/' . $newFileName;
            if (move_uploaded_file($file['tmp_name'], $uploadTarget)) {
                $uploadedFileName = $newFileName;
            } else {
                $errors[] = "Failed to save uploaded file to the uploads directory.";
            }
        }
    }

    if (empty($errors)) {
        $amountFloat = floatval($transferAmount);
        $status = 'pending';

        if (!empty($appt['payment_id'])) {
            $stmtUp = $conn->prepare("UPDATE payments SET amount = ?, proof_image = ?, status = ? WHERE id = ?");
            $stmtUp->bind_param("dssi", $amountFloat, $uploadedFileName, $status, $appt['payment_id']);
            $stmtUp->execute();
            $stmtUp->close();
        } else {
            $stmtIn = $conn->prepare("INSERT INTO payments (appointment_id, amount, proof_image, status) VALUES (?, ?, ?, ?)");
            $stmtIn->bind_param("idss", $appointmentId, $amountFloat, $uploadedFileName, $status);
            $stmtIn->execute();
            $stmtIn->close();
        }

        header("Location: dashboard.php?msg=payment_submitted");
        exit();
    }
}

$amountInputValue = $_POST['transfer_amount'] ?? ($appt['amount'] ?? '');

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Payment Page</h1>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <ul style="margin-left: 20px;">
      <?php foreach ($errors as $err): ?>
        <li><?php echo htmlspecialchars($err); ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<!-- KARTU 1: Fee Review -->
<div class="card" style="margin-bottom: 24px;">
  <h2 class="card-title" style="font-size: 1.15rem; margin-bottom: 16px;">Fee Review</h2>
  <p class="card-info"><strong>Doctor:</strong> <?php echo htmlspecialchars($appt['doctor_name']); ?></p>
  <p class="card-info"><strong>Consultation Fee:</strong> Rp <?php echo number_format($consultationFee, 0, ',', '.'); ?></p>
  <p class="card-info"><strong>Administration Fee:</strong> Rp <?php echo number_format($adminFee, 0, ',', '.'); ?></p>
  <p class="card-info" style="font-size: 1.1rem; margin-top: 10px;"><strong>Grand Total:</strong> Rp <?php echo number_format($grandTotal, 0, ',', '.'); ?></p>
</div>

<!-- KARTU 2: Form transfer & upload bukti -->
<div class="form-card">
  <form method="POST" action="payment.php" enctype="multipart/form-data" novalidate>
    <input type="hidden" name="appointment_id" value="<?php echo $appointmentId; ?>">

    <div class="form-group">
      <label for="transfer_amount" class="form-label">Transfer Amount</label>
      <div class="input-with-action">
        <input type="text" id="transfer_amount" name="transfer_amount" class="form-control"
               placeholder="<?php echo intval($grandTotal); ?>"
               value="<?php echo htmlspecialchars((string)$amountInputValue); ?>" required>
        <button type="button" id="fillGrandTotalBtn" class="btn btn-outline btn-sm" data-grand-total="<?php echo intval($grandTotal); ?>">Use Grand Total</button>
      </div>
    </div>

    <div class="form-group">
      <label for="proof_image" class="form-label">Upload Payment Proof (.jpg / .png)</label>
      <input type="file" id="proof_image" name="proof_image" class="form-control" accept=".jpg,.jpeg,.png">
      <?php if (!empty($appt['proof_image'])): ?>
        <p class="field-hint">
          Previously uploaded proof: <strong><?php echo htmlspecialchars($appt['proof_image']); ?></strong>
        </p>
      <?php endif; ?>
    </div>

    <button type="submit" class="btn btn-primary">Submit Payment</button>
  </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
