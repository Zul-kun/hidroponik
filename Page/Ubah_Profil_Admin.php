<?php
session_start();
require '../koneksi.php'; // Mengimpor file koneksi

// Memeriksa apakah pengguna sudah login
if (!isset($_SESSION['Email'])) {
    header("Location: ../Login.php");
    exit();
}

// Ambil data pengguna dari database
$email = $_SESSION['Email'];
$query = "SELECT ul.Id_Pengguna, ul.Nama_Pengguna, ul.Email, dp.Jenis_Kelamin, dp.Tanggal_Lahir, dp.Foto
          FROM user_login ul
          JOIN data_pengguna dp ON ul.Id_Pengguna = dp.Id_Pengguna
          WHERE ul.Email = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
} else {
    header("Location: ../Login.php");
    exit();
}

// Cek notifikasi dari session
$notif = isset($_SESSION['notif']) ? $_SESSION['notif'] : '';
unset($_SESSION['notif']);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Profil Pengguna</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/plugins.min.css">
    <link rel="stylesheet" href="../assets/css/kaiadmin.min.css">
    <link rel="stylesheet" href="../assets/css/style.css" />
</head>

<body>
    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-md-12">

                <?php if (!empty($notif)): ?>
                    <div class="alert alert-<?php echo $notif['type']; ?> alert-dismissible fade show" role="alert">
                        <?php echo $notif['message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <div class="card shadow-lg">
                    <div class="card-header">
                        <h4 class="card-title mb-0"><i class="fas fa-user-edit me-2"></i>Ubah Profil Pengguna</h4>
                    </div>
                    <div class="card-body p-4">
                        <form action="Proses_Ubah_Admin.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="id_pengguna" value="<?php echo $user['Id_Pengguna']; ?>">
                            <div class="row">

                                <div class="col-md-4 text-center d-flex flex-column align-items-center">
                                    <label class="form-label fw-bold">Foto Profil</label>
                                    <img src="<?php echo !empty($user['Foto']) ? '../assets/img/uploads/' . htmlspecialchars($user['Foto']) : '../assets/img/uploads/default-profile.png'; ?>"
                                        alt="Foto Profil"
                                        class="img-fluid rounded-circle border border-3 shadow-sm profile-edit-photo mb-3"
                                        id="photoPreview">
                                    <input type="file" class="form-control" id="foto" name="foto" onchange="previewImage(event)">
                                    <small class="form-text text-muted mt-2">Kosongkan jika tidak ingin ganti. Maks 2MB.</small>
                                </div>

                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label for="nama" class="form-label">Nama Pengguna</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                                            <input type="text" class="form-control" id="nama" name="nama" value="<?php echo htmlspecialchars($user['Nama_Pengguna']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['Email']); ?>" readonly>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-venus-mars"></i></span>
                                            <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" required>
                                                <option value="Laki-laki" <?php if ($user['Jenis_Kelamin'] == 'Laki-laki') echo 'selected'; ?>>Laki-laki</option>
                                                <option value="Perempuan" <?php if ($user['Jenis_Kelamin'] == 'Perempuan') echo 'selected'; ?>>Perempuan</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                                            <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" value="<?php echo htmlspecialchars($user['Tanggal_Lahir']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer text-end bg-transparent border-top-0 pt-4">
                                <a href="../Page/Admin_index.php" class="btn btn-secondary me-2">Batal</a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/core/jquery-3.7.1.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script>
        // Fungsi untuk preview gambar saat dipilih
        function previewImage(event) {
            var reader = new FileReader();
            reader.onload = function() {
                var output = document.getElementById('photoPreview');
                output.src = reader.result;
            };
            reader.readAsDataURL(event.target.files[0]);
        }
    </script>
</body>

</html>