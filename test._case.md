# Task: Software Testing Documentation
Berdasarkan aplikasi "To-Do List Neo-Brutalis" yang telah dibangun sesuai `requirements.md` dan `design.md`, buatkan dokumen pengujian perangkat lunak secara detail dan terstruktur.

# Deliverables
1. **Test Scenarios:** Buat minimal 15 Test Scenarios yang mencakup fungsionalitas Login, CRUD To-Do List, Fitur Search, dan Validasi Input.
2. **Test Cases:** Breakdown skenario di atas menjadi minimal 40 Test Cases.

# Test Case Format
Sajikan dalam format tabel Markdown dengan kolom berikut:
`Test Case ID` | `Test Scenario` | `Pre-condition` | `Test Steps` | `Expected Result` | `Actual Result` | `Status (Pass/Fail)`

# Coverage Requirement
Dari 40 Test Cases, pastikan mencakup 3 area ini secara merata:
- **Positive Testing:** Skenario normal yang berhasil (contoh: login sukses, tambah tugas sukses, hapus tugas).
- **Negative Testing:** Skenario error sesuai validasi di requirements (contoh: login username salah, password tanpa huruf kapital, form kosong).
- **Edge Cases:** Skenario batas (contoh: input `task_name` spasi semua, input panjang karakter maksimal pada pencarian, SQL injection sederhana pada kolom search, menekan tombol login dua kali berturut-turut dengan cepat).