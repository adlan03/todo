<?php
// crud_tambah.php
ob_start(); // Buffer output untuk mencegah 'headers already sent'
session_start();
require_once 'koneksi.php';

// Proteksi halaman
if (!isset($_SESSION['user_id'])) {
    header("Location: auth_login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $task_name = isset($_POST['task_name']) ? trim($_POST['task_name']) : '';
    $user_id = $_SESSION['user_id'];

    $due_date = isset($_POST['due_date']) && trim($_POST['due_date']) !== '' ? trim($_POST['due_date']) : null;
    $priority = isset($_POST['priority']) ? trim($_POST['priority']) : 'low';
    if (!in_array($priority, ['low', 'medium', 'high'])) {
        $priority = 'low';
    }

    $tag = isset($_POST['tag']) ? trim($_POST['tag']) : null;
    if ($tag !== null) {
        $tag = ltrim($tag, '#');
        if ($tag === '') {
            $tag = null;
        }
    }

    if ($task_name !== '') {
        try {
            $stmt = $conn->prepare("INSERT INTO todos (user_id, task_name, due_date, priority, tag, status) VALUES (:user_id, :task_name, :due_date, :priority, :tag, 'pending')");
            $stmt->execute([
                ':user_id' => $user_id,
                ':task_name' => $task_name,
                ':due_date' => $due_date,
                ':priority' => $priority,
                ':tag' => $tag
            ]);
        } catch (PDOException $e) {
            die("Gagal menambahkan tugas baru: " . $e->getMessage());
        }
        // Log aktivitas — buat task baru (try sendiri agar tidak ganggu redirect)
        try {
            $log = $conn->prepare("INSERT INTO activity_logs (user_id, action_type, description) VALUES (:uid, 'task_created', :desc)");
            $log->execute([':uid' => $user_id, ':desc' => 'Task dibuat: ' . substr($task_name, 0, 80)]);
        } catch (PDOException $e) { /* log gagal, lanjut */ }
    }
}

// Redirect kembali ke halaman asal (untuk menjaga filter/pencarian) atau default ke index.php
$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
// Validasi referer agar tidak mengarah ke domain luar (open redirect protection)
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
if (empty($host) || strpos($referer, 'http') !== 0 || strpos($referer, $host) === false) {
    $referer = 'index.php';
}

ob_end_clean(); // Bersihkan buffer sebelum redirect
header("Location: " . $referer);
exit;
