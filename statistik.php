<?php
// statistik.php — Statistik + GitHub-style Heatmap
session_start();
require_once 'koneksi.php';
if (!isset($_SESSION['user_id'])) { header("Location: auth_login.php"); exit; }
$user_id  = $_SESSION['user_id'];
$username = $_SESSION['username'];

// --- Statistik dasar ---
$total = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = :uid");
$total->execute([':uid' => $user_id]);
$total_tasks = $total->fetchColumn();

$done = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = :uid AND status='completed'");
$done->execute([':uid' => $user_id]);
$total_done = $done->fetchColumn();

$today_done = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id=:uid AND status='completed' AND DATE(created_at)=CURDATE()");
$today_done->execute([':uid' => $user_id]);
$done_today = $today_done->fetchColumn();

// Rata-rata tugas selesai per hari (30 hari terakhir)
$avg_stmt = $conn->prepare("SELECT AVG(cnt) FROM (
    SELECT DATE(created_at) as d, COUNT(*) as cnt FROM todos 
    WHERE user_id=:uid AND status='completed' AND created_at >= DATE_SUB(CURDATE(),INTERVAL 30 DAY)
    GROUP BY DATE(created_at)
) as sub");
$avg_stmt->execute([':uid' => $user_id]);
$avg_per_day = round((float)($avg_stmt->fetchColumn() ?? 0.0), 1);

// Streak hari berturut-turut menyelesaikan tugas
$streak_q = $conn->prepare("SELECT DISTINCT DATE(created_at) as d FROM todos WHERE user_id=:uid AND status='completed' ORDER BY d DESC");
$streak_q->execute([':uid' => $user_id]);
$streak_dates = array_column($streak_q->fetchAll(), 'd');
$streak = 0;
$check_d = date('Y-m-d');
foreach ($streak_dates as $sd) {
    if ($sd === $check_d) { $streak++; $check_d = date('Y-m-d', strtotime($check_d . ' -1 day')); }
    else break;
}

// --- Heatmap Data: 91 hari terakhir ---
$heatmap_q = $conn->prepare("SELECT DATE(created_at) as d, COUNT(*) as cnt FROM todos 
    WHERE user_id=:uid AND status='completed' AND created_at >= DATE_SUB(CURDATE(),INTERVAL 91 DAY)
    GROUP BY DATE(created_at)");
$heatmap_q->execute([':uid' => $user_id]);
$heatmap_raw = $heatmap_q->fetchAll();
$heatmap = [];
foreach ($heatmap_raw as $row) { $heatmap[$row['d']] = (int)$row['cnt']; }
$max_cnt = max(array_merge([1], array_values($heatmap)));

// Build 13 weeks (91 days)
$days = [];
for ($i = 90; $i >= 0; $i--) {
    $days[] = date('Y-m-d', strtotime("-$i days"));
}
// Pad to start on Monday
$first_weekday = (int)date('N', strtotime($days[0]));
$pad = $first_weekday - 1;
$padded = array_merge(array_fill(0, $pad, null), $days);

function heatColor($cnt, $max) {
    if ($cnt === 0) return '#E2E8F0';
    $ratio = min($cnt / $max, 1);
    if ($ratio < 0.25) return '#86EFAC';
    if ($ratio < 0.5)  return '#4ADE80';
    if ($ratio < 0.75) return '#22C55E';
    return '#15803D';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neo-Todo | Statistik</title>
    <link rel="stylesheet" href="style.css">
    <!-- Load GSAP Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <style>
        .stat-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap:20px; margin-bottom:30px; }
        .stat-box { background:#FFF; border:3px solid #000; box-shadow:5px 5px 0px #000; padding:20px; text-align:center; }
        .stat-box .val { font-size:2.5rem; font-weight:900; line-height:1; }
        .stat-box .lbl { font-size:0.8rem; text-transform:uppercase; font-weight:700; margin-top:5px; }
        .heatmap-wrap { background:#FFF; border:3px solid #000; box-shadow:5px 5px 0px #000; padding:25px; }
        .heatmap-grid { display:grid; grid-template-columns: repeat(13, 1fr); gap:4px; }
        .heatmap-week { display:flex; flex-direction:column; gap:4px; }
        .heatmap-cell { width:100%; aspect-ratio:1; border:1px solid rgba(0,0,0,0.15); cursor:default; position:relative; }
        .heatmap-cell:hover::after {
            content: attr(data-tip); position:absolute; bottom:110%; left:50%; transform:translateX(-50%);
            background:#000; color:#FFF; font-size:0.7rem; padding:3px 6px; white-space:nowrap;
            z-index:10; pointer-events:none;
        }
        .heatmap-day-labels { display:flex; gap:4px; margin-top:6px; }
        .heatmap-day-label { font-size:0.65rem; font-weight:700; text-align:center; flex:1; }
        .legend { display:flex; gap:6px; align-items:center; margin-top:12px; font-size:0.8rem; font-weight:700; }
        .legend-cell { width:14px; height:14px; border:1px solid #000; }
    </style>
</head>
<body>
<div class="dashboard-container">
    <?php include 'sidebar.php'; ?>
    <div class="dashboard-content">
        <div class="dashboard-header">
            <div>
                <h1 style="margin:0;">📊 Statistik & Heatmap</h1>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span class="user-info">User: <?php echo htmlspecialchars($username); ?></span>
            </div>
        </div>

        <!-- Stat Cards -->
        <div class="stat-grid">
            <div class="stat-box" style="background:#FFDE47;">
                <div class="val"><?php echo $total_tasks; ?></div>
                <div class="lbl">📝 Total Tugas</div>
            </div>
            <div class="stat-box" style="background:#86EFAC;">
                <div class="val"><?php echo $total_done; ?></div>
                <div class="lbl">✅ Selesai</div>
            </div>
            <div class="stat-box" style="background:#93C5FD;">
                <div class="val"><?php echo $done_today; ?></div>
                <div class="lbl">⚡ Selesai Hari Ini</div>
            </div>
            <div class="stat-box" style="background:#FDA4AF;">
                <div class="val"><?php echo $streak; ?></div>
                <div class="lbl">🔥 Streak (Hari)</div>
            </div>
            <div class="stat-box">
                <div class="val"><?php echo $avg_per_day; ?></div>
                <div class="lbl">📈 Rata-rata/Hari</div>
            </div>
            <div class="stat-box">
                <div class="val"><?php echo $total_tasks > 0 ? round($total_done/$total_tasks*100) : 0; ?>%</div>
                <div class="lbl">🎯 Tingkat Selesai</div>
            </div>
        </div>

        <!-- Heatmap -->
        <div class="heatmap-wrap">
            <h2 style="margin-top:0;">Aktivitas 13 Minggu Terakhir</h2>
            <div class="heatmap-grid">
                <?php
                $weeks = array_chunk($padded, 7);
                foreach ($weeks as $week): ?>
                    <div class="heatmap-week">
                        <?php foreach ($week as $day):
                            if ($day === null) {
                                echo '<div class="heatmap-cell" style="background:transparent;border:none;"></div>';
                            } else {
                                $cnt = $heatmap[$day] ?? 0;
                                $col = heatColor($cnt, $max_cnt);
                                $tip = $day . ': ' . $cnt . ' tugas selesai';
                                echo '<div class="heatmap-cell" style="background:' . $col . ';" data-tip="' . $tip . '" title="' . $tip . '"></div>';
                            }
                        endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="legend">
                <span>Sedikit</span>
                <div class="legend-cell" style="background:#E2E8F0;"></div>
                <div class="legend-cell" style="background:#86EFAC;"></div>
                <div class="legend-cell" style="background:#4ADE80;"></div>
                <div class="legend-cell" style="background:#22C55E;"></div>
                <div class="legend-cell" style="background:#15803D;"></div>
                <span>Banyak</span>
            </div>
        </div>
    </div>
</div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof gsap !== 'undefined') {
                const tl = gsap.timeline({ defaults: { ease: "power2.out" } });
                tl.from(".sidebar-item", { x: -20, opacity: 0, stagger: 0.05, duration: 0.4, clearProps: "all" })
                  .from(".dashboard-header", { y: -20, opacity: 0, duration: 0.4, clearProps: "all" }, "-=0.3")
                  .from(".stat-box", { scale: 0.9, opacity: 0, stagger: 0.06, duration: 0.4, ease: "back.out(1.5)", clearProps: "all" }, "-=0.3")
                  .from(".heatmap-wrap", { y: 30, opacity: 0, duration: 0.5, clearProps: "all" }, "-=0.2")
                  .from(".heatmap-cell", { scale: 0, opacity: 0, stagger: 0.002, duration: 0.3, clearProps: "all" }, "-=0.3");
            }
        });
    </script>
</body>
</html>
