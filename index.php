<?php
session_start();
require_once  'koneksi.php';

// Set session timeout (30 menit)
$timeout_duration = 1800;

if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $timeout_duration)) {
  session_unset();
  session_destroy();
  header("Location: index.php?timeout=1");
  exit();
}

$_SESSION['LAST_ACTIVITY'] = time();

// Check for timeout
if (isset($_GET['timeout'])) {
  $error_message = "Sesi telah berakhir karena tidak ada aktivitas. Silakan login kembali.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  if (!empty($_POST['Email']) && !empty($_POST['Password'])) {
    $email = $_POST['Email'];
    $password = $_POST['Password'];
    $remember_me = isset($_POST['remember_me']);

    $stmt = $conn->prepare("SELECT * FROM user_login WHERE Email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
      $row = $result->fetch_assoc();
      if (password_verify($password, $row['Password'])) {
        session_regenerate_id(true);

        $_SESSION['Email'] = $email;
        $_SESSION['Role'] = $row['Role'];
        $_SESSION['Id_User'] = $row['Id_User'];
        $_SESSION['Id_Pengguna'] = $row['Id_Pengguna'];
        $_SESSION['LAST_ACTIVITY'] = time();

        // Remember Me functionality
        if ($remember_me) {
          $remember_token = bin2hex(random_bytes(32));
          $expiry = time() + (30 * 24 * 60 * 60); // 30 hari

          $stmt_token = $conn->prepare("UPDATE user_login SET remember_token = ?, token_expiry = ? WHERE Email = ?");
          $stmt_token->bind_param("sis", $remember_token, $expiry, $email);
          $stmt_token->execute();

          setcookie("remember_token", $remember_token, $expiry, "/");
          setcookie("user_email", $email, $expiry, "/");
        }

        // Update last login
        $stmt_update = $conn->prepare("UPDATE user_login SET last_login = NOW() WHERE Email = ?");
        $stmt_update->bind_param("s", $email);
        $stmt_update->execute();

        // Redirect berdasarkan role
        if ($row['Role'] == '1') {
          header("Location: Page/Admin_index.php");
        } else {
          header("Location: Page/User_dashboard.php");
        }
        exit();
      } else {
        $error_message = "Password atau Email yang Anda masukkan salah!";
      }
    } else {
      $error_message = "Tidak ada pengguna yang ditemukan dengan email tersebut!";
    }

    $stmt->close();
  } else {
    $error_message = "Silakan masukkan email dan password!";
  }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <title>Login - Sistem Hidroponik</title>
  <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
  <link rel="icon" href="assets/img/kaiadmin/hydroponics.ico" type="image/x-icon" />
  <link rel="stylesheet" href="assets/css/bootstrap.min.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
  <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body class="bg-gradient-auth">
  <div class="container d-flex justify-content-center align-items-center min-vh-100">
    <div class="row w-100">
      <div class="col-12 col-sm-10 col-md-8 col-lg-5 mx-auto">
        <div class="card auth-card">
          <div class="card-body p-4 p-sm-5">
            <img src="assets/img/LogoHidroaqua-removebg-preview.png" alt="Logo" class="auth-logo">
            <h5 class="auth-title">Sign In</h5>

            <?php if (isset($error_message)): ?>
              <div class="alert alert-danger alert-auth alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
              </div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form">
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope-fill"></i></span>
                <input type="email" class="form-control form-control-icon" name="Email" placeholder="Email" required>
              </div>

              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                <input type="password" class="form-control form-control-icon" id="passwordField" name="Password" placeholder="Password" required>
                <span class="input-group-text password-toggle-icon" data-target="passwordField">
                  <i class="bi bi-eye-fill"></i>
                </span>
              </div>

              <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="remember_me" name="remember_me">
                <label class="form-check-label" for="remember_me">
                  Ingat Saya
                </label>
              </div>

              <div class="d-grid mt-3">
                <button class="btn btn-auth text-uppercase fw-bold" type="submit">
                  <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                </button>
              </div>

              <div class="text-center mt-3">
                <p class="mb-0">Don't have an account?
                  <a href="Register.php" class="auth-link">Sign Up</a>
                </p>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="assets/js/bootstrap.bundle.min.js"></script>
  <script src="assets/js/script.js"></script>
</body>

</html>