<?php
// File: Page/ApiKontrolPompaweb.php
// API untuk kontrol pompa dari website

session_start();
require '../koneksi.php';

header('Content-Type: application/json');

// Validasi login
if (!isset($_SESSION['Email'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Hanya terima POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$pump = $_POST['pump'] ?? '';
$userId = $_SESSION['Id_User'];

// Validasi pompa
$allowedPumps = ['pompa_hidroponik', 'pompa_ikan', 'pompa_tanaman'];
if (!in_array($pump, $allowedPumps)) {
    echo json_encode(['success' => false, 'message' => 'Pompa tidak valid: ' . $pump]);
    exit();
}

try {
    // Debug log
    error_log("Kontrol Pompa - Pump: $pump, User: $userId");

    // Cek status saat ini
    $checkQuery = "SELECT status FROM manual_kontrol WHERE nama_pompa = ? AND aktif = 1";
    $stmt = $conn->prepare($checkQuery);
    $stmt->bind_param("s", $pump);
    $stmt->execute();
    $result = $stmt->get_result();

    $currentStatus = 0;
    if ($result->num_rows > 0) {
        $currentStatus = $result->fetch_assoc()['status'];
    }
    $stmt->close();

    // Toggle status
    $newStatus = $currentStatus ? 0 : 1;

    error_log("Status Pompa $pump - Sekarang: $currentStatus, Baru: $newStatus");

    // Update atau insert status pompa dengan ON DUPLICATE KEY
    $updateQuery = "INSERT INTO manual_kontrol (nama_pompa, status, aktif, diperbarui_oleh, updated_at) 
                    VALUES (?, ?, 1, ?, NOW()) 
                    ON DUPLICATE KEY UPDATE 
                    status = VALUES(status), 
                    aktif = VALUES(aktif), 
                    diperbarui_oleh = VALUES(diperbarui_oleh), 
                    updated_at = VALUES(updated_at)";

    $stmt = $conn->prepare($updateQuery);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("sis", $pump, $newStatus, $userId);

    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    $stmt->close();

    // Log ke riwayat
    $actionType = $newStatus ? 'manual_nyala' : 'manual_mati';
    $keterangan = $newStatus ? 'Pompa dinyalakan secara manual dari web' : 'Pompa dimatikan secara manual dari web';

    $logQuery = "INSERT INTO riwayat_operasi_pompa (nama_pompa, aksi, id_pengguna, keterangan, waktu)
                VALUES (?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($logQuery);
    $stmt->bind_param("ssss", $pump, $actionType, $userId, $keterangan);
    $stmt->execute();
    $stmt->close();

    // Log sistem
    if (function_exists('log_sistem')) {
        $pumpDisplay = ucfirst(str_replace('_', ' ', $pump));
        log_sistem('info', "$pumpDisplay " . ($newStatus ? 'dinyalakan' : 'dimatikan') . ' via web', $userId, [
            'pompa' => $pump,
            'status' => $newStatus ? 'ON' : 'OFF'
        ]);
    }

    // Ambil status semua pompa untuk konsistensi
    $checkAllQuery = "SELECT nama_pompa, status FROM manual_kontrol WHERE aktif = 1";
    $allResult = $conn->query($checkAllQuery);
    $allPumps = [];
    while ($row = $allResult->fetch_assoc()) {
        $allPumps[$row['nama_pompa']] = $row['status'];
    }

    echo json_encode([
        'success' => true,
        'status' => $newStatus,
        'message' => 'Status pompa berhasil diubah',
        'all_pumps' => $allPumps
    ]);
} catch (Exception $e) {
    error_log("Error in ApiKontrolPompaweb.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
