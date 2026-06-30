# Core Features
1. **Authentication:** Login dan Logout menggunakan PHP Session.
2. **CRUD To-Do List:** Tambah tugas, Lihat daftar tugas, Edit status/nama tugas, dan Hapus tugas.
3. **Search:** Fitur pencarian tugas berdasarkan `task_name`.

# Strict Input Validations (For Testing Purposes)
Fitur Login harus secara spesifik merespons kondisi berikut untuk memvalidasi test case (Bypass standar keamanan produksi demi kemudahan testing):

1. **Kondisi Kosong:**
   - Jika Username dan Password kosong -> Munculkan error: "Username dan Password tidak boleh kosong!"
2. **Validasi Format Password:**
   - Jika panjang password < 8 karakter ATAU tidak ada huruf besar -> Munculkan error: "Password minimal 8 karakter dan harus mengandung huruf besar!"
3. **Kondisi Kombinasi Kredensial:**
   - Jika Username salah (tidak ada di DB) & Password formatnya benar -> Munculkan error: "Username salah atau tidak ditemukan!"
   - Jika Username benar & Password salah -> Munculkan error: "Password yang Anda masukkan salah!"
   - Jika Username salah & Password salah -> Tampilkan error format password terlebih dahulu (jika format salah), atau "Username salah atau tidak ditemukan!".

Setiap pesan error harus dirender dalam container HTML yang memiliki class/id error agar mudah ditangkap oleh proses testing.