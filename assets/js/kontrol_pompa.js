// File: assets/js/kotrol_pompa.js
class PompaController {
    constructor() {
        this.isProcessing = false;
        this.initializeEventListeners();
        this.startStatusPolling();
    }

    initializeEventListeners() {
        $(document).on('click', '.toggle-pump', (e) => {
            if (this.isProcessing) return;
            this.togglePump(e.target);
        });
    }

    togglePump(button) {
        if (this.isProcessing) return;
        
        const $button = $(button);
        const pump = $button.data('pump');
        const $card = $button.closest('.pump-card');

        this.isProcessing = true;
        $button.prop('disabled', true);
        $button.html('<i class="fas fa-spinner fa-spin"></i>');

        console.log(`Mengontrol pompa: ${pump}`);

        $.ajax({
            url: '../Page/ApiKontrolPompaweb.php',
            type: 'POST',
            data: { pump: pump },
            dataType: 'json',
            timeout: 5000,
            success: (response) => {
                if (response.success) {
                    this.updateUI($card, $button, response.status);
                    this.showToast('success', 
                        `Pompa ${this.getPumpName(pump)} berhasil ${response.status ? 'dinyalakan' : 'dimatikan'}`
                    );
                    
                    // Update semua status pompa
                    if (response.all_pumps) {
                        this.updateAllPumpCards(response.all_pumps);
                    }
                } else {
                    this.showToast('error', response.message || 'Gagal mengubah status pompa');
                    this.resetButton($button);
                }
            },
            error: (xhr, status, error) => {
                console.error('AJAX Error:', error);
                let message = 'Terjadi kesalahan koneksi ke server';
                if (status === 'timeout') {
                    message = 'Timeout - server tidak merespons';
                }
                this.showToast('error', message);
                this.resetButton($button);
            },
            complete: () => {
                this.isProcessing = false;
            }
        });
    }

    updateUI($card, $button, status) {
        if (status === 1) {
            $card.removeClass('pump-off').addClass('pump-on');
            $button.html('<i class="fas fa-power-off me-1"></i> MATIKAN');
        } else {
            $card.removeClass('pump-on').addClass('pump-off');
            $button.html('<i class="fas fa-power-off me-1"></i> NYALAKAN');
        }
        $button.prop('disabled', false);
    }

    updateAllPumpCards(pumpData) {
        Object.keys(pumpData).forEach(pumpKey => {
            const status = pumpData[pumpKey];
            const $card = $(`.toggle-pump[data-pump="${pumpKey}"]`).closest('.pump-card');
            const $button = $card.find('.toggle-pump');
            
            if (status === 1) {
                $card.removeClass('pump-off').addClass('pump-on');
                $button.html('<i class="fas fa-power-off me-1"></i> MATIKAN');
            } else {
                $card.removeClass('pump-on').addClass('pump-off');
                $button.html('<i class="fas fa-power-off me-1"></i> NYALAKAN');
            }
            $button.prop('disabled', false);
        });
    }

    resetButton($button) {
        $button.prop('disabled', false);
        const $card = $button.closest('.pump-card');
        if ($card.hasClass('pump-on')) {
            $button.html('<i class="fas fa-power-off me-1"></i> MATIKAN');
        } else {
            $button.html('<i class="fas fa-power-off me-1"></i> NYALAKAN');
        }
    }

    getPumpName(pumpKey) {
        const pumpNames = {
            'pompa_hidroponik': 'Hidroponik',
            'pompa_ikan': 'Ikan', 
            'pompa_tanaman': 'Tanaman'
        };
        return pumpNames[pumpKey] || pumpKey;
    }

    showToast(type, message) {
        const toastClass = type === 'success' ? 'bg-success' : 'bg-danger';
        const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';

        const toast = `
            <div class="toast align-items-center text-white ${toastClass} border-0" role="alert">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas ${icon} me-2"></i>${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `;

        $('.toast-container').append(toast);
        const $toast = $('.toast-container .toast:last');
        
        const bsToast = new bootstrap.Toast($toast[0], {
            autohide: true,
            delay: 3000
        });
        bsToast.show();

        $toast.on('hidden.bs.toast', function() {
            $(this).remove();
        });
    }

    startStatusPolling() {
        // Update status setiap 10 detik
        setInterval(() => {
            this.updateAllPumpStatus();
        }, 10000);
    }

    updateAllPumpStatus() {
        $.ajax({
            url: '../Page/GetPumpStatus.php',
            type: 'GET',
            dataType: 'json',
            success: (response) => {
                if (response.success) {
                    this.updatePumpCards(response.data);
                }
            },
            error: (xhr, status, error) => {
                console.error('Status update error:', error);
            }
        });
    }

    updatePumpCards(pumpData) {
        Object.keys(pumpData).forEach(pumpKey => {
            const status = pumpData[pumpKey].status;
            const $card = $(`.toggle-pump[data-pump="${pumpKey}"]`).closest('.pump-card');
            const $button = $card.find('.toggle-pump');
            
            if (status === 1) {
                $card.removeClass('pump-off').addClass('pump-on');
                $button.html('<i class="fas fa-power-off me-1"></i> MATIKAN');
            } else {
                $card.removeClass('pump-on').addClass('pump-off');
                $button.html('<i class="fas fa-power-off me-1"></i> NYALAKAN');
            }
        });
    }
}

// Initialize when document is ready
$(document).ready(function() {
    new PompaController();
});