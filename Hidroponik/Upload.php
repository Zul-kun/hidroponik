<?php
include '../koneksi.php'; // Panggil file koneksi

// Set header konten menjadi application/json
header('Content-Type: application/json');

if (isset($_GET['distance'])) {
    $distance = $_GET['distance'];

    // Validasi input
    if (is_numeric($distance)) {
        // Menggunakan prepared statement untuk mencegah SQL injection
        $stmt = $conn->prepare("INSERT INTO sensor_ultrasonik (distance, waktu) VALUES (?, NOW())");

        if ($stmt) { // Periksa apakah prepared statement berhasil
            $stmt->bind_param("d", $distance); // "d" untuk double

            if ($stmt->execute()) {
                echo json_encode(array("message" => "Data berhasil disimpan!"));
            } else {
                echo json_encode(array("error" => "Error: " . $stmt->error));
            }

            $stmt->close();
        } else {
            echo json_encode(array("error" => "Error preparing statement: " . $conn->error));
        }
    } else {
        echo json_encode(array("error" => "Input tidak valid. Harap masukkan nilai numerik untuk jarak."));
    }
} else {
    echo json_encode(array("error" => "Tidak ada data dikirim"));
}

$conn->close();
