<?php
// Aktifkan error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../koneksi.php';
require_once '../session_check_user.php';

// Cek jika user sudah login
if (!isset($_SESSION['Email'])) {
    header("Location: ../login.php");
    exit();
}

// Ambil data user yang login
$email = $_SESSION['Email'];
$query = "SELECT ul.Id_User, ul.Id_Pengguna, ul.Email, dp.Nama_Pengguna, dp.Jenis_Kelamin, dp.Tanggal_Lahir, dp.Foto
          FROM user_login ul
          JOIN data_pengguna dp ON ul.Id_Pengguna = dp.Id_Pengguna
          WHERE ul.Email = ?";
$stmt = $conn->prepare($query);

if (!$stmt) {
    die("Error prepare statement: " . $conn->error);
}

$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    die("User tidak ditemukan");
}

// Proses update profil
$error_message = "";
$success_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_pengguna = $user['Id_Pengguna'];
    $nama = $_POST['nama'];
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $uploadOk = 1;
    $foto_nama = $user['Foto'];

    // Cek apakah ada file yang diunggah
    if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] == UPLOAD_ERR_OK) {
        $target_dir = __DIR__ . "/../assets/img/uploads/";

        // Pastikan folder tujuan ada
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $foto_nama = time() . "_" . basename($_FILES["foto"]["name"]);
        $target_file = $target_dir . $foto_nama;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Validasi file
        $check = getimagesize($_FILES["foto"]["tmp_name"]);
        if ($check === false) {
            $error_message = "File bukan gambar yang valid.";
            $uploadOk = 0;
        }

        // Cek format file
        if (!in_array($imageFileType, ['jpg', 'jpeg', 'png'])) {
            $error_message = "Format gambar tidak didukung. Gunakan JPG, JPEG atau PNG.";
            $uploadOk = 0;
        }

        // Cek ukuran file
        if ($_FILES["foto"]["size"] > 2 * 1024 * 1024) {
            $error_message = "Ukuran gambar maksimal 2MB.";
            $uploadOk = 0;
        }

        if ($uploadOk == 1) {
            if (!move_uploaded_file($_FILES["foto"]["tmp_name"], $target_file)) {
                $error_message = "Terjadi kesalahan saat mengunggah gambar.";
                $uploadOk = 0;
            } else {
                // Hapus foto lama jika ada dan bukan default
                if (!empty($user['Foto']) && $user['Foto'] != 'default-profile.png' && file_exists($target_dir . $user['Foto'])) {
                    unlink($target_dir . $user['Foto']);
                }
            }
        }
    }

    if ($uploadOk == 1) {
        // Mulai transaksi
        $conn->begin_transaction();

        try {
            // Update data_pengguna
            if (!empty($foto_nama) && $foto_nama != $user['Foto']) {
                $query2 = "UPDATE data_pengguna SET Nama_Pengguna=?, Jenis_Kelamin=?, Tanggal_Lahir=?, Foto=? WHERE Id_Pengguna=?";
                $stmt2 = $conn->prepare($query2);
                $stmt2->bind_param("sssss", $nama, $jenis_kelamin, $tanggal_lahir, $foto_nama, $id_pengguna);
            } else {
                $query2 = "UPDATE data_pengguna SET Nama_Pengguna=?, Jenis_Kelamin=?, Tanggal_Lahir=? WHERE Id_Pengguna=?";
                $stmt2 = $conn->prepare($query2);
                $stmt2->bind_param("ssss", $nama, $jenis_kelamin, $tanggal_lahir, $id_pengguna);
            }

            if ($stmt2->execute()) {
                $conn->commit();
                $success_message = "Profil berhasil diperbarui!";

                // Refresh data user
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                $_SESSION['user_data'] = $user;
            } else {
                throw new Exception("Gagal memperbarui data pengguna: " . $stmt2->error);
            }
        } catch (Exception $e) {
            $conn->rollback();
            $error_message = "Gagal memperbarui profil: " . $e->getMessage();
        }
    }
}

// Include header setelah semua proses selesai
include '../Layout/User_Header.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil - Sistem Hidroponik</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/kaiadmin.min.css">
    <link rel="stylesheet" href="../assets/css/Style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <div class="wrapper">
        <?php include '../Layout/User_Sidebar.php'; ?>

        <div class="main-panel">
            <div class="main-header">
                <!-- Header sudah di-include di atas -->
            </div>

            <div class="container">
                <div class="page-inner">
                    <div class="page-header">
                        <h4 class="page-title">Edit Profil</h4>
                    </div>

                    <div class="row">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Data Profil</h4>
                                </div>
                                <div class="card-body">
                                    <?php if ($error_message): ?>
                                        <div class="alert alert-danger"><?php echo $error_message; ?></div>
                                    <?php endif; ?>

                                    <?php if ($success_message): ?>
                                        <div class="alert alert-success"><?php echo $success_message; ?></div>
                                    <?php endif; ?>

                                    <form method="POST" action="" enctype="multipart/form-data">
                                        <div class="form-group">
                                            <label for="nama">Nama Lengkap</label>
                                            <input type="text" class="form-control" id="nama" name="nama"
                                                value="<?php echo htmlspecialchars($user['Nama_Pengguna']); ?>" required>
                                        </div>

                                        <div class="form-group">
                                            <label for="email">Email</label>
                                            <input type="email" class="form-control" id="email"
                                                value="<?php echo htmlspecialchars($user['Email']); ?>" disabled>
                                            <small class="form-text text-muted">Email tidak dapat diubah</small>
                                        </div>

                                        <div class="form-group">
                                            <label for="jenis_kelamin">Jenis Kelamin</label>
                                            <select class="form-control" id="jenis_kelamin" name="jenis_kelamin" required>
                                                <option value="Laki-laki" <?php echo ($user['Jenis_Kelamin'] == 'Laki-laki') ? 'selected' : ''; ?>>Laki-laki</option>
                                                <option value="Perempuan" <?php echo ($user['Jenis_Kelamin'] == 'Perempuan') ? 'selected' : ''; ?>>Perempuan</option>
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label for="tanggal_lahir">Tanggal Lahir</label>
                                            <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir"
                                                value="<?php echo htmlspecialchars($user['Tanggal_Lahir']); ?>">
                                        </div>

                                        <div class="form-group">
                                            <label for="foto">Foto Profil</label>
                                            <input type="file" class="form-control-file" id="foto" name="foto" accept="image/*">
                                            <small class="form-text text-muted">Format: JPG, JPEG, PNG (Maks. 2MB)</small>
                                        </div>

                                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                        <a href="javascript:history.back()" class="btn btn-secondary">Batal</a>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Foto Profil Saat Ini</h4>
                                </div>
                                <div class="card-body text-center">
                                    <img src="<?php echo !empty($user['Foto']) ? '../assets/img/uploads/' . htmlspecialchars($user['Foto']) : '../assets/img/uploads/default-profile.png'; ?>"
                                        alt="Foto Profil" class="img-fluid rounded-circle" style="max-height: 200px;">
                                    <p class="mt-3"><?php echo htmlspecialchars($user['Nama_Pengguna']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php include '../Layout/Footer.php'; ?>
        </div>
    </div>

    <script src="../assets/js/core/jquery-3.7.1.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/script.js"></script>
</body>

</html>