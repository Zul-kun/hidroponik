<?php
// File: Hidroponik/GetJadwalArduino.php
// API khusus untuk Arduino mengambil jadwal pompa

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
    // Coba path alternatif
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

// Validasi device token dari Arduino
$device_token = $_POST['device_token'] ?? '';

// Juga terima GET request untuk testing
if (empty($device_token) && isset($_GET['device_token'])) {
    $device_token = $_GET['device_token'];
}

if ($device_token !== 'hidroponik_device_001') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid device token',
        'received_token' => $device_token
    ]);
    exit();
}

try {
    // Test koneksi database
    if ($conn->connect_error) {
        throw new Exception("Koneksi database gagal: " . $conn->connect_error);
    }

    // Ambil semua jadwal yang aktif
    $query = "SELECT nama_pompa, waktu_mulai, waktu_selesai, hari, status
              FROM jadwal_pompa
              WHERE status = 'aktif'
              ORDER BY
                FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu', 'Setiap Hari'),
                waktu_mulai";

    $result = $conn->query($query);

    if (!$result) {
        throw new Exception("Query database gagal: " . $conn->error);
    }

    $schedules = [];

    while ($row = $result->fetch_assoc()) {
        $schedules[] = [
            'nama_pompa' => $row['nama_pompa'],
            'waktu_mulai' => $row['waktu_mulai'],
            'waktu_selesai' => $row['waktu_selesai'],
            'hari' => $row['hari'],
            'status' => $row['status']
        ];
    }

    // Response untuk Arduino
    echo json_encode([
        'success' => true,
        'data' => $schedules,
        'total' => count($schedules),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

$conn->close();
