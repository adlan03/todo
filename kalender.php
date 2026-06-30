<?php
// kalender.php — Kalender Tugas Bulanan
session_start();
require_once 'koneksi.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: auth_login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

$month = (int) ($_GET['month'] ?? date('n'));
$year = (int) ($_GET['year'] ?? date('Y'));
$month = max(1, min(12, $month));

$prev_month = $month - 1;
$prev_year = $year;
if ($prev_month < 1) {
    $prev_month = 12;
    $prev_year--;
}
$next_month = $month + 1;
$next_year = $year;
if ($next_month > 12) {
    $next_month = 1;
    $next_year++;
}

// Ambil tugas yang punya due_date di bulan ini
$start = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-01";
$end = date('Y-m-t', strtotime($start));
$stmt = $conn->prepare(
    "SELECT * FROM todos WHERE user_id = :uid AND due_date BETWEEN :start AND :end ORDER BY due_date ASC"
);
$stmt->execute([':uid' => $user_id, ':start' => $start, ':end' => $end . ' 23:59:59']);
$tasks_raw = $stmt->fetchAll();

// Kelompokkan berdasarkan tanggal (Y-m-d)
$tasks_by_day = [];
foreach ($tasks_raw as $t) {
    $day_key = date('Y-m-d', strtotime($t['due_date']));
    $tasks_by_day[$day_key][] = $t;
}

$days_in_month = (int) date('t', strtotime($start));
$first_weekday = (int) date('N', strtotime($start)); // 1=Mon, 7=Sun
$month_names = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$priority_colors = ['high' => '#EF4444', 'medium' => '#F59E0B', 'low' => '#22C55E'];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neo-Todo | Kalender <?php echo $month_names[$month] . ' ' . $year; ?></title>
    <link rel="stylesheet" href="style.css">
    <!-- Load GSAP Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <style>
        .cal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .cal-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            border-left: 3px solid #000;
            border-top: 3px solid #000;
        }

        .cal-weekday {
            text-align: center;
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.8rem;
            padding: 10px;
            background: #FFDE47;
            border-right: 3px solid #000;
            border-bottom: 3px solid #000;
        }

        .cal-day {
            border-right: 3px solid #000;
            border-bottom: 3px solid #000;
            padding: 8px;
            min-height: 90px;
            background: #FFF;
            vertical-align: top;
            position: relative;
        }

        .cal-day.empty {
            background: #F8FAFC;
        }

        .cal-day.today {
            background: #FEF9C3;
        }

        .cal-day-num {
            font-weight: 900;
            font-size: 1rem;
            margin-bottom: 4px;
        }

        .cal-task-dot {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 1px 5px;
            border: 1.5px solid #000;
            margin-bottom: 2px;
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .cal-day.today .cal-day-num {
            background: #000;
            color: #FFDE47;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        <div class="dashboard-content">
            <div class="dashboard-header">
                <div style="display:flex; align-items:center; gap: 15px; flex-wrap:wrap;">
                    <h1 style="margin:0;">📅 Kalender</h1>
                    <div style="display:flex; gap:10px; align-items:center;">
                        <a href="kalender.php?month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>"
                            class="btn btn-secondary btn-sm">‹</a>
                        <strong style="font-size:1.1rem;"><?php echo $month_names[$month] . ' ' . $year; ?></strong>
                        <a href="kalender.php?month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>"
                            class="btn btn-secondary btn-sm">›</a>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <span class="user-info">User: <?php echo htmlspecialchars($username); ?></span>
                </div>
            </div>

            <div class="cal-grid">
                <?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $wd): ?>
                    <div class="cal-weekday"><?php echo $wd; ?></div>
                <?php endforeach; ?>

                <?php
                // Sel kosong awal bulan (Senin = 1)
                for ($i = 1; $i < $first_weekday; $i++) {
                    echo '<div class="cal-day empty"></div>';
                }
                $today_str = date('Y-m-d');
                for ($d = 1; $d <= $days_in_month; $d++) {
                    $date_str = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . str_pad($d, 2, '0', STR_PAD_LEFT);
                    $is_today = ($date_str === $today_str);
                    $day_tasks = $tasks_by_day[$date_str] ?? [];
                    echo '<div class="cal-day' . ($is_today ? ' today' : '') . '">';
                    echo '<div class="cal-day-num">' . $d . '</div>';
                    foreach ($day_tasks as $t) {
                        $pc = $priority_colors[$t['priority']] ?? '#94A3B8';
                        $status_style = $t['status'] === 'completed' ? 'text-decoration:line-through; opacity:0.5;' : '';
                        echo '<span class="cal-task-dot" style="background:' . $pc . '; color:#FFF; ' . $status_style . '" title="' . htmlspecialchars($t['task_name']) . '">';
                        echo htmlspecialchars(mb_substr($t['task_name'], 0, 18));
                        echo '</span>';
                    }
                    echo '</div>';
                }
                ?>
            </div>

            <div style="display:flex; gap:15px; margin-top:15px; flex-wrap:wrap;">
                <span style="display:flex;align-items:center;gap:5px;font-size:0.85rem;font-weight:700;"><span
                        style="width:14px;height:14px;background:#EF4444;border:2px solid #000;display:inline-block;"></span>Tinggi</span>
                <span style="display:flex;align-items:center;gap:5px;font-size:0.85rem;font-weight:700;"><span
                        style="width:14px;height:14px;background:#F59E0B;border:2px solid #000;display:inline-block;"></span>Sedang</span>
                <span style="display:flex;align-items:center;gap:5px;font-size:0.85rem;font-weight:700;"><span
                        style="width:14px;height:14px;background:#22C55E;border:2px solid #000;display:inline-block;"></span>Rendah</span>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof gsap !== 'undefined') {
                const tl = gsap.timeline({ defaults: { ease: "power2.out" } });
                tl.from(".sidebar-item", { x: -20, opacity: 0, stagger: 0.05, duration: 0.4, clearProps: "all" })
                    .from(".dashboard-header", { y: -20, opacity: 0, duration: 0.4, clearProps: "all" }, "-=0.3")
                    .from(".cal-grid", { y: 30, opacity: 0, duration: 0.5, clearProps: "all" }, "-=0.3")
                    .from(".cal-day:not(.empty)", { scale: 0.9, opacity: 0, stagger: 0.01, duration: 0.4, clearProps: "all" }, "-=0.2");
            }
        });
    </script>
</body>

</html>