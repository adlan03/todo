<?php
// crud_habit.php — Tambah, hapus habit, dan check-in log harian
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth_login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$action  = $_POST['action'] ?? $_GET['action'] ?? '';

// Tambah habit baru
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $color = trim($_POST['color'] ?? '#22C55E');
    if ($name !== '') {
        $stmt = $conn->prepare("INSERT INTO habits (user_id, name, color) VALUES (:uid, :name, :color)");
        $stmt->execute([':uid' => $user_id, ':name' => $name, ':color' => $color]);
    }
}

// Check-in log hari ini (idempotent — tidak bisa dua kali)
if ($action === 'checkin') {
    $habit_id = (int)($_GET['id'] ?? 0);
    $chk = $conn->prepare("SELECT id FROM habits WHERE id = :id AND user_id = :uid");
    $chk->execute([':id' => $habit_id, ':uid' => $user_id]);
    if ($chk->fetch()) {
        $today = date('Y-m-d');
        // INSERT IGNORE mencegah duplikat (UNIQUE KEY)
        $stmt = $conn->prepare("INSERT IGNORE INTO habit_logs (habit_id, log_date) VALUES (:hid, :date)");
        $stmt->execute([':hid' => $habit_id, ':date' => $today]);
    }
}

// Undo check-in dinonaktifkan — check-in bersifat final untuk hari ini.
// User hanya bisa check-in kembali pada hari berikutnya.
// if ($action === 'undo') { ... }

// Hapus habit
if ($action === 'delete') {
    $habit_id = (int)($_GET['id'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM habits WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $habit_id, ':uid' => $user_id]);
}

$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'habit.php';
header("Location: " . $referer);
exit;
