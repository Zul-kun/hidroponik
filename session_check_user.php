<?php
// session_check_user.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session timeout duration (30 minutes)
$timeout_duration = 1800;

// Check if user is logged in
if (!isset($_SESSION['Email']) && !isset($_COOKIE['user_email'])) {
    header("Location: ../index.php");
    exit();
}

// Check session timeout
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $timeout_duration)) {
    session_unset();
    session_destroy();
    header("Location: ../index.php?timeout=1");
    exit();
}

// Update last activity time
$_SESSION['LAST_ACTIVITY'] = time();

// If user logged in via cookie, set session
if (isset($_COOKIE['user_email']) && !isset($_SESSION['Email'])) {
    require_once '../koneksi.php';

    $email = $_COOKIE['user_email'];
    $remember_token = $_COOKIE['remember_token'] ?? '';

    $stmt = $conn->prepare("SELECT * FROM user_login WHERE Email = ? AND remember_token = ? AND token_expiry > NOW()");
    $stmt->bind_param("ss", $email, $remember_token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $_SESSION['Email'] = $user['Email'];
        $_SESSION['Role'] = $user['Role'];
        $_SESSION['Id_User'] = $user['Id_User'];
        $_SESSION['Id_Pengguna'] = $user['Id_Pengguna'];
        $_SESSION['LAST_ACTIVITY'] = time();

        // Debug log
        error_log("Session set from cookie: Id_User=" . $user['Id_User']);
    } else {
        // Invalid remember token, redirect to login
        setcookie('user_email', '', time() - 3600, "/");
        setcookie('remember_token', '', time() - 3600, "/");
        header("Location: ../index.php");
        exit();
    }
    $stmt->close();
    $conn->close();
} else {
    // Debug: Check if session has Id_User
    if (!isset($_SESSION['Id_User']) && isset($_SESSION['Email'])) {
        error_log("Session has Email but no Id_User: " . $_SESSION['Email']);
    }
}

// Check if user has access to user pages
if (!isset($_SESSION['Role']) || $_SESSION['Role'] != '2') {
    header("Location: ../Page/Admin_index.php");
    exit();
}

// Pastikan Id_User ada di session
if (!isset($_SESSION['Id_User']) && isset($_SESSION['Email'])) {
    require_once '../koneksi.php';

    $email = $_SESSION['Email'];
    $stmt = $conn->prepare("SELECT Id_User, Id_Pengguna FROM user_login WHERE Email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $_SESSION['Id_User'] = $user['Id_User'];
        $_SESSION['Id_Pengguna'] = $user['Id_Pengguna'];
        error_log("Id_User set from database lookup: " . $user['Id_User']);
    }
    $stmt->close();
    $conn->close();
}

// Ambil data user untuk header
require_once '../koneksi.php';
if (isset($_SESSION['Id_User']) && empty($_SESSION['user_data'])) {
    $user_id = $_SESSION['Id_User'];
    $stmt = $conn->prepare("SELECT ul.*, dp.Nama_Pengguna, dp.Foto 
                           FROM user_login ul 
                           LEFT JOIN data_pengguna dp ON ul.Id_Pengguna = dp.Id_Pengguna 
                           WHERE ul.Id_User = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['user_data'] = $result->fetch_assoc();
    }
    $stmt->close();
}

// Fallback jika user_data tidak ada
if (!isset($_SESSION['user_data'])) {
    $_SESSION['user_data'] = [
        'Nama_Pengguna' => 'User',
        'Email' => $_SESSION['Email'] ?? '',
        'Foto' => ''
    ];
}

// Final check - jika masih tidak ada Id_User, redirect ke login
if (!isset($_SESSION['Id_User'])) {
    error_log("CRITICAL: No Id_User in session after all checks");
    header("Location: ../index.php?error=no_user_id");
    exit();
}
