<?php
session_start();
require_once '../koneksi.php';
require_once '../session_check_user.php';

$userId = $_SESSION['Id_User'] ?? null;

// Validasi userId untuk UUID (bukan numeric)
if (!$userId || empty($userId)) {
    die("Error: User ID tidak valid. Silakan login kembali.");
}

// Untuk UUID, kita tidak perlu pengecekan is_numeric()
// Cek apakah user ada di database dengan UUID
$check_user = $conn->prepare("SELECT Id_User FROM user_login WHERE Id_User = ?");
$check_user->bind_param("s", $userId);
$check_user->execute();
$user_exists = $check_user->get_result()->num_rows > 0;
$check_user->close();

if (!$user_exists) {
    die("Error: User tidak ditemukan di database. Silakan login kembali.");
}

// Fungsi untuk mengambil jadwal
function getSchedules($conn, $userId)
{
    try {
        $query = "SELECT * FROM jadwal_pompa WHERE created_by = ? ORDER BY
                  FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu', 'Setiap Hari'), 
                  waktu_mulai";

        $stmt = $conn->prepare($query);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }

        $stmt->bind_param("s", $userId);

        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        $schedules = [];

        while ($row = $result->fetch_assoc()) {
            $schedules[] = $row;
        }

        $stmt->close();
        return $schedules;
    } catch (Exception $e) {
        error_log("Error in getSchedules: " . $e->getMessage());
        return [];
    }
}

// Ambil jadwal awal
$schedules = getSchedules($conn, $userId);

// Inisialisasi pesan
$success_message = '';
$error_message = '';
$info_message = '';

// Tambah jadwal baru
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tambah_jadwal'])) {
    $nama_pompa = $_POST['nama_pompa'] ?? '';
    $waktu_mulai = $_POST['waktu_mulai'] ?? '';
    $waktu_selesai = $_POST['waktu_selesai'] ?? '';
    $hari = $_POST['hari'] ?? '';

    // Validasi input
    if (empty($nama_pompa) || empty($waktu_mulai) || empty($waktu_selesai) || empty($hari)) {
        $error_message = "Semua field harus diisi.";
    } elseif ($waktu_mulai >= $waktu_selesai) {
        $error_message = "Waktu selesai harus setelah waktu mulai.";
    } else {
        $insertQuery = "INSERT INTO jadwal_pompa (nama_pompa, waktu_mulai, waktu_selesai, hari, created_by, status) VALUES (?, ?, ?, ?, ?, 'aktif')";
        $stmt = $conn->prepare($insertQuery);

        if ($stmt) {
            $stmt->bind_param("sssss", $nama_pompa, $waktu_mulai, $waktu_selesai, $hari, $userId);

            if ($stmt->execute()) {
                $success_message = "🎉 Jadwal berhasil ditambahkan!";
                $info_message = "Jadwal " . ucfirst(str_replace('_', ' ', $nama_pompa)) . " pada hari " . $hari . " pukul " . $waktu_mulai . " - " . $waktu_selesai . " telah aktif.";

                // Panggil fungsi log_sistem dengan parameter yang benar
                if (function_exists('log_sistem')) {
                    log_sistem('info', 'Tambah Jadwal Pompa', $userId, [
                        'detail' => "Menambah jadwal pompa: $nama_pompa",
                        'pompa' => $nama_pompa,
                        'hari' => $hari,
                        'waktu' => $waktu_mulai . ' - ' . $waktu_selesai
                    ]);
                }

                // Refresh data jadwal
                $schedules = getSchedules($conn, $userId);
            } else {
                $error_message = "❌ Gagal menambahkan jadwal: " . $stmt->error;
                error_log("Insert jadwal error: " . $stmt->error);
            }
            $stmt->close();
        } else {
            $error_message = "❌ Error prepare: " . $conn->error;
            error_log("Prepare insert error: " . $conn->error);
        }
    }
}

// Hapus jadwal
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];

    // Pastikan jadwal milik user ini
    $checkQuery = "SELECT id_jp, nama_pompa, hari, waktu_mulai, waktu_selesai FROM jadwal_pompa WHERE id_jp = ? AND created_by = ?";
    $stmt = $conn->prepare($checkQuery);

    if ($stmt) {
        $stmt->bind_param("ss", $id, $userId);

        if ($stmt->execute()) {
            $checkResult = $stmt->get_result();

            if ($checkResult->num_rows > 0) {
                $schedule_data = $checkResult->fetch_assoc();
                $stmt->close();

                $deleteQuery = "DELETE FROM jadwal_pompa WHERE id_jp = ?";
                $stmt = $conn->prepare($deleteQuery);

                if ($stmt) {
                    $stmt->bind_param("s", $id);

                    if ($stmt->execute()) {
                        $success_message = "🗑️ Jadwal berhasil dihapus!";
                        $info_message = "Jadwal " . ucfirst(str_replace('_', ' ', $schedule_data['nama_pompa'])) . " pada hari " . $schedule_data['hari'] . " telah dihapus.";

                        // Panggil fungsi log_sistem untuk hapus jadwal
                        if (function_exists('log_sistem')) {
                            log_sistem('info', 'Hapus Jadwal Pompa', $userId, [
                                'detail' => "Menghapus jadwal ID: $id",
                                'jadwal_id' => $id
                            ]);
                        }

                        // Refresh data jadwal
                        $schedules = getSchedules($conn, $userId);
                    } else {
                        $error_message = "❌ Gagal menghapus jadwal: " . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $error_message = "❌ Error prepare delete: " . $conn->error;
                }
            } else {
                $error_message = "❌ Jadwal tidak ditemukan atau tidak memiliki akses.";
            }
        } else {
            $error_message = "❌ Error execute check: " . $stmt->error;
        }
    } else {
        $error_message = "❌ Error prepare check: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Jadwal - Sistem Hidroponik</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/kaiadmin.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <div class="wrapper">
        <?php include '../Layout/User_Sidebar.php'; ?>

        <div class="main-panel">
            <div class="main-header">
                <?php include '../Layout/User_Header.php'; ?>
            </div>

            <div class="container">
                <div class="page-inner">
                    <!-- Toast Notifications Container -->
                    <div class="toast-container">
                        <?php if (!empty($success_message)): ?>
                            <div class="toast align-items-center toast-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
                                <div class="d-flex">
                                    <div class="toast-body">
                                        <i class="fas fa-check-circle me-2"></i>
                                        <strong><?php echo $success_message; ?></strong>
                                        <?php if (!empty($info_message)): ?>
                                            <br><small><?php echo $info_message; ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($error_message)): ?>
                            <div class="toast align-items-center toast-error border-0" role="alert" aria-live="assertive" aria-atomic="true">
                                <div class="d-flex">
                                    <div class="toast-body">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <strong><?php echo $error_message; ?></strong>
                                    </div>
                                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="page-header">
                        <h3 class="fw-bold mb-3 text-primary">Pengaturan Jadwal Pompa</h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="User_dashboard.php">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="User_Jadwal.php" class="text-decoration-none">Pengaturan Jadwal</a>
                            </li>
                        </ul>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header bg-primary text-white">
                                    <h4 class="card-title mb-0">
                                        <i class="fas fa-plus-circle me-2"></i>Tambah Jadwal Baru
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="">
                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="mb-3">
                                                    <label for="nama_pompa" class="form-label fw-bold">Pompa</label>
                                                    <select class="form-control shadow-sm" id="nama_pompa" name="nama_pompa" required>
                                                        <option value="">Pilih Pompa</option>
                                                        <option value="pompa_hidroponik">Pompa Hidroponik</option>
                                                        <option value="pompa_ikan">Pompa Ikan</option>
                                                        <option value="pompa_tanaman">Pompa Tanaman</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="mb-3">
                                                    <label for="hari" class="form-label fw-bold">Hari</label>
                                                    <select class="form-control shadow-sm" id="hari" name="hari" required>
                                                        <option value="">Pilih Hari</option>
                                                        <option value="Setiap Hari">Setiap Hari</option>
                                                        <option value="Senin">Senin</option>
                                                        <option value="Selasa">Selasa</option>
                                                        <option value="Rabu">Rabu</option>
                                                        <option value="Kamis">Kamis</option>
                                                        <option value="Jumat">Jumat</option>
                                                        <option value="Sabtu">Sabtu</option>
                                                        <option value="Minggu">Minggu</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="mb-3">
                                                    <label for="waktu_mulai" class="form-label fw-bold">Waktu Mulai</label>
                                                    <input type="time" class="form-control shadow-sm" id="waktu_mulai" name="waktu_mulai" required>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="mb-3">
                                                    <label for="waktu_selesai" class="form-label fw-bold">Waktu Selesai</label>
                                                    <input type="time" class="form-control shadow-sm" id="waktu_selesai" name="waktu_selesai" required>
                                                </div>
                                            </div>
                                            <div class="col-md-1">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">&nbsp;</label>
                                                    <button type="submit" name="tambah_jadwal" class="btn btn-add text-white w-100 h-100">
                                                        <i class="fas fa-plus fa-lg"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header bg-success text-white">
                                    <h4 class="card-title mb-0">
                                        <i class="fas fa-calendar-alt me-2"></i>Jadwal Saya
                                        <?php if (!empty($schedules)): ?>
                                            <span class="badge bg-light text-dark ms-2"><?php echo count($schedules); ?> Jadwal</span>
                                        <?php endif; ?>
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($schedules)): ?>
                                        <div class="table-responsive">
                                            <table class="table table-striped table-hover">
                                                <thead class="table-dark">
                                                    <tr>
                                                        <th>Pompa</th>
                                                        <th>Hari</th>
                                                        <th>Waktu</th>
                                                        <th>Durasi</th>
                                                        <th>Status</th>
                                                        <th>Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($schedules as $schedule): ?>
                                                        <tr>
                                                            <td class="fw-bold"><?php echo ucfirst(str_replace('_', ' ', $schedule['nama_pompa'])); ?></td>
                                                            <td>
                                                                <span class="badge bg-primary">
                                                                    <?php echo htmlspecialchars($schedule['hari']); ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span class="text-success fw-bold">
                                                                    <?php echo date('H:i', strtotime($schedule['waktu_mulai'])) . ' - ' . date('H:i', strtotime($schedule['waktu_selesai'])); ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <?php
                                                                $start = new DateTime($schedule['waktu_mulai']);
                                                                $end = new DateTime($schedule['waktu_selesai']);
                                                                $diff = $start->diff($end);
                                                                $hours = $diff->h;
                                                                $minutes = $diff->i;

                                                                if ($hours > 0 && $minutes > 0) {
                                                                    echo "<span class='text-info fw-bold'>{$hours} jam {$minutes} menit</span>";
                                                                } elseif ($hours > 0) {
                                                                    echo "<span class='text-info fw-bold'>{$hours} jam</span>";
                                                                } else {
                                                                    echo "<span class='text-info fw-bold'>{$minutes} menit</span>";
                                                                }
                                                                ?>
                                                            </td>
                                                            <td>
                                                                <span class="badge <?php echo $schedule['status'] == 'aktif' ? 'badge-active' : 'badge-inactive'; ?>">
                                                                    <?php if ($schedule['status'] == 'aktif'): ?>
                                                                        <i class="fas fa-play-circle me-1"></i>
                                                                    <?php else: ?>
                                                                        <i class="fas fa-pause-circle me-1"></i>
                                                                    <?php endif; ?>
                                                                    <?php echo ucfirst($schedule['status']); ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <button type="button" class="btn btn-delete text-white btn-sm"
                                                                    onclick="showConfirmDelete('<?php echo $schedule['id_jp']; ?>', '<?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $schedule['nama_pompa'])) . ' - ' . htmlspecialchars($schedule['hari']) . ' ' . date('H:i', strtotime($schedule['waktu_mulai'])) . '-' . date('H:i', strtotime($schedule['waktu_selesai']))); ?>')">
                                                                    <i class="fas fa-trash"></i> Hapus
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <div class="empty-state">
                                            <i class="fas fa-calendar-times text-muted"></i>
                                            <h5 class="text-muted">Belum ada jadwal yang dibuat</h5>
                                            <p class="text-muted">Mulai tambahkan jadwal pertama Anda di atas!</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php include '../Layout/Footer.php'; ?>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus (Backup - jika JavaScript dinonaktifkan) -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-confirm">
                <div class="modal-header">
                    <div class="icon-box">
                        <i class="fas fa-trash-alt"></i>
                    </div>
                    <h4 class="modal-title w-100 text-center mt-3">Konfirmasi Hapus</h4>
                </div>
                <div class="modal-body">
                    <p class="text-center">Apakah Anda yakin ingin menghapus jadwal ini?</p>
                    <p class="text-center mb-0"><strong id="scheduleName" class="text-danger"></strong></p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <a id="confirmDeleteBtn" href="#" class="btn btn-danger">Ya, Hapus</a>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/core/jquery-3.7.1.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/script.js"></script>
</body>

</html>