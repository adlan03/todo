<?php
// crud_edit.php
ob_start();
session_start();
require_once 'koneksi.php';

// Proteksi halaman
if (!isset($_SESSION['user_id'])) {
    header("Location: auth_login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// 1. Logika untuk Toggle Status Tugas (via GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id']) && isset($_GET['action']) && $_GET['action'] === 'toggle') {
    $todo_id = intval($_GET['id']);
    
    try {
        // Ambil data tugas untuk memvalidasi kepemilikan dan mendapatkan status saat ini
        $stmt = $conn->prepare("SELECT * FROM todos WHERE id = :id AND user_id = :user_id");
        $stmt->execute([':id' => $todo_id, ':user_id' => $user_id]);
        $todo = $stmt->fetch();
        
        if ($todo) {
            $new_status = ($todo['status'] === 'pending') ? 'completed' : 'pending';
            
            $update_stmt = $conn->prepare("UPDATE todos SET status = :status WHERE id = :id AND user_id = :user_id");
            $update_stmt->execute([':status' => $new_status, ':id' => $todo_id, ':user_id' => $user_id]);

            // Gamifikasi: tambah XP & stats saat diselesaikan
            if ($new_status === 'completed') {
                $xp_gain = 10;
                // Upsert user_stats
                $conn->prepare(
                    "INSERT INTO user_stats (user_id, xp, total_completed)
                     VALUES (:uid, :xp, 1)
                     ON DUPLICATE KEY UPDATE xp = xp + :xp2, total_completed = total_completed + 1"
                )->execute([':uid' => $user_id, ':xp' => $xp_gain, ':xp2' => $xp_gain]);

                // Level up
                $stat = $conn->prepare("SELECT xp FROM user_stats WHERE user_id = :uid");
                $stat->execute([':uid' => $user_id]);
                $row = $stat->fetch();
                $new_level = max(1, floor($row['xp'] / 100) + 1);
                $conn->prepare("UPDATE user_stats SET level = :lvl WHERE user_id = :uid")
                    ->execute([':lvl' => $new_level, ':uid' => $user_id]);

                // Streak update
                $today = date('Y-m-d');
                $yesterday = date('Y-m-d', strtotime('-1 day'));
                $srow = $conn->prepare("SELECT last_completed_date, streak_days FROM user_stats WHERE user_id = :uid");
                $srow->execute([':uid' => $user_id]);
                $s = $srow->fetch();
                if ($s['last_completed_date'] === $today) {
                    // Sudah check hari ini, tidak perlu update streak
                } elseif ($s['last_completed_date'] === $yesterday) {
                    $conn->prepare("UPDATE user_stats SET streak_days = streak_days + 1, last_completed_date = :d WHERE user_id = :uid")
                        ->execute([':d' => $today, ':uid' => $user_id]);
                } else {
                    $conn->prepare("UPDATE user_stats SET streak_days = 1, last_completed_date = :d WHERE user_id = :uid")
                        ->execute([':d' => $today, ':uid' => $user_id]);
                }
                // Log aktivitas — task diselesaikan
                try {
                    $log = $conn->prepare("INSERT INTO activity_logs (user_id, action_type, description) VALUES (:uid, 'task_completed', :desc)");
                    $log->execute([':uid' => $user_id, ':desc' => 'Task selesai: ' . substr($todo['task_name'], 0, 80)]);
                } catch (PDOException $e) { /* log gagal, lanjut */ }
            } else {
                // Log aktivitas — task dibatalkan selesai
                try {
                    $log = $conn->prepare("INSERT INTO activity_logs (user_id, action_type, description) VALUES (:uid, 'task_updated', :desc)");
                    $log->execute([':uid' => $user_id, ':desc' => 'Task dibatalkan: ' . substr($todo['task_name'], 0, 80)]);
                } catch (PDOException $e) { /* log gagal, lanjut */ }
            }
        }
    } catch (PDOException $e) {
        die("Gagal mengubah status tugas: " . $e->getMessage());
    }
}

// 2. Logika untuk Mengubah Nama Tugas (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && isset($_POST['action']) && $_POST['action'] === 'update') {
    $todo_id = intval($_POST['id']);
    $task_name = isset($_POST['task_name']) ? trim($_POST['task_name']) : '';
    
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
            // Update tugas jika tugas ini milik user yang aktif
            $update_stmt = $conn->prepare("UPDATE todos SET task_name = :task_name, due_date = :due_date, priority = :priority, tag = :tag WHERE id = :id AND user_id = :user_id");
            $update_stmt->execute([
                ':task_name' => $task_name,
                ':due_date' => $due_date,
                ':priority' => $priority,
                ':tag' => $tag,
                ':id' => $todo_id,
                ':user_id' => $user_id
            ]);
            // Log aktivitas — task diedit
            try {
                $log = $conn->prepare("INSERT INTO activity_logs (user_id, action_type, description) VALUES (:uid, 'task_updated', :desc)");
                $log->execute([':uid' => $user_id, ':desc' => 'Task diedit: ' . substr($task_name, 0, 80)]);
            } catch (PDOException $e) { /* log gagal, lanjut */ }
        } catch (PDOException $e) {
            die("Gagal mengubah tugas: " . $e->getMessage());
        }
    }
}

// Redirect kembali ke halaman asal atau default ke index.php
$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
// Validasi referer agar tidak mengarah ke domain luar
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
if (empty($host) || strpos($referer, 'http') !== 0 || strpos($referer, $host) === false) {
    $referer = 'index.php';
}

ob_end_clean();
header("Location: " . $referer);
exit;
