//login dan registrasi
// Mengecek apakah pengguna sudah login
function checkLogin() {
    if (localStorage.getItem("user_login")) {
        alert("Anda sudah login!");
        window.location.href = "index.html"; // Redirect ke halaman utama
    }
}

// Proses Login
function loginUser(event) {
    event.preventDefault();
    const email = document.getElementById("loginEmail").value;
    const password = document.getElementById("loginPassword").value;
    const user = JSON.parse(localStorage.getItem(email));

    if (user && user.password === password) {
        localStorage.setItem("user", email); // Simpan status login
        showAlert("Login berhasil!", "success");
        setTimeout(() => { window.location.href = "index.html"; }, 2000);
    } else {
        showAlert("Email atau password salah!", "danger");
    }
}

// Proses Registrasi
function registerUser(event) {
    event.preventDefault();
    const name = document.getElementById("registerName").value;
    const email = document.getElementById("registerEmail").value;
    const password = document.getElementById("registerPassword").value;

    if (localStorage.getItem(email)) {
        showAlert("Email sudah terdaftar!", "danger");
    } else {
        const user = { name, email, password };
        localStorage.setItem(email, JSON.stringify(user));
        showAlert("Registrasi berhasil! Silakan login.", "success");
        setTimeout(() => { window.location.href = "login.html"; }, 2000);
    }
}

// Menampilkan notifikasi
function showAlert(message, type) {
    const alertDiv = document.getElementById("alert");
    alertDiv.className = `alert alert-${type}`;
    alertDiv.innerText = message;
    alertDiv.classList.remove("d-none");
}

// Logout
function logout() {
    localStorage.removeItem("user");
    alert("Anda telah logout!");
    window.location.href = "login.html";
}

// yang baru 

// Auth JavaScript - Common functionality for login and register pages
class AuthManager {
    constructor() {
        this.init();
    }

    init() {
        this.initPasswordToggle();
        this.initFormValidation();
        this.initSessionTimeout();
        this.initLoadingStates();
    }

    // Password visibility toggle
    initPasswordToggle() {
        const toggleIcons = document.querySelectorAll('.password-toggle-icon');
        
        toggleIcons.forEach(icon => {
            icon.addEventListener('click', (e) => {
                const targetId = icon.getAttribute('data-target') || 'passwordField';
                const passwordField = document.getElementById(targetId);
                
                if (passwordField) {
                    const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordField.setAttribute('type', type);
                    
                    // Toggle eye icon
                    const eyeIcon = icon.querySelector('i');
                    if (type === 'text') {
                        eyeIcon.classList.remove('bi-eye-fill');
                        eyeIcon.classList.add('bi-eye-slash-fill');
                    } else {
                        eyeIcon.classList.remove('bi-eye-slash-fill');
                        eyeIcon.classList.add('bi-eye-fill');
                    }
                }
            });
        });
    }

    // Form validation
    initFormValidation() {
        const forms = document.querySelectorAll('.auth-form');
        
        forms.forEach(form => {
            form.addEventListener('submit', (e) => {
                if (!this.validateForm(form)) {
                    e.preventDefault();
                    this.showFormErrors(form);
                } else {
                    this.setLoadingState(form);
                }
            });
        });

        // Real-time validation
        const inputs = document.querySelectorAll('.auth-form input[required]');
        inputs.forEach(input => {
            input.addEventListener('blur', () => {
                this.validateField(input);
            });
            
            input.addEventListener('input', () => {
                this.clearFieldError(input);
            });
        });
    }

    validateForm(form) {
        let isValid = true;
        const inputs = form.querySelectorAll('input[required]');
        
        inputs.forEach(input => {
            if (!this.validateField(input)) {
                isValid = false;
            }
        });
        
        return isValid;
    }

    validateField(field) {
        const value = field.value.trim();
        let isValid = true;
        let errorMessage = '';

        // Clear previous errors
        this.clearFieldError(field);

        // Required field validation
        if (!value) {
            isValid = false;
            errorMessage = 'Field ini wajib diisi';
        }
        // Email validation
        else if (field.type === 'email' && !this.isValidEmail(value)) {
            isValid = false;
            errorMessage = 'Format email tidak valid';
        }
        // Password validation
        else if (field.type === 'password' && value.length < 6) {
            isValid = false;
            errorMessage = 'Password minimal 6 karakter';
        }

        if (!isValid) {
            this.showFieldError(field, errorMessage);
        }

        return isValid;
    }

    isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    showFieldError(field, message) {
        field.classList.add('is-invalid');
        
        let errorDiv = field.parentNode.querySelector('.invalid-feedback');
        if (!errorDiv) {
            errorDiv = document.createElement('div');
            errorDiv.className = 'invalid-feedback';
            field.parentNode.appendChild(errorDiv);
        }
        
        errorDiv.textContent = message;
        errorDiv.style.display = 'block';
    }

    clearFieldError(field) {
        field.classList.remove('is-invalid');
        const errorDiv = field.parentNode.querySelector('.invalid-feedback');
        if (errorDiv) {
            errorDiv.style.display = 'none';
        }
    }

    showFormErrors(form) {
        const firstInvalid = form.querySelector('.is-invalid');
        if (firstInvalid) {
            firstInvalid.focus();
        }
    }

    // Loading state for buttons
    initLoadingStates() {
        const forms = document.querySelectorAll('.auth-form');
        
        forms.forEach(form => {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                form.addEventListener('submit', () => {
                    this.setLoadingState(submitBtn);
                });
            }
        });
    }

    setLoadingState(element) {
        if (element.tagName === 'BUTTON') {
            element.classList.add('btn-loading');
            element.disabled = true;
        } else if (element.tagName === 'FORM') {
            const submitBtn = element.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.classList.add('btn-loading');
                submitBtn.disabled = true;
            }
        }
    }

    removeLoadingState(element) {
        if (element.tagName === 'BUTTON') {
            element.classList.remove('btn-loading');
            element.disabled = false;
        } else if (element.tagName === 'FORM') {
            const submitBtn = element.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.classList.remove('btn-loading');
                submitBtn.disabled = false;
            }
        }
    }

    // Session timeout management
    initSessionTimeout() {
        let timeout;
        const timeoutDuration = 30 * 60 * 1000; // 30 minutes
        
        function resetTimer() {
            clearTimeout(timeout);
            timeout = setTimeout(logout, timeoutDuration);
        }

        function logout() {
            // Show timeout warning
            this.showTimeoutWarning();
            
            // Redirect to login after short delay
            setTimeout(() => {
                window.location.href = 'Login.php?timeout=1';
            }, 3000);
        }

        // Reset timer on user activity
        const events = ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart'];
        events.forEach(event => {
            document.addEventListener(event, resetTimer, false);
        });

        resetTimer();
    }

    showTimeoutWarning() {
        // Create timeout warning modal
        const warningHtml = `
            <div class="modal fade show" id="timeoutWarning" tabindex="-1" style="display: block; background: rgba(0,0,0,0.5);">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header bg-warning">
                            <h5 class="modal-title">Session Timeout</h5>
                        </div>
                        <div class="modal-body">
                            <p>Session Anda akan berakhir karena tidak ada aktivitas. Anda akan diarahkan ke halaman login.</p>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', warningHtml);
    }

    // Utility method to show toast messages
    showToast(message, type = 'info') {
        const toastContainer = document.getElementById('toastContainer') || this.createToastContainer();
        
        const toastId = 'toast-' + Date.now();
        const toastHtml = `
            <div id="${toastId}" class="toast align-items-center text-white bg-${type} border-0" role="alert">
                <div class="d-flex">
                    <div class="toast-body">${message}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `;
        
        toastContainer.insertAdjacentHTML('beforeend', toastHtml);
        
        const toastElement = document.getElementById(toastId);
        const toast = new bootstrap.Toast(toastElement);
        toast.show();
        
        // Remove toast after it's hidden
        toastElement.addEventListener('hidden.bs.toast', () => {
            toastElement.remove();
        });
    }

    createToastContainer() {
        const container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container position-fixed top-0 end-0 p-3';
        document.body.appendChild(container);
        return container;
    }
}

// Initialize auth manager when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.authManager = new AuthManager();
    
    // Handle timeout parameter in URL
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('timeout')) {
        window.authManager.showToast('Session telah berakhir. Silakan login kembali.', 'warning');
    }
    
    // Handle success messages
    const successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        setTimeout(() => {
            successAlert.style.opacity = '0';
            setTimeout(() => successAlert.remove(), 300);
        }, 5000);
    }
});

// Utility function for form serialization
function serializeForm(form) {
    const formData = new FormData(form);
    const data = {};
    for (let [key, value] of formData.entries()) {
        data[key] = value;
    }
    return data;
}

//user_dashboard
// User Dashboard JavaScript
class UserDashboard {
    constructor() {
        this.init();
    }

    init() {
        this.initPumpControls();
        this.initProfileModal();
        this.initAutoRefresh();
    }

    // Kontrol pompa manual
    initPumpControls() {
        $('.toggle-pump').on('click', function() {
            const button = $(this);
            const pump = button.data('pump');
            const card = button.closest('.pump-card');
            
            // Show loading state
            const originalText = button.text();
            button.html('<span class="loading"></span>');
            button.prop('disabled', true);

            $.post('../Hidroponik/control_pump.php', {
                pump: pump,
                action: 'toggle'
            }, function(response) {
                if (response.success) {
                    if (response.status) {
                        card.removeClass('pump-off').addClass('pump-on');
                        button.text('MATIKAN');
                        UserDashboard.showToast('Pompa berhasil dinyalakan', 'success');
                    } else {
                        card.removeClass('pump-on').addClass('pump-off');
                        button.text('NYALAKAN');
                        UserDashboard.showToast('Pompa berhasil dimatikan', 'success');
                    }
                } else {
                    UserDashboard.showToast('Gagal mengontrol pompa: ' + response.message, 'error');
                    button.text(originalText);
                }
            }, 'json').fail(function() {
                UserDashboard.showToast('Terjadi kesalahan saat mengontrol pompa', 'error');
                button.text(originalText);
            }).always(function() {
                button.prop('disabled', false);
            });
        });
    }

    // Modal profil
    initProfileModal() {
        $('#viewProfileBtn').on('click', function() {
            $('#userProfileModal').modal('show');
        });
    }

    // Auto refresh data
    initAutoRefresh() {
        // Refresh status pompa setiap 10 detik
        setInterval(() => {
            this.refreshPumpStatus();
        }, 10000);

        // Refresh riwayat setiap 30 detik
        setInterval(() => {
            this.refreshRecentHistory();
        }, 30000);
    }

    refreshPumpStatus() {
        $.get('../Hidroponik/get_pump_status.php', function(data) {
            if (data.success) {
                $('.pump-card').each(function() {
                    const card = $(this);
                    const pump = card.find('.toggle-pump').data('pump');
                    const button = card.find('.toggle-pump');
                    
                    if (data.status[pump]) {
                        card.removeClass('pump-off').addClass('pump-on');
                        button.text('MATIKAN');
                    } else {
                        card.removeClass('pump-on').addClass('pump-off');
                        button.text('NYALAKAN');
                    }
                });
            }
        }, 'json');
    }

    refreshRecentHistory() {
        // Implement refresh history jika diperlukan
        console.log('Refreshing history...');
    }

    // Utility method untuk show toast
    static showToast(message, type = 'info') {
        // Create toast container jika belum ada
        let toastContainer = $('#toastContainer');
        if (toastContainer.length === 0) {
            toastContainer = $('<div id="toastContainer" class="toast-container position-fixed top-0 end-0 p-3"></div>');
            $('body').append(toastContainer);
        }

        const toastId = 'toast-' + Date.now();
        const toastHtml = `
            <div id="${toastId}" class="toast align-items-center text-white bg-${type === 'error' ? 'danger' : type} border-0" role="alert">
                <div class="d-flex">
                    <div class="toast-body">${message}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `;
        
        toastContainer.append(toastHtml);
        
        const toastElement = $('#' + toastId);
        const toast = new bootstrap.Toast(toastElement[0]);
        toast.show();
        
        // Remove toast after it's hidden
        toastElement.on('hidden.bs.toast', function() {
            $(this).remove();
        });
    }
}

// Initialize when document is ready
$(document).ready(function() {
    window.userDashboard = new UserDashboard();
    
    // Handle session timeout
    let idleTime = 0;
    const idleInterval = setInterval(timerIncrement, 60000); // 1 minute
    
    function timerIncrement() {
        idleTime++;
        if (idleTime > 29) { // 30 minutes
            window.location.href = '../Login.php?timeout=1';
        }
    }
    
    // Reset idle time on user activity
    $(this).on('mousemove keypress click scroll', function() {
        idleTime = 0;
    });
});

//user_jadwal
// User Jadwal JavaScript - Updated Colors
class UserJadwal {
    constructor() {
        this.init();
    }

    init() {
        this.initEventListeners();
        this.initToasts();
        this.initCardAnimations();
        this.setupAutoHideAlerts();
        this.initFormEnhancements();
    }

    initEventListeners() {
        // Form validation
        const form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', (e) => this.validateForm(e));
        }

        // Real-time validation
        const waktuMulai = document.getElementById('waktu_mulai');
        const waktuSelesai = document.getElementById('waktu_selesai');
        
        if (waktuMulai && waktuSelesai) {
            waktuMulai.addEventListener('change', () => this.validateTime());
            waktuSelesai.addEventListener('change', () => this.validateTime());
        }

        // Delete modal
        const deleteModal = document.getElementById('deleteModal');
        if (deleteModal) {
            deleteModal.addEventListener('show.bs.modal', (e) => this.handleDeleteModal(e));
        }
    }

    validateTime() {
        const waktuMulai = document.getElementById('waktu_mulai').value;
        const waktuSelesai = document.getElementById('waktu_selesai').value;
        const waktuSelesaiElement = document.getElementById('waktu_selesai');

        if (waktuMulai && waktuSelesai && waktuMulai >= waktuSelesai) {
            waktuSelesaiElement.style.borderColor = '#dc3545';
            waktuSelesaiElement.style.boxShadow = '0 0 0 0.2rem rgba(220,53,69,0.25)';
            return false;
        } else {
            waktuSelesaiElement.style.borderColor = '#28a745';
            waktuSelesaiElement.style.boxShadow = '0 0 0 0.2rem rgba(40,167,69,0.25)';
            return true;
        }
    }

    validateForm(e) {
        const waktuMulai = document.getElementById('waktu_mulai').value;
        const waktuSelesai = document.getElementById('waktu_selesai').value;

        if (waktuMulai && waktuSelesai && waktuMulai >= waktuSelesai) {
            e.preventDefault();
            this.showCustomToast('error', '⏰ Waktu selesai harus setelah waktu mulai.');
            return false;
        }

        const namaPompa = document.getElementById('nama_pompa').value;
        const hari = document.getElementById('hari').value;

        if (!namaPompa || !hari || !waktuMulai || !waktuSelesai) {
            e.preventDefault();
            this.showCustomToast('error', '⚠️ Semua field harus diisi.');
            return false;
        }

        return true;
    }

    handleDeleteModal(e) {
        const button = e.relatedTarget;
        const scheduleId = button.getAttribute('data-schedule-id');
        const scheduleName = button.getAttribute('data-schedule-name');
        
        const scheduleNameElement = document.getElementById('scheduleName');
        const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
        
        if (scheduleNameElement && confirmDeleteBtn) {
            scheduleNameElement.textContent = scheduleName;
            confirmDeleteBtn.href = 'User_Jadwal.php?hapus=' + scheduleId;
        }
    }

    initFormEnhancements() {
        // Add focus styles to form elements
        const formControls = document.querySelectorAll('.form-control');
        formControls.forEach(control => {
            control.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            control.addEventListener('blur', function() {
                if (!this.value) {
                    this.parentElement.classList.remove('focused');
                }
            });
        });
    }

    initToasts() {
        // Auto-show existing toasts from PHP
        const toasts = document.querySelectorAll('.toast');
        toasts.forEach(toast => {
            this.showToast(toast);
        });
    }

    showToast(toastElement) {
        const toast = new bootstrap.Toast(toastElement, {
            delay: 5000
        });
        
        // Add progress bar
        const progressBar = document.createElement('div');
        progressBar.className = 'toast-progress';
        const progressInner = document.createElement('div');
        progressInner.className = 'toast-progress-bar';
        progressBar.appendChild(progressInner);
        toastElement.appendChild(progressBar);
        
        // Animate progress bar
        let width = 100;
        const interval = setInterval(() => {
            if (width <= 0) {
                clearInterval(interval);
            } else {
                width -= (100 / (5000 / 100));
                progressInner.style.width = width + '%';
            }
        }, 100);
        
        toast.show();
        
        // Remove toast after it's hidden
        toastElement.addEventListener('hidden.bs.toast', () => {
            toastElement.remove();
        });
    }

    showCustomToast(type, message, title = '') {
        const toastContainer = document.querySelector('.toast-container');
        if (!toastContainer) return;

        const icons = {
            success: 'fas fa-check-circle',
            error: 'fas fa-exclamation-triangle',
            warning: 'fas fa-exclamation-circle',
            info: 'fas fa-info-circle'
        };

        const bgClass = `toast-${type}`;
        const icon = icons[type] || icons.info;
        
        const toastHTML = `
            <div class="toast align-items-center ${bgClass} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="${icon} me-2"></i>
                        ${title ? `<strong>${title}</strong><br>` : ''}
                        ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        `;
        
        toastContainer.insertAdjacentHTML('beforeend', toastHTML);
        const newToast = toastContainer.lastElementChild;
        this.showToast(newToast);
    }

    initCardAnimations() {
        const cards = document.querySelectorAll('.card');
        cards.forEach(card => {
            card.addEventListener('mouseenter', () => {
                card.style.transform = 'translateY(-5px)';
                card.style.boxShadow = '0 8px 25px rgba(0,0,0,0.15)';
            });
            
            card.addEventListener('mouseleave', () => {
                card.style.transform = 'translateY(0)';
                card.style.boxShadow = '0 4px 15px rgba(0,0,0,0.1)';
            });
        });
    }

    setupAutoHideAlerts() {
        // Auto-hide Bootstrap alerts setelah 5 detik
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    }
}

// Initialize when document is ready
document.addEventListener('DOMContentLoaded', function() {
    window.userJadwal = new UserJadwal();
});

// Global function untuk memanggil dari HTML jika diperlukan
function showConfirmDelete(scheduleId, scheduleName) {
    if (window.userJadwal && window.userJadwal.showConfirmModal) {
        window.userJadwal.showConfirmModal(
            'Konfirmasi Hapus Jadwal',
            `Apakah Anda yakin ingin menghapus jadwal:<br><strong>"${scheduleName}"</strong>?`,
            function() {
                window.location.href = 'User_Jadwal.php?hapus=' + scheduleId;
            }
        );
    } else {
        // Fallback ke modal Bootstrap default
        const scheduleNameElement = document.getElementById('scheduleName');
        const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
        
        if (scheduleNameElement && confirmDeleteBtn) {
            scheduleNameElement.textContent = scheduleName;
            confirmDeleteBtn.href = 'User_Jadwal.php?hapus=' + scheduleId;
            
            const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
            modal.show();
        }
    }
}

/*User_riwayat*/
// Export Handler JavaScript
class ExportHandler {
    constructor() {
        this.init();
    }

    init() {
        this.initExportModal();
        this.initTooltips();
    }

    initExportModal() {
        // Handle export modal
        $('#btnExportModal').on('click', () => {
            this.showExportModal();
        });
        
        // Handle confirm export
        $('#confirmExportBtn').on('click', () => {
            this.confirmExport();
        });
    }

    showExportModal() {
        // Update modal content with current filter info
        const bulan = $('#bulan').val();
        const pompa = $('#pompa').val();
        const dataCount = parseInt($('#exportDataCount').text()) || 0;
        
        // Update data count
        $('#exportDataCount').text(dataCount + ' records');
        
        // Update time range
        if (bulan) {
            const bulanDate = new Date(bulan + '-01');
            const bulanText = bulanDate.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
            $('#exportTimeRange').text('Bulan ' + bulanText);
        } else {
            $('#exportTimeRange').text('Semua Waktu');
        }
        
        // Update pump type
        if (pompa) {
            const pompaText = $('#pompa option:selected').text();
            $('#exportPumpType').text(pompaText);
        } else {
            $('#exportPumpType').text('Semua Pompa');
        }
        
        // Update export time
        $('#exportTime').text(new Date().toLocaleString('id-ID'));
        
        // Show modal
        $('#exportConfirmModal').modal('show');
    }

    confirmExport() {
        const bulan = $('#bulan').val();
        const pompa = $('#pompa').val();
        
        // Build export URL with current filters
        let exportUrl = 'User_Riwayat.php?export=1';
        
        if (bulan) {
            exportUrl += '&bulan=' + encodeURIComponent(bulan);
        }
        
        if (pompa) {
            exportUrl += '&pompa=' + encodeURIComponent(pompa);
        }
        
        // Close modal
        $('#exportConfirmModal').modal('hide');
        
        // Show loading state
        this.setExportButtonLoading(true);
        
        // Redirect to export URL after short delay to show loading state
        setTimeout(() => {
            window.location.href = exportUrl;
            
            // Reset button state after redirect (though page will change)
            setTimeout(() => {
                this.setExportButtonLoading(false);
            }, 2000);
        }, 500);
    }

    setExportButtonLoading(loading) {
        const button = $('#confirmExportBtn');
        if (loading) {
            button.html('<span class="spinner-border spinner-border-sm me-2"></span> Mengunduh...');
            button.prop('disabled', true);
        } else {
            button.html('<i class="fas fa-download me-2"></i>Download Excel');
            button.prop('disabled', false);
        }
    }

    initTooltips() {
        // Initialize Bootstrap tooltips
        $('[data-bs-toggle="tooltip"]').tooltip();
    }

    // Utility method to show success toast
    showSuccessToast(message = 'Data berhasil di-export!') {
        const toastHtml = `
            <div class="toast export-success-toast align-items-center text-white border-0 position-fixed top-0 end-0 m-3" role="alert">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas fa-check-circle me-2"></i>${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `;
        $('body').append(toastHtml);
        const toast = new bootstrap.Toast($('.export-success-toast')[0]);
        toast.show();
        
        // Remove toast after hidden
        $('.export-success-toast').on('hidden.bs.toast', function() {
            $(this).remove();
        });
    }
}

/*User_Edit*/
// Profile Modal JavaScript
class ProfileModal {
    constructor() {
        this.init();
    }

    init() {
        this.initProfileModal();
        this.initProfileImagePreview();
    }

    initProfileModal() {
        // Handle view profile button in dropdown
        $(document).on('click', '#viewProfileBtn', function(e) {
            e.preventDefault();
            $('#userProfileModal').modal('show');
        });

        // Also make the profile picture in header clickable
        $(document).on('click', '.profile-pic', function(e) {
            // Prevent default dropdown behavior if we want the modal instead
            // Let the dropdown work normally for now
        });
    }

    initProfileImagePreview() {
        // Image preview for profile edit form
        $(document).on('change', '#foto', function(e) {
            const input = this;
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#photoPreview').attr('src', e.target.result);
                }
                reader.readAsDataURL(input.files[0]);
            }
        });

        // Form validation for profile edit
        $(document).on('submit', 'form[action*="User_Profil.php"]', function(e) {
            const fileInput = document.getElementById('foto');
            if (fileInput && fileInput.files.length > 0) {
                const fileSize = fileInput.files[0].size / 1024 / 1024; // MB
                if (fileSize > 2) {
                    e.preventDefault();
                    ProfileModal.showToast('Ukuran file maksimal 2MB.', 'error');
                    return false;
                }
            }
            return true;
        });
    }

    // Utility method to show toast messages
    static showToast(message, type = 'info') {
        // Create toast container if not exists
        let toastContainer = $('#toastContainer');
        if (toastContainer.length === 0) {
            toastContainer = $('<div id="toastContainer" class="toast-container position-fixed top-0 end-0 p-3"></div>');
            $('body').append(toastContainer);
        }

        const toastId = 'toast-' + Date.now();
        const bgClass = type === 'error' ? 'bg-danger' : type === 'success' ? 'bg-success' : 'bg-info';
        
        const toastHtml = `
            <div id="${toastId}" class="toast align-items-center text-white ${bgClass} border-0" role="alert">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas ${type === 'error' ? 'fa-exclamation-triangle' : type === 'success' ? 'fa-check-circle' : 'fa-info-circle'} me-2"></i>
                        ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `;
        
        toastContainer.append(toastHtml);
        
        const toastElement = $('#' + toastId);
        const toast = new bootstrap.Toast(toastElement[0]);
        toast.show();
        
        // Remove toast after it's hidden
        toastElement.on('hidden.bs.toast', function() {
            $(this).remove();
        });
    }
}

// Initialize when document is ready
$(document).ready(function() {
    window.profileModal = new ProfileModal();
    
    // Handle success messages from profile update
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('update') === 'success') {
        setTimeout(() => {
            ProfileModal.showToast('Profil berhasil diperbarui!', 'success');
        }, 500);
    }
});

// Perbaikan untuk modal backdrop yang tidak hilang
document.addEventListener('DOMContentLoaded', function() {
    // Handler untuk modal user profile
    const viewProfileBtn = document.getElementById('viewProfileBtn');
    const userProfileModal = document.getElementById('userProfileModal');
    
    if (viewProfileBtn && userProfileModal) {
        viewProfileBtn.addEventListener('click', function() {
            const modal = new bootstrap.Modal(userProfileModal);
            modal.show();
        });
    }

    // Fix untuk modal backdrop yang tidak hilang
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('hidden.bs.modal', function() {
            // Hapus backdrop manual jika diperlukan
            const backdrops = document.querySelectorAll('.modal-backdrop');
            backdrops.forEach(backdrop => {
                backdrop.remove();
            });
            // Hapus class dari body
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
        });
    });

    // Prevent multiple backdrops
    document.addEventListener('show.bs.modal', function() {
        const existingBackdrops = document.querySelectorAll('.modal-backdrop');
        if (existingBackdrops.length > 1) {
            existingBackdrops.forEach((backdrop, index) => {
                if (index > 0) backdrop.remove();
            });
        }
    });
});

// Fungsi untuk memaksa menutup semua modal
function forceCloseModals() {
    // Tutup semua modal Bootstrap
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        const bsModal = bootstrap.Modal.getInstance(modal);
        if (bsModal) {
            bsModal.hide();
        } else {
            // Fallback jika instance tidak ditemukan
            modal.style.display = 'none';
        }
    });
    
    // Hapus semua backdrop
    const backdrops = document.querySelectorAll('.modal-backdrop');
    backdrops.forEach(backdrop => {
        backdrop.remove();
    });
    
    // Reset body
    document.body.classList.remove('modal-open');
    document.body.style.overflow = '';
    document.body.style.paddingRight = '';
}

// Tambahkan event listener untuk escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        forceCloseModals();
    }
});

// Juga tutup modal ketika klik outside
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        forceCloseModals();
    }
});

// Fix untuk modal yang stuck saat page load
document.addEventListener('DOMContentLoaded', function() {
    // Bersihkan modal yang mungkin tertinggal
    forceCloseModals();
});