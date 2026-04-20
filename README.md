# Sistem Manajemen Proyek SIKN

Sistem Manajemen Proyek berbasis web yang dibangun menggunakan **Laravel 12** dan **Filament v3**, dirancang khusus untuk operasional tim lokal dengan antarmuka penuh **Bahasa Indonesia**.

## 🚀 Teknologi yang Digunakan

*   **Core Framework**: [Laravel 12.x](https://laravel.com/) (PHP ^8.3/8.4)
*   **Admin Panel**: [Filament v3](https://filamentphp.com/) (Panel Admin yang intuitif & cepat)
*   **Database**: **SQLite** (Default untuk kemudahan pengembangan & portabilitas)
*   **Keamanan (RBAC)**: [Filament Shield](https://github.com/bezhanSalleh/filament-shield) (Integrasi Spatie Permission)
*   **Audit Trail**: [Spatie Activitylog](https://spatie.be/docs/laravel-activitylog) (Log riwayat perubahan data)
*   **Media Management**: [Spatie Media Library](https://spatie.be/docs/laravel-medialibrary) (Manajemen lampiran & dokumen)
*   **Visualisasi**: [Filament Kanban](https://github.com/mokhosh/filament-kanban) (Papan tugas drag-and-drop)

---

## 🔐 Kredensial Login (Akses Pengembangan)

Anda dapat mengakses panel admin melalui URL `/admin` dengan kredensial berikut:

*   **URL**: `http://localhost:8000/admin`
*   **Email**: `admin@admin.com`
*   **Password**: `password`
*   **Role**: `super_admin`

---

## 🛠 Panduan Pengembangan (Workflow)

### 1. Menjalankan Aplikasi secara Lokal
Pastikan Anda memiliki PHP ^8.3 dan Composer.
```bash
# Install dependensi (jika baru di-clone)
composer install

# Jalankan server
php artisan serve
```

### 2. Menggunakan SQLite (Database Saat Ini)
Database disimpan dalam file tunggal di `database/database.sqlite`. 
*   **Migrasi Baru**: `php artisan migrate`
*   **Reset Database**: `php artisan migrate:fresh --seed`

### 3. Beralih ke MySQL
Jika ingin menggunakan MySQL untuk produksi:
1.  Ubah `DB_CONNECTION=mysql` di file `.env`.
2.  Sesuaikan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.
3.  Jalankan `php artisan migrate`.

### 4. Struktur Logika Kustom
*   **Enums**: Status proyek, prioritas, dan status tugas dikelola di folder `app/Enums`. Gunakan ini untuk menjaga konsistensi label Bahasa Indonesia.
*   **Dependency Logic**: Logika validasi tugas prasyarat (Task Dependency) berada di `app/Filament/Resources/TaskResource.php`.
*   **Time Tracker**: Fitur mencatat waktu kerja diimplementasikan sebagai `Action` kustom di dalam `TaskResource`.

---

## 📁 Struktur Resource Utama

1.  **Proyek (Projects)**: Header utama pekerjaan, mencakup anggaran dan lampiran dokumen.
2.  **Milestone**: Titik pencapaian penting dalam satu proyek.
3.  **Tugas (Tasks)**: Unit kerja terkecil yang memiliki PIC (Assignee), Prioritas, dan Tugas Prasyarat.
4.  **Kanban**: Halaman visual untuk memantau aliran kerja tugas.

---

## 📜 Log Perubahan (Audit Trail)
Setiap perubahan pada **Proyek** dan **Tugas** dicatat secara otomatis. Anda dapat memantau siapa yang mengubah data melalui tabel `activity_log` di database atau menambahkan tab "Riwayat" pada resource terkait jika diperlukan di masa depan.
