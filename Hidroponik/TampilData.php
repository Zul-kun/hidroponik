<?php
session_start();
require '../koneksi.php'; // Mengimpor file koneksi

// (Sertakan blok otentikasi admin Anda di sini, termasuk pengecekan role)
if (!isset($_SESSION['Email'])) {
    header("Location: ../Login.php");
    exit();
}
// Jika pengguna login melalui cookie, set session
if (isset($_COOKIE['user_email'])) {
    $_SESSION['Email'] = $_COOKIE['user_email'];
}

// Ambil data pengguna dari database
$email = $_SESSION['Email'];
$query = "SELECT ul.Nama_Pengguna, ul.Email, ul.Role, dp.Jenis_Kelamin, dp.Tanggal_Lahir, dp.Foto FROM user_login ul JOIN data_pengguna dp ON ul.Id_Pengguna = dp.Id_Pengguna WHERE Email = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    $username = $user['Nama_Pengguna'];
    $useremail = $user['Email'];
    $userrole = $user['Role'];
    $usergender = $user['Jenis_Kelamin'];
    $userdob = $user['Tanggal_Lahir'];
    $userphoto = !empty($user['Foto']) && file_exists('../assets/img/uploads/' . $user['Foto'])
        ? '../assets/img/uploads/' . htmlspecialchars($user['Foto'])
        : '../assets/img/uploads/default-profile.png'; // Pastikan ini diambil dari database
} else {
    // Jika tidak ada pengguna ditemukan, arahkan ke halaman login
    header("Location: ../Login.php");
    exit();
}



// --- 1. Query untuk GRAFIK (Dengan Filter) ---
$filter_grafik = isset($_GET['filter_grafik']) ? (int)$_GET['filter_grafik'] : 7; // Default 7 hari

// Validasi nilai filter
$allowed_filters = [7, 30, 90];
if (!in_array($filter_grafik, $allowed_filters)) {
    $filter_grafik = 7;
}

$query_chart = "SELECT DATE(waktu) as tanggal, AVG(distance) as avg_ketinggian, AVG(Ph_Air) as avg_ph 
                FROM data_sensor
                WHERE waktu >= CURDATE() - INTERVAL ? DAY 
                GROUP BY DATE(waktu)
                ORDER BY tanggal ASC";

$stmt_chart = $conn->prepare($query_chart);
$stmt_chart->bind_param("i", $filter_grafik);
$stmt_chart->execute();
$result_chart = $stmt_chart->get_result();

$labels = [];
$dataKetinggian = [];
$dataPh = [];
while ($row_chart = $result_chart->fetch_assoc()) {
    $labels[] = date("d M", strtotime($row_chart['tanggal']));
    $dataKetinggian[] = round($row_chart['avg_ketinggian'], 2);
    $dataPh[] = round($row_chart['avg_ph'], 2);
}
$labels_json = json_encode($labels);
$ketinggian_json = json_encode($dataKetinggian);
$ph_json = json_encode($dataPh);

// --- 2. Query untuk TABEL (dengan penyesuaian filter) ---
$selected_month = isset($_GET['bulan']) && !empty($_GET['bulan']) ? $_GET['bulan'] : ''; // Default kosong

$query_sensor = "SELECT ds.waktu, ds.distance, ds.Ph_Air, ds.Status_Pompa_Pengisi, ds.Status_Pompa_Buang, dp.Nama_Pengguna
                 FROM data_sensor ds
                 LEFT JOIN data_pengguna dp ON ds.id_Pengguna = dp.Id_Pengguna";

// Tambahkan filter WHERE hanya jika bulan dipilih
if (!empty($selected_month)) {
    $query_sensor .= " WHERE DATE_FORMAT(ds.waktu, '%Y-%m') = ?";
}

$query_sensor .= " ORDER BY ds.waktu DESC";

// Tambahkan LIMIT hanya jika TIDAK ada filter bulan
if (empty($selected_month)) {
    $query_sensor .= " LIMIT 200";
}

$stmt_sensor = $conn->prepare($query_sensor);

// Bind parameter hanya jika bulan dipilih
if (!empty($selected_month)) {
    $stmt_sensor->bind_param("s", $selected_month);
}

$stmt_sensor->execute();
$result_sensor = $stmt_sensor->get_result();
?> <?php include '../Layout/Header.php'; ?>

<body>
    <div class="wrapper">
        <?php include '../Layout/Admin_Sidebar.php'; ?>

        <div class="main-panel">
            <div class="main-header">
                <div class="main-header-logo">
                    <!-- Logo Header -->
                    <div class="logo-header" data-background-color="dark">
                        <a href="../Page/Admin_index.php" class="logo">
                            <img
                                src="../assets/img/kaiadmin/logo_light.svg"
                                alt="navbar brand"
                                class="navbar-brand"
                                height="20" />
                        </a>
                        <div class="nav-toggle">
                            <button class="btn btn-toggle toggle-sidebar">
                                <i class="gg-menu-right"></i>
                            </button>
                            <button class="btn btn-toggle sidenav-toggler">
                                <i class="gg-menu-left"></i>
                            </button>
                        </div>
                        <button class="topbar-toggler more">
                            <i class="gg-more-vertical-alt"></i>
                        </button>
                    </div>
                </div>
                <!-- End Logo Header -->

                <!-- Navbar Header -->
                <nav
                    class="navbar navbar-header navbar-header-transparent navbar-expand-lg border-bottom">
                    <div class="container-fluid">
                        <nav
                            class="navbar navbar-header-left navbar-expand-lg navbar-form nav-search p-0 d-none d-lg-flex">
                        </nav>

                        <ul class="navbar-nav topbar-nav ms-md-auto align-items-center">
                            <li class="nav-item topbar-icon dropdown hidden-caret">
                                <a class="nav-link dropdown-toggle" href="#" id="notifDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa fa-bell"></i>
                                    <span class="notification" id="notification-count">0</span>
                                </a>
                                <ul class="dropdown-menu notif-box animated fadeIn" aria-labelledby="notifDropdown">
                                    <li>
                                        <div class="dropdown-title" id="notification-title">
                                            Tidak ada notifikasi baru
                                        </div>
                                    </li>
                                    <li>
                                        <div class="notif-scroll scrollbar-outer">
                                            <div class="notif-center" id="notification-list">
                                            </div>
                                        </div>
                                    </li>
                                    <li>
                                        <a class="see-all" href="../Page/Admin_SemuaNotifikasi.php">
                                            Lihat Semua Notifikasi<i class="fa fa-angle-right"></i>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li class="nav-item topbar-user dropdown hidden-caret">
                                <a class="dropdown-toggle profile-pic" data-bs-toggle="dropdown" href="#" aria-expanded="false">
                                    <div class="avatar-sm">
                                        <img src="<?php echo $userphoto; ?>" alt="..." class="avatar-img rounded-circle" />
                                    </div>
                                    <span class="profile-username">
                                        <span class="op-7">Hi,</span>
                                        <span class="fw-bold"><?php echo htmlspecialchars($username); ?></span>
                                    </span>
                                </a>
                                <ul class="dropdown-menu dropdown-user animated fadeIn">
                                    <div class="dropdown-user-scroll scrollbar-outer">
                                        <li>
                                            <div class="user-box">
                                                <div class="avatar-lg">
                                                    <img src="<?php echo $userphoto; ?>" alt="Foto Profil" class="avatar-img rounded-circle" />
                                                </div>
                                                <div class="u-text">
                                                    <h4><?php echo htmlspecialchars($username); ?></h4>
                                                    <p class="text-muted"><?php echo htmlspecialchars($useremail); ?></p>
                                                    <button class="btn btn-xs btn-secondary btn-sm" id="viewProfileBtn">View Profile</button>
                                                </div>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="dropdown-divider"></div>
                                            <a class="dropdown-item" href="../Logout.php">Logout</a>
                                        </li>
                                    </div>
                                </ul>
                            </li>

                        </ul>
                    </div>
                </nav>
                <!-- End Navbar -->
            </div>

            <div class="container">
                <div class="page-inner">
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Monitoring Sensor</h3>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="card-title">Grafik Ketinggian & pH Air</div>
                                        <form action="" method="GET" class="d-flex">
                                            <!-- Pertahankan filter tabel jika ada -->
                                            <?php if (isset($_GET['bulan']) && !empty($_GET['bulan'])): ?>
                                                <input type="hidden" name="bulan" value="<?php echo htmlspecialchars($_GET['bulan']); ?>">
                                            <?php endif; ?>
                                            <select name="filter_grafik" id="filter_grafik" class="form-select me-2" style="width: 200px;">
                                                <option value="7" <?php echo (isset($_GET['filter_grafik']) && $_GET['filter_grafik'] == '7') ? 'selected' : ''; ?>>7 Hari Terakhir</option>
                                                <option value="30" <?php echo (isset($_GET['filter_grafik']) && $_GET['filter_grafik'] == '30') ? 'selected' : ''; ?>>30 Hari Terakhir</option>
                                                <option value="90" <?php echo (isset($_GET['filter_grafik']) && $_GET['filter_grafik'] == '90') ? 'selected' : ''; ?>>3 Bulan Terakhir</option>
                                            </select>
                                            <button type="submit" class="btn btn-primary">Terapkan</button>
                                        </form>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="myMultipleLineChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex justify-content-between">
                                        <h4 class="card-title">Riwayat Data Sensor</h4>
                                        <form action="" method="GET" class="d-flex">
                                            <select name="bulan" id="bulan-filter" class="form-select me-2" style="width: 200px;">
                                                <option value="">-- Tampilkan Semua Terbaru --</option>
                                                <?php
                                                // Buat pilihan 12 bulan terakhir
                                                for ($i = 0; $i < 12; $i++) {
                                                    $time = strtotime(sprintf('-%d months', $i));
                                                    $value = date('Y-m', $time);
                                                    $label = date('F Y', $time);
                                                    // Cek apakah bulan ini yang sedang dipilih
                                                    $selected = ($value == $selected_month) ? 'selected' : '';
                                                    echo "<option value=\"$value\" $selected>$label</option>";
                                                }
                                                ?>
                                            </select>
                                            <button type="submit" class="btn btn-primary">Filter</button>
                                        </form>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table id="sensorTable" class="table table-bordered">
                                            <thead>
                                                <tr>
                                                    <th scope="col">Waktu</th>
                                                    <th scope="col">Ketinggian Air (cm)</th>
                                                    <th scope="col">pH Air</th>
                                                    <th scope="col">Pompa Pengisi</th>
                                                    <th scope="col">Pompa Buang</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                if ($result_sensor && $result_sensor->num_rows > 0) {
                                                    while ($row_sensor = $result_sensor->fetch_assoc()) {
                                                        // Format waktu
                                                        $waktu = date('d M Y H:i:s', strtotime($row_sensor['waktu']));
                                                        // Format ketinggian
                                                        $ketinggian = $row_sensor['distance'] . ' cm';
                                                        // Format pH
                                                        $ph = $row_sensor['Ph_Air'];
                                                        // Status Pompa Pengisi
                                                        $statusPompaPengisi = ($row_sensor['Status_Pompa_Pengisi'] == 1)
                                                            ? '<span class="badge badge-success">ON</span>'
                                                            : '<span class="badge badge-danger">OFF</span>';
                                                        // Status Pompa Buang
                                                        $statusPompaBuang = ($row_sensor['Status_Pompa_Buang'] == 1)
                                                            ? '<span class="badge badge-success">ON</span>'
                                                            : '<span class="badge badge-danger">OFF</span>';

                                                        echo "<tr>";
                                                        echo "<td>" . htmlspecialchars($waktu) . "</td>";
                                                        echo "<td>" . htmlspecialchars($ketinggian) . "</td>";
                                                        echo "<td>" . htmlspecialchars($ph) . "</td>";
                                                        echo "<td>" . $statusPompaPengisi . "</td>";
                                                        echo "<td>" . $statusPompaBuang . "</td>";
                                                        echo "</tr>";
                                                    }
                                                } else {
                                                    echo "<tr><td colspan='5' class='text-center'>Tidak ada data sensor untuk bulan yang dipilih</td></tr>";
                                                }
                                                ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php include '../Layout/Footer.php'; ?>
        </div>
    </div>

    <!-- Modal -->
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
                            <img src="<?php echo $userphoto; ?>"
                                alt="Foto Profil"
                                class="img-fluid rounded-circle border border-3 shadow-sm profile-modal-photo">
                            <h4 class="mt-3 mb-0"><?php echo htmlspecialchars($username); ?></h4>
                            <p class="text-muted"><?php echo htmlspecialchars($useremail); ?></p>
                        </div>

                        <div class="col-md-8">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <i class="fas fa-user-tag me-2 text-muted"></i>
                                        <strong>Role</strong>
                                    </div>
                                    <span class="badge bg-secondary rounded-pill">
                                        <?php echo ($userrole == '1') ? 'Admin' : 'User'; ?>
                                    </span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <i class="fas fa-venus-mars me-2 text-muted"></i>
                                        <strong>Jenis Kelamin</strong>
                                    </div>
                                    <span><?php echo htmlspecialchars($usergender); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <i class="fas fa-calendar-alt me-2 text-muted"></i>
                                        <strong>Tanggal Lahir</strong>
                                    </div>
                                    <span><?php echo date('d F Y', strtotime($userdob)); ?></span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <a href="../Page/Ubah_Profil_Admin.php" class="btn btn-primary">
                        <i class="fas fa-edit me-1"></i> Ubah Profil
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/core/jquery-3.7.1.min.js"></script>
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>

    <script src="../assets/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js"></script>
    <script src="../assets/js/plugin/chart.js/chart.min.js"></script>

    <script src="../assets/js/plugin/datatables/datatables.min.js"></script>

    <script src="../assets/js/kaiadmin.min.js"></script>

    <script>
        // 2. Ambil daftar notifikasi peringatan
        fetch('../Hidroponik/Get_cek_peringatan.php')
            .then(response => response.json())
            .then(data => {
                const notifCount = document.getElementById('notification-count');
                const notifTitle = document.getElementById('notification-title');
                const notifList = document.getElementById('notification-list');

                // Perbarui jumlah notifikasi di lonceng
                notifCount.textContent = data.count;
                if (data.count > 0) {
                    notifCount.style.display = 'block';
                    notifTitle.textContent = 'Anda memiliki ' + data.count + ' notifikasi baru';
                } else {
                    notifCount.style.display = 'none';
                    notifTitle.textContent = 'Tidak ada notifikasi baru';
                }

                // Kosongkan daftar notifikasi lama
                notifList.innerHTML = '';

                // Isi kembali dengan notifikasi baru
                if (data.items.length > 0) {
                    data.items.forEach(item => {
                        // Buat elemen HTML untuk setiap notifikasi
                        const notifElement = `
                            <a href="#">
                                <div class="notif-icon notif-danger">
                                    <i class="fa fa-exclamation-triangle"></i>
                                </div>
                                <div class="notif-content">
                                    <span class="block">${item.pesan}</span>
                                    <span class="time">${new Date(item.waktu).toLocaleString('id-ID')}</span>
                                </div>
                            </a>`;
                        notifList.innerHTML += notifElement;
                    });
                }
            })
            .catch(error => console.error('Error fetching notifications:', error));
    </script>

    <script>
        $(document).ready(function() {
            // Event listener saat dropdown notifikasi diklik
            $('#notifDropdown').on('click', function() {
                // Panggil API untuk menandai semua notifikasi sebagai telah dibaca
                fetch('../Hidroponik/Get_telah_dibaca.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            // Jika berhasil, langsung sembunyikan angka notifikasi di lonceng
                            // untuk memberikan feedback instan kepada pengguna.
                            $('#notification-count').text('0').hide();
                        }
                    })
                    .catch(error => console.error('Error marking notifications as read:', error));
            });
        });
    </script>

    <script>
        $(document).ready(function() {
            // Event listener untuk tombol View Profile
            $('#viewProfileBtn').on('click', function() {
                $('#userProfileModal').modal('show');
            });
        });
    </script>

    <script>
        var ctx = document.getElementById("myMultipleLineChart").getContext("2d");
        var myChart = new Chart(ctx, {
            type: "line",
            data: {
                labels: <?php echo $labels_json; ?>,
                datasets: [{
                    label: "Ketinggian Air (cm)",
                    borderColor: "#1d7af3",
                    data: <?php echo $ketinggian_json; ?>,
                    fill: false,
                    tension: 0.1
                }, {
                    label: "pH Air",
                    borderColor: "#59d05d",
                    data: <?php echo $ph_json; ?>,
                    fill: false,
                    tension: 0.1
                }]
            },
            // --- CONTOH PENGISIAN OPTIONS ---
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'Grafik Monitoring Sensor Harian',
                        font: {
                            size: 18
                        }
                    },
                    legend: {
                        position: 'top', // Posisi legenda bisa 'top', 'bottom', 'left', 'right'
                    }
                },
                scales: {
                    y: { // Pengaturan untuk sumbu Y (vertikal)
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Nilai Sensor'
                        }
                    },
                    x: { // Pengaturan untuk sumbu X (horizontal)
                        title: {
                            display: true,
                            text: 'Tanggal'
                        }
                    }
                }
            }
        });
    </script>

    <script>
        $(document).ready(function() {
            // Inisialisasi DataTables
            $('#sensorTable').DataTable({
                "order": [
                    [0, "desc"]
                ] // Mengurutkan berdasarkan kolom pertama (Waktu) secara menurun (terbaru ke terlama)
            });
        });
    </script>
</body>

</html>