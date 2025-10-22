<?php
session_start();
require '../koneksi.php'; // Koneksi ke database

if (!isset($_SESSION['Email'])) {
    $_SESSION['notif'] = ['type' => 'danger', 'message' => 'Silakan login terlebih dahulu.'];
    header("Location: ../Login.php");
    exit();
}

// Ambil data dari form
$id_pengguna = $_POST['id_pengguna'];
$nama = $_POST['nama'];
$jenis_kelamin = $_POST['jenis_kelamin'];
$tanggal_lahir = $_POST['tanggal_lahir'];
$uploadOk = 1;
$foto_nama = "";

// Ambil data pengguna sebelum diupdate
$query_select = "SELECT Foto FROM data_pengguna WHERE Id_Pengguna = ?";
$stmt_select = $conn->prepare($query_select);
$stmt_select->bind_param("i", $id_pengguna);
$stmt_select->execute();
$result = $stmt_select->get_result();
$user = $result->fetch_assoc();
$foto_lama = $user['Foto']; // Ambil foto lama dari database

// Cek apakah ada file yang diunggah
if (!empty($_FILES['foto']['name'])) {
    $target_dir = __DIR__ . "/../assets/img/uploads/"; // Gunakan path absolut

    // Pastikan folder tujuan ada
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $foto_nama = time() . "_" . basename($_FILES["foto"]["name"]); // Tambahkan timestamp agar unik
    $target_file = $target_dir . $foto_nama;
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

    // Validasi file
    $check = getimagesize($_FILES["foto"]["tmp_name"]);
    if ($check === false) {
        $_SESSION['notif'] = ['type' => 'danger', 'message' => 'File bukan gambar yang valid.'];
        header("Location: ../Page/Ubah_Profil_Admin.php");
        exit();
    }


    if (!in_array($imageFileType, ['jpg', 'jpeg', 'png'])) {
        $_SESSION['notif'] = ['type' => 'danger', 'message' => 'Format gambar tidak didukung. Gunakan JPG, JPEG atau PNG.'];
        header("Location: ../Page/Ubah_Profil_Admin.php");
        exit();
    }

    if ($_FILES["foto"]["size"] > 2 * 1024 * 1024) {
        $_SESSION['notif'] = ['type' => 'danger', 'message' => 'Ukuran gambar maksimal 2MB.'];
        header("Location: ../Page/Ubah_Profil_Admin.php");
        exit();
    }

    if ($uploadOk == 1) {
        if (!move_uploaded_file($_FILES["foto"]["tmp_name"], $target_file)) {
            $_SESSION['notif'] = ['type' => 'danger', 'message' => 'Terjadi kesalahan saat mengunggah gambar.'];
            header("Location: ../Page/Ubah_Profil_Admin.php");
            exit();
        } else {
            // Hapus foto lama jika ada
            if (!empty($foto_lama) && file_exists($target_dir . $foto_lama)) {
                unlink($target_dir . $foto_lama);
            }
        }
    }
}

// Mulai transaksi
$conn->begin_transaction();

try {
    // Update data user_login
    $query1 = "UPDATE user_login SET Nama_Pengguna=? WHERE Id_Pengguna=?";
    $stmt1 = $conn->prepare($query1);
    $stmt1->bind_param("si", $nama, $id_pengguna);
    $stmt1->execute();

    // Update data_pengguna
    if ($uploadOk == 1 && !empty($foto_nama)) {
        $query2 = "UPDATE data_pengguna SET Nama_Pengguna=?, Jenis_Kelamin=?, Tanggal_Lahir=?, Foto=? WHERE Id_Pengguna=?";
        $stmt2 = $conn->prepare($query2);
        $stmt2->bind_param("ssssi", $nama, $jenis_kelamin, $tanggal_lahir, $foto_nama, $id_pengguna);
    } else {
        //Proses update data yang tidak memperbarui foto
        $query2 = "UPDATE data_pengguna SET Nama_Pengguna=?, Jenis_Kelamin=?, Tanggal_Lahir=? WHERE Id_Pengguna=?";
        $stmt2 = $conn->prepare($query2);
        $stmt2->bind_param("sssi", $nama, $jenis_kelamin, $tanggal_lahir, $id_pengguna);
    }

    $stmt2->execute();
    $conn->commit();

    $_SESSION['notif'] = ['type' => 'success', 'message' => 'Profil berhasil diperbarui.'];
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['notif'] = ['type' => 'danger', 'message' => 'Gagal memperbarui profil.'];
}

header("Location: ../Page/Ubah_Profil_Admin.php");
exit();
