<?php
// habit.php — Habit Tracker
session_start();
require_once 'koneksi.php';
if (!isset($_SESSION['user_id'])) { header("Location: auth_login.php"); exit; }
$user_id  = $_SESSION['user_id'];
$username = $_SESSION['username'];
$today    = date('Y-m-d');

// Ambil semua habit + streak + check-in hari ini
$stmt = $conn->prepare("SELECT h.*, 
    (SELECT COUNT(*) FROM habit_logs l WHERE l.habit_id = h.id AND l.log_date = :today) AS checked_today
    FROM habits h WHERE h.user_id = :uid ORDER BY h.created_at ASC");
$stmt->execute([':uid' => $user_id, ':today' => $today]);
$habits = $stmt->fetchAll();

// Hitung streak untuk masing-masing habit
function getStreak($conn, $habit_id) {
    $stmt = $conn->prepare("SELECT log_date FROM habit_logs WHERE habit_id = :hid ORDER BY log_date DESC");
    $stmt->execute([':hid' => $habit_id]);
    $dates = array_column($stmt->fetchAll(), 'log_date');
    if (empty($dates)) return 0;
    $streak = 0;
    $check = date('Y-m-d');
    foreach ($dates as $d) {
        if ($d === $check) { $streak++; $check = date('Y-m-d', strtotime($check . ' -1 day')); }
        else break;
    }
    return $streak;
}

// Ambil log 30 hari terakhir tiap habit (untuk mini heatmap)
function getRecentLogs($conn, $habit_id) {
    $stmt = $conn->prepare("SELECT log_date FROM habit_logs WHERE habit_id = :hid AND log_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
    $stmt->execute([':hid' => $habit_id]);
    return array_column($stmt->fetchAll(), 'log_date');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neo-Todo | Habit Tracker</title>
    <link rel="stylesheet" href="style.css">
    <!-- Load GSAP Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <style>
        .habit-card {
            background: #FFF; border: 3px solid #000; box-shadow: 5px 5px 0px #000;
            padding: 20px; margin-bottom: 20px;
        }
        .habit-header { display:flex; align-items:center; justify-content:space-between; gap:15px; }
        .habit-name { font-size:1.2rem; font-weight:900; display:flex; align-items:center; gap:10px; }
        .habit-dot { width:16px; height:16px; border:2px solid #000; flex-shrink:0; }
        .habit-streak { font-weight:700; font-size:0.9rem; text-transform:uppercase; }
        .mini-heatmap { display:flex; gap:3px; margin-top:12px; flex-wrap:wrap; }
        .heat-cell { width:14px; height:14px; border:1px solid #000; }
        .heat-cell.filled { background:#22C55E; }
        .checkin-btn { transition: all 0.1s; }
        .checkin-btn.done { background:#22C55E !important; color:#FFF !important; }
        .checkin-done-btn {
            background: #22C55E !important;
            color: #FFF !important;
            border: 2px solid #000;
            box-shadow: 2px 2px 0 #000;
            margin: 0;
            padding: 4px 12px;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            cursor: not-allowed;
            opacity: 0.85;
            pointer-events: none;
            display: inline-block;
            position: relative;
        }
        .checkin-done-btn .tooltip-text {
            visibility: hidden;
            background: #1a1a1a;
            color: #fff;
            text-align: center;
            border-radius: 0;
            border: 2px solid #000;
            padding: 5px 10px;
            position: absolute;
            z-index: 999;
            bottom: 130%;
            left: 50%;
            transform: translateX(-50%);
            white-space: nowrap;
            font-size: 0.75rem;
            font-weight: 600;
            box-shadow: 3px 3px 0px #000;
        }
        .checkin-done-wrapper {
            position: relative;
            display: inline-block;
        }
        .checkin-done-wrapper:hover .tooltip-text {
            visibility: visible;
        }
        .add-habit-form {
            background: #FFDE47; border: 3px solid #000; box-shadow: 5px 5px 0px #000;
            padding: 25px; margin-bottom: 30px;
        }
    </style>
</head>
<body>
<div class="dashboard-container">
    <?php include 'sidebar.php'; ?>
    <div class="dashboard-content">
        <div class="dashboard-header">
            <div>
                <h1 style="margin:0;">🔥 Habit Tracker</h1>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span class="user-info">User: <?php echo htmlspecialchars($username); ?></span>
            </div>
        </div>

        <!-- Form Tambah Habit -->
        <section class="todo-add-section">
            <h2>Tambah Habit Baru</h2>
            <form action="crud_habit.php?action=add" method="POST">
                <div class="flex-row">
                    <input type="text" name="name" placeholder="Olahraga, Baca Buku, Minum Air..." required>
                    <button type="submit" class="btn btn-success">Tambah</button>
                </div>
                <div class="todo-form-details" style="display:flex; gap:20px; margin-top:15px; flex-wrap:wrap; align-items:center;">
                    <div class="form-group" style="margin-bottom:0; display:flex; flex-direction:row; align-items:center; gap:10px;">
                        <label style="margin:0;">Pilih Warna:</label>
                        <input type="color" name="color" value="#22C55E" style="width:60px; height:40px; padding:2px; border:2px solid #000; cursor:pointer; box-shadow:3px 3px 0px #000; transform:none; transition:none;">
                    </div>
                </div>
            </form>
        </section>

        <!-- Daftar Habit -->
        <h2 id="heading-rutinitas">Daftar Rutinitas Anda</h2>
        <?php if (empty($habits)): ?>
            <div class="empty-state">💤 Belum ada habit yang dibuat. Mulai bangun rutinmu sekarang!</div>
        <?php else: ?>
            <div class="todo-list">
                <?php foreach ($habits as $habit):
                    $streak = getStreak($conn, $habit['id']);
                    $logs   = getRecentLogs($conn, $habit['id']);
                ?>
                <div class="todo-item" style="flex-direction:column; align-items:stretch; padding:20px; box-shadow: 6px 6px 0px #000 !important; border: 3px solid #000;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:15px;">
                        <div style="display:flex; align-items:center; gap:12px; font-weight:700; font-size:1.1rem;">
                            <div style="width:20px; height:20px; border:2px solid #000; border-radius:50%; background-color:<?php echo htmlspecialchars($habit['color']); ?>; box-shadow: 2px 2px 0px #000;"></div>
                            <span><?php echo htmlspecialchars($habit['name']); ?></span>
                        </div>
                        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                            <span style="font-weight:700; font-size:0.85rem; text-transform:uppercase; background:#FFF; border:2px solid #000; padding:4px 8px; box-shadow: 2px 2px 0px #000;">🔥 <?php echo $streak; ?> hari</span>
                            <?php if ($habit['checked_today']): ?>
                                <span class="checkin-done-wrapper">
                                    <button class="checkin-done-btn" disabled title="Sudah check-in hari ini">✅ Done Hari Ini</button>
                                    <span class="tooltip-text">Bisa check-in lagi besok 🌙</span>
                                </span>
                            <?php else: ?>
                                <a href="crud_habit.php?action=checkin&id=<?php echo $habit['id']; ?>" class="btn btn-success btn-sm" style="border:2px solid #000; box-shadow:2px 2px 0 #000; margin:0;">Check-in</a>
                            <?php endif; ?>
                            <a href="crud_habit.php?action=delete&id=<?php echo $habit['id']; ?>" class="btn btn-danger btn-sm" style="border:2px solid #000; box-shadow:2px 2px 0 #000; margin:0;" onclick="return confirm('Hapus habit ini?')" data-testid="delete-habit">Hapus</a>
                        </div>
                    </div>
                    <!-- Mini Heatmap 30 Hari -->
                    <div class="mini-heatmap" style="display:flex; gap:4px; margin-top:15px; flex-wrap:wrap; background:#F8FAFC; border:2px dashed #000; padding:10px;">
                        <?php for ($i = 29; $i >= 0; $i--):
                            $d = date('Y-m-d', strtotime("-$i days"));
                            $filled = in_array($d, $logs);
                        ?>
                            <div class="heat-cell" 
                                 title="<?php echo $d . ($filled ? ' ✅' : ''); ?>"
                                 style="width:14px; height:14px; border:1px solid #000; <?php echo $filled ? 'background-color:' . htmlspecialchars($habit['color']) . ';' : 'background-color:#E2E8F0;'; ?>">
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof gsap !== 'undefined') {
                const tl = gsap.timeline({ defaults: { ease: "power2.out" } });
                tl.from(".sidebar-item", { x: -20, opacity: 0, stagger: 0.05, duration: 0.4, clearProps: "all" })
                  .from(".dashboard-header", { y: -20, opacity: 0, duration: 0.4, clearProps: "all" }, "-=0.3")
                  .from(".todo-add-section", { y: 30, opacity: 0, duration: 0.5, clearProps: "all" }, "-=0.2")
                  .from("#heading-rutinitas", {
                      x: -40, opacity: 0, duration: 0.5,
                      onComplete: () => {
                          // Animasi garis bawah menyapu dari kiri ke kanan
                          const h2 = document.getElementById('heading-rutinitas');
                          if (h2) {
                              const origBorder = h2.style.borderBottom;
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
                  }, "-=0.2")
                  .from(".todo-item", { scale: 0.95, opacity: 0, stagger: 0.08, duration: 0.4, clearProps: "all" }, "-=0.3")
                  .from(".heat-cell", { scale: 0, opacity: 0, stagger: 0.005, duration: 0.2, clearProps: "all" }, "-=0.3");
            }
        });
    </script>
</body>
</html>
