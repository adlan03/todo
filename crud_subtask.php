<?php
// crud_subtask.php — Tambah, hapus, toggle sub-task
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth_login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$action  = $_POST['action'] ?? $_GET['action'] ?? '';

// Tambah sub-task
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $todo_id   = (int)($_POST['todo_id'] ?? 0);
    $task_name = trim($_POST['task_name'] ?? '');

    // Pastikan todo milik user
    $chk = $conn->prepare("SELECT id FROM todos WHERE id = :id AND user_id = :uid");
    $chk->execute([':id' => $todo_id, ':uid' => $user_id]);
    if ($chk->fetch() && $task_name !== '') {
        $stmt = $conn->prepare("INSERT INTO subtasks (todo_id, task_name) VALUES (:tid, :name)");
        $stmt->execute([':tid' => $todo_id, ':name' => $task_name]);
    }
}

// Toggle status sub-task
if ($action === 'toggle') {
    $id = (int)($_GET['id'] ?? 0);
    // Verifikasi kepemilikan melalui join
    $chk = $conn->prepare(
        "SELECT s.id FROM subtasks s
         JOIN todos t ON t.id = s.todo_id
         WHERE s.id = :sid AND t.user_id = :uid"
    );
    $chk->execute([':sid' => $id, ':uid' => $user_id]);
    if ($chk->fetch()) {
        $conn->prepare(
            "UPDATE subtasks SET status = IF(status='pending','completed','pending') WHERE id = :id"
        )->execute([':id' => $id]);
    }
}

// Hapus sub-task
if ($action === 'delete') {
    $id = (int)($_GET['id'] ?? 0);
    $chk = $conn->prepare(
        "SELECT s.id FROM subtasks s
         JOIN todos t ON t.id = s.todo_id
         WHERE s.id = :sid AND t.user_id = :uid"
    );
    $chk->execute([':sid' => $id, ':uid' => $user_id]);
    if ($chk->fetch()) {
        $conn->prepare("DELETE FROM subtasks WHERE id = :id")->execute([':id' => $id]);
    }
}

$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
header("Location: " . $referer);
exit;
