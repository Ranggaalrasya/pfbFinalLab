<?php
// register.php - Halaman registrasi akun baru untuk calon member DocHelp
$pageTitle = 'Register';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header("Location: index.php");
    exit();
}

$errors = [];
$username = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // 1. Validasi Username: wajib diisi, hanya huruf (letters only), dan harus unik
    if (empty($username)) {
        $errors[] = "Username is required.";
    } elseif (!preg_match('/^[a-zA-Z]+$/', $username)) {
        $errors[] = "Username must only contain letters (A-Z, a-z).";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE name = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = "Username is already taken. Please choose another one.";
        }
        $stmt->close();
    }

    // 2. Validasi Email: wajib diisi, format valid, harus @gmail.com, dan unik
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with(strtolower($email), '@gmail.com')) {
        $errors[] = "Email must be valid and end with @gmail.com.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = "Email is already registered. Please use another email.";
        }
        $stmt->close();
    }

    // 3. Validasi Phone Number: wajib diisi, hanya angka, panjang 10 - 13 digit
    if (empty($phone)) {
        $errors[] = "Phone number is required.";
    } elseif (!ctype_digit($phone)) {
        $errors[] = "Phone number must contain only numbers.";
    } elseif (strlen($phone) < 10 || strlen($phone) > 13) {
        $errors[] = "Phone number must be between 10 and 13 digits.";
    }

    // 4. Validasi Password: wajib diisi, minimal 8 karakter
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    }

    // 5. Validasi Confirm Password: harus sama dengan Password
    if ($password !== $confirm_password) {
        $errors[] = "Confirm Password must match the Password.";
    }

    // Simpan ke database dengan salted bcrypt hash jika semua validasi lolos
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $role = 'Member';

        $stmt = $conn->prepare("INSERT INTO users (name, email, phone_number, password, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $username, $email, $phone, $hashed_password, $role);

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: login.php?registered=1");
            exit();
        } else {
            $errors[] = "Failed to save account to database: " . $conn->error;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Register</h1>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <ul style="margin-left: 20px;">
      <?php foreach ($errors as $err): ?>
        <li><?php echo htmlspecialchars($err); ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="form-card">
  <form method="POST" action="register.php" novalidate>
    <div class="form-group">
      <label for="username" class="form-label">Username</label>
      <input type="text" id="username" name="username" class="form-control" value="<?php echo htmlspecialchars($username); ?>" placeholder="Letters only (e.g. devon)" required>
    </div>

    <div class="form-group">
      <label for="email" class="form-label">Email</label>
      <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" placeholder="name@gmail.com" required>
    </div>

    <div class="form-group">
      <label for="phone" class="form-label">Phone Number</label>
      <input type="text" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($phone); ?>" placeholder="081234567890" required>
    </div>

    <div class="form-group">
      <label for="password" class="form-label">Password</label>
      <div class="password-wrapper">
        <input type="password" id="password" name="password" class="form-control" minlength="8" required>
        <button type="button" class="password-toggle" data-target="password" aria-label="Show or hide password">Show</button>
      </div>
      <div id="passwordStrength" class="password-strength" hidden>
        <div class="password-strength-bar"><span id="passwordStrengthFill"></span></div>
        <small id="passwordStrengthText" class="password-hint"></small>
      </div>
    </div>

    <div class="form-group">
      <label for="confirm_password" class="form-label">Confirm Password</label>
      <div class="password-wrapper">
        <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="8" required>
        <button type="button" class="password-toggle" data-target="confirm_password" aria-label="Show or hide confirm password">Show</button>
      </div>
      <small id="passwordMatchHint" class="password-hint"></small>
    </div>

    <button type="submit" class="btn btn-primary">Register</button>
  </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
