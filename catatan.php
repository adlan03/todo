<?php
// catatan.php — Catatan & Sticky Notes Interaktif (Neo-Brutalisme)
session_start();
require_once 'koneksi.php';

// Proteksi halaman — harus login
if (!isset($_SESSION['user_id'])) {
    header("Location: auth_login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// ROUTER ACTION AJAX
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    $action = $_GET['action'];

    try {
        if ($action === 'fetch') {
            $stmt = $conn->prepare("SELECT * FROM notes WHERE user_id = :uid ORDER BY is_pinned DESC, updated_at DESC");
            $stmt->execute([':uid' => $user_id]);
            $notes = $stmt->fetchAll();
            echo json_encode(['success' => true, 'data' => $notes]);
            exit;
        }

        if ($action === 'create') {
            $stmt = $conn->prepare("INSERT INTO notes (user_id, title, content, color, is_pinned) VALUES (:uid, :title, :content, :color, 0)");
            $stmt->execute([
                ':uid' => $user_id,
                ':title' => 'Catatan Baru 📌',
                ':content' => 'Tulis ide atau catatan penting Anda di sini...',
                ':color' => '#FFDE47' // Default Kuning
            ]);
            $new_id = $conn->lastInsertId();
            
            // Log aktivitas
            $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action_type, description) VALUES (:uid, 'task_created', :desc)");
            $stmt_log->execute([
                ':uid' => $user_id,
                ':desc' => "Membuat catatan baru: Catatan Baru 📌"
            ]);

            // Ambil data catatan yang baru dibuat
            $stmt_fetch = $conn->prepare("SELECT * FROM notes WHERE id = :id");
            $stmt_fetch->execute([':id' => $new_id]);
            $new_note = $stmt_fetch->fetch();

            echo json_encode(['success' => true, 'data' => $new_note]);
            exit;
        }

        if ($action === 'update') {
            $id = $_POST['id'] ?? null;
            $title = $_POST['title'] ?? '';
            $content = $_POST['content'] ?? '';

            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'ID catatan tidak valid']);
                exit;
            }

            $stmt = $conn->prepare("UPDATE notes SET title = :title, content = :content WHERE id = :id AND user_id = :uid");
            $stmt->execute([
                ':title' => $title,
                ':content' => $content,
                ':id' => $id,
                ':uid' => $user_id
            ]);

            echo json_encode(['success' => true, 'message' => 'Catatan berhasil diperbarui']);
            exit;
        }

        if ($action === 'delete') {
            $id = $_POST['id'] ?? null;

            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'ID tidak ditemukan']);
                exit;
            }

            $stmt = $conn->prepare("DELETE FROM notes WHERE id = :id AND user_id = :uid");
            $stmt->execute([
                ':id' => $id,
                ':uid' => $user_id
            ]);

            echo json_encode(['success' => true, 'message' => 'Catatan berhasil dihapus']);
            exit;
        }

        if ($action === 'toggle_pin') {
            $id = $_POST['id'] ?? null;
            $is_pinned = isset($_POST['is_pinned']) ? (int)$_POST['is_pinned'] : 0;

            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
                exit;
            }

            $stmt = $conn->prepare("UPDATE notes SET is_pinned = :is_pinned WHERE id = :id AND user_id = :uid");
            $stmt->execute([
                ':is_pinned' => $is_pinned,
                ':id' => $id,
                ':uid' => $user_id
            ]);

            echo json_encode(['success' => true, 'message' => 'Status pin berhasil diubah']);
            exit;
        }

        if ($action === 'update_color') {
            $id = $_POST['id'] ?? null;
            $color = $_POST['color'] ?? '#FFDE47';

            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
                exit;
            }

            $stmt = $conn->prepare("UPDATE notes SET color = :color WHERE id = :id AND user_id = :uid");
            $stmt->execute([
                ':color' => $color,
                ':id' => $id,
                ':uid' => $user_id
            ]);

            echo json_encode(['success' => true, 'message' => 'Warna berhasil diubah']);
            exit;
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neo-Todo | Catatan Sticky</title>
    <link rel="stylesheet" href="style.css">
    <!-- Load GSAP Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <style>
        /* CSS Tambahan khusus halaman Catatan */
        .notes-dashboard {
            max-width: 1100px;
            margin: 0 auto;
        }

        /* Toolbar / Control Bar */
        .notes-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 30px;
            background: #FFF;
            border: 3px solid #000;
            box-shadow: 5px 5px 0px #000;
            padding: 16px 20px;
        }

        .search-wrapper {
            flex: 1;
            min-width: 250px;
            position: relative;
            display: flex;
            align-items: center;
        }

        .search-wrapper input {
            width: 100%;
            padding: 10px 14px 10px 40px;
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            border: 2px solid #000;
            box-shadow: 2px 2px 0px #000;
            outline: none;
            font-size: 0.9rem;
        }

        .search-icon {
            position: absolute;
            left: 14px;
            font-size: 1.1rem;
            pointer-events: none;
        }

        .add-note-btn {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 900;
            font-size: 0.9rem;
            text-transform: uppercase;
            background: #FFDE47; /* Theme yellow */
            color: #000;
            border: 2px solid #000;
            box-shadow: 3px 3px 0px #000;
            padding: 10px 20px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.15s ease;
        }

        .add-note-btn:hover {
            transform: translate(-2px, -2px);
            box-shadow: 5px 5px 0px #000;
            background: #86EFAC; /* turns green on hover */
        }

        .add-note-btn:active {
            transform: translate(1px, 1px);
            box-shadow: 1px 1px 0px #000;
        }

        /* Grid Papan Catatan */
        .notes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 24px;
        }

        /* Note Card Brutalist Style */
        .note-card {
            border: 3px solid #000;
            box-shadow: 6px 6px 0px #000;
            padding: 20px;
            min-height: 270px;
            display: flex;
            flex-direction: column;
            position: relative;
            background-color: #FFDE47; /* default color */
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .note-card:hover {
            transform: rotate(0deg) scale(1.02) translate(-2px, -2px) !important;
            box-shadow: 8px 8px 0px #000;
            z-index: 10;
        }

        /* Header Note Card */
        .note-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            gap: 8px;
        }

        .note-title-input {
            border: none;
            background: transparent;
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 900;
            font-size: 1.15rem;
            color: #000;
            width: 100%;
            padding: 2px 0;
            border-bottom: 2px dashed rgba(0,0,0,0.15);
            outline: none;
        }

        .note-title-input:focus {
            border-bottom: 2px solid #000;
        }

        .note-pin-btn {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.25rem;
            padding: 0;
            opacity: 0.3;
            transition: opacity 0.2s, transform 0.2s;
            flex-shrink: 0;
        }

        .note-pin-btn:hover {
            opacity: 1;
            transform: scale(1.2);
        }

        .note-card.pinned .note-pin-btn {
            opacity: 1;
            filter: drop-shadow(1px 1px 0px rgba(0,0,0,0.5));
        }

        /* Content Textarea */
        .note-content-area {
            border: none;
            background: transparent;
            font-family: inherit;
            font-size: 0.95rem;
            font-weight: 500;
            color: #111;
            resize: none;
            flex: 1;
            outline: none;
            line-height: 1.5;
            margin-bottom: 15px;
            width: 100%;
            height: 120px;
        }

        /* Footer Note Card */
        .note-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
            border-top: 2px dashed rgba(0,0,0,0.15);
            padding-top: 12px;
            font-size: 0.75rem;
        }

        /* Color Palette Picker */
        .color-palette {
            display: flex;
            gap: 6px;
        }

        .color-dot {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 2px solid #000;
            cursor: pointer;
            transition: transform 0.15s;
        }

        .color-dot:hover {
            transform: scale(1.2);
        }

        .color-dot.active {
            transform: scale(1.2);
            box-shadow: inset 0 0 0 2px #FFF, 0 0 0 1px #000;
        }

        /* Action Buttons */
        .note-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .save-indicator {
            font-weight: 700;
            font-size: 0.65rem;
            color: #475569;
            opacity: 0;
            transition: opacity 0.3s;
            text-transform: uppercase;
        }

        .save-indicator.show {
            opacity: 1;
        }

        .delete-note-btn {
            background: #EF4444;
            color: #FFF;
            border: 2px solid #000;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            cursor: pointer;
            box-shadow: 2px 2px 0px #000;
            transition: all 0.1s;
        }

        .delete-note-btn:hover {
            transform: translate(-1px, -1px);
            box-shadow: 3px 3px 0px #000;
            background: #DC2626;
        }

        .delete-note-btn:active {
            transform: translate(1px, 1px);
            box-shadow: 1px 1px 0px #000;
        }

        /* Empty State */
        .notes-empty {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 40px;
            background: #FFF;
            border: 3px dashed #000;
            box-shadow: 5px 5px 0px #000;
        }

        .empty-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            display: block;
        }

        .empty-title {
            font-size: 1.3rem;
            font-weight: 900;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .empty-desc {
            font-size: 0.95rem;
            color: #64748B;
            font-weight: 500;
            margin-bottom: 20px;
        }

        /* Responsive Mobile */
        @media (max-width: 600px) {
            .notes-toolbar {
                flex-direction: column;
                align-items: stretch;
                padding: 14px;
            }
            .search-wrapper {
                min-width: 100%;
            }
            .add-note-btn {
                justify-content: center;
            }

            /* === MOBILE: 2-column compact grid === */
            .notes-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 14px;
            }

            /* Compact / collapsed card state on mobile */
            .note-card {
                min-height: 120px;
                padding: 12px;
                cursor: pointer;
                overflow: hidden;
            }

            /* Hide content area & footer by default on mobile */
            .note-card .note-content-area,
            .note-card .note-footer {
                display: none;
            }

            /* Compact title truncation */
            .note-card .note-title-input {
                font-size: 0.9rem;
                pointer-events: none;  /* tap goes to card, not input */
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                border-bottom: none;
            }

            /* Content preview text shown below title on collapsed */
            .note-card .note-preview {
                display: block;
                font-size: 0.78rem;
                font-weight: 500;
                color: rgba(0,0,0,0.55);
                margin-top: 6px;
                overflow: hidden;
                display: -webkit-box;
                -webkit-line-clamp: 3;
                -webkit-box-orient: vertical;
                line-height: 1.4;
            }

            /* ===  EXPANDED card state on mobile === */
            .note-card.expanded {
                grid-column: 1 / -1;   /* take full row width */
                min-height: 300px;
                cursor: default;
                padding: 16px;
            }

            .note-card.expanded .note-content-area,
            .note-card.expanded .note-footer {
                display: flex;
            }

            .note-card.expanded .note-content-area {
                display: block;
            }

            .note-card.expanded .note-title-input {
                pointer-events: auto;  /* allow editing when expanded */
                white-space: normal;
                overflow: visible;
                border-bottom: 2px dashed rgba(0,0,0,0.15);
                font-size: 1rem;
            }

            .note-card.expanded .note-preview {
                display: none;   /* hide preview, show textarea instead */
            }

            /* Collapse button visible only on mobile expanded cards */
            .mobile-collapse-btn {
                display: flex;
                align-items: center;
                justify-content: center;
                background: rgba(0,0,0,0.08);
                border: none;
                border-top: 2px dashed rgba(0,0,0,0.2);
                width: 100%;
                padding: 6px;
                font-size: 0.72rem;
                font-weight: 700;
                text-transform: uppercase;
                cursor: pointer;
                letter-spacing: 0.5px;
                color: #333;
                margin-top: 8px;
            }
        }

        /* Hide collapse btn on desktop */
        @media (min-width: 601px) {
            .mobile-collapse-btn { display: none; }
            .note-preview { display: none; }
        }
    </style>
</head>
<body>
<div class="dashboard-container">
    <?php include 'sidebar.php'; ?>
    <div class="dashboard-content">
        <div class="dashboard-header">
            <div>
                <h1 style="margin:0; background-color: #8B5CF6;">📌 Catatan Sticky</h1>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span class="user-info">User: <?php echo htmlspecialchars($username); ?></span>
            </div>
        </div>

        <div class="notes-dashboard">
            <!-- Toolbar Control -->
            <div class="notes-toolbar">
                <div class="search-wrapper">
                    <span class="search-icon">🔍</span>
                    <input type="text" id="notesSearch" placeholder="Cari judul atau isi catatan...">
                </div>
                <button class="add-note-btn" id="createNoteBtn">
                    ➕ Catatan Baru
                </button>
            </div>

            <!-- Grid Papan Notes -->
            <div class="notes-grid" id="notesGrid">
                <!-- Content loaded dynamically via JS -->
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const notesGrid = document.getElementById("notesGrid");
    const createNoteBtn = document.getElementById("createNoteBtn");
    const notesSearch = document.getElementById("notesSearch");
    
    // Palet warna neobrutalisme
    const colors = [
        { name: 'yellow', code: '#FFDE47' },
        { name: 'pink', code: '#FDA4AF' },
        { name: 'green', code: '#86EFAC' },
        { name: 'blue', code: '#93C5FD' },
        { name: 'orange', code: '#FDBA74' },
        { name: 'purple', code: '#C084FC' }
    ];

    let allNotes = [];

    // 1. Ambil data catatan dari server
    async function loadNotes() {
        try {
            const res = await fetch("catatan.php?action=fetch");
            const data = await res.json();
            if (data.success) {
                allNotes = data.data;
                renderNotes(allNotes);
            }
        } catch (e) {
            console.error("Gagal memuat catatan", e);
        }
    }

    // 2. Render kartu catatan ke Grid
    function renderNotes(notes) {
        notesGrid.innerHTML = "";

        if (notes.length === 0) {
            notesGrid.innerHTML = `
                <div class="notes-empty" id="emptyState">
                    <span class="empty-icon">📝</span>
                    <div class="empty-title">Papan Catatan Kosong</div>
                    <p class="empty-desc">Tidak ada catatan ditemukan. Mulai tulis ide hebat Anda sekarang!</p>
                    <button class="add-note-btn" style="margin: 0 auto;" onclick="document.getElementById('createNoteBtn').click()">
                        ➕ Buat Catatan Pertama
                    </button>
                </div>
            `;
            
            // GSAP Animasi masuk untuk Empty State
            gsap.from("#emptyState", {
                scale: 0.95,
                opacity: 0,
                duration: 0.4,
                ease: "power2.out"
            });
            return;
        }

        // Render satu-persatu kartu catatan
        notes.forEach((note, index) => {
            const card = document.createElement("div");
            card.className = `note-card ${note.is_pinned == 1 ? 'pinned' : ''}`;
            card.id = `note-${note.id}`;
            card.style.backgroundColor = note.color;

            // Generate rotasi acak neo-brutalism agar tampak natural tertempel
            // Jika dipin, sudut rotasinya sedikit lebih kecil agar tetap rapi
            const randomRotation = note.is_pinned == 1 
                ? (Math.random() * 2 - 1).toFixed(1) 
                : (Math.random() * 4 - 2).toFixed(1);
            card.style.transform = `rotate(${randomRotation}deg)`;

            // Membuat palet warna dots
            let colorDotsHtml = "";
            colors.forEach(col => {
                const isActive = note.color.toLowerCase() === col.code.toLowerCase() ? 'active' : '';
                colorDotsHtml += `<div class="color-dot ${isActive}" style="background-color: ${col.code};" data-color="${col.code}" title="${col.name}"></div>`;
            });

            card.innerHTML = `
                <div class="note-header">
                    <input type="text" class="note-title-input" value="${escapeHtml(note.title)}" placeholder="Judul Catatan...">
                    <button class="note-pin-btn" title="${note.is_pinned == 1 ? 'Lepaskan Pin' : 'Pin Catatan'}">
                        ${note.is_pinned == 1 ? '📌' : '📌'}
                    </button>
                </div>
                <span class="note-preview">${escapeHtml(note.content)}</span>
                <textarea class="note-content-area" placeholder="Ketik ide/memo di sini...">${escapeHtml(note.content)}</textarea>
                <div class="note-footer">
                    <div class="color-palette">
                        ${colorDotsHtml}
                    </div>
                    <div class="note-actions">
                        <span class="save-indicator">Tersimpan</span>
                        <button class="delete-note-btn" title="Hapus Catatan">✕</button>
                    </div>
                </div>
                <button class="mobile-collapse-btn">▲ Tutup</button>
            `;

            notesGrid.appendChild(card);

            // GSAP Animasi stagger saat loading pertama kali
            gsap.from(card, {
                scale: 0.8,
                opacity: 0,
                y: 30,
                rotation: index % 2 === 0 ? -10 : 10,
                duration: 0.45,
                delay: Math.min(index * 0.05, 0.6),
                ease: "back.out(1.5)"
            });

            // WIRE EVENT LISTENERS
            const titleInput     = card.querySelector(".note-title-input");
            const contentArea    = card.querySelector(".note-content-area");
            const pinBtn         = card.querySelector(".note-pin-btn");
            const deleteBtn      = card.querySelector(".delete-note-btn");
            const colorDots      = card.querySelectorAll(".color-dot");
            const saveIndicator  = card.querySelector(".save-indicator");
            const collapseBtn    = card.querySelector(".mobile-collapse-btn");

            // === MOBILE: Tap card to expand ===
            const isMobile = () => window.innerWidth <= 600;

            card.addEventListener("click", (e) => {
                if (!isMobile()) return;                        // desktop: no action
                if (card.classList.contains("expanded")) return; // already open
                // Don't expand if tapping delete or pin
                if (e.target.closest(".delete-note-btn") || e.target.closest(".note-pin-btn")) return;

                // Collapse any other open cards first
                document.querySelectorAll(".note-card.expanded").forEach(other => {
                    if (other !== card) {
                        other.classList.remove("expanded");
                        gsap.to(other, { minHeight: 120, duration: 0.25, ease: "power2.in" });
                    }
                });

                card.classList.add("expanded");
                gsap.from(card, { scale: 0.97, opacity: 0.7, duration: 0.3, ease: "back.out(1.5)" });
                // Focus textarea so user can type immediately
                contentArea.focus();
            });

            // Collapse button tap
            if (collapseBtn) {
                collapseBtn.addEventListener("click", (e) => {
                    e.stopPropagation();
                    card.classList.remove("expanded");
                    gsap.to(card, { scale: 1, opacity: 1, duration: 0.25, ease: "power2.out" });
                });
            }

            // Autosave Timer
            let autoSaveTimeout = null;
            function triggerAutosave() {
                saveIndicator.textContent = "Menyimpan...";
                saveIndicator.classList.add("show");

                clearTimeout(autoSaveTimeout);
                autoSaveTimeout = setTimeout(async () => {
                    const fd = new FormData();
                    fd.append("id", note.id);
                    fd.append("title", titleInput.value);
                    fd.append("content", contentArea.value);

                    try {
                        const res = await fetch("catatan.php?action=update", {
                            method: "POST",
                            body: fd
                        });
                        const data = await res.json();
                        if (data.success) {
                            saveIndicator.textContent = "Tersimpan";
                            // update local cache silently
                            note.title = titleInput.value;
                            note.content = contentArea.value;
                            
                            // Hide indicator after delay
                            setTimeout(() => {
                                saveIndicator.classList.remove("show");
                            }, 1000);
                        }
                    } catch (e) {
                        saveIndicator.textContent = "Gagal menyimpan";
                    }
                }, 750); // debounce 750ms
            }

            titleInput.addEventListener("input", triggerAutosave);
            contentArea.addEventListener("input", triggerAutosave);

            // Pin Toggle Click
            pinBtn.addEventListener("click", async () => {
                const newPinStatus = note.is_pinned == 1 ? 0 : 1;
                const fd = new FormData();
                fd.append("id", note.id);
                fd.append("is_pinned", newPinStatus);

                try {
                    const res = await fetch("catatan.php?action=toggle_pin", {
                        method: "POST",
                        body: fd
                    });
                    const data = await res.json();
                    if (data.success) {
                        // Animasi putar pin & scaling card saat pin dirubah
                        gsap.to(card, {
                            scale: 0.9,
                            opacity: 0.5,
                            duration: 0.2,
                            onComplete: () => {
                                loadNotes(); // Reload list to re-order pinned elements
                            }
                        });
                    }
                } catch(e) {
                    console.error("Gagal pin", e);
                }
            });

            // Change Color Click
            colorDots.forEach(dot => {
                dot.addEventListener("click", async () => {
                    const targetColor = dot.dataset.color;
                    if (note.color.toLowerCase() === targetColor.toLowerCase()) return;

                    const fd = new FormData();
                    fd.append("id", note.id);
                    fd.append("color", targetColor);

                    try {
                        const res = await fetch("catatan.php?action=update_color", {
                            method: "POST",
                            body: fd
                        });
                        const data = await res.json();
                        if (data.success) {
                            note.color = targetColor;
                            
                            // Remove active from other dots
                            colorDots.forEach(d => d.classList.remove('active'));
                            dot.classList.add('active');

                            // GSAP background color morph animation
                            gsap.to(card, {
                                backgroundColor: targetColor,
                                duration: 0.35,
                                ease: "power2.out"
                            });
                        }
                    } catch(e) {
                        console.error("Gagal ubah warna", e);
                    }
                });
            });

            // Delete Click
            deleteBtn.addEventListener("click", async (e) => {
                e.stopPropagation(); // don't trigger card expand on mobile

                neoConfirm({
                    type: 'danger',
                    title: 'Hapus Catatan?',
                    message: `"${note.title || 'Catatan'}" akan dihapus permanen.`,
                    okLabel: '🗑️ Ya, Hapus',
                    onOk: async () => {
                        const fd = new FormData();
                        fd.append("id", note.id);

                        try {
                            // GSAP shrink animation first
                            gsap.to(card, {
                                scale: 0.5,
                                opacity: 0,
                                y: -30,
                                duration: 0.3,
                                ease: "power2.in",
                                onComplete: async () => {
                                    const res = await fetch("catatan.php?action=delete", {
                                        method: "POST",
                                        body: fd
                                    });
                                    const data = await res.json();
                                    if (data.success) {
                                        card.remove();
                                        allNotes = allNotes.filter(n => n.id !== note.id);
                                        if (allNotes.length === 0) {
                                            renderNotes([]);
                                        }
                                    }
                                }
                            });
                        } catch(e) {
                            console.error("Gagal menghapus", e);
                        }
                    }
                });
            });
        });
    }

    // 3. Tambah catatan baru
    createNoteBtn.addEventListener("click", async () => {
        // Efek tombol loading sebentar
        gsap.to(createNoteBtn, { scale: 0.95, duration: 0.1, yoyo: true, repeat: 1 });

        try {
            const res = await fetch("catatan.php?action=create");
            const data = await res.json();
            if (data.success) {
                // Tambahkan di awal array lokal
                allNotes.unshift(data.data);
                renderNotes(allNotes);
                
                // Beri efek pop up pada note baru (indeks pertama)
                const firstCard = notesGrid.querySelector(".note-card");
                if (firstCard) {
                    gsap.from(firstCard, {
                        scale: 0,
                        rotation: -20,
                        duration: 0.5,
                        ease: "back.out(1.8)"
                    });
                    
                    // Focus ke input judul langsung untuk UX prima
                    firstCard.querySelector(".note-title-input").focus();
                }
            }
        } catch (e) {
            console.error("Gagal menambah catatan", e);
        }
    });

    // 4. Cari catatan secara Realtime (Vanilla Search Filter + Animation)
    notesSearch.addEventListener("input", () => {
        const query = notesSearch.value.toLowerCase().trim();
        const filtered = allNotes.filter(note => {
            return note.title.toLowerCase().includes(query) || 
                   note.content.toLowerCase().includes(query);
        });
        
        renderNotes(filtered);
    });

    // Helper escape html
    function escapeHtml(text) {
        if (!text) return "";
        return text
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Load pertama kali
    loadNotes();
});
</script>
</body>
</html>
