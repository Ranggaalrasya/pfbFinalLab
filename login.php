<?php
// login.php - Halaman login user (Member dan Admin)
$pageTitle = 'Login';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header("Location: index.php");
    exit();
}

$error = '';
$email = '';
$successMsg = '';
$redirect = trim($_GET['redirect'] ?? ($_POST['redirect'] ?? ''));

if (isset($_GET['registered'])) {
    $successMsg = "Registration successful! Please login with your new account.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $remember = isset($_POST['remember']);

    if (empty($email)) {
        $error = "Email is required.";
    } elseif (empty($password)) {
        $error = "Password is required.";
    } else {
        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($user = $res->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];

                // Cookie Remember Me berlaku 1 minggu (7 hari)
                if ($remember) {
                    setcookie('dochelp_user_id', (string)$user['id'], time() + (7 * 24 * 60 * 60), "/");
                }

                $targetUrl = 'index.php';
                if (!empty($redirect) && !preg_match('/^https?:\/\//i', $redirect)) {
                    $targetUrl = $redirect;
                }

                header("Location: " . $targetUrl);
                exit();
            } else {
                $error = "Invalid password. Please check your credentials and try again.";
            }
        } else {
            $error = "No account found with that email address.";
        }
        $stmt->close();
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Login</h1>

<?php if (!empty($successMsg)): ?>
  <div class="alert alert-success"><?php echo htmlspecialchars($successMsg); ?></div>
<?php endif; ?>

<?php if (!empty($error)): ?>
  <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="form-card">
  <form method="POST" action="login.php" novalidate>
    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">

    <div class="form-group">
      <label for="email" class="form-label">Email</label>
      <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" placeholder="name@gmail.com" required>
    </div>

    <div class="form-group">
      <label for="password" class="form-label">Password</label>
      <div class="password-wrapper">
        <input type="password" id="password" name="password" class="form-control" required>
        <button type="button" class="password-toggle" data-target="password" aria-label="Show or hide password">Show</button>
      </div>
    </div>

    <div class="form-group form-check">
      <input type="checkbox" id="remember" name="remember">
      <label for="remember">Remember me (cookie)</label>
    </div>

    <button type="submit" class="btn btn-primary">Login</button>
  </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
