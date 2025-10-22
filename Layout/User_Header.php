<?php
// File ini harus di-include setelah session_start() dan query user data
if (!isset($user)) {
    // Fallback: ambil data user jika belum ada
    require_once '../koneksi.php'; // GUNAKAN require_once

    // Pastikan session sudah start dan email ada
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (isset($_SESSION['Email'])) {
        $email = $_SESSION['Email'];
        $query = "SELECT ul.Id_User, ul.Id_Pengguna, ul.Email, ul.Role, ul.last_login,
                         dp.Nama_Pengguna, dp.Jenis_Kelamin, dp.Tanggal_Lahir, dp.Foto
                  FROM user_login ul
                  JOIN data_pengguna dp ON ul.Id_Pengguna = dp.Id_Pengguna
                  WHERE ul.Email = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
    } else {
        // Redirect ke login jika tidak ada session
        header("Location: ../login.php");
        exit();
    }
}
?>
<!-- Navbar Header -->
<nav class="navbar navbar-header navbar-header-transparent navbar-expand-lg border-bottom">
    <div class="container-fluid">
        <ul class="navbar-nav topbar-nav ms-md-auto align-items-center">
            <li class="nav-item topbar-user dropdown hidden-caret">
                <a class="dropdown-toggle profile-pic" data-bs-toggle="dropdown" href="#" aria-expanded="false">
                    <div class="avatar-sm">
                        <img src="<?php echo !empty($user['Foto']) ? '../assets/img/uploads/' . htmlspecialchars($user['Foto']) : '../assets/img/uploads/default-profile.png'; ?>"
                            alt="Foto Profil" class="avatar-img rounded-circle" />
                    </div>
                    <span class="profile-username">
                        <span class="op-7">Hi,</span>
                        <span class="fw-bold"><?php echo htmlspecialchars($user['Nama_Pengguna']); ?></span>
                    </span>
                </a>
                <ul class="dropdown-menu dropdown-user animated fadeIn">
                    <div class="dropdown-user-scroll scrollbar-outer">
                        <li>
                            <div class="user-box">
                                <div class="avatar-lg">
                                    <img src="<?php echo !empty($user['Foto']) ? '../assets/img/uploads/' . htmlspecialchars($user['Foto']) : '../assets/img/uploads/default-profile.png'; ?>"
                                        alt="Foto Profil" class="avatar-img rounded-circle" />
                                </div>
                                <div class="u-text">
                                    <h4><?php echo htmlspecialchars($user['Nama_Pengguna']); ?></h4>
                                    <p class="text-muted"><?php echo htmlspecialchars($user['Email']); ?></p>
                                    <button class="btn btn-xs btn-secondary btn-sm" id="viewProfileBtn">
                                        <i class="fas fa-eye me-1"></i>View Profile
                                    </button>
                                </div>
                            </div>
                        </li>
                        <li>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="User_UbahProfil_Proses.php">
                                <i class="fas fa-user-edit me-2"></i>Edit Profil
                            </a>
                            <a class="dropdown-item" href="../Logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a>
                        </li>
                    </div>
                </ul>
            </li>
        </ul>
    </div>
</nav>
<!-- End Navbar -->

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Handler untuk view profile button
        const viewProfileBtn = document.getElementById('viewProfileBtn');
        if (viewProfileBtn) {
            viewProfileBtn.addEventListener('click', function(e) {
                e.preventDefault();
                const modalElement = document.getElementById('userProfileModal');
                if (modalElement) {
                    // Hapus modal backdrop yang mungkin tersisa
                    const existingBackdrops = document.querySelectorAll('.modal-backdrop');
                    existingBackdrops.forEach(backdrop => backdrop.remove());

                    // Tampilkan modal
                    const modal = new bootstrap.Modal(modalElement);
                    modal.show();
                }
            });
        }

        // Cleanup ketika modal tertutup
        const userProfileModal = document.getElementById('userProfileModal');
        if (userProfileModal) {
            userProfileModal.addEventListener('hidden.bs.modal', function() {
                // Beri timeout kecil untuk memastikan cleanup
                setTimeout(() => {
                    const backdrops = document.querySelectorAll('.modal-backdrop');
                    backdrops.forEach(backdrop => backdrop.remove());
                    document.body.classList.remove('modal-open');
                    document.body.style.overflow = '';
                    document.body.style.paddingRight = '';
                }, 50);
            });
        }
    });
</script>

<!-- Include Profile Modal -->
<?php include 'User_Profil_Modal.php'; ?>