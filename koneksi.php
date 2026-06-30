<?php
// koneksi.php
// Set default timezone ke Waktu Indonesia Barat (WIB) / GMT+7
date_default_timezone_set('Asia/Jakarta');

// Koneksi ke MySQL Database dengan auto-setup database dan tabel

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$db_name = 'todolist_db';

try {
    // 1. Koneksi awal tanpa memilih database untuk memastikan database ada/dibuat
    $conn = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 2. Buat database jika belum ada
    $conn->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    // 3. Hubungkan ke database yang telah dibuat/dipastikan ada
    $conn = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // 4. Buat tabel users jika belum ada
    $sql_users = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        nama VARCHAR(100) DEFAULT NULL,
        password VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB;";
    $conn->exec($sql_users);

    // 4.1. Migrasi dinamis untuk kolom nama pada tabel users jika belum ada
    $user_columns = $conn->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('nama', $user_columns)) {
        $conn->exec("ALTER TABLE users ADD COLUMN nama VARCHAR(100) NULL AFTER username");
    }
    
    // 5. Buat tabel todos jika belum ada
    $sql_todos = "CREATE TABLE IF NOT EXISTS todos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        task_name VARCHAR(255) NOT NULL,
        status ENUM('pending', 'completed') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;";
    $conn->exec($sql_todos);
    
    // 5.1. Migrasi dinamis untuk kolom baru pada tabel todos jika belum ada
    $columns = $conn->query("SHOW COLUMNS FROM todos")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('due_date', $columns)) {
        $conn->exec("ALTER TABLE todos ADD COLUMN due_date DATETIME NULL AFTER task_name");
    }
    if (!in_array('priority', $columns)) {
        $conn->exec("ALTER TABLE todos ADD COLUMN priority ENUM('low', 'medium', 'high') DEFAULT 'medium' AFTER due_date");
    }
    if (!in_array('tag', $columns)) {
        $conn->exec("ALTER TABLE todos ADD COLUMN tag VARCHAR(50) NULL AFTER priority");
    }
    if (!in_array('sort_order', $columns)) {
        $conn->exec("ALTER TABLE todos ADD COLUMN sort_order INT DEFAULT 0 AFTER tag");
    }

    // 5.2. Buat tabel subtasks
    $conn->exec("CREATE TABLE IF NOT EXISTS subtasks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        todo_id INT NOT NULL,
        task_name VARCHAR(255) NOT NULL,
        status ENUM('pending','completed') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (todo_id) REFERENCES todos(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    // 5.3. Buat tabel habits
    $conn->exec("CREATE TABLE IF NOT EXISTS habits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        color VARCHAR(7) DEFAULT '#22C55E',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    // 5.4. Buat tabel habit_logs
    $conn->exec("CREATE TABLE IF NOT EXISTS habit_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        habit_id INT NOT NULL,
        log_date DATE NOT NULL,
        UNIQUE KEY unique_log (habit_id, log_date),
        FOREIGN KEY (habit_id) REFERENCES habits(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    // 5.5. Buat tabel pomodoro_sessions
    $conn->exec("CREATE TABLE IF NOT EXISTS pomodoro_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        duration_minutes INT DEFAULT 25,
        completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    // 5.6. Buat tabel user_stats (gamifikasi)
    $conn->exec("CREATE TABLE IF NOT EXISTS user_stats (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL UNIQUE,
        level INT DEFAULT 1,
        xp INT DEFAULT 0,
        total_completed INT DEFAULT 0,
        streak_days INT DEFAULT 0,
        last_completed_date DATE NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    // 5.7. Buat tabel activity_logs (untuk widget Aktivitas Terakhir di Dashboard)
    $conn->exec("CREATE TABLE IF NOT EXISTS activity_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        action_type ENUM('task_created','task_completed','task_updated','pomodoro_done','habit_checkin') NOT NULL,
        description VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    // 5.8. Buat tabel notes (catatan & sticky notes)
    $conn->exec("CREATE TABLE IF NOT EXISTS notes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(150) NULL,
        content TEXT NOT NULL,
        color VARCHAR(20) DEFAULT '#FFDE47',
        is_pinned TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;");


    // 6. Seed user default jika tabel users masih kosong
    $stmt = $conn->query("SELECT COUNT(*) FROM users");
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        $default_user = 'admin';
        $default_pass = 'Password123';
        $hashed_pass = password_hash($default_pass, PASSWORD_DEFAULT);
        
        $insert_stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (:username, :password)");
        $insert_stmt->execute([
            ':username' => $default_user,
            ':password' => $hashed_pass
        ]);
    }
    
} catch (PDOException $e) {
    // Tampilkan pesan error dengan layout Neo-Brutalisme agar terlihat rapi dan informatif saat setup gagal
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Error</title>
        <style>
            body {
                background-color: #FFDE47;
                font-family: sans-serif;
                display: flex;
                justify-content: center;
                align-items: center;
                height: 100vh;
                margin: 0;
            }
            .error-card {
                background: #FFF;
                border: 3px solid #000;
                box-shadow: 6px 6px 0px #000;
                padding: 30px;
                max-width: 500px;
                width: 90%;
            }
            h1 {
                margin-top: 0;
                font-size: 24px;
                border-bottom: 3px solid #000;
                padding-bottom: 10px;
            }
            p {
                font-size: 16px;
                line-height: 1.5;
            }
            code {
                background: #F3F4F6;
                padding: 4px 8px;
                border: 2px solid #000;
                display: block;
                margin-top: 15px;
                overflow-x: auto;
            }
        </style>
    </head>
    <body>
        <div class="error-card">
            <h1>Database Connection Failed!</h1>
            <p>Aplikasi gagal terhubung ke MySQL Server. Pastikan MySQL (Laragon/XAMPP) sudah aktif.</p>
            <p><strong>Detail Error:</strong></p>
            <code><?php echo htmlspecialchars($e->getMessage()); ?></code>
        </div>
    </body>
    </html>
    <?php
    exit;
}
