<?php
// crud_pomodoro.php — Catat sesi Pomodoro selesai, tambah XP
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$duration = (int)($_POST['duration'] ?? 25);

try {
    // Catat sesi
    $stmt = $conn->prepare("INSERT INTO pomodoro_sessions (user_id, duration_minutes) VALUES (:uid, :dur)");
    $stmt->execute([':uid' => $user_id, ':dur' => $duration]);

    // Tambah XP +20 ke user_stats (upsert)
    $xp_gain = 20;
    $conn->prepare(
        "INSERT INTO user_stats (user_id, xp, total_completed)
         VALUES (:uid, :xp, 0)
         ON DUPLICATE KEY UPDATE xp = xp + :xp2"
    )->execute([':uid' => $user_id, ':xp' => $xp_gain, ':xp2' => $xp_gain]);

    // Level up: 1 level setiap 100 XP
    $stat = $conn->prepare("SELECT xp FROM user_stats WHERE user_id = :uid");
    $stat->execute([':uid' => $user_id]);
    $row = $stat->fetch();
    $new_level = max(1, floor($row['xp'] / 100) + 1);
    $conn->prepare("UPDATE user_stats SET level = :lvl WHERE user_id = :uid")
        ->execute([':lvl' => $new_level, ':uid' => $user_id]);

    echo json_encode(['success' => true, 'xp_gained' => $xp_gain]);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
