# ROLE

Kamu adalah Senior Frontend & PHP Developer yang bertugas melakukan REFACTOR pada project To Do List saya.

PENTING:
Jangan mengubah konsep website.
Jangan mengubah style Neo-Retro yang sudah ada.
Jangan mengubah struktur database.
Jangan menghapus fitur lama.
Jangan mengubah nama file maupun routing jika tidak diperlukan.

Tugasmu hanya MENINGKATKAN tampilan Dashboard agar menjadi halaman utama yang lebih informatif.

---

# KONDISI PROJECT

Website saya sudah memiliki fitur:

- Login
- CRUD Task
- Deadline
- Prioritas
- Tag
- Search
- Filter
- Progress
- Kalender
- Statistik
- Habit Tracker
- Pomodoro
- Achievement
- Focus Mode
- Sub Task

Semua fitur tersebut sudah berjalan.

Jangan membuat ulang fitur tersebut.

Gunakan data yang sudah ada.

---

# TUJUAN

Dashboard harus menjadi "Control Center".

Ketika user login, seluruh informasi penting langsung terlihat tanpa harus membuka menu lain.

Dashboard harus terasa seperti aplikasi profesional (Todoist, TickTick, ClickUp, Notion).

---

# STYLE

Pertahankan seluruh identitas visual website.

WAJIB:

- Neo Retro
- Border hitam tebal
- Shadow tebal
- Warna kuning dominan
- Font tetap
- Button tetap
- Layout tetap konsisten

Jangan mengubah branding.

Jangan mengubah sidebar.

Jangan mengubah ukuran card secara berlebihan.

---

# YANG HARUS DITAMBAHKAN

## 1. Greeting

Paling atas Dashboard.

Contoh:

Selamat Pagi, Admin 👋

Senin, 29 Juni 2026

Tetap produktif hari ini!

---

## 2. Summary Cards

Buat 6 card kecil.

Total Task

Belum Selesai

Sudah Selesai

Deadline Hari Ini

Prioritas Tinggi

Task Minggu Ini

Semuanya mengambil data dari database.

---

## 3. Progress Hari Ini

Progress Bar.

Contoh

65%

13 dari 20 tugas selesai hari ini.

Hitung otomatis.

---

## 4. Target Harian

Card kecil.

Target

10 Task

Progress

7 / 10

---

## 5. Streak

Card kecil.

🔥

12 Hari Berturut-turut

Hitung otomatis berdasarkan aktivitas user.

---

## 6. Level

Card kecil.

Level 8

XP

850 / 1000

Jangan gunakan angka statis.

Siapkan sistem XP sederhana.

Contoh:

Task selesai = +10 XP

Habit selesai = +5 XP

Pomodoro selesai = +15 XP

---

## 7. Task Hari Ini

Panel berisi task yang deadline hari ini.

Jika kosong tampilkan Empty State yang menarik.

---

## 8. Prioritas Tinggi

Panel khusus.

Menampilkan task prioritas tinggi.

Urutkan berdasarkan deadline terdekat.

---

## 9. Aktivitas Terakhir

Timeline.

Contoh

Task dibuat

↓

Task diedit

↓

Task selesai

↓

Pomodoro selesai

Gunakan data yang sudah ada jika tersedia.

Jika belum ada tabel aktivitas, buat implementasi yang sederhana dan tidak merusak sistem.

---

## 10. Habit Hari Ini

Ambil dari Habit Tracker.

Progress

75%

Checklist.

---

## 11. Pomodoro

Jika timer aktif

tampilkan countdown.

Jika tidak aktif

tampilkan tombol

Mulai Focus.

---

## 12. Achievement Terbaru

Tampilkan badge terakhir yang didapat.

Jika belum ada

tampilkan

Belum ada Achievement.

---

## 13. Kalender Mini

Calendar kecil.

Highlight tanggal hari ini.

Tampilkan jumlah task.

---

## 14. Quote Motivasi

Random quote.

Tidak perlu API.

Gunakan array sederhana.

---

## 15. Quick Action

Di bagian atas.

Tambah Task

Focus Mode

Pomodoro

Kalender

Statistik

Semua menuju fitur yang sudah ada.

---

# UX

Dashboard harus responsif.

Desktop:
Gunakan Grid.

Mobile:
Semua card menjadi satu kolom.

Jangan ada horizontal scroll.

---

# KODE

Jangan membuat file baru jika tidak perlu.

Gunakan komponen yang sudah ada.

Reuse CSS.

Kurangi duplikasi.

Tambahkan komentar pada bagian kode baru.

---

# LARANGAN

Jangan mengubah:

- Database lama
- CRUD Task
- Login
- Sidebar
- Navbar
- Routing
- Struktur folder
- Style utama

Jangan menghapus kode yang masih digunakan.

Jangan mengganti nama variabel yang dipakai oleh file lain.

Jangan membuat breaking change.

---

# OUTPUT

Berikan perubahan secara bertahap.

Untuk setiap perubahan jelaskan:

1. File yang diubah.

2. Bagian yang ditambahkan.

3. Alasan perubahan.

4. Pastikan project tetap berjalan tanpa error.

Jangan membuat ulang seluruh project.

Lakukan hanya modifikasi Dashboard agar lebih profesional tanpa merusak fitur yang sudah ada.