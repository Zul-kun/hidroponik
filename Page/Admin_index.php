<?php
session_start();
require '../koneksi.php';

if (!isset($_SESSION['Email']) || $_SESSION['Role'] != '1') {
    header("Location: ../Login.php");
    exit();
}

// Ambil data pengguna
$email = $_SESSION['Email'];
$query = "SELECT ul.Nama_Pengguna, ul.Email, dp.Foto FROM user_login ul 
          JOIN data_pengguna dp ON ul.Id_Pengguna = dp.Id_Pengguna 
          WHERE ul.Email = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Ambil status pompa saat ini
$statusQuery = "SELECT nama_pompa, status FROM manual_control WHERE aktif = 1";
$statusResult = $conn->query($statusQuery);
$pumpStatus = [];
while ($row = $statusResult->fetch_assoc()) {
    $pumpStatus[$row['nama_pompa']] = $row['status'];
}

// Ambil jumlah pengguna
$userCountQuery = "SELECT COUNT(*) as total FROM user_login WHERE Role = '2'";
$userCountResult = $conn->query($userCountQuery);
$userCount = $userCountResult->fetch_assoc()['total'];

// Ambil riwayat operasi terbaru
$historyQuery = "SELECT nama_pompa, aksi, waktu FROM riwayat_operasi_pompa 
                 ORDER BY waktu DESC LIMIT 5";
$historyResult = $conn->query($historyQuery);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem Hidroponik</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/kaiadmin.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .pump-card {
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .pump-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }

        .pump-on {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
        }

        .pump-off {
            background: linear-gradient(45deg, #dc3545, #e83e8c);
            color: white;
        }

        .stat-card {
            background: linear-gradient(45deg, #3498db, #2980b9);
            color: white;
            border: none;
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <?php include '../Layout/Admin_Sidebar.php'; ?>

        <div class="main-panel">
            <div class="main-header">
                <!-- Header content -->
            </div>

            <div class="container">
                <div class="page-inner">
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Dashboard Sistem Hidroponik</h3>
                    </div>

                    <!-- Statistik -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="card-icon">
                                            <i class="fas fa-users"></i>
                                        </div>
                                        <div class="ms-3">
                                            <h2 class="mb-0"><?php echo $userCount; ?></h2>
                                            <p class="mb-0">Total Pengguna</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="card-icon">
                                            <i class="fas fa-tint"></i>
                                        </div>
                                        <div class="ms-3">
                                            <h2 class="mb-0">3</h2>
                                            <p class="mb-0">Pompa Terkontrol</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="card-icon">
                                            <i class="fas fa-calendar-alt"></i>
                                        </div>
                                        <div class="ms-3">
                                            <h2 class="mb-0">7</h2>
                                            <p class="mb-0">Jadwal Aktif</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Kontrol Pompa -->
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Kontrol Pompa Manual</h4>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="card pump-card <?php echo ($pumpStatus['pompa_pengisi'] ?? 0) ? 'pump-on' : 'pump-off'; ?>">
                                                <div class="card-body text-center">
                                                    <i class="fas fa-water fa-3x mb-3"></i>
                                                    <h5>Pompa Pengisi</h5>
                                                    <p>Mengisi air ke hidroponik</p>
                                                    <button class="btn btn-light toggle-pump" data-pump="pompa_pengisi">
                                                        <?php echo ($pumpStatus['pompa_pengisi'] ?? 0) ? 'MATIKAN' : 'NYALAKAN'; ?>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="card pump-card <?php echo ($pumpStatus['pompa_buang'] ?? 0) ? 'pump-on' : 'pump-off'; ?>">
                                                <div class="card-body text-center">
                                                    <i class="fas fa-recycle fa-3x mb-3"></i>
                                                    <h5>Pompa Buang</h5>
                                                    <p>Membuang air dari hidroponik</p>
                                                    <button class="btn btn-light toggle-pump" data-pump="pompa_buang">
                                                        <?php echo ($pumpStatus['pompa_buang'] ?? 0) ? 'MATIKAN' : 'NYALAKAN'; ?>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="card pump-card <?php echo ($pumpStatus['pompa_aquarium'] ?? 0) ? 'pump-on' : 'pump-off'; ?>">
                                                <div class="card-body text-center">
                                                    <i class="fas fa-fish fa-3x mb-3"></i>
                                                    <h5>Pompa Aquarium</h5>
                                                    <p>Menyiram tanaman bawah</p>
                                                    <button class="btn btn-light toggle-pump" data-pump="pompa_aquarium">
                                                        <?php echo ($pumpStatus['pompa_aquarium'] ?? 0) ? 'MATIKAN' : 'NYALAKAN'; ?>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Riwayat Terbaru -->
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Riwayat Operasi Terbaru</h4>
                                </div>
                                <div class="card-body">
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
                                                <?php while ($history = $historyResult->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><?php echo ucfirst(str_replace('_', ' ', $history['nama_pompa'])); ?></td>
                                                        <td>
                                                            <span class="badge <?php echo strpos($history['aksi'], 'nyala') ? 'bg-success' : 'bg-danger'; ?>">
                                                                <?php echo str_replace('_', ' ', $history['aksi']); ?>
                                                            </span>
                                                        </td>
                                                        <td><?php echo date('d M Y H:i:s', strtotime($history['waktu'])); ?></td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/core/jquery-3.7.1.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {
            $('.toggle-pump').click(function() {
                const pump = $(this).data('pump');
                const button = $(this);
                const card = button.closest('.pump-card');

                $.post('control_pump.php', {
                    pump: pump,
                    action: 'toggle'
                }, function(response) {
                    if (response.success) {
                        if (response.status) {
                            card.removeClass('pump-off').addClass('pump-on');
                            button.text('MATIKAN');
                        } else {
                            card.removeClass('pump-on').addClass('pump-off');
                            button.text('NYALAKAN');
                        }
                    }
                }, 'json');
            });
        });
    </script>
</body>

</html>