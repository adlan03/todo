# UI/UX Theme: Neo-Brutalism
Implementasikan gaya Neo-Brutalisme dengan CSS murni:
- **Warna:** Background mencolok (misal: kuning terang, cyan, atau pink) dengan container form/to-do berwarna putih.
- **Borders & Shadows:** Tepi elemen tebal (`border: 3px solid #000;`) dan bayangan kotak solid (`box-shadow: 6px 6px 0px #000;`).
- **Interaksi:** Efek *pressed* mekanik saat tombol diklik atau di-hover.
- **Tipografi:** Font tebal dan tegas (sans-serif).

# File Structure (Single Folder Strategy)
Gunakan konvensi penamaan ini di root folder:
- `koneksi.php` (Koneksi ke MySQL)
- `style.css` (Desain Neo-Brutalism)
- `auth_login.php` (Tampilan Login)
- `auth_proses.php` (Logika backend login)
- `auth_logout.php` (Proses logout)
- `index.php` (Dashboard utama To-Do List & Search)
- `crud_tambah.php`, `crud_edit.php`, `crud_hapus.php` (Logika To-Do List)

# Database Schema (MySQL)
1. **Table `users`:**
   - `id` (INT, PK, Auto Increment)
   - `username` (VARCHAR 50, UNIQUE)
   - `password` (VARCHAR 255)
2. **Table `todos`:**
   - `id` (INT, PK, Auto Increment)
   - `user_id` (INT, FK to users.id)
   - `task_name` (VARCHAR 255)
   - `status` (ENUM: 'pending', 'completed')
   - `created_at` (TIMESTAMP)