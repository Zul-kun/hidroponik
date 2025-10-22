<?php
// File: Page/GetPumpStatus.php
// API untuk mendapatkan status pompa terkini

session_start();
require '../koneksi.php';

header('Content-Type: application/json');

// Validasi login
if (!isset($_SESSION['Email'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

try {
    // Ambil status semua pompa
    $query = "SELECT nama_pompa, status FROM manual_kontrol WHERE aktif = 1";
    $result = $conn->query($query);

    $pumpData = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $pumpData[$row['nama_pompa']] = [
                'status' => (int)$row['status']
            ];
        }

        // Pastikan semua pompa ada (default OFF jika tidak ada)
        $defaultPumps = ['pompa_hidroponik', 'pompa_ikan', 'pompa_tanaman'];
        foreach ($defaultPumps as $pump) {
            if (!isset($pumpData[$pump])) {
                $pumpData[$pump] = ['status' => 0];
            }
        }

        echo json_encode([
            'success' => true,
            'data' => $pumpData,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } else {
        throw new Exception("Database query failed");
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
