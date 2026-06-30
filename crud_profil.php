<?php
// crud_profil.php — Menangani pembaruan profil dan ganti password
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth_login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$action  = $_GET['action'] ?? '';

// ============================================================
// ACTION: update_info — Update nama, bio, lokasi, website, avatar, accent
// ============================================================
if ($action === 'update_info' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama        = trim($_POST['nama']        ?? '');
    $bio         = trim($_POST['bio']         ?? '');
    $lokasi      = trim($_POST['lokasi']      ?? '');
    $website     = trim($_POST['website']     ?? '');
    $avatar_emoji= trim($_POST['avatar_emoji']?? '👤');
    $accent_color= trim($_POST['accent_color']?? '#3B82F6');

    // Validasi panjang
    if (mb_strlen($bio) > 200) {
        $_SESSION['profil_error'] = "Bio maksimal 200 karakter.";
        header("Location: profil.php");
        exit;
    }
    if (mb_strlen($nama) > 100) {
        $_SESSION['profil_error'] = "Nama maksimal 100 karakter.";
        header("Location: profil.php");
        exit;
    }

    // Validasi website URL jika diisi
    if (!empty($website) && !filter_var($website, FILTER_VALIDATE_URL)) {
        $_SESSION['profil_error'] = "Format URL website tidak valid. Contoh: https://situsmu.com";
        header("Location: profil.php");
        exit;
    }

    // Validasi warna hex
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $accent_color)) {
        $accent_color = '#3B82F6';
    }

    try {
        $stmt = $conn->prepare("
            UPDATE users 
            SET nama=:nama, bio=:bio, lokasi=:lokasi, website=:website,
                avatar_emoji=:avatar, accent_color=:accent
            WHERE id=:id
        ");
        $stmt->execute([
            ':nama'   => $nama,
            ':bio'    => $bio,
            ':lokasi' => $lokasi,
            ':website'=> $website,
            ':avatar' => $avatar_emoji,
            ':accent' => $accent_color,
            ':id'     => $user_id,
        ]);

        // Update nama di session jika ada
        $_SESSION['nama'] = $nama;

        $_SESSION['profil_success'] = "Profil berhasil diperbarui!";
    } catch (PDOException $e) {
        $_SESSION['profil_error'] = "Gagal menyimpan profil: " . $e->getMessage();
    }

    header("Location: profil.php");
    exit;
}

// ============================================================
// ACTION: change_password — Ganti password
// ============================================================
if ($action === 'change_password' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $old_pw  = $_POST['old_password']    ?? '';
    $new_pw  = $_POST['new_password']    ?? '';
    $conf_pw = $_POST['confirm_password']?? '';

    if (empty($old_pw) || empty($new_pw) || empty($conf_pw)) {
        $_SESSION['profil_error'] = "Semua kolom password wajib diisi.";
        header("Location: profil.php");
        exit;
    }

    // Ambil hash password lama
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = :id");
    $stmt->execute([':id' => $user_id]);
    $row  = $stmt->fetch();

    if (!$row || !password_verify($old_pw, $row['password'])) {
        $_SESSION['profil_error'] = "Password lama salah!";
        header("Location: profil.php");
        exit;
    }

    // Validasi kekuatan password baru
    $has_upper   = preg_match('/[A-Z]/', $new_pw);
    $has_special = preg_match('/[^a-zA-Z0-9]/', $new_pw);
    $len_ok      = strlen($new_pw) >= 8;

    if (!$len_ok || !$has_upper || !$has_special) {
        $_SESSION['profil_error'] = "Password baru minimal 8 karakter, harus ada huruf besar dan karakter khusus!";
        header("Location: profil.php");
        exit;
    }

    if ($new_pw !== $conf_pw) {
        $_SESSION['profil_error'] = "Konfirmasi password baru tidak cocok!";
        header("Location: profil.php");
        exit;
    }

    try {
        $hashed = password_hash($new_pw, PASSWORD_DEFAULT);
        $conn->prepare("UPDATE users SET password = :pw WHERE id = :id")
             ->execute([':pw' => $hashed, ':id' => $user_id]);

        $_SESSION['profil_success'] = "Password berhasil diubah! Gunakan password baru Anda mulai sekarang.";
    } catch (PDOException $e) {
        $_SESSION['profil_error'] = "Gagal mengubah password: " . $e->getMessage();
    }

    header("Location: profil.php");
    exit;
}

// Default: redirect ke profil
header("Location: profil.php");
exit;
