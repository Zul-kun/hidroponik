<?php
// File: Hidroponik/ApiKontrolPompaArduino.php
// API khusus untuk Arduino ESP8266

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

// Fix path koneksi database
$koneksi_path = __DIR__ . '/../koneksi.php';
if (!file_exists($koneksi_path)) {
    $koneksi_path = dirname(__DIR__) . '/koneksi.php';
}

if (!file_exists($koneksi_path)) {
    echo json_encode([
        'success' => false,
        'message' => 'File koneksi tidak ditemukan: ' . $koneksi_path
    ]);
    exit();
}

require_once $koneksi_path;

$device_token = $_POST['device_token'] ?? '';
$request_method = $_SERVER['REQUEST_METHOD'];

// Untuk debugging, terima GET request juga
if ($request_method === 'GET') {
    $device_token = $_GET['device_token'] ?? '';
}

if ($device_token !== 'hidroponik_device_001') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid device token: ' . $device_token,
        'received_token' => $device_token
    ]);
    exit();
}

try {
    // Test koneksi database
    if ($conn->connect_error) {
        throw new Exception("Koneksi database gagal: " . $conn->connect_error);
    }

    // Ambil status pompa dari database
    $query = "SELECT nama_pompa, status FROM manual_kontrol WHERE aktif = 1";
    $result = $conn->query($query);

    if (!$result) {
        throw new Exception("Query database gagal: " . $conn->error);
    }

    $pumpData = [];
    while ($row = $result->fetch_assoc()) {
        $pumpData[$row['nama_pompa']] = [
            'status' => (int)$row['status']
        ];
    }

    // Pastikan semua pompa ada (default OFF jika tidak ada di database)
    $defaultPumps = ['pompa_hidroponik', 'pompa_ikan', 'pompa_tanaman'];
    foreach ($defaultPumps as $pump) {
        if (!isset($pumpData[$pump])) {
            // Insert pompa yang belum ada dengan status OFF
            $insertQuery = "INSERT INTO manual_kontrol (nama_pompa, status, aktif) VALUES (?, 0, 1)
                           ON DUPLICATE KEY UPDATE aktif = 1";
            $stmt = $conn->prepare($insertQuery);
            if ($stmt) {
                $stmt->bind_param("s", $pump);
                $stmt->execute();
                $stmt->close();
            }

            $pumpData[$pump] = ['status' => 0];
        }
    }

    // Response untuk Arduino
    echo json_encode([
        'success' => true,
        'data' => $pumpData,
        'timestamp' => date('Y-m-d H:i:s'),
        'total_pumps' => count($pumpData)
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

$conn->close();
