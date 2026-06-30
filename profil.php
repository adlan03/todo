<?php
// profil.php — Pengaturan Profil Pengguna
session_start();
require_once 'koneksi.php';
if (!isset($_SESSION['user_id'])) { header("Location: auth_login.php"); exit; }

$user_id  = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Migrasi kolom profil jika belum ada
$user_cols = $conn->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
$cols_to_add = [
    'bio'         => "ALTER TABLE users ADD COLUMN bio TEXT NULL",
    'lokasi'      => "ALTER TABLE users ADD COLUMN lokasi VARCHAR(100) NULL",
    'website'     => "ALTER TABLE users ADD COLUMN website VARCHAR(255) NULL",
    'avatar_emoji'=> "ALTER TABLE users ADD COLUMN avatar_emoji VARCHAR(10) DEFAULT '👤'",
    'join_date'   => "ALTER TABLE users ADD COLUMN join_date DATE NULL",
    'accent_color'=> "ALTER TABLE users ADD COLUMN accent_color VARCHAR(7) DEFAULT '#3B82F6'",
];
foreach ($cols_to_add as $col => $sql) {
    if (!in_array($col, $user_cols)) {
        $conn->exec($sql);
    }
}

// Ambil data pengguna lengkap
$stmt = $conn->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

// Ambil stats tambahan
$conn->prepare("INSERT IGNORE INTO user_stats (user_id) VALUES (:uid)")->execute([':uid' => $user_id]);
$stats_q = $conn->prepare("SELECT * FROM user_stats WHERE user_id = :uid");
$stats_q->execute([':uid' => $user_id]);
$stats = $stats_q->fetch();

$total_tasks_q = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = :uid");
$total_tasks_q->execute([':uid' => $user_id]);
$total_tasks = $total_tasks_q->fetchColumn();

$done_tasks_q = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = :uid AND status = 'completed'");
$done_tasks_q->execute([':uid' => $user_id]);
$done_tasks = $done_tasks_q->fetchColumn();

$habit_q = $conn->prepare("SELECT COUNT(*) FROM habits WHERE user_id = :uid");
$habit_q->execute([':uid' => $user_id]);
$total_habits = $habit_q->fetchColumn();

$pom_q = $conn->prepare("SELECT COUNT(*) FROM pomodoro_sessions WHERE user_id = :uid");
$pom_q->execute([':uid' => $user_id]);
$total_pom = $pom_q->fetchColumn();

// Set tanggal bergabung jika belum ada
if (empty($user['join_date'])) {
    $conn->prepare("UPDATE users SET join_date = CURDATE() WHERE id = :id")->execute([':id' => $user_id]);
    $user['join_date'] = date('Y-m-d');
}

// Handle pesan flash
$flash_success = $_SESSION['profil_success'] ?? null;
$flash_error   = $_SESSION['profil_error'] ?? null;
unset($_SESSION['profil_success'], $_SESSION['profil_error']);

$avatar = $user['avatar_emoji'] ?: '👤';
$accent = $user['accent_color'] ?: '#3B82F6';
$level  = (int)($stats['level'] ?? 1);
$xp     = (int)($stats['xp'] ?? 0);

$emojis = ['👤','😀','🦊','🐼','🦁','🐯','🦅','🦋','🌸','⭐','🔥','💎','🚀','🎯','🎮','🎨','🎵','📚','💻','🌙'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neo-Todo | Profil Saya</title>
    <meta name="description" content="Kelola profil, bio, dan pengaturan akun Neo-Todo Anda.">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <style>
        /* ===== PROFILE LAYOUT ===== */
        .profile-layout {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 24px;
            align-items: start;
        }
        @media (max-width: 900px) {
            .profile-layout { grid-template-columns: 1fr; }
        }

        /* ===== PROFILE SIDEBAR CARD ===== */
        .profile-sidebar-card {
            background: #fff;
            border: 3px solid #000;
            box-shadow: 6px 6px 0px #000;
            position: sticky;
            top: 20px;
        }

        .profile-avatar-zone {
            background: <?php echo htmlspecialchars($accent); ?>;
            padding: 30px 20px 20px;
            text-align: center;
            border-bottom: 3px solid #000;
            position: relative;
        }
        .avatar-display {
            font-size: 5rem;
            width: 100px; height: 100px;
            background: #fff;
            border: 3px solid #000;
            box-shadow: 5px 5px 0 #000;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 12px;
            cursor: pointer;
            transition: all 0.15s ease;
            position: relative;
        }
        .avatar-display:hover {
            transform: translate(-3px,-3px);
            box-shadow: 8px 8px 0 #000;
        }
        .avatar-edit-hint {
            position: absolute; bottom: -6px; right: -6px;
            background: #FFDE47; border: 2px solid #000;
            font-size: 0.7rem; padding: 2px 6px; font-weight: 900;
            box-shadow: 2px 2px 0 #000;
        }
        .profile-name {
            font-size: 1.3rem; font-weight: 900;
            color: #fff; text-shadow: 2px 2px 0 rgba(0,0,0,0.3);
            margin-bottom: 4px;
        }
        .profile-username {
            font-size: 0.85rem; font-weight: 700;
            color: rgba(255,255,255,0.85);
        }

        .profile-level-badge {
            display: inline-flex; align-items: center; gap: 6px;
            background: #FFDE47; border: 2px solid #000;
            box-shadow: 3px 3px 0 #000;
            padding: 4px 10px; font-weight: 900; font-size: 0.8rem;
            margin-top: 8px;
        }

        .profile-meta {
            padding: 20px;
        }
        .profile-meta-row {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 0; border-bottom: 2px dashed #E2E8F0;
            font-size: 0.88rem; font-weight: 600;
        }
        .profile-meta-row:last-child { border-bottom: none; }
        .profile-meta-icon { font-size: 1rem; flex-shrink: 0; }
        .profile-meta-value { color: #475569; word-break: break-all; }

        /* ===== STAT MINI GRID ===== */
        .mini-stat-grid {
            display: grid; grid-template-columns: 1fr 1fr;
            border-top: 3px solid #000;
        }
        .mini-stat {
            padding: 14px; text-align: center;
            border-right: 2px solid #000;
            border-bottom: 2px solid #000;
        }
        .mini-stat:nth-child(2), .mini-stat:nth-child(4) { border-right: none; }
        .mini-stat:nth-child(3), .mini-stat:nth-child(4) { border-bottom: none; }
        .mini-stat .val { font-size: 1.6rem; font-weight: 900; line-height: 1; }
        .mini-stat .lbl { font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: #64748B; margin-top: 4px; }

        /* ===== FORM PANELS ===== */
        .settings-panel {
            background: #fff;
            border: 3px solid #000;
            box-shadow: 6px 6px 0px #000;
            margin-bottom: 24px;
            overflow: hidden;
        }
        .panel-header {
            background: #FFDE47;
            border-bottom: 3px solid #000;
            padding: 14px 24px;
            display: flex; align-items: center; gap: 10px;
        }
        .panel-header h3 {
            margin: 0; font-size: 1rem; font-weight: 900; text-transform: uppercase; letter-spacing: 1px;
        }
        .panel-body { padding: 24px; }

        .form-row {
            display: grid; grid-template-columns: 1fr 1fr; gap: 18px;
            margin-bottom: 18px;
        }
        @media (max-width: 600px) { .form-row { grid-template-columns: 1fr; } }

        .form-group-profile {
            display: flex; flex-direction: column; gap: 7px;
        }
        .form-group-profile label {
            font-size: 0.82rem; font-weight: 800;
            text-transform: uppercase; letter-spacing: 0.5px;
        }
        .form-group-profile input[type="text"],
        .form-group-profile input[type="url"],
        .form-group-profile input[type="password"],
        .form-group-profile textarea {
            padding: 11px 14px;
            font-family: 'Space Grotesk', sans-serif;
            font-size: 0.95rem; font-weight: 500;
            background: #fff; color: #000;
            border: 2px solid #000;
            box-shadow: 3px 3px 0 #000;
            outline: none;
            transition: all 0.15s ease;
            width: 100%;
        }
        .form-group-profile input:focus,
        .form-group-profile textarea:focus {
            transform: translate(-2px,-2px);
            box-shadow: 5px 5px 0 #000;
            background: #F8FAFC;
        }
        .form-group-profile textarea {
            resize: vertical; min-height: 100px; line-height: 1.5;
        }
        .char-counter {
            font-size: 0.75rem; font-weight: 700; color: #64748B;
            text-align: right;
        }
        .char-counter.warn { color: #F59E0B; }
        .char-counter.over { color: #EF4444; }

        /* ===== AVATAR PICKER ===== */
        .avatar-picker-modal {
            display: none; position: fixed; inset: 0; z-index: 9000;
            background: rgba(0,0,0,0.6); backdrop-filter: blur(4px);
            align-items: center; justify-content: center;
        }
        .avatar-picker-modal.open { display: flex; }
        .avatar-picker-card {
            background: #fff; border: 4px solid #000;
            box-shadow: 8px 8px 0 #000; padding: 30px;
            max-width: 480px; width: 90%;
        }
        .avatar-picker-card h3 { margin: 0 0 20px; font-size: 1.1rem; font-weight: 900; text-transform: uppercase; }
        .emoji-grid {
            display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px;
        }
        .emoji-opt {
            font-size: 2rem; width: 56px; height: 56px;
            border: 3px solid #000; background: #F8FAFC;
            box-shadow: 3px 3px 0 #000;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: all 0.1s ease;
        }
        .emoji-opt:hover { background: #FFDE47; transform: translate(-2px,-2px); box-shadow: 5px 5px 0 #000; }
        .emoji-opt.selected { background: #22C55E; border-color: #000; }
        .modal-close-btn { 
            margin-top: 20px; width: 100%;
            background: #EF4444; color: #fff; font-weight: 900;
            border: 2px solid #000; box-shadow: 3px 3px 0 #000;
            padding: 10px; cursor: pointer; font-family: 'Space Grotesk', sans-serif;
            text-transform: uppercase; font-size: 0.9rem;
            transition: all 0.15s ease;
        }
        .modal-close-btn:hover { transform: translate(-2px,-2px); box-shadow: 5px 5px 0 #000; }

        /* ===== ACCENT COLOR PICKER ===== */
        .accent-options {
            display: flex; gap: 10px; flex-wrap: wrap; margin-top: 8px;
        }
        .accent-opt {
            width: 40px; height: 40px;
            border: 3px solid #000; box-shadow: 3px 3px 0 #000;
            cursor: pointer; transition: all 0.15s ease;
            position: relative;
        }
        .accent-opt:hover { transform: translate(-2px,-2px); box-shadow: 5px 5px 0 #000; }
        .accent-opt.selected::after {
            content: '✓'; position: absolute; inset: 0;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; font-weight: 900; color: #fff;
            text-shadow: 1px 1px 0 #000;
        }

        /* ===== PASSWORD STRENGTH ===== */
        .pw-strength-bar {
            height: 6px; background: #E2E8F0; border: 1px solid #000;
            margin-top: 6px; overflow: hidden;
        }
        .pw-strength-fill {
            height: 100%; width: 0%; transition: width 0.3s, background 0.3s;
        }
        .pw-label {
            font-size: 0.75rem; font-weight: 800; margin-top: 4px;
            text-transform: uppercase; letter-spacing: 0.5px;
        }

        /* ===== SAVE BUTTON ===== */
        .btn-save {
            background: #22C55E; color: #fff;
            border: 3px solid #000; box-shadow: 5px 5px 0 #000;
            padding: 13px 32px; font-weight: 900; font-size: 1rem;
            text-transform: uppercase; cursor: pointer;
            font-family: 'Space Grotesk', sans-serif;
            transition: all 0.15s ease; letter-spacing: 1px;
        }
        .btn-save:hover { transform: translate(-3px,-3px); box-shadow: 8px 8px 0 #000; }
        .btn-save:active { transform: translate(2px,2px); box-shadow: 2px 2px 0 #000; }

        .btn-danger-outline {
            background: #FFF; color: #EF4444;
            border: 3px solid #EF4444; box-shadow: 5px 5px 0 #EF4444;
            padding: 11px 24px; font-weight: 900; font-size: 0.9rem;
            text-transform: uppercase; cursor: pointer;
            font-family: 'Space Grotesk', sans-serif;
            transition: all 0.15s ease;
        }
        .btn-danger-outline:hover { transform: translate(-3px,-3px); box-shadow: 8px 8px 0 #EF4444; }

        /* ===== DANGER ZONE ===== */
        .danger-zone-panel {
            background: #FFF;
            border: 3px solid #EF4444;
            box-shadow: 6px 6px 0 #EF4444;
        }
        .danger-zone-panel .panel-header {
            background: #FEE2E2; border-bottom-color: #EF4444;
        }

        /* ===== TOAST ===== */
        .toast-msg {
            position: fixed; bottom: 30px; right: 30px;
            background: #22C55E; color: #fff;
            border: 3px solid #000; box-shadow: 5px 5px 0 #000;
            padding: 14px 22px; font-weight: 900; font-size: 1rem;
            z-index: 9999; display: none;
        }
        .toast-msg.error-toast { background: #EF4444; }
    </style>
</head>
<body>
<div class="dashboard-container">
    <?php include 'sidebar.php'; ?>
    <div class="dashboard-content">

        <!-- Header -->
        <div class="dashboard-header" id="prof-header">
            <div>
                <h1 style="margin:0;">⚙️ Pengaturan Profil</h1>
            </div>
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <span class="user-info">👤 <?php echo htmlspecialchars($username); ?></span>
            </div>
        </div>

        <?php if ($flash_success): ?>
        <div class="success-box" id="flash-msg">✅ <?php echo htmlspecialchars($flash_success); ?></div>
        <?php endif; ?>
        <?php if ($flash_error): ?>
        <div class="error-box" id="flash-msg">⚠️ <?php echo htmlspecialchars($flash_error); ?></div>
        <?php endif; ?>

        <div class="profile-layout">

            <!-- ======= SIDEBAR PROFIL ======= -->
            <div class="profile-sidebar-card" id="prof-sidebar-card">
                <div class="profile-avatar-zone" id="avatar-zone" style="background: <?php echo htmlspecialchars($accent); ?>;">
                    <div class="avatar-display" id="avatar-preview-click" title="Klik untuk ganti avatar">
                        <span id="avatar-text"><?php echo htmlspecialchars($avatar); ?></span>
                        <span class="avatar-edit-hint">EDIT</span>
                    </div>
                    <div class="profile-name"><?php echo htmlspecialchars($user['nama'] ?: $username); ?></div>
                    <div class="profile-username">@<?php echo htmlspecialchars($username); ?></div>
                    <div class="profile-level-badge">⚡ Level <?php echo $level; ?> · <?php echo $xp; ?> XP</div>
                </div>

                <div class="mini-stat-grid">
                    <div class="mini-stat stat-anim">
                        <div class="val"><?php echo $total_tasks; ?></div>
                        <div class="lbl">📋 Tugas</div>
                    </div>
                    <div class="mini-stat stat-anim">
                        <div class="val"><?php echo $done_tasks; ?></div>
                        <div class="lbl">✅ Selesai</div>
                    </div>
                    <div class="mini-stat stat-anim">
                        <div class="val"><?php echo $total_habits; ?></div>
                        <div class="lbl">🔥 Habit</div>
                    </div>
                    <div class="mini-stat stat-anim">
                        <div class="val"><?php echo $total_pom; ?></div>
                        <div class="lbl">🍅 Pomodoro</div>
                    </div>
                </div>

                <div class="profile-meta">
                    <?php if (!empty($user['bio'])): ?>
                    <div class="profile-meta-row">
                        <span class="profile-meta-icon">💬</span>
                        <span class="profile-meta-value"><?php echo nl2br(htmlspecialchars($user['bio'])); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($user['lokasi'])): ?>
                    <div class="profile-meta-row">
                        <span class="profile-meta-icon">📍</span>
                        <span class="profile-meta-value"><?php echo htmlspecialchars($user['lokasi']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($user['website'])): ?>
                    <div class="profile-meta-row">
                        <span class="profile-meta-icon">🌐</span>
                        <span class="profile-meta-value"><a href="<?php echo htmlspecialchars($user['website']); ?>" target="_blank" rel="noopener" style="color:#3B82F6; font-weight:700;"><?php echo htmlspecialchars($user['website']); ?></a></span>
                    </div>
                    <?php endif; ?>
                    <div class="profile-meta-row">
                        <span class="profile-meta-icon">📅</span>
                        <span class="profile-meta-value">Bergabung <?php echo date('d M Y', strtotime($user['join_date'])); ?></span>
                    </div>
                    <?php $pct = $total_tasks > 0 ? round($done_tasks/$total_tasks*100) : 0; ?>
                    <div class="profile-meta-row" style="flex-direction:column; align-items:stretch; gap:6px;">
                        <span style="font-size:0.78rem; font-weight:800; text-transform:uppercase;">🎯 Tingkat Selesai</span>
                        <div style="background:#E2E8F0; border:2px solid #000; height:14px; position:relative;">
                            <div style="background:#22C55E; height:100%; width:<?php echo $pct; ?>%; transition:width 0.5s;"></div>
                            <span style="position:absolute; inset:0; display:flex; align-items:center; justify-content:center; font-size:0.7rem; font-weight:900;"><?php echo $pct; ?>%</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ======= FORM PANELS ======= -->
            <div id="settings-panels">

                <!-- PANEL 1: Informasi Dasar -->
                <div class="settings-panel" id="panel-info">
                    <div class="panel-header">
                        <span>👤</span>
                        <h3>Informasi Profil</h3>
                    </div>
                    <div class="panel-body">
                        <form method="POST" action="crud_profil.php?action=update_info" id="form-info">

                            <!-- Avatar & Accent Picker (hidden input) -->
                            <input type="hidden" name="avatar_emoji" id="avatar-input" value="<?php echo htmlspecialchars($avatar); ?>">
                            <input type="hidden" name="accent_color" id="accent-input" value="<?php echo htmlspecialchars($accent); ?>">

                            <div class="form-row">
                                <div class="form-group-profile">
                                    <label for="nama">Nama Lengkap</label>
                                    <input type="text" id="nama" name="nama" value="<?php echo htmlspecialchars($user['nama'] ?? ''); ?>" placeholder="Nama tampilan Anda" maxlength="100">
                                </div>
                                <div class="form-group-profile">
                                    <label for="lokasi">Lokasi</label>
                                    <input type="text" id="lokasi" name="lokasi" value="<?php echo htmlspecialchars($user['lokasi'] ?? ''); ?>" placeholder="Kota, Indonesia" maxlength="100">
                                </div>
                            </div>

                            <div class="form-group-profile" style="margin-bottom:18px;">
                                <label for="bio">Bio / Tentang Saya <span style="color:#94A3B8; text-transform:none; font-weight:600;">(maks. 200 karakter)</span></label>
                                <textarea id="bio" name="bio" maxlength="200" placeholder="Tulis sedikit tentang dirimu..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                                <div class="char-counter" id="bio-counter">0 / 200</div>
                            </div>

                            <div class="form-group-profile" style="margin-bottom:18px;">
                                <label for="website">Website / Portofolio</label>
                                <input type="text" id="website" name="website" value="<?php echo htmlspecialchars($user['website'] ?? ''); ?>" placeholder="https://situsmu.com">
                                <div style="font-size:0.75rem; color:#64748B; font-weight:600;">Contoh: https://situsmu.com</div>
                            </div>

                            <!-- Avatar Picker -->
                            <div class="form-group-profile" style="margin-bottom:18px;">
                                <label>Avatar Emoji</label>
                                <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap;">
                                    <div style="font-size:3rem; width:64px; height:64px; background:#F8FAFC; border:3px solid #000; box-shadow:4px 4px 0 #000; display:flex; align-items:center; justify-content:center; cursor:pointer;" id="avatar-preview-btn">
                                        <span id="avatar-preview-big"><?php echo $avatar; ?></span>
                                    </div>
                                    <button type="button" class="btn btn-secondary btn-sm" id="open-avatar-picker">🎨 Pilih Avatar</button>
                                </div>
                            </div>

                            <!-- Warna Aksen -->
                            <div class="form-group-profile" style="margin-bottom:24px;">
                                <label>Warna Tema Profil</label>
                                <div class="accent-options" id="accent-opts">
                                    <?php
                                    $accents = [
                                        '#3B82F6' => 'Biru',
                                        '#22C55E' => 'Hijau',
                                        '#EF4444' => 'Merah',
                                        '#F59E0B' => 'Oranye',
                                        '#8B5CF6' => 'Ungu',
                                        '#EC4899' => 'Pink',
                                        '#06B6D4' => 'Cyan',
                                        '#000000' => 'Hitam',
                                    ];
                                    foreach ($accents as $hex => $name):
                                    ?>
                                    <div class="accent-opt <?php echo ($accent === $hex) ? 'selected' : ''; ?>"
                                         style="background:<?php echo $hex; ?>;"
                                         data-color="<?php echo $hex; ?>"
                                         title="<?php echo $name; ?>"></div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div style="display:flex; gap:12px; flex-wrap:wrap;">
                                <button type="submit" class="btn-save">💾 Simpan Profil</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- PANEL 2: Keamanan Akun -->
                <div class="settings-panel" id="panel-security">
                    <div class="panel-header" style="background:#EFF6FF;">
                        <span>🔐</span>
                        <h3>Keamanan Akun</h3>
                    </div>
                    <div class="panel-body">
                        <form method="POST" action="crud_profil.php?action=change_password" id="form-password">
                            <div style="margin-bottom:18px; background:#F8FAFC; border:2px dashed #000; padding:14px; font-size:0.88rem; font-weight:600; line-height:1.6;">
                                🛡️ <strong>Username:</strong> <?php echo htmlspecialchars($username); ?> &nbsp;|&nbsp;
                                Untuk mengganti password, isi semua kolom di bawah ini.
                            </div>
                            <div class="form-row">
                                <div class="form-group-profile">
                                    <label for="old_password">Password Lama</label>
                                    <input type="password" id="old_password" name="old_password" placeholder="••••••••" autocomplete="current-password">
                                </div>
                                <div class="form-group-profile">
                                    <label>&nbsp;</label>
                                    <div style="font-size:0.8rem; color:#64748B; font-weight:600; padding:11px 0;">
                                        Masukkan password lama Anda untuk konfirmasi identitas.
                                    </div>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group-profile">
                                    <label for="new_password">Password Baru</label>
                                    <input type="password" id="new_password" name="new_password" placeholder="Min. 8 karakter" autocomplete="new-password">
                                    <div class="pw-strength-bar"><div class="pw-strength-fill" id="pw-fill"></div></div>
                                    <div class="pw-label" id="pw-label" style="color:#94A3B8;">—</div>
                                </div>
                                <div class="form-group-profile">
                                    <label for="confirm_password">Konfirmasi Password</label>
                                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi password baru" autocomplete="new-password">
                                    <div id="pw-match" style="font-size:0.75rem; font-weight:700; margin-top:4px;"></div>
                                </div>
                            </div>
                            <div style="display:flex; gap:12px;">
                                <button type="submit" class="btn-save" style="background:#3B82F6;">🔑 Ganti Password</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- PANEL 3: Zona Bahaya -->
                <div class="settings-panel danger-zone-panel" id="panel-danger">
                    <div class="panel-header" style="background:#FEE2E2; border-bottom-color:#EF4444;">
                        <span>⚠️</span>
                        <h3 style="color:#991B1B;">Zona Berbahaya</h3>
                    </div>
                    <div class="panel-body">
                        <div style="display:flex; flex-wrap:wrap; gap:20px; align-items:center; justify-content:space-between;">
                            <div>
                                <div style="font-weight:800; font-size:0.95rem; margin-bottom:4px;">Hapus Semua Tugas</div>
                                <div style="font-size:0.82rem; color:#64748B; font-weight:600;">Menghapus seluruh daftar tugas Anda secara permanen. Data tidak bisa dipulihkan.</div>
                            </div>
                            <a href="crud_bersihkan.php" class="btn-danger-outline" onclick="return confirm('Yakin hapus SEMUA tugas? Tindakan ini tidak bisa dibatalkan!')">🗑️ Bersihkan Tugas</a>
                        </div>
                        <hr style="border:none; border-top:2px dashed #FCA5A5; margin:20px 0;">
                        <div style="display:flex; flex-wrap:wrap; gap:20px; align-items:center; justify-content:space-between;">
                            <div>
                                <div style="font-weight:800; font-size:0.95rem; margin-bottom:4px;">Keluar dari Akun</div>
                                <div style="font-size:0.82rem; color:#64748B; font-weight:600;">Sesi login akan dihapus dan Anda akan diarahkan ke halaman login.</div>
                            </div>
                            <a href="auth_logout.php" class="btn-danger-outline">🚪 Keluar Sekarang</a>
                        </div>
                    </div>
                </div>

            </div><!-- /settings-panels -->
        </div><!-- /profile-layout -->
    </div><!-- /dashboard-content -->
</div><!-- /dashboard-container -->

<!-- Avatar Picker Modal -->
<div class="avatar-picker-modal" id="avatar-modal">
    <div class="avatar-picker-card" id="avatar-modal-card">
        <h3>🎨 Pilih Avatar Emoji</h3>
        <div class="emoji-grid" id="emoji-grid">
            <?php foreach ($emojis as $emoji): ?>
            <div class="emoji-opt <?php echo ($avatar === $emoji) ? 'selected' : ''; ?>"
                 data-emoji="<?php echo $emoji; ?>">
                <?php echo $emoji; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="modal-close-btn" id="close-modal">✕ Tutup</button>
    </div>
</div>

<!-- Toast notifikasi -->
<div class="toast-msg" id="toast-el"></div>

<script>
document.addEventListener('DOMContentLoaded', () => {

    // ===========================
    // GSAP ENTRANCE ANIMATIONS
    // ===========================
    if (typeof gsap !== 'undefined') {
        const tl = gsap.timeline({ defaults: { ease: "power3.out" } });

        // 1. Sidebar items meluncur dari kiri
        tl.from(".sidebar-item", {
            x: -25, opacity: 0, stagger: 0.05, duration: 0.4, clearProps: "all"
        })
        // 2. Header halaman turun dari atas
        .from("#prof-header", {
            y: -20, opacity: 0, duration: 0.45, clearProps: "all"
        }, "-=0.3")
        // 3. Sidebar kartu profil meluncur dari kiri
        .from("#prof-sidebar-card", {
            x: -40, opacity: 0, duration: 0.55, clearProps: "all"
        }, "-=0.25")
        // 4. Avatar zone dan nama muncul dengan skala — jangan clearProps agar background inline style tidak terhapus
        .from(".profile-avatar-zone", {
            scale: 0.9, opacity: 0, duration: 0.4, ease: "back.out(1.5)", clearProps: "opacity,scale,transform"
        }, "-=0.35")
        // 5. Stat boxes muncul satu per satu
        .from(".stat-anim", {
            scale: 0.7, opacity: 0, stagger: 0.07, duration: 0.35,
            ease: "back.out(1.8)", clearProps: "all"
        }, "-=0.2")
        // 6. Panel settings meluncur dari bawah secara berurutan
        .from("#panel-info", {
            y: 50, opacity: 0, duration: 0.5, clearProps: "all"
        }, "-=0.3")
        .from("#panel-security", {
            y: 50, opacity: 0, duration: 0.5, clearProps: "all"
        }, "-=0.35")
        .from("#panel-danger", {
            y: 50, opacity: 0, duration: 0.5, clearProps: "all"
        }, "-=0.35");

        // Flash message animasi masuk jika ada
        const flash = document.getElementById('flash-msg');
        if (flash) {
            gsap.from(flash, { x: 60, opacity: 0, duration: 0.5, ease: "power2.out", clearProps: "all" });
        }
    }

    // ===========================
    // BIO CHARACTER COUNTER
    // ===========================
    const bioEl  = document.getElementById('bio');
    const bioCounter = document.getElementById('bio-counter');
    function updateBioCounter() {
        if (!bioEl || !bioCounter) return;
        const len = bioEl.value.length;
        bioCounter.textContent = len + ' / 200';
        bioCounter.className = 'char-counter' + (len > 180 ? ' over' : len > 150 ? ' warn' : '');
    }
    if (bioEl && bioCounter) {
        updateBioCounter();
        bioEl.addEventListener('input', updateBioCounter);
    }

    // ===========================
    // AVATAR PICKER MODAL
    // ===========================
    const modal       = document.getElementById('avatar-modal');
    const modalCard   = document.getElementById('avatar-modal-card');
    const openBtn     = document.getElementById('open-avatar-picker');
    const clickZone   = document.getElementById('avatar-preview-click');
    const closeBtn    = document.getElementById('close-modal');
    const avatarInput = document.getElementById('avatar-input');
    const avatarText  = document.getElementById('avatar-text');
    const avatarBig   = document.getElementById('avatar-preview-big');

    function openModal() {
        if (!modal || modal.classList.contains('open')) return;
        modal.classList.add('open');
        if (typeof gsap !== 'undefined' && modalCard) {
            gsap.killTweensOf(modalCard);
            gsap.killTweensOf('.emoji-opt');
            gsap.fromTo(modalCard, 
                { scale: 0.7, opacity: 0 },
                { scale: 1, opacity: 1, duration: 0.35, ease: "back.out(1.7)", clearProps: "all" }
            );
            gsap.fromTo('.emoji-opt',
                { scale: 0, opacity: 0 },
                { scale: 1, opacity: 1, stagger: 0.03, duration: 0.3, ease: "back.out(1.5)", delay: 0.2, clearProps: "all" }
            );
        }
    }
    function closeModal() {
        if (!modal || !modal.classList.contains('open')) return;
        if (typeof gsap !== 'undefined' && modalCard) {
            gsap.killTweensOf(modalCard);
            gsap.to(modalCard, {
                scale: 0.8, opacity: 0, duration: 0.2, ease: "power2.in",
                onComplete: () => {
                    modal.classList.remove('open');
                    gsap.set(modalCard, { clearProps: "all" });
                }
            });
        } else {
            modal.classList.remove('open');
        }
    }

    if (openBtn) openBtn.addEventListener('click', openModal);
    if (clickZone) clickZone.addEventListener('click', openModal);
    // Juga bisa klik preview besar di form untuk buka modal
    const previewBtn = document.getElementById('avatar-preview-btn');
    if (previewBtn) previewBtn.addEventListener('click', openModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (modal) {
        modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    }

    document.querySelectorAll('.emoji-opt').forEach(opt => {
        opt.addEventListener('click', () => {
            document.querySelectorAll('.emoji-opt').forEach(o => o.classList.remove('selected'));
            opt.classList.add('selected');
            const em = opt.dataset.emoji;
            if (avatarInput) avatarInput.value = em;
            if (avatarText) avatarText.textContent = em;
            if (avatarBig) avatarBig.textContent  = em;
            // Bounce animation on selected
            if (typeof gsap !== 'undefined') {
                gsap.from(opt, { scale: 0.5, duration: 0.3, ease: "back.out(2)" });
            }
        });
    });

    // ===========================
    // ACCENT COLOR PICKER
    // ===========================
    const accentInput  = document.getElementById('accent-input');
    const avatarZone   = document.getElementById('avatar-zone');

    document.querySelectorAll('.accent-opt').forEach(opt => {
        opt.addEventListener('click', () => {
            document.querySelectorAll('.accent-opt').forEach(o => o.classList.remove('selected'));
            opt.classList.add('selected');
            const color = opt.dataset.color;
            if (accentInput) accentInput.value = color;
            // Set langsung inline style, clearProps hanya hapus opacity saja bukan background
            if (avatarZone) {
                avatarZone.style.background = color;
                if (typeof gsap !== 'undefined') {
                    gsap.fromTo(avatarZone,
                        { opacity: 0.6 },
                        { opacity: 1, duration: 0.3, clearProps: "opacity" }
                    );
                }
            }
        });
    });

    // ===========================
    // PASSWORD STRENGTH METER
    // ===========================
    const newPw   = document.getElementById('new_password');
    const fill    = document.getElementById('pw-fill');
    const pwLabel = document.getElementById('pw-label');

    function checkStrength(pw) {
        let score = 0;
        if (pw.length >= 8) score++;
        if (/[A-Z]/.test(pw)) score++;
        if (/[0-9]/.test(pw)) score++;
        if (/[^a-zA-Z0-9]/.test(pw)) score++;
        if (pw.length >= 12) score++;
        return score;
    }

    if (newPw && fill && pwLabel) {
        newPw.addEventListener('input', () => {
            const val = newPw.value;
            if (!val) { fill.style.width = '0%'; pwLabel.textContent = '—'; pwLabel.style.color = '#94A3B8'; return; }
            const score = checkStrength(val);
            const configs = [
                { w: '20%', bg: '#EF4444', txt: '🔴 Sangat Lemah', col: '#EF4444' },
                { w: '40%', bg: '#F59E0B', txt: '🟡 Lemah',        col: '#F59E0B' },
                { w: '60%', bg: '#FFDE47', txt: '🟡 Sedang',        col: '#B45309' },
                { w: '80%', bg: '#22C55E', txt: '🟢 Kuat',          col: '#15803D' },
                { w: '100%',bg: '#15803D', txt: '✅ Sangat Kuat',   col: '#14532D' },
            ];
            const c = configs[Math.min(score - 1, 4)] || configs[0];
            fill.style.width      = c.w;
            fill.style.background = c.bg;
            pwLabel.textContent   = c.txt;
            pwLabel.style.color   = c.col;
        });
    }

    // PASSWORD MATCH CHECK
    const confPw  = document.getElementById('confirm_password');
    const matchEl = document.getElementById('pw-match');
    function checkMatch() {
        if (!newPw || !confPw || !matchEl) return;
        if (!confPw.value) { matchEl.textContent = ''; return; }
        if (newPw.value === confPw.value) {
            matchEl.textContent = '✅ Password cocok!';
            matchEl.style.color = '#22C55E';
        } else {
            matchEl.textContent = '❌ Password tidak cocok';
            matchEl.style.color = '#EF4444';
        }
    }
    if (newPw) newPw.addEventListener('input', checkMatch);
    if (confPw) confPw.addEventListener('input', checkMatch);

    // ===========================
    // HOVER GSAP ON PANELS
    // ===========================
    if (typeof gsap !== 'undefined') {
        document.querySelectorAll('.settings-panel').forEach(panel => {
            panel.addEventListener('mouseenter', () => {
                gsap.to(panel, { y: -3, duration: 0.2, ease: "power1.out" });
            });
            panel.addEventListener('mouseleave', () => {
                gsap.to(panel, { y: 0, duration: 0.2, ease: "power1.in" });
            });
        });
    }

    // ===========================
    // TOAST (auto-dismiss)
    // ===========================
    const toastEl = document.getElementById('toast-el');
    <?php if ($flash_success): ?>
    if (toastEl) showToast("✅ <?php echo addslashes($flash_success); ?>", false);
    <?php elseif ($flash_error): ?>
    if (toastEl) showToast("⚠️ <?php echo addslashes($flash_error); ?>", true);
    <?php endif; ?>

    function showToast(msg, isError = false) {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.className = 'toast-msg' + (isError ? ' error-toast' : '');
        toastEl.style.display = 'block';
        if (typeof gsap !== 'undefined') {
            gsap.fromTo(toastEl, { opacity: 0, y: 30 }, { opacity: 1, y: 0, duration: 0.4, ease: "back.out(1.5)" });
            gsap.to(toastEl, { opacity: 0, y: 20, delay: 3.5, duration: 0.4, onComplete: () => { toastEl.style.display = 'none'; } });
        } else {
            setTimeout(() => { toastEl.style.display = 'none'; }, 4000);
        }
    }

    // ===========================
    // FORM INPUT FOCUS PULSE
    // ===========================
    if (typeof gsap !== 'undefined') {
        document.querySelectorAll('.form-group-profile input, .form-group-profile textarea').forEach(el => {
            el.addEventListener('focus', () => {
                gsap.to(el, { scale: 1.01, duration: 0.15, ease: "power1.out" });
            });
            el.addEventListener('blur', () => {
                gsap.to(el, { scale: 1, duration: 0.15, ease: "power1.in" });
            });
        });
    }

});
</script>
</body>
</html>
