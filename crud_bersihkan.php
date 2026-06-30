<?php
// crud_bersihkan.php
ob_start();
session_start();
require_once 'koneksi.php';

// Proteksi halaman
if (!isset($_SESSION['user_id'])) {
    header("Location: auth_login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Hapus seluruh tugas selesai milik user yang aktif
    $stmt = $conn->prepare("DELETE FROM todos WHERE user_id = :user_id AND status = 'completed'");
    $stmt->execute([':user_id' => $user_id]);
} catch (PDOException $e) {
    die("Gagal membersihkan daftar tugas selesai: " . $e->getMessage());
}

// Redirect kembali ke halaman asal atau default ke index.php
$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
if (empty($host) || strpos($referer, 'http') !== 0 || strpos($referer, $host) === false) {
    $referer = 'index.php';
}

ob_end_clean();
header("Location: " . $referer);
exit;
