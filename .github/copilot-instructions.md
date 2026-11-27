# ClassSync — Project Instructions

## 1. Memori & Codebase Map (Wajib untuk Hemat Token)
- Sebelum membaca file kode mentah (`app/`, `routes/`, `resources/`), selalu panggil `project-memory` untuk mengecek entitas `ClassSync`, `RouteMap`, `ModelMap`, dan `ControllerMap`.
- Gunakan peta fungsi di `project-memory` untuk langsung menuju file dan baris fungsi yang relevan tanpa melakukan pencarian global.
- Setiap kali menambah atau mengubah Model, Route, Controller method, atau fungsi Alpine.js/QR, wajib perbarui entitas Map terkait di `project-memory` dengan format ringkas: `NamaFile::namaFungsi(parameter) -> deskripsi singkat`.


## 2. Arsitektur & Tech Stack
- **Backend:** PHP 8.3, Laravel 13 (MVC, Blade, Eloquent).
- **Frontend:** Vite, Tailwind CSS, Alpine.js, dan `html5-qrcode` untuk pemindaian QR.
- **Paket Tambahan:** `maatwebsite/excel` (ekspor/impor data).
- **Testing:** Pest / PHPUnit menggunakan database SQLite in-memory.

## 3. Konvensi Kode & Struktur
- Ikuti standar PSR-4 dan struktur bawaan Laravel 13.
- **Routing:** Semua route di `routes/web.php` wajib menggunakan named routes (`->name(...)`) dan dipisahkan berdasarkan middleware peran (`admin`, `guru`, `siswa`).
- **Controller & Validasi:** Gunakan Form Request (`app/Http/Requests`) untuk validasi input; hindari logika bisnis berat di dalam Controller.
- **Views:** Kelompokkan file Blade di `resources/views/` berdasarkan peran (`admin/`, `guru/`, `siswa/`).
- **Formatting:** Ikuti `.editorconfig` (UTF-8, LF, indentasi 4 spasi).

## 4. Keamanan & Kualitas Kode
- Pastikan otorisasi peran (Middleware / Policy) selalu diperiksa pada setiap endpoint jadwal, sesi kelas, dan presensi QR.
- Hindari N+1 query dengan menggunakan Eloquent eager loading (`with()`).
- Jalankan atau perbarui test Pest/PHPUnit setiap kali mengubah logika inti presensi atau sesi kelas.
