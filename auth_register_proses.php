<?php
// auth_register_proses.php
session_start();
require_once 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: auth_register.php");
    exit;
}

$nama = isset($_POST['nama']) ? trim($_POST['nama']) : '';
$username = isset($_POST['username']) ? trim($_POST['username']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

// Simpan data sementara agar tidak hilang saat redirect kembali jika ada error
$_SESSION['reg_nama'] = $nama;
$_SESSION['reg_username'] = $username;

// 1. Validasi Input Kosong
if ($nama === '' || $username === '' || $password === '' || $confirm_password === '') {
    $_SESSION['error'] = "Semua kolom input wajib diisi!";
    header("Location: auth_register.php");
    exit;
}

// 2. Validasi Kekuatan Password (Kombinasi Huruf Besar dan Karakter Khusus, Min 8 Karakter)
$has_uppercase = preg_match('/[A-Z]/', $password);
$has_special = preg_match('/[^a-zA-Z0-9]/', $password); // Karakter selain huruf dan angka (simbol)
$is_password_length_ok = (strlen($password) >= 8);

if (!$is_password_length_ok || !$has_uppercase || !$has_special) {
    $_SESSION['error'] = "Password minimal 8 karakter, serta harus mengandung kombinasi huruf besar dan karakter khusus/simbol!";
    header("Location: auth_register.php");
    exit;
}

// 3. Validasi Konfirmasi Password
if ($password !== $confirm_password) {
    $_SESSION['error'] = "Konfirmasi password tidak cocok!";
    header("Location: auth_register.php");
    exit;
}

try {
    // 4. Validasi Duplikasi Username
    $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE username = :username");
    $stmt->execute([':username' => $username]);
    $user_exists = $stmt->fetchColumn();

    if ($user_exists > 0) {
        $_SESSION['error'] = "Username sudah digunakan!";
        header("Location: auth_register.php");
        exit;
    }

    // 5. Proses Pendaftaran / Insert ke Database
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $insert_stmt = $conn->prepare("INSERT INTO users (username, nama, password) VALUES (:username, :nama, :password)");
    $insert_stmt->execute([
        ':username' => $username,
        ':nama' => $nama,
        ':password' => $hashed_password
    ]);

    // Hapus data sementara karena registrasi berhasil
    unset($_SESSION['reg_nama']);
    unset($_SESSION['reg_username']);

    $_SESSION['success'] = "Registrasi berhasil! Silakan masuk dengan akun baru Anda.";
    header("Location: auth_login.php");
    exit;

} catch (PDOException $e) {
    $_SESSION['error'] = "Terjadi kesalahan sistem: " . $e->getMessage();
    header("Location: auth_register.php");
    exit;
}
