<?php
// sidebar.php — Shared navigation sidebar for all pages
$current_page = basename($_SERVER['PHP_SELF']);
$nav_items = [
    ['file' => 'index.php',      'icon' => '🏠', 'label' => 'Dashboard'],
    ['file' => 'tugas.php',      'icon' => '📋', 'label' => 'Daftar Tugas'],
    ['file' => 'catatan.php',    'icon' => '📌', 'label' => 'Catatan Sticky'],
    ['file' => 'kalender.php',   'icon' => '📅', 'label' => 'Kalender'],
    ['file' => 'statistik.php',  'icon' => '📊', 'label' => 'Statistik'],
    ['file' => 'habit.php',      'icon' => '🔥', 'label' => 'Habit Tracker'],
    ['file' => 'pomodoro.php',   'icon' => '🍅', 'label' => 'Pomodoro'],
    ['file' => 'gamifikasi.php', 'icon' => '🏆', 'label' => 'Achievement'],
    ['file' => 'profil.php',     'icon' => '⚙️', 'label' => 'Profil'],
];
?>

<!-- Sidebar Navigation (always inside dashboard-container, no change to desktop) -->
<nav class="sidebar-nav" id="sidebar-nav">
    <div class="sidebar-logo">
        <strong>NEO-TODO</strong>
        <button class="sidebar-close-btn" id="sidebar-close-btn" aria-label="Tutup Menu">✕</button>
    </div>
    <?php foreach ($nav_items as $item): 
        $is_active = ($current_page === $item['file']);
    ?>
    <a href="<?php echo $item['file']; ?>" class="sidebar-item <?php echo $is_active ? 'active' : ''; ?>">
        <span style="font-size: 1.2rem;"><?php echo $item['icon']; ?></span>
        <span class="sidebar-nav-text"><?php echo $item['label']; ?></span>
    </a>
    <?php endforeach; ?>
    <div class="sidebar-footer">
        <a href="auth_logout.php" class="sidebar-logout">🚪 <span class="sidebar-nav-text">Keluar</span></a>
    </div>
</nav>

<?php include_once __DIR__ . '/_confirm_modal.php'; ?>

<script>
(function() {
    // Inject mobile topbar and overlay directly into <body> (NOT inside dashboard-container)
    // so they never affect the desktop flex layout
    var topbar = document.createElement('div');
    topbar.className = 'mobile-topbar';
    topbar.id = 'mobile-topbar';
    topbar.innerHTML =
        '<button class="hamburger-btn" id="hamburger-btn" aria-label="Buka Menu" aria-expanded="false">' +
            '<span class="hamburger-line"></span>' +
            '<span class="hamburger-line"></span>' +
            '<span class="hamburger-line"></span>' +
        '</button>' +
        '<strong class="mobile-logo">NEO-TODO</strong>' +
        '<div style="width:44px;"></div>';

    var overlay = document.createElement('div');
    overlay.className = 'sidebar-overlay';
    overlay.id = 'sidebar-overlay';

    document.body.insertBefore(topbar, document.body.firstChild);
    document.body.insertBefore(overlay, document.body.firstChild);

    var sidebar  = document.getElementById('sidebar-nav');
    var closeBtn = document.getElementById('sidebar-close-btn');
    var hamburger, overlayEl;

    function init() {
        hamburger = document.getElementById('hamburger-btn');
        overlayEl = document.getElementById('sidebar-overlay');
        if (hamburger) hamburger.addEventListener('click', openSidebar);
        if (overlayEl) overlayEl.addEventListener('click', closeSidebar);
        if (closeBtn)  closeBtn.addEventListener('click', closeSidebar);
    }

    function openSidebar() {
        if (!sidebar) return;
        sidebar.classList.add('open');
        if (overlayEl) overlayEl.classList.add('active');
        if (hamburger) { hamburger.classList.add('is-active'); hamburger.setAttribute('aria-expanded', 'true'); }
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        if (!sidebar) return;
        sidebar.classList.remove('open');
        if (overlayEl) overlayEl.classList.remove('active');
        if (hamburger) { hamburger.classList.remove('is-active'); hamburger.setAttribute('aria-expanded', 'false'); }
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeSidebar();
    });

    // Init immediately (elements already in DOM)
    init();
})();
</script>
