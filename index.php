<?php
// index.php
session_start();
require_once 'koneksi.php';

// Proteksi halaman - jika belum login, redirect ke login page
if (!isset($_SESSION['user_id'])) {
    header("Location: auth_login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Ambil nama lengkap dari database jika tersedia
$display_name = $username;
try {
    $stmt_user = $conn->prepare("SELECT nama FROM users WHERE id = :id");
    $stmt_user->execute([':id' => $user_id]);
    $db_user = $stmt_user->fetch();
    if ($db_user && !empty($db_user['nama'])) {
        $display_name = $db_user['nama'];
    }
} catch (PDOException $e) {
    // Abaikan jika database error
}

// ====================================================
// DASHBOARD CONTROL CENTER — Data Queries
// ====================================================

// --- Helper: Greeting berdasarkan jam ---
$hour = (int)date('G');
if ($hour >= 5 && $hour < 12)       $greeting_word = 'Selamat Pagi';
elseif ($hour >= 12 && $hour < 15)  $greeting_word = 'Selamat Siang';
elseif ($hour >= 15 && $hour < 19)  $greeting_word = 'Selamat Sore';
else                                 $greeting_word = 'Selamat Malam';

// --- Helper: Tanggal Indonesia ---
$days_id   = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$months_id = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$today_date_str = $days_id[date('w')] . ', ' . date('j') . ' ' . $months_id[(int)date('n')] . ' ' . date('Y');

// --- Helper: Quote motivasi (array sederhana, dipilih acak per hari) ---
$motivasi_quotes = [
    "Produktivitas bukan tentang seberapa sibuk kamu, tapi seberapa efektif kamu.",
    "Mulai dari yang kecil, konsisten, dan lihat hasilnya seiring waktu.",
    "Setiap tugas yang kamu selesaikan adalah investasi untuk dirimu.",
    "Hari yang baik dimulai dari langkah pertama yang kamu ambil sekarang.",
    "Fokus pada progres, bukan kesempurnaan.",
    "Disiplin adalah jembatan antara tujuan dan pencapaian.",
    "Kamu tidak harus sempurna, cukup lebih baik dari kemarin.",
    "Satu tugas selesai lebih baik dari sepuluh tugas tertunda.",
    "Konsistensi kecil mengalahkan motivasi besar yang tidak konsisten.",
    "Waktumu terbatas, jadi jangan sia-siakan dengan menjalani hidup orang lain.",
];
$daily_quote = $motivasi_quotes[date('z') % count($motivasi_quotes)];

try {
    // --- Summary Cards ---
    $stmt_total = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = :uid");
    $stmt_total->execute([':uid' => $user_id]);
    $total_tasks = (int)$stmt_total->fetchColumn();

    $stmt_pending = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = :uid AND status = 'pending'");
    $stmt_pending->execute([':uid' => $user_id]);
    $total_pending = (int)$stmt_pending->fetchColumn();

    $stmt_comp = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = :uid AND status = 'completed'");
    $stmt_comp->execute([':uid' => $user_id]);
    $total_completed = (int)$stmt_comp->fetchColumn();

    $stmt_today_dl = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = :uid AND DATE(due_date) = CURDATE() AND status = 'pending'");
    $stmt_today_dl->execute([':uid' => $user_id]);
    $deadline_today = (int)$stmt_today_dl->fetchColumn();

    $stmt_high = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = :uid AND priority = 'high' AND status = 'pending'");
    $stmt_high->execute([':uid' => $user_id]);
    $high_priority = (int)$stmt_high->fetchColumn();

    $stmt_week = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = :uid AND YEARWEEK(due_date, 1) = YEARWEEK(CURDATE(), 1) AND status = 'pending'");
    $stmt_week->execute([':uid' => $user_id]);
    $week_tasks = (int)$stmt_week->fetchColumn();

    // --- Progress Hari Ini ---
    $stmt_done_today = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = :uid AND status = 'completed' AND DATE(created_at) = CURDATE()");
    $stmt_done_today->execute([':uid' => $user_id]);
    $completed_today = (int)$stmt_done_today->fetchColumn();
    $today_total = $completed_today + $deadline_today;
    $today_progress_percent = $today_total > 0 ? min(100, round(($completed_today / $today_total) * 100)) : 0;

    // --- Progress keseluruhan (untuk progress bar section lama) ---
    $progress_percent = $total_tasks > 0 ? round(($total_completed / $total_tasks) * 100) : 0;

    // --- Target Harian (statis 10, bisa dikembangkan) ---
    $daily_target = 10;
    $daily_target_percent = min(100, round(($completed_today / $daily_target) * 100));

    // --- Level & XP dari user_stats ---
    $conn->prepare("INSERT IGNORE INTO user_stats (user_id) VALUES (:uid)")->execute([':uid' => $user_id]);
    $stat_q = $conn->prepare("SELECT * FROM user_stats WHERE user_id = :uid");
    $stat_q->execute([':uid' => $user_id]);
    $user_stats = $stat_q->fetch();
    $us_level  = (int)($user_stats['level'] ?? 1);
    $us_xp     = (int)($user_stats['xp'] ?? 0);
    $us_streak = (int)($user_stats['streak_days'] ?? 0);
    $xp_per_level = 100;
    $xp_in_level  = $us_xp % $xp_per_level;
    $xp_percent   = min(100, round(($xp_in_level / $xp_per_level) * 100));

    // --- Task Hari Ini (deadline = hari ini, belum selesai) ---
    $stmt_today_tasks = $conn->prepare("SELECT * FROM todos WHERE user_id = :uid AND DATE(due_date) = CURDATE() AND status = 'pending' ORDER BY due_date ASC LIMIT 6");
    $stmt_today_tasks->execute([':uid' => $user_id]);
    $today_tasks = $stmt_today_tasks->fetchAll();

    // --- Prioritas Tinggi (pending, urut deadline terdekat) ---
    $stmt_prio = $conn->prepare("SELECT * FROM todos WHERE user_id = :uid AND priority = 'high' AND status = 'pending' ORDER BY due_date ASC, created_at ASC LIMIT 6");
    $stmt_prio->execute([':uid' => $user_id]);
    $high_tasks = $stmt_prio->fetchAll();

    // --- Aktivitas Terakhir ---
    $stmt_act = $conn->prepare("SELECT * FROM activity_logs WHERE user_id = :uid ORDER BY created_at DESC LIMIT 8");
    $stmt_act->execute([':uid' => $user_id]);
    $recent_activities = $stmt_act->fetchAll();

    // --- Habit Hari Ini ---
    $today_ymd = date('Y-m-d');
    $stmt_habits_today = $conn->prepare(
        "SELECT h.*, (SELECT COUNT(*) FROM habit_logs l WHERE l.habit_id = h.id AND l.log_date = :today) AS checked_today
         FROM habits h WHERE h.user_id = :uid ORDER BY h.created_at ASC LIMIT 6"
    );
    $stmt_habits_today->execute([':uid' => $user_id, ':today' => $today_ymd]);
    $habits_today = $stmt_habits_today->fetchAll();
    $habits_total = count($habits_today);
    $habits_done  = array_sum(array_column($habits_today, 'checked_today'));
    $habits_percent = $habits_total > 0 ? round(($habits_done / $habits_total) * 100) : 0;

    // --- Pomodoro hari ini ---
    $stmt_pom = $conn->prepare("SELECT COUNT(*) FROM pomodoro_sessions WHERE user_id = :uid AND DATE(completed_at) = CURDATE()");
    $stmt_pom->execute([':uid' => $user_id]);
    $pom_today = (int)$stmt_pom->fetchColumn();
    $stmt_pom_total = $conn->prepare("SELECT COUNT(*) FROM pomodoro_sessions WHERE user_id = :uid");
    $stmt_pom_total->execute([':uid' => $user_id]);
    $pom_total = (int)$stmt_pom_total->fetchColumn();

    // --- Achievement terbaru (dari logika gamifikasi) ---
    $achievements_all = [
        ['icon'=>'🌱','name'=>'Pemula','desc'=>'Selesaikan tugas pertama','unlocked'=> $total_completed >= 1],
        ['icon'=>'🔥','name'=>'Semangat','desc'=>'Selesaikan 10 tugas','unlocked'=> $total_completed >= 10],
        ['icon'=>'💪','name'=>'Produktif','desc'=>'Selesaikan 50 tugas','unlocked'=> $total_completed >= 50],
        ['icon'=>'🏆','name'=>'Legenda','desc'=>'Selesaikan 100 tugas','unlocked'=> $total_completed >= 100],
        ['icon'=>'🍅','name'=>'Pomodoro Starter','desc'=>'Selesaikan 1 sesi Pomodoro','unlocked'=> $pom_total >= 1],
        ['icon'=>'👑','name'=>'Pomodoro King','desc'=>'Selesaikan 10 sesi Pomodoro','unlocked'=> $pom_total >= 10],
        ['icon'=>'⚡','name'=>'Level Up!','desc'=>'Raih Level 5','unlocked'=> $us_level >= 5],
        ['icon'=>'🚀','name'=>'Elite','desc'=>'Raih Level 10','unlocked'=> $us_level >= 10],
    ];
    $unlocked_achievements = array_values(array_filter($achievements_all, fn($a) => $a['unlocked']));
    // Ambil 2 terbaru yang unlocked
    $latest_achievements = array_slice(array_reverse($unlocked_achievements), 0, 2);

    // --- Kalender Mini (bulan ini + count task per tanggal) ---
    $cal_year  = (int)date('Y');
    $cal_month = (int)date('n');
    $cal_today = (int)date('j');
    $cal_first_dow = (int)date('w', mktime(0,0,0,$cal_month,1,$cal_year)); // 0=Sun
    $cal_days_in_month = (int)date('t');
    // Ambil count tasks per tanggal di bulan ini
    $stmt_cal = $conn->prepare(
        "SELECT DAY(due_date) as day, COUNT(*) as cnt
         FROM todos WHERE user_id = :uid AND YEAR(due_date) = :yr AND MONTH(due_date) = :mo AND status = 'pending'
         GROUP BY DAY(due_date)"
    );
    $stmt_cal->execute([':uid' => $user_id, ':yr' => $cal_year, ':mo' => $cal_month]);
    $cal_task_counts = [];
    foreach ($stmt_cal->fetchAll() as $row) {
        $cal_task_counts[(int)$row['day']] = (int)$row['cnt'];
    }

} catch (PDOException $e) {
    // Fallback values agar dashboard tidak error jika query gagal
    $total_tasks = $total_pending = $total_completed = 0;
    $deadline_today = $high_priority = $week_tasks = 0;
    $completed_today = $today_progress_percent = $progress_percent = 0;
    $daily_target = 10; $daily_target_percent = 0;
    $us_level = 1; $us_xp = 0; $us_streak = 0; $xp_percent = 0; $xp_in_level = 0;
    $today_tasks = $high_tasks = $recent_activities = $habits_today = [];
    $habits_total = $habits_done = $habits_percent = 0;
    $pom_today = $pom_total = 0;
    $unlocked_achievements = $latest_achievements = [];
    $cal_task_counts = []; $cal_today = (int)date('j');
    $cal_first_dow = (int)date('w', mktime(0,0,0,(int)date('n'),1,(int)date('Y')));
    $cal_days_in_month = (int)date('t'); $cal_year = (int)date('Y'); $cal_month = (int)date('n');
}

// Helper untuk menghasilkan warna latar badge tag yang acak & pastel secara konsisten
function getTagColor($tag) {
    $colors = [
        '#FDE047', // Light Yellow
        '#FDA4AF', // Light Rose
        '#86EFAC', // Light Green
        '#93C5FD', // Light Blue
        '#C084FC', // Light Purple
        '#FDBA74', // Light Orange
        '#FED7AA'  // Light Peach
    ];
    $hash = crc32(strtolower(trim($tag)));
    return $colors[abs($hash) % count($colors)];
}

// Ambil query pencarian jika ada
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
// Ambil filter status tugas
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all'; // 'all', 'pending', 'completed'

try {
    $sql = "SELECT * FROM todos WHERE user_id = :user_id";
    $params = [':user_id' => $user_id];

    if ($filter === 'pending') {
        $sql .= " AND status = 'pending'";
    } elseif ($filter === 'completed') {
        $sql .= " AND status = 'completed'";
    }

    if ($search_query !== '') {
        // Jika pencarian diawali dengan #, cari pada kolom tag atau nama tugas
        if (strpos($search_query, '#') === 0) {
            $search_tag = ltrim($search_query, '#');
            $sql .= " AND (tag LIKE :search_tag OR task_name LIKE :search_raw)";
            $params[':search_tag'] = '%' . $search_tag . '%';
            $params[':search_raw'] = '%' . $search_query . '%';
        } else {
            $sql .= " AND (task_name LIKE :search_name OR tag LIKE :search_tag)";
            $params[':search_name'] = '%' . $search_query . '%';
            $params[':search_tag'] = '%' . $search_query . '%';
        }
    }

    $sql .= " ORDER BY sort_order ASC, created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $todos = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Gagal mengambil data tugas: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neo-Todo | Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <!-- Load GSAP Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <!-- Sortable.js for Drag & Drop -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.2/Sortable.min.js"></script>
</head>
<body>
<!-- Focus Mode Overlay -->
<div id="focus-overlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.85); z-index:800; justify-content:center; align-items:flex-start; padding-top:40px; overflow-y:auto;">
    <div style="width:min(700px,95vw)">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h2 style="color:#FFDE47; margin:0;">🎯 Focus Mode</h2>
            <button onclick="toggleFocusMode()" style="background:#EF4444; border:3px solid #FFF; color:#FFF; font-weight:900; padding:8px 16px; cursor:pointer;">✕ Keluar Focus</button>
        </div>
        <div id="focus-task-list">
            <?php
            try {
                $stmt_focus = $conn->prepare("SELECT * FROM todos WHERE user_id = :uid AND status = 'pending' ORDER BY sort_order ASC, created_at DESC");
                $stmt_focus->execute([':uid' => $user_id]);
                $focus_todos = $stmt_focus->fetchAll();
                if (empty($focus_todos)): ?>
                    <div style="text-align:center; padding:40px; color:#FFF; font-weight:700;">
                        🎉 Semua tugas kelar! Waktunya santai.
                    </div>
                <?php else: ?>
                    <?php foreach ($focus_todos as $ft): ?>
                        <div class="todo-item priority-<?php echo htmlspecialchars($ft['priority']); ?>" style="margin-bottom: 15px; background: #FFF; border: 3px solid #000; box-shadow: 4px 4px 0px #000; padding: 14px; display: flex; justify-content: space-between; align-items: center; gap: 12px;">
                            <span style="font-size:1.1rem; font-weight:700; color:#000;"><?php echo htmlspecialchars($ft['task_name']); ?></span>
                            <a href="crud_edit.php?id=<?php echo $ft['id']; ?>&action=toggle" class="btn btn-success" style="padding: 8px 16px; font-weight: 700; text-decoration: none;">Selesai</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif;
            } catch (PDOException $e) {
                echo '<div style="color:#FFF;">Gagal memuat tugas.</div>';
            }
            ?>
        </div>
    </div>
</div>

<div class="dashboard-container">
    <?php include 'sidebar.php'; ?>
    <div class="dashboard-content">
        <!-- Dashboard Header (existing) -->
        <div class="dashboard-header">
            <div>
                <h1>NEO-TODO</h1>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span class="reward-badge" data-testid="reward-badge">🏆 <?php echo $completed_today; ?> Tugas Rampung Hari Ini!</span>
                <button onclick="toggleFocusMode()" class="btn btn-secondary btn-sm" style="font-size:0.8rem;" title="Focus Mode">🎯 Focus Mode</button>
                <span class="user-info">User: <?php echo htmlspecialchars($username); ?></span>
            </div>
        </div>

        <!-- ====================================================
             DASHBOARD CONTROL CENTER — NEW 2-COLUMN LAYOUT
             ==================================================== -->
        <div class="dashboard-layout">
            
            <!-- KOLOM UTAMA (Main Column - Left) -->
            <div class="main-column">
                
                <!-- 1. Greeting & Quick Actions -->
                <div class="greeting-section">
                    <div class="greeting-info">
                        <div class="greeting-text">
                            <div class="greeting-date"><?php echo $today_date_str; ?></div>
                             <h2><?php echo $greeting_word ?>, <?php echo htmlspecialchars(ucfirst($display_name)); ?>! 👋</h2>
                        </div>
                        <div class="quick-actions">
                            <button onclick="openQuickAddModal()" class="quick-action-btn">➕ Tambah Task</button>
                            <button onclick="toggleFocusMode()" class="quick-action-btn">🎯 Focus Mode</button>
                        </div>
                    </div>
                    <div class="greeting-quote">
                        "<?php echo htmlspecialchars($daily_quote); ?>"
                    </div>
                </div>

                <!-- 2. Summary Cards Grid (3 columns) -->
                <div class="summary-cards">
                    <div class="summary-card">
                        <div class="sc-icon">📋</div>
                        <div class="summary-card-details">
                            <span class="sc-value"><?php echo $total_tasks; ?></span>
                            <span class="sc-label">Total Task</span>
                        </div>
                    </div>
                    <div class="summary-card">
                        <div class="sc-icon">⏳</div>
                        <div class="summary-card-details">
                            <span class="sc-value"><?php echo $total_pending; ?></span>
                            <span class="sc-label">Belum Selesai</span>
                        </div>
                    </div>
                    <div class="summary-card">
                        <div class="sc-icon">✅</div>
                        <div class="summary-card-details">
                            <span class="sc-value"><?php echo $total_completed; ?></span>
                            <span class="sc-label">Sudah Selesai</span>
                        </div>
                    </div>
                    <div class="summary-card">
                        <div class="sc-icon">🔔</div>
                        <div class="summary-card-details">
                            <span class="sc-value"><?php echo $deadline_today; ?></span>
                            <span class="sc-label">Deadline Hari Ini</span>
                        </div>
                    </div>
                    <div class="summary-card" style="border-left-color: #EF4444;">
                        <div class="sc-icon" style="background:#fee2e2;">🚨</div>
                        <div class="summary-card-details">
                            <span class="sc-value" style="color: #b91c1c;"><?php echo $high_priority; ?></span>
                            <span class="sc-label">Prioritas Tinggi</span>
                        </div>
                    </div>
                    <div class="summary-card">
                        <div class="sc-icon">📆</div>
                        <div class="summary-card-details">
                            <span class="sc-value"><?php echo $week_tasks; ?></span>
                            <span class="sc-label">Minggu Ini</span>
                        </div>
                    </div>
                </div>

                <!-- 3. Focus Panels: Task Hari Ini & Prioritas Tinggi (Side-by-Side) -->
                <div class="focus-panels">
                    
                    <!-- Task Hari Ini -->
                    <div class="panel-card">
                        <h3>
                            <span>🗓️ Hari Ini</span>
                            <span class="panel-count-badge"><?php echo count($today_tasks); ?></span>
                        </h3>
                        <div class="panel-task-list">
                            <?php if (empty($today_tasks)): ?>
                                <div class="panel-empty">
                                    <span class="panel-empty-icon">🎉</span>
                                    <span>Hari ini bersih. Nikmati harimu!</span>
                                </div>
                            <?php else: ?>
                                <?php foreach($today_tasks as $t): ?>
                                    <div class="panel-task-item">
                                        <span class="panel-task-title"><?php echo htmlspecialchars($t['task_name']); ?></span>
                                        <?php if ($t['due_date']): ?>
                                            <span class="panel-task-time">⏰ <?php echo date('H:i', strtotime($t['due_date'])); ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Prioritas Tinggi -->
                    <div class="panel-card" style="border-color: #EF4444; box-shadow: 4px 4px 0px #EF4444;">
                        <h3>
                            <span style="color: #b91c1c;">🚨 Prioritas Tinggi</span>
                            <span class="panel-count-badge" style="background:#b91c1c;"><?php echo count($high_tasks); ?></span>
                        </h3>
                        <div class="panel-task-list">
                            <?php if (empty($high_tasks)): ?>
                                <div class="panel-empty">
                                    <span class="panel-empty-icon">😌</span>
                                    <span>Tidak ada tugas prioritas tinggi.</span>
                                </div>
                            <?php else: ?>
                                <?php foreach($high_tasks as $t): ?>
                                    <div class="panel-task-item" style="border-left: 4px solid #EF4444;">
                                        <span class="panel-task-title"><?php echo htmlspecialchars($t['task_name']); ?></span>
                                        <?php if ($t['due_date']): ?>
                                            <span class="panel-task-time"><?php echo date('d M', strtotime($t['due_date'])); ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- 4. Lower Panels: Aktivitas Terakhir & Achievements (Side-by-Side) -->
                <div class="focus-panels" style="margin-top: 24px;">
                    
                    <!-- Widget Aktivitas Terakhir -->
                    <div class="panel-card activity-card" style="min-height: auto;">
                        <h3>⚡ Aktivitas Terakhir</h3>
                        <?php if (empty($recent_activities)): ?>
                            <div class="panel-empty" style="min-height: auto; padding: 14px;">
                                <span class="panel-empty-icon" style="font-size: 1.3rem;">📭</span>
                                <span>Belum ada log aktivitas baru.</span>
                            </div>
                        <?php else: ?>
                            <div class="timeline">
                                <?php 
                                $act_icons = [
                                    'task_created'  => ['icon'=>'➕','class'=>'dot-created'],
                                    'task_completed'=> ['icon'=>'✅','class'=>'dot-completed'],
                                    'task_updated'  => ['icon'=>'✏️','class'=>'dot-updated'],
                                    'pomodoro_done' => ['icon'=>'🍅','class'=>'dot-pomodoro'],
                                    'habit_checkin' => ['icon'=>'🔥','class'=>'dot-habit'],
                                ];
                                foreach ($recent_activities as $act):
                                    $act_info = $act_icons[$act['action_type']] ?? ['icon'=>'•','class'=>'dot-updated'];
                                    $act_time_diff = time() - strtotime($act['created_at']);
                                    if ($act_time_diff < 60)           $act_time_str = 'Baru saja';
                                    elseif ($act_time_diff < 3600)     $act_time_str = round($act_time_diff/60) . ' mnt lalu';
                                    elseif ($act_time_diff < 86400)    $act_time_str = round($act_time_diff/3600) . ' jam lalu';
                                    else                               $act_time_str = date('d M', strtotime($act['created_at']));
                                ?>
                                <div class="timeline-item">
                                    <div class="timeline-dot <?php echo $act_info['class']; ?>"><?php echo $act_info['icon']; ?></div>
                                    <div class="timeline-content">
                                        <div class="timeline-desc" title="<?php echo htmlspecialchars($act['description']); ?>" style="font-size: 0.78rem; font-weight: 700; color: #000;">
                                            <?php echo htmlspecialchars($act['description']); ?>
                                        </div>
                                        <div class="timeline-time" style="font-size: 0.7rem; opacity: 0.6; font-weight: 500;"><?php echo $act_time_str; ?></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Widget Achievement Terbaru -->
                    <div class="panel-card achievement-card-widget" style="min-height: auto;">
                        <h3>
                            <span>🏆 Achievement</span>
                            <a href="gamifikasi.php" class="calendar-link">Semua →</a>
                        </h3>
                        <?php if (empty($latest_achievements)): ?>
                            <div class="panel-empty" style="min-height: auto; padding: 14px;">
                                <span class="panel-empty-icon" style="font-size: 1.3rem;">🔒</span>
                                <span>Belum ada achievement dibuka.</span>
                            </div>
                        <?php else: ?>
                            <div class="ach-list" style="display: flex; flex-direction: column; gap: 8px;">
                                <?php foreach($latest_achievements as $ach): ?>
                                <div class="ach-item" style="display: flex; align-items: center; gap: 10px; padding: 8px; background: #F8FAFC; border: 2px solid #000;">
                                    <div class="ach-item-icon" style="font-size: 1.5rem;"><?php echo $ach['icon']; ?></div>
                                    <div class="ach-item-details" style="display: flex; flex-direction: column;">
                                        <div class="ach-item-name" style="font-size: 0.8rem; font-weight: 900; text-transform: uppercase;"><?php echo htmlspecialchars($ach['name']); ?></div>
                                        <div class="ach-item-desc" style="font-size: 0.7rem; opacity: 0.7; font-weight: 500;"><?php echo htmlspecialchars($ach['desc']); ?></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>

            </div>

            <!-- KOLOM WIDGET (Widget Column - Right) -->
            <div class="widget-column">
                
                <!-- 1. Widget Profil & Gamifikasi (Unified Card) -->
                <div class="profile-gamification-card">
                    <div class="pg-header">
                        <div class="pg-avatar">👤</div>
                        <div class="pg-user-details">
                            <span class="pg-username"><?php echo htmlspecialchars($username); ?></span>
                            <span class="pg-level-badge">LEVEL <?php echo $us_level; ?></span>
                        </div>
                    </div>
                    
                    <div class="pg-xp-section">
                        <div class="pg-xp-label">
                            <span>Progres XP</span>
                            <span><?php echo $xp_in_level; ?> / 100 XP</span>
                        </div>
                        <div class="pg-xp-bar" title="<?php echo $us_xp; ?> total XP">
                            <div class="pg-xp-fill" style="width: <?php echo $xp_percent; ?>%;"></div>
                        </div>
                    </div>
                    
                    <div class="pg-stats-grid">
                        <div class="pg-stat-item">
                            <span class="pg-stat-icon">🔥</span>
                            <div class="pg-stat-info">
                                <span class="pg-stat-val"><?php echo $us_streak; ?> Hari</span>
                                <span class="pg-stat-lbl">Streak</span>
                            </div>
                        </div>
                        <div class="pg-stat-item">
                            <span class="pg-stat-icon">🎯</span>
                            <div class="pg-stat-info">
                                <span class="pg-stat-val"><?php echo $completed_today; ?>/<?php echo $daily_target; ?></span>
                                <span class="pg-stat-lbl">Target Hari Ini</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Widget Mini Kalender -->
                <div class="calendar-card">
                    <div class="calendar-header">
                        <h3>📅 <?php echo $months_id[$cal_month] . ' ' . $cal_year; ?></h3>
                        <a href="kalender.php" class="calendar-link">Semua →</a>
                    </div>
                    <div class="calendar-grid">
                        <?php foreach(['Min','Sen','Sel','Rab','Kam','Jum','Sab'] as $dn): ?>
                            <div class="cal-day-lbl"><?php echo $dn; ?></div>
                        <?php endforeach; ?>
                        
                        <?php for($i = 0; $i < $cal_first_dow; $i++): ?>
                            <div class="cal-cell empty"></div>
                        <?php endfor; ?>
                        
                        <?php for($d = 1; $d <= $cal_days_in_month; $d++): 
                            $has_tasks = isset($cal_task_counts[$d]) && $cal_task_counts[$d] > 0;
                            $is_today  = ($d === $cal_today);
                        ?>
                            <div class="cal-cell <?php echo $is_today ? 'today' : ($has_tasks ? 'has-tasks' : ''); ?>"
                                 title="<?php echo $d . ' ' . $months_id[$cal_month]; if ($has_tasks) echo ' — ' . $cal_task_counts[$d] . ' task'; ?>">
                                <?php echo $d; ?>
                                <?php if ($has_tasks && !$is_today): ?><span class="cal-task-dot"></span><?php endif; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- 3. Widget Habit Tracker -->
                <div class="habit-widget-card">
                    <h3>
                        <span>🔥 Habit Hari Ini</span>
                        <a href="habit.php" style="font-size:0.7rem; font-weight:700; text-decoration:none; color:#3B82F6; text-transform:uppercase;">Kelola →</a>
                    </h3>
                    <?php if (empty($habits_today)): ?>
                        <div class="panel-empty" style="min-height: auto; padding: 14px;">
                            <span class="panel-empty-icon" style="font-size: 1.3rem;">💤</span>
                            <span>Belum ada habit aktif hari ini.</span>
                        </div>
                    <?php else: ?>
                        <div class="habit-widget-list">
                            <?php foreach($habits_today as $h): ?>
                            <div class="habit-widget-item">
                                <span class="hw-name">
                                    <span class="hw-dot" style="background-color:<?php echo htmlspecialchars($h['color']); ?>; border-color:<?php echo htmlspecialchars($h['color']); ?>;"></span>
                                    <?php echo htmlspecialchars($h['name']); ?>
                                </span>
                                <a href="crud_habit.php?action=<?php echo $h['checked_today'] ? 'undo' : 'checkin'; ?>&id=<?php echo $h['id']; ?>" class="hw-check-btn">
                                    <?php echo $h['checked_today'] ? '✅' : '⬜'; ?>
                                </a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="habit-widget-progress">
                            <div class="habit-wp-bar">
                                <div class="habit-wp-fill" style="width:<?php echo $habits_percent; ?>%"></div>
                            </div>
                            <div class="habit-wp-label">
                                <span>Kemajuan</span>
                                <span><?php echo $habits_done; ?>/<?php echo $habits_total; ?> Selesai</span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 4. Widget Pomodoro Focus -->
                <div class="pomodoro-card">
                    <div class="pom-icon-box">🍅</div>
                    <div class="pom-details">
                        <span class="pom-widget-title">Fokus Pomodoro</span>
                        <span class="pom-widget-subtitle">Selesai hari ini: <strong><?php echo $pom_today; ?> sesi</strong></span>
                        <div class="pom-widget-action">
                            <a href="pomodoro.php" class="pom-btn">▶ Mulai Fokus</a>
                        </div>
                    </div>
                </div>

            </div> <!-- /widget-column -->
            
        </div> <!-- /dashboard-layout -->
    </div><!-- end dashboard-content -->
</div><!-- end dashboard-container -->


    <!-- Vanilla Javascript & GSAP untuk Micro-Interactions -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // 1. GSAP Entrance Animations (Dashboard Page Load)
            if (typeof gsap !== 'undefined') {
                const tl = gsap.timeline({ defaults: { ease: "power2.out" } });

                // Set target awal & jalankan animasi, lalu bersihkan properti inline (clearProps) agar tidak konflik dengan transisi CSS
                tl.from(".sidebar-item", { x: -20, opacity: 0, stagger: 0.05, duration: 0.4, clearProps: "all" })
                  .from(".dashboard-header", { y: -20, opacity: 0, duration: 0.4, clearProps: "all" }, "-=0.3")
                  .from(".greeting-section", { scale: 0.98, y: 20, opacity: 0, duration: 0.4, clearProps: "all" }, "-=0.3")
                  .from(".summary-card", { y: 20, opacity: 0, stagger: 0.04, duration: 0.4, clearProps: "all" }, "-=0.3")
                  .from(".focus-panels .panel-card", { y: 20, opacity: 0, stagger: 0.06, duration: 0.4, clearProps: "all" }, "-=0.2")
                  .from(".widget-column > div", { x: 20, opacity: 0, stagger: 0.06, duration: 0.4, clearProps: "all" }, "-=0.3");
            }

            // Focus Mode toggle
            window.toggleFocusMode = function() {
                const overlay = document.getElementById('focus-overlay');
                const isHidden = overlay.style.display === 'none';
                if (isHidden) {
                    overlay.style.display = 'flex';
                    document.body.style.overflow = 'hidden';
                } else {
                    overlay.style.display = 'none';
                    document.body.style.overflow = '';
                }
            };

            // Quick-Add Modal Actions
            window.openQuickAddModal = function() {
                const modal = document.getElementById('quick-add-modal');
                if (modal) {
                    modal.classList.add('active');
                    const inputField = document.getElementById('modal-todo-input');
                    if (inputField) inputField.focus();
                }
            };

            window.closeQuickAddModal = function() {
                const modal = document.getElementById('quick-add-modal');
                if (modal) {
                    modal.classList.remove('active');
                }
            };
        });
    </script>

    <!-- Quick-Add Task Modal Overlay -->
    <div id="quick-add-modal" class="modal-overlay">
        <div class="modal-box">
            <div class="modal-header">
                <h3>➕ Tambah Tugas Cepat</h3>
                <button onclick="closeQuickAddModal()" class="modal-close-btn">&times;</button>
            </div>
            <form action="crud_tambah.php" method="POST">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="modal-todo-input" style="font-weight: 700; display: block; margin-bottom: 4px;">Nama Tugas</label>
                    <input type="text" id="modal-todo-input" name="task_name" placeholder="Tulis tugas baru Anda..." required style="width: 100%; padding: 12px; font-family: 'Space Grotesk', sans-serif; font-weight: 700; border: 2px solid #000; outline: none; background: #FFF;">
                </div>
                
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="modal-todo-due-date" style="font-weight: 700; display: block; margin-bottom: 4px;">Tenggat Waktu</label>
                    <input type="datetime-local" id="modal-todo-due-date" name="due_date" style="width: 100%; padding: 10px; font-family: 'Space Grotesk', sans-serif; font-weight: 700; border: 2px solid #000; outline: none; background: #FFF;">
                </div>
                
                <div class="form-group" style="margin-bottom: 15px;">
                    <label style="font-weight: 700; display: block; margin-bottom: 6px;">Prioritas</label>
                    <div class="priority-selector" style="display: flex; gap: 8px;">
                        <label class="priority-option">
                           <input type="radio" name="priority" value="low" checked>
                           <span class="priority-chip chip-low" style="font-size:0.75rem; padding:6px 12px; border:2px solid #000;">Rendah</span>
                        </label>
                        <label class="priority-option">
                           <input type="radio" name="priority" value="medium">
                           <span class="priority-chip chip-medium" style="font-size:0.75rem; padding:6px 12px; border:2px solid #000;">Sedang</span>
                        </label>
                        <label class="priority-option">
                           <input type="radio" name="priority" value="high">
                           <span class="priority-chip chip-high" style="font-size:0.75rem; padding:6px 12px; border:2px solid #000;">Tinggi</span>
                        </label>
                    </div>
                </div>
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="modal-todo-tag" style="font-weight: 700; display: block; margin-bottom: 4px;">Tag / Label</label>
                    <input type="text" id="modal-todo-tag" name="tag" placeholder="Kerja, Kuliah..." style="width: 100%; padding: 12px; font-family: 'Space Grotesk', sans-serif; font-weight: 700; border: 2px solid #000; outline: none; background: #FFF;">
                </div>
                
                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" onclick="closeQuickAddModal()" class="btn btn-secondary" style="padding: 10px 20px; font-weight: 700;">Batal</button>
                    <button type="submit" class="btn btn-success" style="padding: 10px 20px; font-weight: 700;">Tambah</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
