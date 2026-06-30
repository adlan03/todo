<?php
// tugas.php — Halaman Utama Pengelolaan Tugas (CRUD)
session_start();
require_once 'koneksi.php';

// Proteksi halaman - jika belum login, redirect ke login page
if (!isset($_SESSION['user_id'])) {
    header("Location: auth_login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Helper untuk menghasilkan warna latar badge tag yang acak & pastel secara konsisten
if (!function_exists('getTagColor')) {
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
}

// Ambil query pencarian jika ada
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
// Ambil filter status tugas
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all'; // 'all', 'pending', 'completed'

try {
    // Hitung total tugas & total tugas selesai untuk Progress Bar
    $stmt_total = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = :user_id");
    $stmt_total->execute([':user_id' => $user_id]);
    $total_tasks = (int)$stmt_total->fetchColumn();

    $stmt_comp = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = :user_id AND status = 'completed'");
    $stmt_comp->execute([':user_id' => $user_id]);
    $total_completed = (int)$stmt_comp->fetchColumn();

    $progress_percent = $total_tasks > 0 ? round(($total_completed / $total_tasks) * 100) : 0;
} catch (PDOException $e) {
    $total_tasks = 0;
    $total_completed = 0;
    $progress_percent = 0;
}

try {
    $sql = "SELECT * FROM todos WHERE user_id = :user_id";
    $params = [':user_id' => $user_id];

    if ($filter === 'pending') {
        $sql .= " AND status = 'pending'";
    } elseif ($filter === 'completed') {
        $sql .= " AND status = 'completed'";
    }

    if ($search_query !== '') {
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
    <title>Neo-Todo | Daftar Tugas</title>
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
        <div id="focus-task-list"></div>
    </div>
</div>

<div class="dashboard-container">
    <?php include 'sidebar.php'; ?>
    <div class="dashboard-content">
        
        <!-- Header Halaman -->
        <div class="dashboard-header">
            <div>
                <h1>📋 DAFTAR TUGAS</h1>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <button onclick="toggleFocusMode()" class="btn btn-secondary btn-sm" style="font-size:0.8rem;" title="Focus Mode">🎯 Focus Mode</button>
                <span class="user-info">User: <?php echo htmlspecialchars($username); ?></span>
            </div>
        </div>

        <!-- Section Tambah Tugas Baru -->
        <section class="todo-add-section" id="todo-add-section" style="margin-bottom: 28px;">
            <h2>Tambah Tugas Baru</h2>
            <form action="crud_tambah.php" method="POST">
                <div class="flex-row">
                    <input 
                        type="text" 
                        id="todo-input" 
                        name="task_name" 
                        data-testid="todo-input" 
                        placeholder="Tulis tugas baru Anda di sini..." 
                        required
                    >
                    <button type="submit" id="todo-submit" data-testid="todo-submit" class="btn btn-success">
                        Tambah
                    </button>
                </div>
                
                <div class="todo-form-details">
                    <div class="form-group">
                        <label for="todo-due-date">Tenggat Waktu</label>
                        <input 
                            type="datetime-local" 
                            id="todo-due-date" 
                            name="due_date"
                            data-testid="todo-due-date"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label>Prioritas</label>
                        <div class="priority-selector">
                            <label class="priority-option">
                                <input type="radio" name="priority" value="low" data-testid="priority-low" checked>
                                <span class="priority-chip chip-low">Rendah</span>
                            </label>
                            <label class="priority-option">
                                <input type="radio" name="priority" value="medium" data-testid="priority-medium">
                                <span class="priority-chip chip-medium">Sedang</span>
                            </label>
                            <label class="priority-option">
                                <input type="radio" name="priority" value="high" data-testid="priority-high">
                                <span class="priority-chip chip-high">Tinggi</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="todo-tag">Tag / Label</label>
                        <input 
                            type="text" 
                            id="todo-tag" 
                            name="tag"
                            data-testid="todo-tag"
                            placeholder="Kerja, Kuliah, Belanja (tanpa #)..."
                        >
                        <!-- Quick-click Tag Pills -->
                        <div class="tag-helpers">
                            <span class="tag-pill-helper" data-tag="Kerja">#Kerja</span>
                            <span class="tag-pill-helper" data-tag="Kuliah">#Kuliah</span>
                            <span class="tag-pill-helper" data-tag="Belanja">#Belanja</span>
                            <span class="tag-pill-helper" data-tag="Pribadi">#Pribadi</span>
                        </div>
                    </div>
                </div>
            </form>
        </section>

        <!-- Search Section -->
        <section class="search-section" style="margin-bottom: 28px;">
            <h2>Pencarian Tugas</h2>
            <form action="tugas.php" method="GET">
                <!-- Simpan state filter saat melakukan pencarian -->
                <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                <div class="flex-row">
                    <input 
                        type="text" 
                        id="search-input" 
                        name="q" 
                        data-testid="search-input" 
                        placeholder="Cari nama tugas atau #tag..." 
                        value="<?php echo htmlspecialchars($search_query); ?>"
                    >
                    <button type="submit" id="search-submit" data-testid="search-submit" class="btn btn-primary btn-sm">
                        Cari
                    </button>
                    <?php if ($search_query !== ''): ?>
                        <a href="tugas.php?filter=<?php echo htmlspecialchars($filter); ?>" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center;">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>
 
        <!-- Todo List Section -->
        <section>
            <h2>Daftar Tugas Anda</h2>

            <!-- Visual Progress Bar -->
            <div class="progress-container">
                <div class="progress-bar-fill" style="width: <?php echo $progress_percent; ?>%;"></div>
                <span class="progress-text">⚡ <?php echo $total_completed; ?> dari <?php echo $total_tasks; ?> tugas kelar! (<?php echo $progress_percent; ?>%)</span>
            </div>
            
            <!-- Tab Filter Status & Mass Actions -->
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 15px; flex-wrap: wrap; margin-bottom: 15px;">
                <div class="tabs-container" data-testid="tabs-container" style="margin-bottom: 0;">
                    <a href="tugas.php?filter=all<?php echo $search_query !== '' ? '&q=' . urlencode($search_query) : ''; ?>" 
                       class="tab-btn <?php echo $filter === 'all' ? 'active' : ''; ?>" data-testid="tab-all">
                        Semua Tugas
                    </a>
                    <a href="tugas.php?filter=pending<?php echo $search_query !== '' ? '&q=' . urlencode($search_query) : ''; ?>" 
                       class="tab-btn <?php echo $filter === 'pending' ? 'active' : ''; ?>" data-testid="tab-pending">
                        Belum Selesai
                    </a>
                    <a href="tugas.php?filter=completed<?php echo $search_query !== '' ? '&q=' . urlencode($search_query) : ''; ?>" 
                       class="tab-btn <?php echo $filter === 'completed' ? 'active' : ''; ?>" data-testid="tab-completed">
                        Sudah Selesai
                    </a>
                </div>
                
                <?php if ($filter === 'completed' && count($todos) > 0): ?>
                    <a href="crud_bersihkan.php" id="clear-completed-btn" class="btn btn-danger btn-sm" style="box-shadow: 3px 3px 0px #000; margin-bottom: 5px;">
                        💥 ENYAHKAN SEMUA RIP TUGAS
                    </a>
                <?php endif; ?>
            </div>

            <div id="todo-list" data-testid="todo-list" class="todo-list">
                <?php if (count($todos) === 0): ?>
                    <div class="empty-state">
                        <?php if ($search_query !== ''): ?>
                            Tidak ada tugas yang cocok dengan pencarian "<?php echo htmlspecialchars($search_query); ?>".
                        <?php else: ?>
                            💥 "Daftar tugasmu masih kosong melompong. Mau produktif atau mau gabut aja hari ini? Tulis tugas pertama Anda di atas!"
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($todos as $todo): ?>
                        <?php 
                        $is_completed = ($todo['status'] === 'completed');
                        $priority = htmlspecialchars($todo['priority'] ?? 'low');
                        
                        // Check if task is overdue
                        $is_overdue = false;
                        if ($todo['due_date'] && !$is_completed) {
                            $is_overdue = (strtotime($todo['due_date']) < time());
                        }
                        ?>
                        
                        <div 
                            id="todo-item-<?php echo $todo['id']; ?>" 
                            data-testid="todo-item" 
                            class="todo-item priority-<?php echo $priority; ?> <?php echo $is_completed ? 'completed' : ''; ?>"
                        >
                            <!-- Tampilan Utama Item (Sebelum Mode Edit diaktifkan) -->
                            <div class="todo-content" id="view-mode-<?php echo $todo['id']; ?>" style="flex-direction: column; align-items: flex-start; gap: 5px;">
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <?php if ($is_completed): ?>
                                        <span class="badge badge-completed">Selesai</span>
                                    <?php else: ?>
                                        <span class="badge badge-pending">Pending</span>
                                    <?php endif; ?>
                                    
                                    <span class="todo-text" data-testid="todo-text-<?php echo $todo['id']; ?>">
                                        <?php echo htmlspecialchars($todo['task_name']); ?>
                                    </span>
                                    
                                    <?php if (!empty($todo['tag'])): ?>
                                        <a href="tugas.php?q=%23<?php echo urlencode($todo['tag']); ?>&filter=<?php echo htmlspecialchars($filter); ?>" 
                                           class="tag-badge" 
                                           style="background-color: <?php echo getTagColor($todo['tag']); ?>;"
                                           data-testid="todo-tag-badge-<?php echo $todo['id']; ?>"
                                        >
                                            #<?php echo htmlspecialchars($todo['tag']); ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                                
                                 <?php if (!empty($todo['due_date'])): ?>
                                    <?php 
                                    $due_time = strtotime($todo['due_date']);
                                    $now = time();
                                    $diff = $due_time - $now;
                                    
                                    $box_class = 'status-future';
                                    $icon = '📅';
                                    $relative_text = '';
                                    
                                    if ($is_completed) {
                                        $box_class = 'status-completed';
                                        $icon = '✅';
                                        $relative_text = 'Tugas selesai';
                                    } else {
                                        if ($diff < 0) {
                                            $box_class = 'status-overdue';
                                            $icon = '⚠️';
                                            $abs_diff = abs($diff);
                                            if ($abs_diff < 60) {
                                                $relative_text = 'Terlewat baru saja';
                                            } elseif ($abs_diff < 3600) {
                                                $mins = round($abs_diff / 60);
                                                $relative_text = 'Terlewat ' . $mins . ' menit yang lalu';
                                            } elseif ($abs_diff < 86400) {
                                                $hours = round($abs_diff / 3600);
                                                $relative_text = 'Terlewat ' . $hours . ' jam yang lalu';
                                            } else {
                                                $days = round($abs_diff / 86400);
                                                $relative_text = 'Terlewat ' . $days . ' hari yang lalu';
                                            }
                                        } else {
                                            if ($diff < 60) {
                                                $relative_text = 'Kurang dari 1 menit lagi';
                                            } elseif ($diff < 3600) {
                                                $mins = round($diff / 60);
                                                $relative_text = $mins . ' menit lagi';
                                            } elseif ($diff < 86400) {
                                                $hours = round($diff / 3600);
                                                $relative_text = $hours . ' jam lagi';
                                            } else {
                                                $days = round($diff / 86400);
                                                $relative_text = $days . ' hari lagi';
                                            }
                                        }
                                    }
                                    ?>
                                    <div class="due-date-box <?php echo $box_class; ?>" data-due="<?php echo $due_time * 1000; ?>" data-testid="todo-due-date-container-<?php echo $todo['id']; ?>">
                                        <span class="due-date-icon"><?php echo $icon; ?></span>
                                        <div class="due-date-text">
                                            <span class="due-date-main">Tenggat: <?php echo date('d M Y, H:i', $due_time); ?></span>
                                            <?php if ($relative_text !== ''): ?>
                                                <span class="due-date-relative" data-testid="todo-due-date-relative-<?php echo $todo['id']; ?>"><?php echo htmlspecialchars($relative_text); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Tombol Aksi Item (Sebelum Mode Edit diaktifkan) -->
                            <div class="todo-actions" id="actions-mode-<?php echo $todo['id']; ?>">
                                <!-- Toggle Status Button -->
                                <a 
                                    href="crud_edit.php?id=<?php echo $todo['id']; ?>&action=toggle" 
                                    id="toggle-btn-<?php echo $todo['id']; ?>" 
                                    data-testid="todo-toggle-<?php echo $todo['id']; ?>" 
                                    class="btn btn-toggle-status <?php echo $is_completed ? 'btn-secondary' : 'btn-success'; ?> btn-sm"
                                >
                                    <?php echo $is_completed ? 'Batalkan' : 'Selesai'; ?>
                                </a>

                                <!-- Edit & Sub-task Buttons -->
                                <button 
                                    type="button"
                                    id="edit-btn-<?php echo $todo['id']; ?>" 
                                    data-testid="todo-edit-<?php echo $todo['id']; ?>" 
                                    class="btn btn-warning btn-sm"
                                    onclick="enableInlineEdit(<?php echo $todo['id']; ?>, '<?php echo addslashes($todo['task_name']); ?>')"
                                >
                                    Ubah
                                </button>
                                <button type="button" class="btn btn-secondary btn-sm" onclick="toggleSubtasks(<?php echo $todo['id']; ?>)" title="Sub-tugas">📋 Sub-tugas</button>

                                <!-- Delete Button -->
                                <a 
                                    href="crud_hapus.php?id=<?php echo $todo['id']; ?>" 
                                    id="delete-btn-<?php echo $todo['id']; ?>" 
                                    data-testid="todo-delete-<?php echo $todo['id']; ?>" 
                                    class="btn btn-delete-task btn-danger btn-sm"
                                >
                                    Hapus
                                </a>
                            </div>

                            <!-- Form Editor Inline (Tampil Saat Mode Edit Diaktifkan) -->
                            <div class="edit-form-container" id="edit-mode-<?php echo $todo['id']; ?>" style="display: none;">
                                <form action="crud_edit.php" method="POST">
                                    <input type="hidden" name="id" value="<?php echo $todo['id']; ?>">
                                    <input type="hidden" name="action" value="update">
                                    
                                    <div class="edit-form-expanded">
                                        <div class="form-group">
                                            <label for="edit-input-<?php echo $todo['id']; ?>">Nama Tugas</label>
                                            <input 
                                                type="text" 
                                                name="task_name" 
                                                id="edit-input-<?php echo $todo['id']; ?>"
                                                value="<?php echo htmlspecialchars($todo['task_name']); ?>" 
                                                required
                                            >
                                        </div>
                                        
                                        <div class="edit-form-row">
                                            <div class="form-group">
                                                <label>Tenggat Waktu</label>
                                                <input 
                                                    type="datetime-local" 
                                                    name="due_date" 
                                                    value="<?php echo $todo['due_date'] ? date('Y-m-d\TH:i', strtotime($todo['due_date'])) : ''; ?>"
                                                >
                                            </div>
                                            
                                            <div class="form-group">
                                                <label>Prioritas</label>
                                                <select name="priority" style="width: 100%; padding: 12px; font-family: 'Space Grotesk', sans-serif; font-weight: 700; border: 2px solid #000; outline: none; background-color: #FFF;">
                                                    <option value="low" <?php echo ($todo['priority'] === 'low') ? 'selected' : ''; ?>>Rendah (Hijau)</option>
                                                    <option value="medium" <?php echo ($todo['priority'] === 'medium') ? 'selected' : ''; ?>>Sedang (Kuning)</option>
                                                    <option value="high" <?php echo ($todo['priority'] === 'high') ? 'selected' : ''; ?>>Tinggi (Merah)</option>
                                                </select>
                                            </div>
                                            
                                            <div class="form-group">
                                                <label>Tag / Label</label>
                                                <input 
                                                    type="text" 
                                                    name="tag" 
                                                    value="<?php echo htmlspecialchars($todo['tag'] ?? ''); ?>"
                                                    placeholder="Kerja, Kuliah..."
                                                >
                                            </div>
                                        </div>
                                        
                                        <div style="margin-top: 10px; display: flex; gap: 10px; justify-content: flex-end;">
                                            <button type="submit" class="btn btn-success btn-sm">Simpan</button>
                                            <button 
                                                type="button" 
                                                class="btn btn-secondary btn-sm" 
                                                onclick="disableInlineEdit(<?php echo $todo['id']; ?>)"
                                            >
                                                Batal
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <!-- Sub-task Panel -->
                            <div class="subtask-panel" id="subtask-panel-<?php echo $todo['id']; ?>" style="display:none;">
                                <?php
                                // Load sub-tasks for this todo
                                $sub_stmt = $conn->prepare("SELECT * FROM subtasks WHERE todo_id = :tid ORDER BY created_at ASC");
                                $sub_stmt->execute([':tid' => $todo['id']]);
                                $subtasks = $sub_stmt->fetchAll();
                                $sub_done = count(array_filter($subtasks, fn($s) => $s['status'] === 'completed'));
                                $sub_total = count($subtasks);
                                ?>
                                <?php if ($sub_total > 0): ?>
                                <div class="subtask-progress">
                                    <div class="subtask-bar"><div class="subtask-bar-fill" style="width:<?php echo $sub_total > 0 ? round($sub_done/$sub_total*100) : 0; ?>%"></div></div>
                                    <span><?php echo $sub_done; ?>/<?php echo $sub_total; ?> sub-tugas</span>
                                </div>
                                <?php endif; ?>
                                <ul class="subtask-list">
                                <?php foreach ($subtasks as $sub): ?>
                                    <li class="subtask-item <?php echo $sub['status'] === 'completed' ? 'done' : ''; ?>">
                                        <a href="crud_subtask.php?action=toggle&id=<?php echo $sub['id']; ?>" class="subtask-check"><?php echo $sub['status'] === 'completed' ? '✅' : '⬜'; ?></a>
                                        <span class="subtask-name"><?php echo htmlspecialchars($sub['task_name']); ?></span>
                                        <a href="crud_subtask.php?action=delete&id=<?php echo $sub['id']; ?>" class="subtask-del" title="Hapus">✕</a>
                                    </li>
                                <?php endforeach; ?>
                                </ul>
                                <form action="crud_subtask.php" method="POST" class="subtask-add-form">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="todo_id" value="<?php echo $todo['id']; ?>">
                                    <input type="text" name="task_name" placeholder="Tambah sub-tugas..." required style="flex:1;">
                                    <button type="submit" class="btn btn-primary btn-sm">+</button>
                                </form>
                            </div>

                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div><!-- end dashboard-content -->
</div><!-- end dashboard-container -->

<!-- Vanilla Javascript & GSAP untuk Micro-Interactions -->
<script>
    function enableInlineEdit(id, taskName) {
        document.getElementById('view-mode-' + id).style.display = 'none';
        document.getElementById('actions-mode-' + id).style.display = 'none';
        
        const editForm = document.getElementById('edit-mode-' + id);
        editForm.style.display = 'block';
        
        // Animasi GSAP saat form edit terbuka
        if (typeof gsap !== 'undefined') {
            gsap.from(editForm, {
                y: -15, opacity: 0, duration: 0.3,
                ease: "power2.out", clearProps: "all"
            });
        }
        
        const inputField = document.getElementById('edit-input-' + id);
        inputField.focus();
        const val = inputField.value;
        inputField.value = '';
        inputField.value = val;
    }

    function disableInlineEdit(id) {
        const editForm = document.getElementById('edit-mode-' + id);
        
        // Animasi GSAP saat form edit ditutup
        if (typeof gsap !== 'undefined') {
            gsap.to(editForm, {
                y: -10, opacity: 0, duration: 0.2, ease: "power1.in",
                onComplete: () => {
                    editForm.style.display = 'none';
                    document.getElementById('view-mode-' + id).style.display = 'flex';
                    document.getElementById('actions-mode-' + id).style.display = 'flex';
                    // Fade-in elemen yang kembali muncul
                    gsap.from('#view-mode-' + id + ', #actions-mode-' + id, {
                        opacity: 0, y: 5, duration: 0.2, clearProps: "all"
                    });
                }
            });
        } else {
            editForm.style.display = 'none';
            document.getElementById('view-mode-' + id).style.display = 'flex';
            document.getElementById('actions-mode-' + id).style.display = 'flex';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        // =============================================
        // 0. GSAP ENTRANCE ANIMATIONS (Page Load)
        // =============================================
        if (typeof gsap !== 'undefined') {
            const tl = gsap.timeline({ defaults: { ease: "power3.out" } });

            // Sidebar items meluncur dari kiri
            tl.from(".sidebar-item", {
                x: -25, opacity: 0, stagger: 0.05, duration: 0.4, clearProps: "all"
            })
            // Header turun dari atas
            .from(".dashboard-header", {
                y: -20, opacity: 0, duration: 0.4, clearProps: "all"
            }, "-=0.25")
            // Section tambah tugas muncul dari bawah
            .from(".todo-add-section", {
                y: 40, opacity: 0, duration: 0.5, clearProps: "all"
            }, "-=0.25")
            // Search section sedikit terlambat
            .from(".search-section", {
                y: 30, opacity: 0, duration: 0.45, clearProps: "all"
            }, "-=0.3")
            // Progress bar container muncul
            .from(".progress-container", {
                scaleX: 0, opacity: 0, transformOrigin: "left center",
                duration: 0.4, clearProps: "all"
            }, "-=0.25")
            // Tab filter muncul dari kiri
            .from(".tabs-container", {
                x: -20, opacity: 0, duration: 0.35, clearProps: "all"
            }, "-=0.2")
            // Todo items muncul berurutan (staggered)
            .from(".todo-item", {
                y: 25, opacity: 0, stagger: 0.06, duration: 0.4, clearProps: "all"
            }, "-=0.2")
            // Empty state jika tidak ada tugas
            .from(".empty-state", {
                scale: 0.85, opacity: 0, duration: 0.5, ease: "back.out(1.5)", clearProps: "all"
            }, "-=0.2");

            // Animasi progress bar fill dari 0 ke nilai sesungguhnya
            const progressFill = document.querySelector('.progress-bar-fill');
            if (progressFill) {
                const targetWidth = progressFill.style.width;
                progressFill.style.width = '0%';
                gsap.to(progressFill, {
                    width: targetWidth, duration: 1.0, ease: "power2.out", delay: 0.6
                });
            }

            // Pulse merah pada tugas yang overdue
            document.querySelectorAll('.due-date-box.status-overdue').forEach(box => {
                gsap.to(box, {
                    boxShadow: "0 0 0 4px rgba(239,68,68,0.5)",
                    repeat: -1, yoyo: true, duration: 1.2, ease: "sine.inOut"
                });
            });
        }

        // Quick-click tag pills helper
        document.querySelectorAll('.tag-pill-helper').forEach(pill => {
            pill.addEventListener('click', () => {
                const tagVal = pill.getAttribute('data-tag');
                const tagInput = document.getElementById('todo-tag');
                if (tagInput) {
                    tagInput.value = tagVal;
                    // Animasi getar kecil pada input untuk feedback visual
                    gsap.fromTo(tagInput, { scale: 0.95 }, { scale: 1, duration: 0.2, ease: "power1.out" });
                }
            });
        });

        // 1. Efek Stempel 'DONE' (Tombol Selesai)
        document.querySelectorAll('.btn-toggle-status').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const isSelesai = btn.textContent.trim() === 'Selesai';
                
                // Hanya stempel 'DONE!' jika mengubah dari pending ke completed
                if (isSelesai) {
                    e.preventDefault();
                    const href = btn.getAttribute('href');
                    const todoItem = btn.closest('.todo-item');
                    
                    // Buat stempel DONE! secara dinamis di dalam todo-item
                    const stamp = document.createElement('div');
                    stamp.className = 'done-stamp';
                    stamp.innerText = 'DONE!';
                    todoItem.appendChild(stamp);
                    
                    // Animasi stempel jatuh membal dari atas layar
                    gsap.fromTo(stamp, 
                        { 
                            y: -450, 
                            scale: 5, 
                            opacity: 0,
                            rotation: 35
                        },
                        {
                            y: 0,
                            scale: 1.1,
                            opacity: 1,
                            rotation: -12,
                            duration: 0.6,
                            ease: "bounce.out",
                            onComplete: () => {
                                // Efek getar layar singkat (screen shake) saat stempel mendarat
                                const todoList = document.getElementById('todo-list');
                                gsap.timeline()
                                    .to(todoList, { x: -8, y: -4, duration: 0.05 })
                                    .to(todoList, { x: 8, y: 4, duration: 0.05 })
                                    .to(todoList, { x: -6, y: 2, duration: 0.05 })
                                    .to(todoList, { x: 6, y: -2, duration: 0.05 })
                                    .to(todoList, { x: -4, y: -1, duration: 0.05 })
                                    .to(todoList, { x: 0, y: 0, duration: 0.05, onComplete: () => {
                                        // Redirect untuk update status di database
                                        setTimeout(() => {
                                            window.location.href = href;
                                        }, 100);
                                    }});
                            }
                        }
                    );
                }
            });
        });

        // 2. Efek Smash & Destroy (Tombol Hapus) — dengan Neo Confirm Modal
        document.querySelectorAll('.btn-delete-task').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const href = btn.getAttribute('href');
                const todoItem = btn.closest('.todo-item');

                neoConfirm({
                    type: 'danger',
                    title: 'Hapus Tugas?',
                    message: 'Tugas dan semua sub-tugasnya akan dihapus permanen.',
                    okLabel: '🗑️ Ya, Hapus',
                    onOk: () => {
                        // Arahkan timeline GSAP
                        const shakeTimeline = gsap.timeline();
                        const shakeIntensity = 8;

                        // Kotak tugas bergetar hebat selama 0.3 detik (translasi X/Y acak + rotasi)
                        for (let i = 0; i < 6; i++) {
                            shakeTimeline.to(todoItem, {
                                x: (Math.random() - 0.5) * shakeIntensity * 2,
                                y: (Math.random() - 0.5) * shakeIntensity * 2,
                                rotation: (Math.random() - 0.5) * 4,
                                duration: 0.05
                            });
                        }

                        // Kembalikan ke posisi awal, lalu mengecil drastis (scale: 0) dan menghilang (opacity: 0)
                        shakeTimeline.to(todoItem, { x: 0, y: 0, rotation: 0, duration: 0.05 })
                            .to(todoItem, {
                                scale: 0,
                                opacity: 0,
                                duration: 0.35,
                                ease: "back.in(1.7)",
                                onComplete: () => {
                                    window.location.href = href;
                                }
                            });
                    }
                });
            });
        });

        // 3. Efek Clear & Burn (Pembersihan Masal)
        const clearCompletedBtn = document.getElementById('clear-completed-btn');
        if (clearCompletedBtn) {
            clearCompletedBtn.addEventListener('click', (e) => {
                e.preventDefault();
                const href = clearCompletedBtn.getAttribute('href');
                const completedItems = document.querySelectorAll('.todo-item.completed');
                
                if (completedItems.length === 0) return;
                
                // Animasi stagger meluncur jatuh ke bawah layar bergantian
                gsap.to(completedItems, {
                    y: 350,
                    opacity: 0,
                    scale: 0.85,
                    rotation: () => (Math.random() - 0.5) * 16,
                    duration: 0.5,
                    stagger: 0.08,
                    ease: "back.in(1.4)",
                    onComplete: () => {
                        window.location.href = href;
                    }
                });
            });
        }

        // 4. Sortable.js — Drag & Drop reordering
        const todoListEl = document.getElementById('todo-list');
        if (todoListEl && typeof Sortable !== 'undefined') {
            Sortable.create(todoListEl, {
                animation: 150,
                ghostClass: 'sortable-ghost',
                handle: '.todo-item',
                onEnd: () => {
                    const ids = [...todoListEl.querySelectorAll('.todo-item')].map(el => el.id.replace('todo-item-', ''));
                    fetch('update_order.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({order: ids})
                    });
                }
            });
        }

        // 5. Focus Mode toggle dengan animasi GSAP
        window.toggleFocusMode = function() {
            const overlay = document.getElementById('focus-overlay');
            const focusContainer = document.getElementById('focus-task-list');
            const isHidden = overlay.style.display === 'none';
            if (isHidden) {
                focusContainer.innerHTML = '';
                document.querySelectorAll('.todo-item:not(.completed)').forEach(item => {
                    const clone = item.cloneNode(true);
                    clone.style.marginBottom = '15px';
                    focusContainer.appendChild(clone);
                });
                overlay.style.display = 'flex';
                document.body.style.overflow = 'hidden';
                // Animasi masuk overlay dan item
                if (typeof gsap !== 'undefined') {
                    gsap.from(overlay, { opacity: 0, duration: 0.3, ease: "power2.out" });
                    gsap.from('#focus-task-list .todo-item', {
                        y: 30, opacity: 0, stagger: 0.06, duration: 0.4,
                        delay: 0.1, ease: "power2.out", clearProps: "all"
                    });
                }
            } else {
                if (typeof gsap !== 'undefined') {
                    gsap.to(overlay, {
                        opacity: 0, duration: 0.25, ease: "power2.in",
                        onComplete: () => {
                            overlay.style.display = 'none';
                            document.body.style.overflow = '';
                            gsap.set(overlay, { clearProps: "opacity" });
                        }
                    });
                } else {
                    overlay.style.display = 'none';
                    document.body.style.overflow = '';
                }
            }
        };

        // 6. Sub-tasks toggle dengan animasi stagger
        window.toggleSubtasks = function(id) {
            const panel = document.getElementById('subtask-panel-' + id);
            if (!panel) return;
            const isHidden = panel.style.display === 'none';
            if (isHidden) {
                panel.style.display = 'block';
                if (typeof gsap !== 'undefined') {
                    // Panel slide-down
                    gsap.from(panel, {
                        height: 0, opacity: 0, duration: 0.3, ease: 'power2.out', clearProps: "all"
                    });
                    // Items di dalamnya muncul stagger
                    const items = panel.querySelectorAll('.subtask-item, .subtask-add-form, .subtask-progress');
                    if (items.length) {
                        gsap.from(items, {
                            x: -15, opacity: 0, stagger: 0.05, duration: 0.25,
                            delay: 0.1, clearProps: "all"
                        });
                    }
                }
            } else {
                if (typeof gsap !== 'undefined') {
                    gsap.to(panel, {
                        opacity: 0, y: -5, duration: 0.2, ease: 'power1.in',
                        onComplete: () => { panel.style.display = 'none'; gsap.set(panel, { clearProps: "all" }); }
                    });
                } else {
                    panel.style.display = 'none';
                }
            }
        };

        // 7. Browser Reminder — cek tugas yang due dalam 5 menit ke depan
        if (Notification.permission === 'default') Notification.requestPermission();
        function checkReminders() {
            const now = Date.now();
            document.querySelectorAll('.todo-item:not(.completed)').forEach(item => {
                const dueEl = item.querySelector('[data-due]');
                if (!dueEl) return;
                const dueMs = parseInt(dueEl.dataset.due);
                if (!dueMs) return;
                const diff = dueMs - now;
                if (diff > 0 && diff < 5 * 60 * 1000) {
                    const taskName = item.querySelector('.todo-text')?.textContent?.trim();
                    if (Notification.permission === 'granted') {
                        new Notification('⏰ Tenggat Waktu Mendekat!', {
                            body: '"' + taskName + '" kurang dari 5 menit lagi!'
                        });
                    }
                }
            });
        }
        setInterval(checkReminders, 60000);
        checkReminders();
    });
</script>
</body>
</html>
