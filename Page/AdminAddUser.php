<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require '../koneksi.php'; // Mengimpor file koneksi

// Ambil data dari POST request
$data = json_decode(file_get_contents('php://input'), true);

// Validasi input
$id_user = md5(time() . mt_rand(1, 1000000)); // Menggunakan hash unik sebagai ID
$id_pengguna = md5(time() . mt_rand(1, 1000000));
$email = trim($data['email'] ?? '');
$password = trim($data['password'] ?? '');
$nama = trim($data['nama'] ?? '');
$role = trim($data['role'] ?? '');
$jenisKelamin = trim($data['jenis_kelamin'] ?? '');
$tanggalLahir = trim($data['tanggal_lahir'] ?? '');

// Validasi email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Format email tidak valid!']);
    exit;
}

// Validasi password
if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password harus minimal 6 karakter!']);
    exit;
}

// Validasi nama hanya mengandung huruf dan spasi
if (!preg_match('/^[a-zA-Z\s]+$/', $nama)) {
    echo json_encode(['success' => false, 'message' => 'Nama hanya boleh mengandung huruf dan spasi!']);
    exit;
}

// Validasi format tanggal (DD/MM/YYYY)
if (!preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $tanggalLahir)) {
    echo json_encode(['success' => false, 'message' => 'Format tanggal harus DD/MM/YYYY!']);
    exit;
}

// Konversi format tanggal ke YYYY-MM-DD
$tanggalArray = explode('/', $tanggalLahir);
$tanggalLahir = "{$tanggalArray[2]}-{$tanggalArray[1]}-{$tanggalArray[0]}";

// Validasi format tanggal setelah konversi
$date = DateTime::createFromFormat('Y-m-d', $tanggalLahir);
if (!$date || $date->format('Y-m-d') !== $tanggalLahir) {
    echo json_encode(['success' => false, 'message' => 'Format tanggal lahir tidak valid!']);
    exit;
}

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Cek apakah email sudah ada
$cekEmail = $conn->prepare("SELECT Id_Pengguna FROM user_login WHERE Email = ?");
$cekEmail->bind_param("s", $email);
$cekEmail->execute();
$cekEmail->store_result();

if ($cekEmail->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Email sudah terdaftar']);
    exit;
}
$cekEmail->close();

// Mulai transaksi
$conn->begin_transaction();

try {
    // Tambahkan data ke tabel user_login
    $query1 = "INSERT INTO user_login (Id_user, Nama_Pengguna, Email, Password, Role, Id_Pengguna) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt1 = $conn->prepare($query1);
    $stmt1->bind_param("ssssss", $id_user, $nama, $email, $hashedPassword, $role, $id_pengguna);
    $stmt1->execute();

    // Tambahkan data ke tabel data_pengguna
    $query2 = "INSERT INTO data_pengguna (Id_Pengguna, Nama_Pengguna, Jenis_Kelamin, Tanggal_Lahir) VALUES (?, ?, ?, ?)";
    $stmt2 = $conn->prepare($query2);
    $stmt2->bind_param("ssss", $id_pengguna, $nama, $jenisKelamin, $tanggalLahir);
    $stmt2->execute();

    // Commit transaksi
    $conn->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Gagal menambahkan pengguna: ' . $e->getMessage()]);
}

$stmt1->close();
$stmt2->close();
$conn->close();
