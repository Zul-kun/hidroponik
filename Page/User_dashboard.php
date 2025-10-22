<?php
session_start();
require_once '../koneksi.php';
require_once '../session_check_user.php';

// Ambil data user yang login
$email = $_SESSION['Email'];
$query = "SELECT ul.Id_User, ul.Id_Pengguna, ul.Email, dp.Nama_Pengguna, dp.Jenis_Kelamin, dp.Tanggal_Lahir, dp.Foto
          FROM user_login ul
          JOIN data_pengguna dp ON ul.Id_Pengguna = dp.Id_Pengguna
          WHERE ul.Email = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Ambil status pompa saat ini
$statusQuery = "SELECT nama_pompa, status FROM manual_kontrol WHERE aktif = 1";
$statusResult = $conn->query($statusQuery);
$pumpStatus = [];
while ($row = $statusResult->fetch_assoc()) {
    $pumpStatus[$row['nama_pompa']] = $row['status'];
}

// Ambil jadwal aktif
$scheduleQuery = "SELECT nama_pompa, waktu_mulai, waktu_selesai, hari FROM jadwal_pompa WHERE status = 'aktif' ORDER BY hari, waktu_mulai";
$scheduleResult = $conn->query($scheduleQuery);
$schedules = [];
while ($row = $scheduleResult->fetch_assoc()) {
    $schedules[] = $row;
}

// Ambil riwayat terbaru
$historyQuery = "SELECT nama_pompa, aksi, waktu, keterangan FROM riwayat_operasi_pompa
                 ORDER BY waktu DESC LIMIT 5";
$historyResult = $conn->query($historyQuery);
$recentHistory = [];
while ($row = $historyResult->fetch_assoc()) {
    $recentHistory[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User - Sistem Hidroponik</title>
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
                <!-- Header content from your existing file -->
                <?php include '../Layout/User_Header.php'; ?>
            </div>

            <div class="container">
                <div class="page-inner">
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Dashboard User</h3>
                        <h6 class="op-7 mb-2">Sistem Kontrol Hidroponik & Aquaponik</h6>
                    </div>

                    <!-- Kontrol Pompa Manual -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Kontrol Pompa Manual</h4>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <!-- Pompa Penampungan Air -->
                                        <div class="col-md-4">
                                            <div class="card pump-card <?php echo ($pumpStatus['pompa_hidroponik'] ?? 0) ? 'pump-on' : 'pump-off'; ?>">
                                                <div class="card-body text-center">
                                                    <i class="fas fa-water fa-3x mb-3"></i>
                                                    <h5>Pompa Penampungan Air</h5>
                                                    <p>Mengisi air ke Hidroponik</p>
                                                    <button class="btn btn-light toggle-pump" data-pump="pompa_hidroponik">
                                                        <?php echo ($pumpStatus['pompa_hidroponik'] ?? 0) ? 'MATIKAN' : 'NYALAKAN'; ?>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Pompa Ikan -->
                                        <div class="col-md-4">
                                            <div class="card pump-card <?php echo ($pumpStatus['pompa_ikan'] ?? 0) ? 'pump-on' : 'pump-off'; ?>">
                                                <div class="card-body text-center">
                                                    <i class="fas fa-recycle fa-3x mb-3"></i>
                                                    <h5>Pompa Ikan</h5>
                                                    <p>Mengisi air Kolam Ikan</p>
                                                    <button class="btn btn-light toggle-pump" data-pump="pompa_ikan">
                                                        <?php echo ($pumpStatus['pompa_ikan'] ?? 0) ? 'MATIKAN' : 'NYALAKAN'; ?>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Pompa Tanaman -->
                                        <div class="col-md-4">
                                            <div class="card pump-card <?php echo ($pumpStatus['pompa_tanaman'] ?? 0) ? 'pump-on' : 'pump-off'; ?>">
                                                <div class="card-body text-center">
                                                    <i class="fas fa-fish fa-3x mb-3"></i>
                                                    <h5>Pompa Tanaman</h5>
                                                    <p>Menyiram tanaman</p>
                                                    <button class="btn btn-light toggle-pump" data-pump="pompa_tanaman">
                                                        <?php echo ($pumpStatus['pompa_tanaman'] ?? 0) ? 'MATIKAN' : 'NYALAKAN'; ?>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Jadwal dan Riwayat -->
                    <div class="row mt-4">
                        <!-- Jadwal Aktif -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Jadwal Aktif</h4>
                                    <a href="User_Jadwal.php" class="btn btn-sm btn-primary">Kelola Jadwal</a>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($schedules)): ?>
                                        <div class="table-responsive">
                                            <table class="table table-striped">
                                                <thead>
                                                    <tr>
                                                        <th>Pompa</th>
                                                        <th>Hari</th>
                                                        <th>Waktu</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($schedules as $schedule): ?>
                                                        <tr>
                                                            <td><?php echo ucfirst(str_replace('_', ' ', $schedule['nama_pompa'])); ?></td>
                                                            <td><?php echo htmlspecialchars($schedule['hari']); ?></td>
                                                            <td><?php echo date('H:i', strtotime($schedule['waktu_mulai'])) . ' - ' . date('H:i', strtotime($schedule['waktu_selesai'])); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted text-center">Tidak ada jadwal aktif</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Riwayat Terbaru -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Riwayat Terbaru</h4>
                                    <a href="User_Riwayat.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($recentHistory)): ?>
                                        <div class="table-responsive">
                                            <table class="table table-striped">
                                                <thead>
                                                    <tr>
                                                        <th>Pompa</th>
                                                        <th>Aksi</th>
                                                        <th>Waktu</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($recentHistory as $history): ?>
                                                        <tr>
                                                            <td><?php echo ucfirst(str_replace('_', ' ', $history['nama_pompa'])); ?></td>
                                                            <td>
                                                                <span class="badge <?php echo strpos($history['aksi'], 'nyala') ? 'bg-success' : 'bg-danger'; ?>">
                                                                    <?php echo str_replace('_', ' ', $history['aksi']); ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo date('d M H:i', strtotime($history['waktu'])); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted text-center">Tidak ada riwayat</p>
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

    <!-- Modal Profile -->
    <div class="modal fade" id="userProfileModal" tabindex="-1" aria-labelledby="userProfileModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="userProfileModalLabel">Profil Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row align-items-center">
                        <div class="col-md-4 text-center">
                            <img src="<?php echo !empty($user['Foto']) ? '../assets/img/uploads/' . htmlspecialchars($user['Foto']) : '../assets/img/uploads/default-profile.png'; ?>"
                                alt="Foto Profil" class="img-fluid rounded-circle border border-3 shadow-sm profile-modal-photo">
                            <h4 class="mt-3 mb-0"><?php echo htmlspecialchars($user['Nama_Pengguna']); ?></h4>
                            <p class="text-muted"><?php echo htmlspecialchars($user['Email']); ?></p>
                        </div>
                        <div class="col-md-8">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div><i class="fas fa-user-tag me-2 text-muted"></i><strong>Role</strong></div>
                                    <span class="badge bg-secondary rounded-pill">User</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div><i class="fas fa-venus-mars me-2 text-muted"></i><strong>Jenis Kelamin</strong></div>
                                    <span><?php echo htmlspecialchars($user['Jenis_Kelamin']); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div><i class="fas fa-calendar-alt me-2 text-muted"></i><strong>Tanggal Lahir</strong></div>
                                    <span><?php echo date('d F Y', strtotime($user['Tanggal_Lahir'])); ?></span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <a href="User_UbahProfil_Proses.php" class="btn btn-primary"><i class="fas fa-edit me-1"></i> Edit Profil</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container position-fixed top-0 end-0 p-3"></div>

    <!-- Scripts -->
    <script src="../assets/js/core/jquery-3.7.1.min.js"></script>
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>

    <!-- TAMBAHKAN INI: Script untuk kontrol pompa -->
    <script src="../assets/js/kontrol_pompa.js"></script>

    <!-- Atau jika tidak membuat file terpisah, tambahkan inline: -->
    <script>
        $(document).ready(function() {
            // Handler untuk tombol toggle pompa
            $('.toggle-pump').on('click', function(e) {
                e.preventDefault();

                const button = $(this);
                const pump = button.data('pump');
                const card = button.closest('.pump-card');

                // Disable button saat proses
                button.prop('disabled', true);
                button.html('<i class="fas fa-spinner fa-spin"></i> Memproses...');

                // Kirim request ke API
                $.ajax({
                    url: '../Page/ApiKontrolPompaweb.php',
                    type: 'POST',
                    data: {
                        pump: pump
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            // Update tampilan kartu
                            if (response.status === 1) {
                                card.removeClass('pump-off').addClass('pump-on');
                                button.html('MATIKAN');
                                showToast('success', 'Pompa berhasil dinyalakan');
                            } else {
                                card.removeClass('pump-on').addClass('pump-off');
                                button.html('NYALAKAN');
                                showToast('success', 'Pompa berhasil dimatikan');
                            }
                        } else {
                            showToast('error', response.message || 'Gagal mengubah status pompa');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                        console.log('Response:', xhr.responseText);
                        showToast('error', 'Terjadi kesalahan koneksi ke server');
                    },
                    complete: function() {
                        button.prop('disabled', false);
                    }
                });
            });

            // Fungsi untuk menampilkan toast notification
            function showToast(type, message) {
                const toastClass = type === 'success' ? 'bg-success' : 'bg-danger';
                const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';

                const toast = `
            <div class="toast align-items-center text-white ${toastClass} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas ${icon} me-2"></i>${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `;

                $('.toast-container').append(toast);
                const $lastToast = $('.toast-container .toast:last');
                const bsToast = new bootstrap.Toast($lastToast[0], {
                    autohide: true,
                    delay: 3000
                });
                bsToast.show();

                $lastToast.on('hidden.bs.toast', function() {
                    $(this).remove();
                });
            }
        });
    </script>
</body>

</html>