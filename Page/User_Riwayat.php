<?php
session_start();
require '../koneksi.php';
require '../session_check_user.php';

// Handle clear filter
if (isset($_GET['clear_filter'])) {
    header("Location: User_Riwayat.php");
    exit();
}

// Set default filter - KOSONGKAN default value
$filter_bulan = $_GET['bulan'] ?? '';
$filter_pompa = $_GET['pompa'] ?? '';

// Query untuk riwayat dengan filter yang diperbaiki
$query = "SELECT r.*, dp.Nama_Pengguna
          FROM riwayat_operasi_pompa r
          LEFT JOIN user_login ul ON r.id_pengguna = ul.Id_User
          LEFT JOIN data_pengguna dp ON ul.Id_Pengguna = dp.Id_Pengguna
          WHERE 1=1";

$params = [];
$types = "";

// Filter bulan - HANYA jika ada nilai
if (!empty($filter_bulan) && $filter_bulan != '') {
    $query .= " AND DATE_FORMAT(r.waktu, '%Y-%m') = ?";
    $params[] = $filter_bulan;
    $types .= "s";
}

// Filter pompa - HANYA jika ada nilai
if (!empty($filter_pompa) && $filter_pompa != '') {
    $query .= " AND r.nama_pompa = ?";
    $params[] = $filter_pompa;
    $types .= "s";
}

$query .= " ORDER BY r.waktu DESC";

// Eksekusi query
$riwayat = [];
if (!empty($params)) {
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($query);
    }
} else {
    // Jika tidak ada filter, ambil semua data
    $result = $conn->query($query);
}

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $riwayat[] = $row;
    }
}

// Hitung total data untuk info
$countQuery = "SELECT COUNT(*) as total FROM riwayat_operasi_pompa";
$countResult = $conn->query($countQuery);
$totalRiwayat = $countResult ? $countResult->fetch_assoc()['total'] : 0;

// Export ke Excel
if (isset($_GET['export'])) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="riwayat_pompa_' . date('Y-m-d') . '.xls"');

    echo "<table border='1'>";
    echo "<tr>
            <th>No</th>
            <th>Tanggal/Waktu</th>
            <th>Pompa</th>
            <th>Aksi</th>
            <th>Operator</th>
            <th>Keterangan</th>
          </tr>";

    $no = 1;
    foreach ($riwayat as $data) {
        echo "<tr>";
        echo "<td>" . $no++ . "</td>";
        echo "<td>" . date('d/m/Y H:i:s', strtotime($data['waktu'])) . "</td>";
        echo "<td>" . ucfirst(str_replace('_', ' ', $data['nama_pompa'])) . "</td>";
        echo "<td>" . str_replace('_', ' ', $data['aksi']) . "</td>";
        echo "<td>" . ($data['Nama_Pengguna'] ?: 'Sistem') . "</td>";
        echo "<td>" . ($data['keterangan'] ?: '-') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Operasi - Sistem Hidroponik</title>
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
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Riwayat Operasi Pompa</h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="User_index.php">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="User_Riwayat.php">Riwayat Operasi</a>
                            </li>
                        </ul>
                    </div>

                    <!-- Info Filter Aktif -->
                    <?php if (!empty($filter_bulan) || !empty($filter_pompa)): ?>
                        <div class="alert alert-info">
                            <strong>Filter Aktif:</strong>
                            <?php
                            $filter_info = [];
                            if (!empty($filter_bulan)) {
                                $filter_info[] = "Bulan: " . date('F Y', strtotime($filter_bulan . '-01'));
                            }
                            if (!empty($filter_pompa)) {
                                $filter_info[] = "Pompa: " . ucfirst(str_replace('_', ' ', $filter_pompa));
                            }
                            echo implode(' | ', $filter_info);
                            ?>
                            <a href="User_Riwayat.php?clear_filter=1" class="float-end btn btn-sm btn-outline-info">
                                <i class="fas fa-times me-1"></i>Hapus Filter
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Info Total Data -->
                    <div class="alert alert-secondary">
                        <strong>Total Data:</strong> <?php echo $totalRiwayat; ?> riwayat operasi
                        <?php if (!empty($filter_bulan) || !empty($filter_pompa)): ?>
                            | <strong>Hasil Filter:</strong> <?php echo count($riwayat); ?> data ditemukan
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Filter Riwayat</h4>
                                </div>
                                <div class="card-body">
                                    <form method="GET" action="" class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="bulan" class="form-label">Bulan (Opsional)</label>
                                                <input type="month" class="form-control" id="bulan" name="bulan"
                                                    value="<?php echo htmlspecialchars($filter_bulan); ?>">
                                                <small class="form-text text-muted">Kosongkan untuk melihat semua bulan</small>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="pompa" class="form-label">Pompa (Opsional)</label>
                                                <select class="form-control" id="pompa" name="pompa">
                                                    <option value="">Semua Pompa</option>
                                                    <option value="pompa_hidroponik" <?php echo $filter_pompa == 'pompa_hidroponik' ? 'selected' : ''; ?>>Pompa Hidroponik</option>
                                                    <option value="pompa_ikan" <?php echo $filter_pompa == 'pompa_ikan' ? 'selected' : ''; ?>>Pompa Ikan</option>
                                                    <option value="pompa_tanaman" <?php echo $filter_pompa == 'pompa_tanaman' ? 'selected' : ''; ?>>Pompa Tanaman</option>
                                                </select>
                                                <small class="form-text text-muted">Pilih pompa tertentu</small>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3 d-flex align-items-end">
                                                <button type="submit" class="btn btn-primary me-2">
                                                    <i class="fas fa-filter me-2"></i>Terapkan Filter
                                                </button>
                                                <?php if (!empty($riwayat)): ?>
                                                    <a href="User_Riwayat.php?export=1&bulan=<?php echo urlencode($filter_bulan); ?>&pompa=<?php echo urlencode($filter_pompa); ?>"
                                                        class="btn btn-success me-2">
                                                        <i class="fas fa-file-excel me-2"></i>Export Excel
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (!empty($filter_bulan) || !empty($filter_pompa)): ?>
                                                    <a href="User_Riwayat.php" class="btn btn-outline-secondary">
                                                        <i class="fas fa-eye me-2"></i>Lihat Semua
                                                    </a>
                                                <?php endif; ?>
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
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h4 class="card-title mb-0">Data Riwayat Operasi</h4>
                                    <div>
                                        <?php if (!empty($filter_bulan) || !empty($filter_pompa)): ?>
                                            <span class="badge bg-info me-2">
                                                <?php echo count($riwayat); ?> Data Filter
                                            </span>
                                        <?php endif; ?>
                                        <span class="badge bg-primary">
                                            Total: <?php echo $totalRiwayat; ?> Data
                                        </span>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($riwayat)): ?>
                                        <div class="table-responsive">
                                            <table class="table table-striped table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Tanggal/Waktu</th>
                                                        <th>Pompa</th>
                                                        <th>Aksi</th>
                                                        <th>Operator</th>
                                                        <th>Keterangan</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php $counter = 1; ?>
                                                    <?php foreach ($riwayat as $data): ?>
                                                        <tr>
                                                            <td><strong><?php echo $counter++; ?></strong></td>
                                                            <td>
                                                                <div>
                                                                    <i class="fas fa-calendar me-1 text-muted"></i>
                                                                    <?php echo date('d/m/Y', strtotime($data['waktu'])); ?>
                                                                </div>
                                                                <small class="text-muted">
                                                                    <i class="fas fa-clock me-1"></i>
                                                                    <?php echo date('H:i:s', strtotime($data['waktu'])); ?>
                                                                </small>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-info">
                                                                    <i class="fas fa-tint me-1"></i>
                                                                    <?php echo ucfirst(str_replace('_', ' ', $data['nama_pompa'])); ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span class="badge <?php echo strpos($data['aksi'], 'nyala') ? 'bg-success' : 'bg-danger'; ?>">
                                                                    <i class="fas fa-power-off me-1"></i>
                                                                    <?php echo str_replace('_', ' ', $data['aksi']); ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <?php if ($data['Nama_Pengguna']): ?>
                                                                    <i class="fas fa-user me-1 text-muted"></i>
                                                                    <?php echo htmlspecialchars($data['Nama_Pengguna']); ?>
                                                                <?php else: ?>
                                                                    <span class="text-muted"><i class="fas fa-robot me-1"></i>Sistem</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td>
                                                                <?php if ($data['keterangan']): ?>
                                                                    <span data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo htmlspecialchars($data['keterangan']); ?>">
                                                                        <?php echo strlen($data['keterangan']) > 50 ? substr(htmlspecialchars($data['keterangan']), 0, 50) . '...' : htmlspecialchars($data['keterangan']); ?>
                                                                    </span>
                                                                <?php else: ?>
                                                                    <span class="text-muted">-</span>
                                                                <?php endif; ?>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center py-5">
                                            <?php if ($totalRiwayat == 0): ?>
                                                <i class="fas fa-database fa-4x text-muted mb-3"></i>
                                                <h4 class="text-muted">Database Riwayat Masih Kosong</h4>
                                                <p class="text-muted">Belum ada riwayat operasi pompa yang tercatat.</p>
                                                <div class="mt-3">
                                                    <a href="User_index.php" class="btn btn-primary me-2">
                                                        <i class="fas fa-tint me-2"></i>Kontrol Pompa
                                                    </a>
                                                    <a href="User_Jadwal.php" class="btn btn-outline-primary">
                                                        <i class="fas fa-clock me-2"></i>Atur Jadwal
                                                    </a>
                                                </div>
                                            <?php else: ?>
                                                <i class="fas fa-search fa-4x text-muted mb-3"></i>
                                                <h4 class="text-muted">Tidak Ada Data yang Sesuai</h4>
                                                <p class="text-muted">Tidak ada data yang sesuai dengan filter yang dipilih.</p>
                                                <div class="mt-3">
                                                    <a href="User_Riwayat.php" class="btn btn-primary">
                                                        <i class="fas fa-eye me-2"></i>Tampilkan Semua Data
                                                    </a>
                                                </div>
                                            <?php endif; ?>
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

    <script src="../assets/js/core/jquery-3.7.1.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script>
        // Initialize when document is ready
        $(document).ready(function() {
            window.exportHandler = new ExportHandler();

            // Auto reset form ketika halaman dimuat ulang tanpa filter
            <?php if (empty($filter_bulan) && empty($filter_pompa)): ?>
                document.getElementById('bulan').value = '';
                document.getElementById('pompa').value = '';
            <?php endif; ?>

            // Quick filter buttons (opsional)
            $('.quick-filter').on('click', function(e) {
                e.preventDefault();
                const filterType = $(this).data('filter');
                const filterValue = $(this).data('value');

                if (filterType === 'bulan') {
                    $('#bulan').val(filterValue);
                } else if (filterType === 'pompa') {
                    $('#pompa').val(filterValue);
                }

                $('form').submit();
            });

            // Show success message after export if there's a success parameter
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('export_success')) {
                setTimeout(() => {
                    window.exportHandler.showSuccessToast();
                }, 1000);
            }
        });
    </script>
</body>

</html>