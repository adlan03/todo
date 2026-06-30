<?php
// update_order.php — Simpan urutan baru task setelah drag & drop (AJAX JSON)
session_start();
require_once 'koneksi.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']); exit;
}

$user_id = $_SESSION['user_id'];
$input   = json_decode(file_get_contents('php://input'), true);
$order   = $input['order'] ?? []; // Array of todo IDs in new order

if (!is_array($order) || count($order) === 0) {
    echo json_encode(['error' => 'Invalid order']); exit;
}

try {
    $stmt = $conn->prepare(
        "UPDATE todos SET sort_order = :ord WHERE id = :id AND user_id = :uid"
    );
    foreach ($order as $pos => $todo_id) {
        $stmt->execute([':ord' => $pos, ':id' => (int)$todo_id, ':uid' => $user_id]);
    }
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
