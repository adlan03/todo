<?php
// crud_hapus.php
ob_start();
session_start();
require_once 'koneksi.php';

// Proteksi halaman
if (!isset($_SESSION['user_id'])) {
    header("Location: auth_login.php");
    exit;
}

if (isset($_GET['id'])) {
    $todo_id = intval($_GET['id']);
    $user_id = $_SESSION['user_id'];
    
    try {
        // Hapus tugas hanya jika tugas tersebut milik user yang aktif
        $stmt = $conn->prepare("DELETE FROM todos WHERE id = :id AND user_id = :user_id");
        $stmt->execute([
            ':id' => $todo_id,
            ':user_id' => $user_id
        ]);
    } catch (PDOException $e) {
        die("Gagal menghapus tugas: " . $e->getMessage());
    }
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
