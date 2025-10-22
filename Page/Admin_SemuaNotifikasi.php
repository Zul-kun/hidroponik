<?php
session_start();
require '../koneksi.php';

// (Sertakan blok otentikasi admin Anda di sini)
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

// Ambil SEMUA data peringatan dari database, diurutkan dari yang terbaru
$query_logs = "SELECT tipe_sensor, pesan, waktu FROM log_peringatan ORDER BY waktu DESC";
$result_logs = $conn->query($query_logs);
?>

<?php include '../Layout/Header.php'; ?>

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
                        <h3 class="fw-bold mb-3">Riwayat Peringatan</h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home"><a href="Admin_index.php"><i class="icon-home"></i></a></li>
                            <li class="separator"><i class="icon-arrow-right"></i></li>
                            <li class="nav-item"><a href="#">Notifikasi</a></li>
                        </ul>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="card-title">Semua Riwayat Peringatan Sistem</div>
                                </div>
                                <div class="card-body">
                                    <div class="list-group list-group-flush">
                                        <?php if ($result_logs && $result_logs->num_rows > 0): ?>
                                            <?php while ($row = $result_logs->fetch_assoc()): ?>
                                                <?php
                                                // Logika untuk menentukan ikon dan warna berdasarkan tipe sensor
                                                $icon = 'fas fa-exclamation-circle';
                                                $color = 'text-secondary';
                                                if ($row['tipe_sensor'] == 'pH') {
                                                    $icon = 'fas fa-flask';
                                                    $color = 'text-warning';
                                                } elseif ($row['tipe_sensor'] == 'Ketinggian') {
                                                    $icon = 'fas fa-layer-group';
                                                    $color = 'text-danger';
                                                }
                                                ?>
                                                <div class="list-group-item d-flex align-items-center">
                                                    <div class="me-3">
                                                        <i class="<?php echo $icon; ?> <?php echo $color; ?> fs-4"></i>
                                                    </div>
                                                    <div>
                                                        <strong class="d-block"><?php echo htmlspecialchars($row['pesan']); ?></strong>
                                                        <small class="text-muted"><?php echo date('d F Y, H:i:s', strtotime($row['waktu'])); ?></small>
                                                    </div>
                                                </div>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <div class="list-group-item text-center">
                                                Tidak ada riwayat peringatan yang tercatat.
                                            </div>
                                        <?php endif; ?>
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
        function updateDashboardData() {
            // 1. Ambil data sensor real-time untuk kartu statistik
            fetch('../Hidroponik/Get_data.php')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('data-ketinggian').textContent = data.ketinggian !== null ? data.ketinggian + ' cm' : 'N/A';
                    document.getElementById('data-ph').textContent = data.ph !== null ? data.ph : 'N/A';
                })
                .catch(error => console.error('Error fetching sensor data:', error));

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
        }

        // Jalankan pengecekan setiap 5 detik
        setInterval(updateDashboardData, 5000);

        // Panggil fungsi pertama kali saat halaman dimuat
        document.addEventListener('DOMContentLoaded', updateDashboardData);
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
</body>

</html>