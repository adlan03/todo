<?php
// auth_proses.php
session_start();
require_once 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: auth_login.php");
    exit;
}

$username = isset($_POST['username']) ? trim($_POST['username']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

// 1. Kondisi Kosong
if ($username === '' || $password === '') {
    $_SESSION['error'] = "Username dan Password tidak boleh kosong!";
    header("Location: auth_login.php");
    exit;
}

// 2. Validasi Format Password
$has_uppercase = preg_match('/[A-Z]/', $password);
$is_password_format_valid = (strlen($password) >= 8 && $has_uppercase);

try {
    // Cari user di database
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch();

    if (!$user) {
        // Username salah / tidak ditemukan
        if (!$is_password_format_valid) {
            // Jika format password salah, tampilkan error format password terlebih dahulu
            $_SESSION['error'] = "Password minimal 8 karakter dan harus mengandung huruf besar!";
        } else {
            // Jika format password benar, tampilkan username salah
            $_SESSION['error'] = "Username salah atau tidak ditemukan!";
        }
        header("Location: auth_login.php");
        exit;
    } else {
        // Username benar, cek password
        if (password_verify($password, $user['password'])) {
            // Login berhasil
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            header("Location: index.php");
            exit;
        } else {
            // Username benar, password salah
            $_SESSION['error'] = "Password yang Anda masukkan salah!";
            header("Location: auth_login.php");
            exit;
        }
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Terjadi kesalahan sistem: " . $e->getMessage();
    header("Location: auth_login.php");
    exit;
}
