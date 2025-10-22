<?php
// File: koneksi.php (di root website)
$host = "localhost";
$username = "root";
$password = "";
$database = "db_hidroponik";

// Membuat koneksi
$conn = new mysqli($host, $username, $password, $database);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// Set charset to utf8
$conn->set_charset("utf8mb4");

// Fungsi untuk log sistem
if (!function_exists('log_sistem')) {
    function log_sistem($level, $pesan, $id_pengguna = null, $context = null)
    {
        global $conn;

        $context_json = $context ? json_encode($context, JSON_UNESCAPED_UNICODE) : null;

        $stmt = $conn->prepare("INSERT INTO sistem_log (level, pesan, id_pengguna, context) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $level, $pesan, $id_pengguna, $context_json);

        if ($stmt->execute()) {
            return true;
        } else {
            error_log("Gagal menulis log: " . $stmt->error);
            return false;
        }
    }
}
