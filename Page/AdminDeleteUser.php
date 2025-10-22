<?php
session_start();
require '../koneksi.php'; // Sertakan koneksi database Anda

// Ambil input JSON
$data = json_decode(file_get_contents("php://input"), true);
$email = $data['email'];

// Siapkan pernyataan SQL untuk menghapus pengguna
$query = "DELETE ul, dp FROM user_login ul JOIN data_pengguna dp ON ul.Id_Pengguna = dp.Id_Pengguna WHERE ul.Email = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $email);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menghapus pengguna.']);
}

$stmt->close();
$conn->close();
