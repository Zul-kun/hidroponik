<?php
session_start();
require '../koneksi.php'; // Mengimpor file koneksi

// Memeriksa apakah pengguna sudah login melalui session atau cookie
if (!isset($_SESSION['Email']) && !isset($_COOKIE['user_email'])) {
    header("Location: ../Login.php"); // Arahkan ke halaman login jika belum login
    exit();
}

// Jika pengguna login melalui cookie, set session
if (isset($_COOKIE['user_email'])) {
    $_SESSION['Email'] = $_COOKIE['user_email'];
}

// Ambil data pengguna dari database
$email = $_SESSION['Email'];
$query = "SELECT ul.Nama_Pengguna, ul.Email, ul.Role, dp.Jenis_Kelamin, dp.Tanggal_Lahir, dp.Foto FROM user_login ul JOIN data_pengguna dp ON ul.Id_Pengguna = dp.Id_Pengguna WHERE ul.Email = ?";
$stmtUsers = $conn->prepare($query);
$stmtUsers->bind_param("s", $email);
$stmtUsers->execute();
$resultUsers = $stmtUsers->get_result();

$user = $resultUsers->fetch_assoc(); // Ambil data pengguna yang sedang login

// Jika tidak ada pengguna ditemukan, arahkan ke halaman login
if (!$user) {
    header("Location: ../Login.php");
    exit();
}

// Simpan data pengguna ke dalam variabel
$username = $user['Nama_Pengguna'];
$useremail = $user['Email'];
$userrole = $user['Role'];
$usergender = $user['Jenis_Kelamin'];
$userdob = $user['Tanggal_Lahir'];
$userphoto = !empty($user['Foto']) && file_exists('../assets/img/uploads/' . $user['Foto'])
    ? '../assets/img/uploads/' . htmlspecialchars($user['Foto'])
    : '../assets/img/uploads/default-profile.png'; // Gambar default jika tidak ada foto

// Ambil semua pengguna untuk ditampilkan di tabel
$queryAllUsers = "SELECT ul.Nama_Pengguna, ul.Email, ul.Role, dp.Jenis_Kelamin, dp.Tanggal_Lahir FROM user_login ul JOIN data_pengguna dp ON ul.Id_Pengguna = dp.Id_Pengguna";
$stmtAllUsers = $conn->prepare($queryAllUsers);
$stmtAllUsers->execute();
$resultAllUsers = $stmtAllUsers->get_result();

$users = [];
while ($row = $resultAllUsers->fetch_assoc()) {
    $users[] = $row;
}


// Lanjutkan dengan logika dashboard...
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
                        <a href="../index.html" class="logo">
                            <img src="../assets/img/kaiadmin/logo_light.svg" alt="navbar brand" class="navbar-brand" height="20" />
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
                    <!-- End Logo Header -->
                </div>
                <!-- Navbar Header -->
                <nav class="navbar navbar-header navbar-header-transparent navbar-expand-lg border-bottom">
                    <div class="container-fluid">
                        <nav class="navbar navbar-header-left navbar-expand-lg navbar-form nav-search p-0 d-none d-lg-flex">

                        </nav>

                        <ul class="navbar-nav topbar-nav ms-md-auto align-items-center">
                            <li class="nav-item topbar-icon dropdown hidden-caret d-flex d-lg-none">
                                <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false" aria-haspopup="true">
                                    <i class="fa fa-search"></i>
                                </a>
                                <ul class="dropdown-menu dropdown-search animated fadeIn">
                                    <form class="navbar-left navbar-form nav-search">
                                        <div class="input-group">
                                            <input type="text" placeholder="Search ..." class="form-control" />
                                        </div>
                                    </form>
                                </ul>
                            </li>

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
                        <h3 class="fw-bold mb-3">Tabel Data</h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="../Page/Admin_index.php">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="../Page/AdminDataPenggunaAkun.php">Data Akun</a>
                            </li>
                        </ul>
                    </div>

                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <div class="d-flex align-items-center">
                                    <h4 class="card-title">Tambah Pengguna</h4>
                                    <button class="btn btn-primary btn-round ms-auto" data-bs-toggle="modal" data-bs-target="#addRowModal">
                                        <i class="fa fa-plus"></i>
                                        Tambah
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">

                                <!-- Modal tambah user -->
                                <div class="modal fade" id="addRowModal" tabindex="-1" aria-labelledby="addRowModalLabel" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header border-0">
                                                <h5 class="modal-title" id="addRowModalLabel">
                                                    <span class="fw-light">Pengguna</span> <span class="fw-mediumbold">Baru</span>
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <p class="small">Membuat pengguna baru menggunakan form ini, pastikan anda mengisi semuanya</p>
                                                <form>
                                                    <div class="row">
                                                        <div class="col-sm-12">
                                                            <div class="form-group form-group-default">
                                                                <label>Email</label>
                                                                <input id="addEmail" type="text" class="form-control" placeholder="Isi Email" />
                                                            </div>
                                                        </div>
                                                        <div class="col-sm-12">
                                                            <div class="form-group form-group-default w-100">
                                                                <label>Password</label>
                                                                <div class="input-group">
                                                                    <input type="password" id="addPassword" class="form-control" placeholder="Masukkan Password">
                                                                    <button type="button" id="togglePasswordButton" class="btn btn-outline-secondary">
                                                                        <i class="fa fa-eye"></i>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 pe-0">
                                                            <div class="form-group form-group-default">
                                                                <label>Nama</label>
                                                                <input id="addNama" type="text" class="form-control" placeholder="Isi Nama" />
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="form-group form-group-default">
                                                                <label>Role</label>
                                                                <input id="addRole" type="text" class="form-control" placeholder="Isi Role" />
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 pe-0">
                                                            <div class="form-group form-group-default">
                                                                <label>Jenis Kelamin</label>
                                                                <select id="addJenisKelamin" class="form-control">
                                                                    <option value="">Pilih Jenis Kelamin</option>
                                                                    <option value="Laki-laki">Laki-laki</option>
                                                                    <option value="Perempuan">Perempuan</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-5 pe-0">
                                                            <div class="form-group form-group-default">
                                                                <label>Tanggal Lahir</label>
                                                                <input id="addTanggalLahir" type="date" class="form-control" />
                                                            </div>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div>
                                            <div class="modal-footer border-0">
                                                <button type="button" id="addRowButton" class="btn btn-primary">Simpan</button>
                                                <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Batal</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table id="add-row" class="display table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>Nama</th>
                                                <th>Email</th>
                                                <th>Role</th>
                                                <th>Jenis Kelamin</th>
                                                <th>Tanggal Lahir</th>
                                                <th style="width: 10%">Action</th>
                                            </tr>
                                        </thead>
                                        <tfoot>
                                            <tr>
                                                <th>Nama</th>
                                                <th>Email</th>
                                                <th>Role</th>
                                                <th>Jenis Kelamin</th>
                                                <th>Tanggal Lahir</th>
                                                <th>Action</th>
                                            </tr>
                                        </tfoot>
                                        <tbody>
                                            <?php if (!empty($users)): ?>
                                                <?php foreach ($users as $user): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($user['Nama_Pengguna']); ?></td>
                                                        <td><?php echo htmlspecialchars($user['Email']); ?></td>
                                                        <td><?php echo htmlspecialchars($user['Role']); ?></td>
                                                        <td><?php echo htmlspecialchars($user['Jenis_Kelamin']); ?></td>
                                                        <td><?php echo htmlspecialchars($user['Tanggal_Lahir']); ?></td>
                                                        <td>
                                                            <div class="form-button-action">
                                                                <button type="button" data-email="<?php echo htmlspecialchars($user['Email']); ?>" class="btn btn-link btn-danger deleteUser " data-original-title="Remove">
                                                                    <i class="fa fa-times"></i>
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="6" class="text-center">Tidak ada data pengguna.</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Modal profile -->
                                <div class="modal fade" id="userProfileModal" tabindex="-1" aria-labelledby="userProfileModalLabel" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="userProfileModalLabel">Informasi Profil Pengguna</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <img src="<?php echo !empty($userphoto) ? htmlspecialchars($userphoto) : 'assets/img/uploads/default-profile.png'; ?>"
                                                    alt="Foto Profil"
                                                    class="img-fluid mb-3"
                                                    style="max-height: 200px;">
                                                <p><strong>Nama :</strong> <?php echo htmlspecialchars($username); ?></p>
                                                <p><strong>Email :</strong> <?php echo htmlspecialchars($useremail); ?></p>
                                                <p><strong>Role :</strong> <?php echo htmlspecialchars($userrole); ?></p>
                                                <p><strong>Jenis Kelamin :</strong> <?php echo htmlspecialchars($usergender); ?></p>
                                                <p><strong>Tanggal lahir :</strong> <?php echo htmlspecialchars($userdob); ?></p>
                                                <h6>Note: Role 1 = admin | Role 2 = user</h6>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                <a href="../Page/Ubah_Profil_Admin.php" class="btn btn-primary">Ubah</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Modal Konfirmasi Hapus -->
                                <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="confirmDeleteModalLabel">Konfirmasi Hapus</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                Apakah Anda yakin ingin menghapus pengguna ini?
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                <button type="button" class="btn btn-danger" id="confirmDeleteButton">Hapus</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php include '../Layout/Footer.php'; ?>

    </div>

    <!-- Notif toast -->
    <div id="toastContainer" class="toast-container position-fixed top-0 end-0 p-3">
        <div id="toastMessage" class="toast align-items-center text-white bg-danger border-0" role="alert" data-bs-delay="3000">
            <div class="d-flex">
                <div class="toast-body"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="../assets/js/core/jquery-3.7.1.min.js"></script>
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>

    <!-- jQuery Scrollbar -->
    <script src="../assets/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js"></script>
    <!-- Datatables -->
    <script src="../assets/js/plugin/datatables/datatables.min.js"></script>
    <!-- Kaiadmin JS -->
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
            $("#add-row").DataTable({
                pageLength: 5,
            });

            $(document).on('click', '#addRowButton', function() {
                const email = $('#addEmail').val().trim();
                const password = $('#addPassword').val().trim();
                const nama = $('#addNama').val().trim();
                const role = $('#addRole').val().trim();
                const jenisKelamin = $('#addJenisKelamin').val();
                let tanggalLahir = $('#addTanggalLahir').val().trim();

                // Validasi input
                if (!email || !password || !nama || !role || !jenisKelamin || !tanggalLahir) {
                    showToast("Semua field harus diisi!", "danger");
                    return;
                }

                // Kirim data ke server
                fetch('AdminAddUser.php', { // Perbaiki URL di sini
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            email,
                            password,
                            nama,
                            role,
                            jenis_kelamin: jenisKelamin,
                            tanggal_lahir: tanggalLahir
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showToast("Pengguna berhasil ditambahkan!", "success");
                            $('#addRowModal').modal('hide');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showToast("Gagal menambahkan pengguna: " + data.message, "danger");
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showToast("Terjadi kesalahan saat menambahkan pengguna.", "danger");
                    });
            });

            $('#togglePasswordButton').on('click', function() {
                let passwordInput = $('#addPassword');
                let type = passwordInput.attr('type') === 'password' ? 'text' : 'password';
                passwordInput.attr('type', type);

                // Ganti ikon mata
                let icon = $(this).find('i');
                icon.toggleClass('fa-eye fa-eye-slash');
            });

            $(document).on('click', '.deleteUser ', function() {
                const email = $(this).data('email'); // Ambil email dari atribut data tombol
                $('#confirmDeleteButton').data('email', email); // Simpan email di tombol konfirmasi
                $('#confirmDeleteModal').modal('show'); // Tampilkan modal konfirmasi
            });

            // Event listener untuk tombol konfirmasi hapus
            $('#confirmDeleteButton').on('click', function() {
                const email = $(this).data('email'); // Ambil email dari tombol konfirmasi

                // Kirim permintaan ke server untuk menghapus pengguna
                fetch('AdminDeleteUser.php', { // Pastikan untuk membuat file ini
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            email
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showToast("Pengguna berhasil dihapus!", "success");
                            setTimeout(() => location.reload(), 1500); // Muat ulang halaman untuk melihat perubahan
                        } else {
                            showToast("Gagal menghapus pengguna: " + data.message, "danger");
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showToast("Terjadi kesalahan saat menghapus pengguna.", "danger");
                    });

                $('#confirmDeleteModal').modal('hide'); // Sembunyikan modal setelah konfirmasi
            });
        });

        // Inisialisasi DatePicker Flatpickr
        flatpickr("#addTanggalLahir", {
            dateFormat: "d/m/Y",
            allowInput: true
        });

        // Fungsi Menampilkan Toast
        function showToast(message, type) {
            const toastEl = $('#toastMessage');
            toastEl.removeClass('bg-success bg-danger').addClass(`bg-${type}`);
            toastEl.find('.toast-body').text(message);

            const toast = new bootstrap.Toast(toastEl[0]);
            toast.show();
        }

        // Event listener untuk tombol View Profile
        $('#viewProfileBtn').on('click', function() {
            $('#userProfileModal').modal('show');
        });
    </script>

</body>

</html>