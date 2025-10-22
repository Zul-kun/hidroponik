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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!empty($_POST['Email']) && !empty($_POST['Password']) && !empty($_POST['Nama_Pengguna'])) {
        $email = $_POST['Email'];
        $password = $_POST['Password'];
        $nama_pengguna = $_POST['Nama_Pengguna'];
        $jenis_kelamin = $_POST['Jenis_Kelamin'] ?? 'Laki-laki';
        $tanggal_lahir = $_POST['Tanggal_Lahir'] ?? '';

        // Generate unique IDs
        $id_user = uniqid('user_', true);
        $id_pengguna = uniqid('pengguna_', true);

        // Check if email already exists
        $stmt_check = $conn->prepare("SELECT Email FROM user_login WHERE Email = ?");
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            $error_message = "Email sudah terdaftar!";
            log_sistem('warning', 'Percobaan registrasi dengan email yang sudah terdaftar: ' . $email);
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Default role is '2' (user)
            $role = '2';

            // Start transaction
            $conn->begin_transaction();

            try {
                // Insert into data_pengguna first (parent table)
                $stmt_pengguna = $conn->prepare("INSERT INTO data_pengguna (Id_Pengguna, Nama_Pengguna, Jenis_Kelamin, Tanggal_Lahir) VALUES (?, ?, ?, ?)");
                $stmt_pengguna->bind_param("ssss", $id_pengguna, $nama_pengguna, $jenis_kelamin, $tanggal_lahir);
                $stmt_pengguna->execute();

                // Insert into user_login (child table with foreign key)
                $stmt_user = $conn->prepare("INSERT INTO user_login (Id_User, Email, Password, Role, Id_Pengguna) VALUES (?, ?, ?, ?, ?)");
                $stmt_user->bind_param("sssss", $id_user, $email, $hashed_password, $role, $id_pengguna);
                $stmt_user->execute();

                $conn->commit();

                // Log successful registration
                log_sistem('info', 'Registrasi pengguna baru berhasil: ' . $email, $id_user);

                // Auto login after registration
                $_SESSION['Email'] = $email;
                $_SESSION['Role'] = $role;
                $_SESSION['Id_User'] = $id_user;
                $_SESSION['Id_Pengguna'] = $id_pengguna;
                $_SESSION['LAST_ACTIVITY'] = time();

                // Set cookie if remember me is checked
                if (isset($_POST['remember_me'])) {
                    $remember_token = bin2hex(random_bytes(32));
                    $expiry = time() + (30 * 24 * 60 * 60); // 30 hari

                    $stmt_token = $conn->prepare("UPDATE user_login SET remember_token = ?, token_expiry = ? WHERE Id_User = ?");
                    $stmt_token->bind_param("sis", $remember_token, $expiry, $id_user);
                    $stmt_token->execute();

                    setcookie("remember_token", $remember_token, $expiry, "/");
                    setcookie("user_email", $email, $expiry, "/");
                }

                header("Location: Page/User_dashboard.php");
                exit();
            } catch (Exception $e) {
                $conn->rollback();
                $error_message = "Terjadi kesalahan saat registrasi: " . $e->getMessage();
                log_sistem('error', 'Gagal registrasi pengguna: ' . $e->getMessage(), null, ['email' => $email]);
            }
        }
        $stmt_check->close();
    } else {
        $error_message = "Silakan lengkapi semua field yang wajib diisi!";
        log_sistem('warning', 'Percobaan registrasi dengan form tidak lengkap');
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>Register</title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="assets/img/kaiadmin/hydroponics.ico" type="image/x-icon" />
    <link rel="stylesheet" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body class="bg-gradient-auth">
    <div class="container d-flex justify-content-center align-items-center min-vh-100">
        <div class="row w-100">
            <div class="col-12 col-sm-10 col-md-8 col-lg-6 mx-auto">
                <div class="card border-0 shadow rounded-3 auth-card">
                    <div class="card-body p-4 p-sm-5">

                        <img src="assets/img/LogoHidroaqua-removebg-preview.png" alt="Logo" class="d-block mx-auto auth-logo mb-4">
                        <h5 class="auth-title text-center mb-4">Create Account</h5>

                        <?php if (isset($error_message)): ?>
                            <div class="alert alert-danger alert-auth"><?php echo htmlspecialchars($error_message); ?></div>
                        <?php endif; ?>

                        <?php if (isset($success_message)): ?>
                            <div class="alert alert-success alert-auth"><?php echo htmlspecialchars($success_message); ?></div>
                        <?php endif; ?>

                        <form method="POST" action="" class="auth-form">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="input-group mb-3">
                                        <span class="input-group-text">
                                            <i class="bi bi-person-fill"></i>
                                        </span>
                                        <input type="text" class="form-control form-control-icon" name="Nama_Pengguna" placeholder="Full Name" value="<?php echo htmlspecialchars($_POST['Nama_Pengguna'] ?? ''); ?>" required>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="input-group mb-3">
                                        <span class="input-group-text">
                                            <i class="bi bi-envelope-fill"></i>
                                        </span>
                                        <input type="email" class="form-control form-control-icon" name="Email" placeholder="Email" value="<?php echo htmlspecialchars($_POST['Email'] ?? ''); ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="input-group mb-3">
                                        <span class="input-group-text">
                                            <i class="bi bi-lock-fill"></i>
                                        </span>
                                        <input type="password" class="form-control form-control-icon" id="passwordField" name="Password" placeholder="Password" required>
                                        <span class="input-group-text password-toggle-icon" data-target="passwordField">
                                            <i class="bi bi-eye-fill"></i>
                                        </span>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="input-group mb-3">
                                        <span class="input-group-text">
                                            <i class="bi bi-gender-ambiguous"></i>
                                        </span>
                                        <select class="form-control form-control-icon" name="Jenis_Kelamin" required>
                                            <option value="Laki-laki" <?php echo (($_POST['Jenis_Kelamin'] ?? '') == 'Laki-laki') ? 'selected' : ''; ?>>Laki-laki</option>
                                            <option value="Perempuan" <?php echo (($_POST['Jenis_Kelamin'] ?? '') == 'Perempuan') ? 'selected' : ''; ?>>Perempuan</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="input-group mb-3">
                                        <span class="input-group-text">
                                            <i class="bi bi-calendar-fill"></i>
                                        </span>
                                        <input type="date" class="form-control form-control-icon" name="Tanggal_Lahir" value="<?php echo htmlspecialchars($_POST['Tanggal_Lahir'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid mb-3">
                                <button class="btn btn-custom-register text-uppercase fw-bold w-100" type="submit">Create Account</button>
                            </div>
                            <div class="form-check my-2">
                                <p class="text-center">Already have an account? <a href="index.php" class="auth-link">Sign In</a></p>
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