<?php
// pomodoro.php — Timer Pomodoro Interaktif
session_start();
require_once 'koneksi.php';
if (!isset($_SESSION['user_id'])) { header("Location: auth_login.php"); exit; }
$user_id  = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Ambil total sesi pomodoro user
$stmt = $conn->prepare("SELECT COUNT(*) FROM pomodoro_sessions WHERE user_id = :uid");
$stmt->execute([':uid' => $user_id]);
$total_sessions = $stmt->fetchColumn();

// Ambil sesi hari ini
$stmt2 = $conn->prepare("SELECT COUNT(*) FROM pomodoro_sessions WHERE user_id = :uid AND DATE(completed_at) = CURDATE()");
$stmt2->execute([':uid' => $user_id]);
$today_sessions = $stmt2->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neo-Todo | Pomodoro Timer</title>
    <link rel="stylesheet" href="style.css">
    <!-- Load GSAP Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <style>
        .pomodoro-page { max-width: 520px; margin: 40px auto; }
        .pom-card {
            background: #FFF;
            border: 3px solid #000;
            box-shadow: 6px 6px 0px #000;
            padding: 40px;
            text-align: center;
        }
        .pom-mode-btns { display: flex; gap: 10px; justify-content: center; margin-bottom: 30px; }
        .pom-mode-btn {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700; font-size: 0.85rem; text-transform: uppercase;
            border: 2px solid #000; padding: 8px 16px; cursor: pointer;
            background: #FFF; box-shadow: 3px 3px 0px #000; transition: all 0.1s;
        }
        .pom-mode-btn.active { background: #FFDE47; transform: translate(2px, 2px); box-shadow: 1px 1px 0px #000; }
        .pom-display {
            font-size: 5rem; font-weight: 900; letter-spacing: -3px;
            border: 3px solid #000; padding: 20px 40px; display: inline-block;
            box-shadow: 6px 6px 0px #000; margin: 20px 0; min-width: 260px;
            background: #FFDE47;
        }
        .pom-display.running { background: #86EFAC; }
        .pom-display.break   { background: #93C5FD; }
        .pom-controls { display: flex; gap: 15px; justify-content: center; margin-top: 20px; }
        .pom-stat-row { display: flex; gap: 20px; justify-content: center; margin-top: 30px; }
        .pom-stat {
            border: 2px solid #000; padding: 12px 20px; box-shadow: 3px 3px 0px #000;
            text-align: center; background: #F8FAFC;
        }
        .pom-stat .val { font-size: 1.8rem; font-weight: 900; }
        .pom-stat .lbl { font-size: 0.75rem; text-transform: uppercase; font-weight: 700; }
        .xp-toast {
            position: fixed; bottom: 30px; right: 30px; background: #22C55E;
            color: #FFF; border: 3px solid #000; box-shadow: 4px 4px 0px #000;
            padding: 14px 22px; font-weight: 900; font-size: 1.1rem;
            opacity: 0; pointer-events: none; z-index: 9999;
            transform: translateY(20px); transition: all 0.4s ease;
        }
        .xp-toast.show { opacity: 1; transform: translateY(0); }
        @media (max-width: 600px) {
            .pomodoro-page {
                margin: 10px auto;
                padding: 0 10px;
            }
            .pom-card {
                padding: 24px 16px;
            }
            .pom-mode-btns {
                flex-wrap: wrap;
                gap: 8px;
                margin-bottom: 20px;
            }
            .pom-mode-btn {
                padding: 8px 10px;
                font-size: 0.75rem;
                flex: 1 1 calc(50% - 10px);
                min-width: 90px;
            }
            .pom-display {
                font-size: 3.5rem;
                padding: 15px 20px;
                min-width: 200px;
                margin: 15px 0;
                box-shadow: 4px 4px 0px #000;
            }
            .pom-controls {
                gap: 10px;
            }
            .pom-stat-row {
                flex-direction: column;
                gap: 12px;
                margin-top: 20px;
            }
            .pom-stat {
                padding: 10px 15px;
                box-shadow: 2px 2px 0px #000;
            }
        }
    </style>
</head>
<body>
<div class="dashboard-container">
    <?php include 'sidebar.php'; ?>
    <div class="dashboard-content">
        <div class="dashboard-header">
            <div>
                <h1 style="margin:0;">🍅 Pomodoro Timer</h1>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span class="user-info">User: <?php echo htmlspecialchars($username); ?></span>
            </div>
        </div>

        <div class="pomodoro-page">
            <div class="pom-card">
                <div class="pom-mode-btns">
                    <button class="pom-mode-btn active" data-mode="work" data-mins="25">🎯 Fokus (25m)</button>
                    <button class="pom-mode-btn" data-mode="short" data-mins="5">☕ Istirahat (5m)</button>
                    <button class="pom-mode-btn" data-mode="long" data-mins="15">😴 Panjang (15m)</button>
                </div>

                <div id="pom-display" class="pom-display">25:00</div>
                <div id="pom-label" style="font-weight:700; text-transform:uppercase; margin-top:10px; font-size:0.9rem;">Mode Fokus — Siap Dimulai</div>

                <div class="pom-controls">
                    <button id="pom-start" class="btn btn-success">▶ Mulai</button>
                    <button id="pom-pause" class="btn btn-warning" style="display:none;">⏸ Jeda</button>
                    <button id="pom-reset" class="btn btn-secondary">↺ Reset</button>
                </div>
            </div>

            <div class="pom-stat-row">
                <div class="pom-stat">
                    <div class="val"><?php echo $today_sessions; ?></div>
                    <div class="lbl">🍅 Sesi Hari Ini</div>
                </div>
                <div class="pom-stat">
                    <div class="val"><?php echo $total_sessions; ?></div>
                    <div class="lbl">📊 Total Sesi</div>
                </div>
                <div class="pom-stat">
                    <div class="val" id="pom-xp-display">+20</div>
                    <div class="lbl">⚡ XP per Sesi</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="xp-toast" id="xp-toast">⚡ +20 XP! Lanjutkan!</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof gsap !== 'undefined') {
        const tl = gsap.timeline({ defaults: { ease: "power2.out" } });
        tl.from(".sidebar-item", { x: -20, opacity: 0, stagger: 0.05, duration: 0.4, clearProps: "all" })
          .from(".dashboard-header", { y: -20, opacity: 0, duration: 0.4, clearProps: "all" }, "-=0.3")
          .from(".pom-card", { scale: 0.95, opacity: 0, duration: 0.5, clearProps: "all" }, "-=0.2")
          .from(".pom-mode-btn", { y: 15, opacity: 0, stagger: 0.08, duration: 0.4, clearProps: "all" }, "-=0.3")
          .from(".pom-stat", { y: 20, opacity: 0, stagger: 0.08, duration: 0.4, clearProps: "all" }, "-=0.2");
    }
});

let timer = null;
let totalSeconds = 25 * 60;
let currentSeconds = totalSeconds;
let mode = 'work';
let isRunning = false;

const display   = document.getElementById('pom-display');
const label     = document.getElementById('pom-label');
const startBtn  = document.getElementById('pom-start');
const pauseBtn  = document.getElementById('pom-pause');
const resetBtn  = document.getElementById('pom-reset');
const toast     = document.getElementById('xp-toast');

function formatTime(s) {
    const m = Math.floor(s / 60);
    const sec = s % 60;
    return String(m).padStart(2,'0') + ':' + String(sec).padStart(2,'0');
}

function updateDisplay() {
    display.textContent = formatTime(currentSeconds);
    document.title = '🍅 ' + formatTime(currentSeconds) + ' | Neo-Todo';
}

function setMode(mins, newMode) {
    clearInterval(timer); isRunning = false;
    totalSeconds = mins * 60;
    currentSeconds = totalSeconds;
    mode = newMode;
    display.className = 'pom-display';
    startBtn.style.display = '';
    pauseBtn.style.display = 'none';
    const labels = { work: 'Mode Fokus — Siap Dimulai', short: 'Istirahat Pendek — Siap', long: 'Istirahat Panjang — Siap' };
    label.textContent = labels[mode];
    updateDisplay();
}

document.querySelectorAll('.pom-mode-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.pom-mode-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        setMode(parseInt(btn.dataset.mins), btn.dataset.mode);
    });
});

startBtn.addEventListener('click', () => {
    if (isRunning) return;
    isRunning = true;
    display.classList.add('running');
    if (mode !== 'work') display.classList.add('break');
    startBtn.style.display = 'none';
    pauseBtn.style.display = '';
    label.textContent = mode === 'work' ? '⏱ Sedang Fokus...' : '☕ Istirahat...';

    // Request notifikasi permission
    if (Notification.permission === 'default') Notification.requestPermission();

    timer = setInterval(() => {
        currentSeconds--;
        updateDisplay();
        if (currentSeconds <= 0) {
            clearInterval(timer); isRunning = false;
            display.classList.remove('running','break');
            startBtn.style.display = '';
            pauseBtn.style.display = 'none';
            document.title = '✅ Selesai! | Neo-Todo';

            if (mode === 'work') {
                label.textContent = '🎉 Sesi Fokus Selesai! +20 XP';
                // Kirim ke server
                fetch('crud_pomodoro.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'duration=25'
                }).then(r => r.json()).then(d => {
                    if (d.success) {
                        toast.classList.add('show');
                        setTimeout(() => toast.classList.remove('show'), 3500);
                    }
                });
                // Notifikasi browser
                if (Notification.permission === 'granted') {
                    new Notification('🍅 Sesi Fokus Selesai!', {
                        body: 'Kerja kerasmu terbayar! Waktunya istirahat. +20 XP!',
                        icon: ''
                    });
                }
            } else {
                label.textContent = '☀️ Istirahat Selesai! Siap fokus lagi?';
                if (Notification.permission === 'granted') {
                    new Notification('☕ Istirahat Selesai!', { body: 'Yuk balik kerja!' });
                }
            }

            // Suara beep via AudioContext
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                for (let i = 0; i < 3; i++) {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.connect(gain); gain.connect(ctx.destination);
                    osc.frequency.value = 660;
                    gain.gain.setValueAtTime(0.3, ctx.currentTime + i * 0.4);
                    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + i * 0.4 + 0.3);
                    osc.start(ctx.currentTime + i * 0.4);
                    osc.stop(ctx.currentTime + i * 0.4 + 0.4);
                }
            } catch(e) {}
        }
    }, 1000);
});

pauseBtn.addEventListener('click', () => {
    clearInterval(timer); isRunning = false;
    display.classList.remove('running');
    startBtn.style.display = '';
    pauseBtn.style.display = 'none';
    label.textContent = '⏸ Dijeda — Klik Mulai untuk lanjut';
});

resetBtn.addEventListener('click', () => {
    const activeBtn = document.querySelector('.pom-mode-btn.active');
    setMode(parseInt(activeBtn.dataset.mins), activeBtn.dataset.mode);
});

updateDisplay();
</script>
</body>
</html>
