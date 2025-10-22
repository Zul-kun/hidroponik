<?php
// File ini membutuhkan variabel $user yang sudah didefinisikan sebelumnya
if (!isset($user)) {
    return; // Jika tidak ada data user, jangan tampilkan modal
}
?>
<!-- Modal Profile -->
<div class="modal fade" id="userProfileModal" tabindex="-1" aria-labelledby="userProfileModalLabel"
    aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="true">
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
                            alt="Foto Profil" class="img-fluid rounded-circle border border-3 shadow-sm profile-modal-photo" style="max-height: 200px;">
                        <h4 class="mt-3 mb-0"><?php echo htmlspecialchars($user['Nama_Pengguna']); ?></h4>
                        <p class="text-muted"><?php echo htmlspecialchars($user['Email']); ?></p>
                    </div>
                    <div class="col-md-8">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <i class="fas fa-user-tag me-2 text-muted"></i>
                                    <strong>Role</strong>
                                </div>
                                <span class="badge bg-secondary rounded-pill">
                                    <?php
                                    // Perbaikan: Cek apakah Role ada sebelum mengaksesnya
                                    if (isset($user['Role'])) {
                                        echo ($user['Role'] == '1') ? 'Admin' : 'User';
                                    } else {
                                        echo 'User'; // Default value
                                    }
                                    ?>
                                </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <i class="fas fa-venus-mars me-2 text-muted"></i>
                                    <strong>Jenis Kelamin</strong>
                                </div>
                                <span><?php echo isset($user['Jenis_Kelamin']) ? htmlspecialchars($user['Jenis_Kelamin']) : 'Belum diatur'; ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <i class="fas fa-calendar-alt me-2 text-muted"></i>
                                    <strong>Tanggal Lahir</strong>
                                </div>
                                <span><?php echo !empty($user['Tanggal_Lahir']) ? date('d F Y', strtotime($user['Tanggal_Lahir'])) : 'Belum diatur'; ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <i class="fas fa-clock me-2 text-muted"></i>
                                    <strong>Terakhir Login</strong>
                                </div>
                                <span><?php echo !empty($user['last_login']) ? date('d M Y H:i', strtotime($user['last_login'])) : 'Belum ada data'; ?></span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Tutup
                </button>
                <a href="User_UbahProfil_Proses.php" class="btn btn-primary">
                    <i class="fas fa-edit me-1"></i> Edit Profil
                </a>
            </div>
        </div>
    </div>
</div>