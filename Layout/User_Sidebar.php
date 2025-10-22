<!-- Sidebar User -->
<div class="sidebar sidebar-user" data-background-color="dark">
    <div class="sidebar-logo">
        <div class="logo-header" data-background-color="dark">
            <a href="../Page/User_dashboard.php" class="logo">
                <img src="../assets/img/LogoHidroaquaSircel.png" alt="navbar brand" class="navbar-brand" height="90" />
            </a>
        </div>
    </div>
    <div class="sidebar-wrapper scrollbar scrollbar-inner">
        <div class="sidebar-content">
            <ul class="nav nav-secondary">
                <li class="nav-item active">
                    <a href="../Page/User_dashboard.php" class="collapsed" aria-expanded="false">
                        <i class="fas fa-home"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
                <li class="nav-section">
                    <span class="sidebar-mini-icon">
                        <i class="fa fa-ellipsis-h"></i>
                    </span>
                    <h4 class="text-section">Kontrol Sistem</h4>
                </li>
                <li class="nav-item">
                    <a data-bs-toggle="collapse" href="#kontrolPompa">
                        <i class="fas fa-tint"></i>
                        <p>Kontrol Pompa</p>
                        <span class="caret"></span>
                    </a>
                    <div class="collapse show" id="kontrolPompa">
                        <ul class="nav nav-collapse">
                            <li>
                                <a href="../Page/User_dashboard.php">
                                    <span class="sub-item">Kontrol Manual</span>
                                </a>
                            </li>
                            <li>
                                <a href="../Page/User_Jadwal.php">
                                    <span class="sub-item">Pengaturan Jadwal</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
                <li class="nav-section">
                    <span class="sidebar-mini-icon">
                        <i class="fa fa-ellipsis-h"></i>
                    </span>
                    <h4 class="text-section">Data & Laporan</h4>
                </li>
                <li class="nav-item">
                    <a href="../Page/User_Riwayat.php">
                        <i class="fas fa-history"></i>
                        <p>Riwayat Operasi</p>
                    </a>
                </li>
                <li class="nav-section">
                    <span class="sidebar-mini-icon">
                        <i class="fa fa-ellipsis-h"></i>
                    </span>
                    <h4 class="text-section">Akun</h4>
                </li>
                <li class="nav-item">
                    <a href="../Page/User_UbahProfil_Proses.php">
                        <i class="fas fa-user-edit"></i>
                        <p>Edit Profil</p>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</div>
<!-- End Sidebar -->