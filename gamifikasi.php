<?php
// gamifikasi.php — Achievement & Level System
session_start();
require_once 'koneksi.php';
if (!isset($_SESSION['user_id'])) { header("Location: auth_login.php"); exit; }
$user_id  = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Ambil atau buat row user_stats
$conn->prepare("INSERT IGNORE INTO user_stats (user_id) VALUES (:uid)")->execute([':uid' => $user_id]);
$stat_q = $conn->prepare("SELECT * FROM user_stats WHERE user_id = :uid");
$stat_q->execute([':uid' => $user_id]);
$stats = $stat_q->fetch();

$level   = (int)$stats['level'];
$xp      = (int)$stats['xp'];
$xp_for_next = $level * 100;
$xp_progress = min(100, round(($xp % 100) / 1));

// Sesi Pomodoro total
$pom_q = $conn->prepare("SELECT COUNT(*) FROM pomodoro_sessions WHERE user_id=:uid");
$pom_q->execute([':uid' => $user_id]);
$total_pom = $pom_q->fetchColumn();

$total_tasks = (int)$stats['total_completed'];

// Definisi Achievements
$achievements = [
    ['icon'=>'🌱','name'=>'Pemula','desc'=>'Selesaikan tugas pertamamu','unlocked'=> $total_tasks >= 1],
    ['icon'=>'🔥','name'=>'Semangat','desc'=>'Selesaikan 10 tugas','unlocked'=> $total_tasks >= 10],
    ['icon'=>'💪','name'=>'Produktif','desc'=>'Selesaikan 50 tugas','unlocked'=> $total_tasks >= 50],
    ['icon'=>'🏆','name'=>'Legenda','desc'=>'Selesaikan 100 tugas','unlocked'=> $total_tasks >= 100],
    ['icon'=>'🍅','name'=>'Pomodoro Starter','desc'=>'Selesaikan 1 sesi Pomodoro','unlocked'=> $total_pom >= 1],
    ['icon'=>'👑','name'=>'Pomodoro King','desc'=>'Selesaikan 10 sesi Pomodoro','unlocked'=> $total_pom >= 10],
    ['icon'=>'⚡','name'=>'Level Up!','desc'=>'Raih Level 5','unlocked'=> $level >= 5],
    ['icon'=>'🚀','name'=>'Elite','desc'=>'Raih Level 10','unlocked'=> $level >= 10],
];

$unlocked_count = count(array_filter($achievements, fn($a) => $a['unlocked']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neo-Todo | Gamifikasi</title>
    <link rel="stylesheet" href="style.css">
    <!-- Load GSAP Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <style>
        .profile-card {
            background: #FFDE47; border: 3px solid #000; box-shadow: 6px 6px 0px #000;
            padding: 30px; margin-bottom: 30px; display:flex; gap:30px; align-items:center; flex-wrap:wrap;
        }
        .avatar { font-size: 4rem; width:90px; height:90px; background:#FFF; border:3px solid #000; box-shadow:4px 4px 0 #000; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
        .level-info h2 { margin:0 0 5px; font-size:1.8rem; }
        .xp-bar-wrap { background:#FFF; border:2px solid #000; height:22px; width:260px; max-width:100%; position:relative; box-shadow:3px 3px 0 #000; margin-top:8px; }
        .xp-bar-fill { background:#22C55E; height:100%; transition:width 0.4s ease; }
        .xp-bar-label { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; font-weight:900; font-size:0.8rem; }
        .achievement-grid { display:grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap:20px; }
        .achievement-card {
            border:3px solid #000; padding:20px; text-align:center;
            transition: all 0.2s;
        }
        .achievement-card.locked { background:#F1F5F9; opacity:0.5; box-shadow:2px 2px 0 #000; }
        .achievement-card.unlocked { background:#FFF; box-shadow:5px 5px 0 #000; }
        .achievement-icon { font-size:2.5rem; margin-bottom:10px; }
        .achievement-name { font-weight:900; font-size:1rem; }
        .achievement-desc { font-size:0.8rem; margin-top:5px; color:#64748B; }
    </style>
</head>
<body>
<div class="dashboard-container">
    <?php include 'sidebar.php'; ?>
    <div class="dashboard-content">
        <div class="dashboard-header">
            <div>
                <h1 style="margin:0;">🏆 Achievement & Level</h1>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span class="user-info">User: <?php echo htmlspecialchars($username); ?></span>
            </div>
        </div>

        <!-- Profile Card -->
        <div class="profile-card">
            <div class="avatar">👤</div>
            <div class="level-info">
                <h2>Level <?php echo $level; ?> — <?php echo htmlspecialchars($username); ?></h2>
                <div style="font-weight:700; font-size:0.9rem;">Total XP: <?php echo $xp; ?> XP</div>
                <div class="xp-bar-wrap">
                    <div class="xp-bar-fill" style="width:<?php echo $xp_progress; ?>%;"></div>
                    <div class="xp-bar-label"><?php echo ($xp % 100); ?> / 100 XP ke Level <?php echo $level+1; ?></div>
                </div>
                <div style="display:flex; gap:20px; margin-top:12px; flex-wrap:wrap;">
                    <span style="font-weight:700; font-size:0.85rem;">✅ <?php echo $total_tasks; ?> Tugas Selesai</span>
                    <span style="font-weight:700; font-size:0.85rem;">🍅 <?php echo $total_pom; ?> Sesi Pomodoro</span>
                    <span style="font-weight:700; font-size:0.85rem;">🎖 <?php echo $unlocked_count; ?>/<?php echo count($achievements); ?> Achievement</span>
                </div>
            </div>
        </div>

        <!-- Achievement Grid -->
        <h2 id="heading-achievement">Daftar Achievement</h2>
        <div class="achievement-grid">
            <?php foreach ($achievements as $ach): ?>
            <div class="achievement-card <?php echo $ach['unlocked'] ? 'unlocked' : 'locked'; ?>">
                <div class="achievement-icon"><?php echo $ach['unlocked'] ? $ach['icon'] : '🔒'; ?></div>
                <div class="achievement-name"><?php echo htmlspecialchars($ach['name']); ?></div>
                <div class="achievement-desc"><?php echo htmlspecialchars($ach['desc']); ?></div>
                <?php if ($ach['unlocked']): ?>
                    <div style="margin-top:8px; font-size:0.75rem; font-weight:700; color:#22C55E; text-transform:uppercase;">✅ Terbuka!</div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof gsap !== 'undefined') {
                const tl = gsap.timeline({ defaults: { ease: "power2.out" } });
                tl.from(".sidebar-item", { x: -20, opacity: 0, stagger: 0.05, duration: 0.4, clearProps: "all" })
                  .from(".dashboard-header", { y: -20, opacity: 0, duration: 0.4, clearProps: "all" }, "-=0.3")
                  .from(".profile-card", { scale: 0.95, opacity: 0, duration: 0.5, clearProps: "all" }, "-=0.2")
                  .from(".xp-bar-fill", { width: 0, duration: 0.8, ease: "power2.out" })
                  .from("#heading-achievement", {
                      x: -40, opacity: 0, duration: 0.5,
                      onComplete: () => {
                          // Animasi garis bawah menyapu dari kiri ke kanan
                          const h2 = document.getElementById('heading-achievement');
                          if (h2) {
                              h2.style.borderImage = 'linear-gradient(to right, #000 0%, transparent 0%) 1';
                              gsap.to({v: 0}, {
                                  v: 100, duration: 0.5, ease: "power2.out",
                                  onUpdate: function() {
                                      h2.style.borderImage = `linear-gradient(to right, #000 ${Math.round(this.targets()[0].v)}%, transparent ${Math.round(this.targets()[0].v)}%) 1`;
                                  },
                                  onComplete: () => { h2.style.borderImage = ''; }
                              });
                          }
                      },
                      clearProps: "x,opacity"
                  }, "-=0.3")
                  .from(".achievement-card", { y: 20, opacity: 0, stagger: 0.05, duration: 0.4, clearProps: "all" }, "-=0.3");
            }
        });
    </script>
</body>
</html>
