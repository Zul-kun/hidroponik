        <!-- Sidebar -->
        <div class="sidebar" data-background-color="dark">
            <div class="sidebar-logo">
                <!-- Logo Header -->
                <div class="logo-header" data-background-color="dark">
                    <a href="../Page/Admin_index.php" class="logo">
                        <img
                            src="../assets/img/LogoHidroaquaSircel.png"
                            alt="navbar brand"
                            class="navbar-brand"
                            height="90" />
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
            <div class="sidebar-wrapper scrollbar scrollbar-inner">
                <div class="sidebar-content">
                    <ul class="nav nav-secondary">
                        <li class="nav-item active">
                            <a
                                href="../Page/Admin_index.php"
                                class="collapsed"
                                aria-expanded="false">
                                <i class="fas fa-home"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>
                        <li class="nav-section">
                            <span class="sidebar-mini-icon">
                                <i class="fa fa-ellipsis-h"></i>
                            </span>
                            <h4 class="text-section">Components</h4>
                        </li>
                        <li class="nav-item">
                            <a data-bs-toggle="collapse" href="#Hidroponik">
                                <i class="far fa-chart-bar"></i>
                                <p>Hidroponik</p>
                                <span class="caret"></span>
                            </a>
                            <div class="collapse" id="Hidroponik">
                                <ul class="nav nav-collapse">
                                    <li>
                                        <a href="../Hidroponik/TampilData.php">
                                            <span class="sub-item">Riwayat</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>
                        <li class="nav-item">
                            <a data-bs-toggle="collapse" href="#Aquaponik">
                                <i class="far fa-chart-bar"></i>
                                <p>Aquaponik</p>
                                <span class="caret"></span>
                            </a>
                            <div class="collapse" id="Aquaponik">
                                <ul class="nav nav-collapse">
                                    <li>
                                        <a href="../Aquaponik/Tampildata_A.php">
                                            <span class="sub-item">Riwayat kondisi sistem</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>
                        <li class="nav-section">
                            <span class="sidebar-mini-icon">
                                <i class="fa fa-ellipsis-h"></i>
                            </span>
                            <h4 class="text-section">Pengaturan Akun</h4>
                        </li>
                        <li class="nav-item">
                            <a data-bs-toggle="collapse" href="#dataAkun" aria-expanded="false">
                                <i class="far fa-chart-bar"></i>
                                <p>Daftar Akun Pengguna</p>
                                <span class="caret"></span>
                            </a>
                            <div class="collapse" id="dataAkun">
                                <ul class="nav nav-collapse">
                                    <li>
                                        <a href="../Page/AdminDataPenggunaAkun.php">
                                            <span class="sub-item">Data Akun</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <!-- End Sidebar -->