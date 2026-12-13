# Dokumentasi Lengkap Proyek DocHelp (Bahasa Indonesia)

> **Mata Kuliah:** COSC6050 – Programming for Business (Proyek Akhir Lab)  
> **Kode Kasus:** `O272-COSC6050-DH01-00`  
> **Teknologi:** Pure PHP 8.2.12 (Tanpa Framework), MySQLi (Prepared Statements), MySQL/MariaDB, HTML5, CSS3, Vanilla JavaScript

---

## 1. Ringkasan Eksekutif & Alur Kerja Utama

**DocHelp** adalah platform web reservasi janji temu dokter dan manajemen pembayaran online. Aplikasi ini dirancang dengan arsitektur PHP prosedural yang bersih, menggunakan HTTP `GET` dan `POST` untuk seluruh operasi **CRUD (Create, Read, Update, Delete)**, serta membagi akses ke dalam tiga peran utama: **Guest** (pengunjung belum login), **Member** (pasien terdaftar), dan **Admin** (pengelola platform).

```text
[1. Guest Cari Dokter] -> [2. Lihat Profil & Jadwal] -> [3. Register & Login (Cookie 7 Hari)]
         -> [4. Pilih Slot Kosong (Show Slots -> Book)] -> [5. Upload Bukti Bayar] -> [6. Verifikasi Admin]
```

---

## 2. Struktur Direktori & Penjelasan File

| Path File | Peran | Penjelasan Fungsi |
|---|---|---|
| [`config/db.php`](config/db.php) | Sistem Inti | Koneksi MySQLi ke database `dochelp_db` dengan charset `utf8mb4`. |
| [`includes/auth.php`](includes/auth.php) | Sistem Inti | Mengatur timezone `Asia/Jakarta`, session PHP, auto-login via cookie `dochelp_user_id` (1 minggu), serta fungsi penjaga hak akses (`isLoggedIn`, `isAdmin`, `isMember`, `requireLogin`, `requireAdmin`, `requireMember`). |
| [`includes/header.php`](includes/header.php) | Layout | Navigation Bar dinamis sesuai peran (Guest, Member, Admin), sapaan nama user login, dan penanda link halaman aktif. |
| [`includes/footer.php`](includes/footer.php) | Layout | Footer standar bertuliskan `DocHelp © [Tahun]` dan pemanggilan `script.js`. |
| [`index.php`](index.php) | Guest / Semua | Halaman beranda menampilkan judul platform dan **3 dokter acak** (`ORDER BY RAND() LIMIT 3`) beserta nama, spesialisasi, rating, tarif, lokasi, dan tombol *View Profile*. |
| [`doctors.php`](doctors.php) | Guest / Semua | Katalog dokter dengan pencarian nama (`search_name`) dan filter spesialisasi (`specialty_id`) berbasis `GET`. |
| [`doctor-profile.php`](doctor-profile.php) | Guest / Semua | Detail profil dokter lengkap, tabel jadwal praktek mingguan, dan tombol *Book Appointment* (Guest diarahkan ke login, Member diarahkan ke booking). |
| [`login.php`](login.php) | Guest | Form login email & password terverifikasi `password_verify()`, opsi *Remember me* (cookie 1 minggu), dan smart redirect. |
| [`register.php`](register.php) | Guest | Pendaftaran member baru dengan validasi lengkap serta hashing BCrypt + Salt (`PASSWORD_BCRYPT`). |
| [`logout.php`](logout.php) | Member / Admin | Menghapus seluruh data session, cookie session, dan cookie `dochelp_user_id`, lalu kembali ke `index.php`. |
| [`book-appointment.php`](book-appointment.php) | Member | Pemesanan janji temu: memilih dokter & tanggal, menghitung slot per jam yang kosong via tombol *Show Slots*, lalu mengarahkan ke `payment.php`. |
| [`payment.php`](payment.php) | Member | Rincian biaya (*Consultation Fee + Administration Fee Rp 10.000 = Grand Total*), validasi nominal transfer, unggah bukti `.jpg`/`.png`, lalu redirect ke `dashboard.php`. |
| [`dashboard.php`](dashboard.php) | Member | Daftar janji temu milik pasien yang login beserta status konsultasi, status pembayaran, dan tombol *Pay / Update Proof*. |
| [`manage-specialties.php`](manage-specialties.php) | Admin | CRUD spesialisasi dokter (Lihat, Tambah, Edit, Hapus). |
| [`manage-doctors.php`](manage-doctors.php) | Admin | CRUD dokter (Nama unik, Spesialisasi, Bio, Service Fee numerik, Rating, Lokasi) sekaligus jadwal praktek Senin–Minggu. |
| [`manage-appointments.php`](manage-appointments.php) | Admin | Daftar seluruh janji temu pasien, pembaruan status (`Waiting`, `Completed`, `Canceled`), dan hapus data. |
| [`manage-payments.php`](manage-payments.php) | Admin | Daftar seluruh transaksi pembayaran, thumbnail bukti transfer yang dapat diklik, dan update status (`pending`, `approved`, `rejected`). |
| [`style.css`](style.css) | Frontend | Styling CSS bersih, flat, responsif, dan sesuai dengan mockup soal. |
| [`script.js`](script.js) | Frontend | Helper UX: konfirmasi hapus, batas tanggal minimal hari ini, dan pratinjau gambar bukti bayar instan. |
| [`dochelp.sql`](dochelp.sql) | Database | Skrip SQL lengkap (`CREATE TABLE` untuk 6 tabel ERD + `INSERT` data awal). |
| [`DocHelp_Documentation.doc`](DocHelp_Documentation.doc) | Dokumentasi | Dokumen Word (`.doc`) resmi berisi arsitektur, referensi file tambahan, dan kreativitas tersembunyi. |

---

## 3. Desain Basis Data & ERD (6 Entitas)

Database `dochelp_db` memakai mesin `InnoDB` dengan relasi `FOREIGN KEY ... ON DELETE CASCADE`:

1. **`users`**: `id`, `name`, `email` (UNIQUE), `phone_number`, `password` (BCrypt + Salt), `role` (`Admin` / `Member`), `created_at`.
2. **`specialties`**: `id`, `specialty_name` (UNIQUE).
3. **`doctors`**: `id`, `doctor_name` (UNIQUE), `specialty_id` (FK -> `specialties.id`), `bio`, `price_rate`, `rating`, `clinic_location`.
4. **`schedules`**: `id`, `doctor_id` (FK -> `doctors.id`), `day_of_week`, `start_time`, `end_time`.
5. **`appointments`**: `id`, `user_id` (FK -> `users.id`), `doctor_id` (FK -> `doctors.id`), `appointment_date`, `time_slot`, `status` (`Waiting`/`Completed`/`Canceled`), `created_at`.
6. **`payments`**: `id`, `appointment_id` (UNIQUE FK -> `appointments.id`), `amount`, `proof_image`, `status` (`pending`/`approved`/`rejected`), `created_at`.

### Akun Uji Coba & Data Awal
| Role | Email | Password | Keterangan |
|---|---|---|---|
| **Admin** | `admin@gmail.com` | `password123` | Akses penuh ke seluruh panel manajemen Admin |
| **Member** | `devon@gmail.com` | `password123` | Memiliki 2 janji temu contoh dan 1 pembayaran contoh |

---

## 4. Matriks Validasi Form PHP

Semua form memakai `novalidate` agar validasi PHP selalu berjalan di sisi server dan menampilkan pesan kesalahan secara jelas melalui `.alert-danger`:

- **Login (`login.php`)**: Email & Password wajib diisi, email harus ada di database, password cocok via `password_verify()`.
- **Register (`register.php`)**:
  - *Username*: wajib diisi, hanya huruf (`/^[a-zA-Z]+$/`), dan unik.
  - *Email*: wajib diisi, format valid, wajib `@gmail.com`, dan unik.
  - *Phone Number*: wajib diisi, hanya angka (`ctype_digit`), panjang 10–13 digit.
  - *Password*: wajib diisi, minimal 8 karakter, disimpan menggunakan `password_hash(..., PASSWORD_BCRYPT)`.
  - *Confirm Password*: harus sama persis dengan Password.
- **Appointment Booking (`book-appointment.php`)**:
  - *Date Appointment*: wajib diisi, minimal hari ini (`>= date('Y-m-d')`).
  - *Time Slot*: wajib dipilih, berada di dalam shift dokter pada hari tersebut (per 1 jam), dan belum diambil janji temu lain yang berstatus selain `Canceled`.
- **Payment (`payment.php`)**:
  - *Transfer Amount*: wajib diisi, numerik (`is_numeric`), dan bernilai `> 0`.
  - *Upload Payment Proof*: wajib diisi (jika belum ada bukti), format hanya `.jpg`, `.jpeg`, atau `.png`.
- **Manage Specialties (`manage-specialties.php`)**: Nama spesialisasi wajib diisi dan unik.
- **Manage Doctors (`manage-doctors.php`)**: Nama dokter wajib diisi dan unik, Service Fee wajib diisi dan numerik non-negatif, rating 0–5, lokasi klinik wajib diisi, serta untuk setiap hari praktek yang dicentang `end_time > start_time`.

---

## 5. Referensi File Tambahan & Kreativitas Tersembunyi

### Referensi File Tambahan
- [`uploads/sample_receipt.jpg`](uploads/sample_receipt.jpg) — Contoh file gambar bukti pembayaran lokal untuk data awal pembayaran #2 di `manage-payments.php`.
- [`uploads/.gitkeep`](uploads/.gitkeep) — Menjaga keberadaan folder `uploads/` pada repositori.
- [`dochelp.sql`](dochelp.sql) — Skrip SQL lengkap (`CREATE TABLE` dan `INSERT`).

### Kreativitas Tersembunyi (*Hidden Creativities*)
1. **Pratinjau Gambar Bukti Pembayaran Secara Instan**: Menggunakan JavaScript `FileReader` pada `payment.php` agar member langsung melihat gambar struk yang dipilih sebelum mengirim form.
2. **Smart Post-Login Redirect**: Guest yang menekan *Book Appointment* dari halaman `doctor-profile.php` akan langsung diarahkan kembali ke `book-appointment.php?doctor_id=...` setelah login berhasil.
3. **Pencegahan Double-Booking & Validasi Ulang Server-Side**: Perhitungan slot dinamis di `book-appointment.php` divalidasi ulang saat submit *Book Now* untuk mencegah pemesanan ganda.
4. **Retensi State Form Saat Error**: Saat validasi gagal di `book-appointment.php` atau `manage-doctors.php`, input jadwal, mode edit, maupun slot yang sudah terbuka tetap dipertahankan agar user tidak perlu mengisi ulang.
5. **Pola Post-Redirect-Get (PRG)**: Mencegah duplikasi data ketika user melakukan refresh halaman setelah submit form.
6. **Konfirmasi Hapus Aman (`data-confirm`)**: Menghindari penghapusan data tak disengaja pada halaman Admin.
7. **Validasi Jam Praktek Dokter (`end_time > start_time`)**: Menjamin jadwal praktek yang dimasukkan admin selalu logis.
8. **Dukungan Re-upload Bukti Pembayaran**: Member dapat memperbaiki nominal atau mengunggah ulang bukti transfer melalui Dashboard jika perlu.

---

## 6. Cara Menjalankan di XAMPP 8.2.12

1. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
2. Impor [`dochelp.sql`](dochelp.sql) melalui **phpMyAdmin** (`http://localhost/phpmyadmin`) atau CLI MySQL.
3. Buka proyek di browser (contoh: `http://localhost/pfbFinalLab` atau PHP built-in server `php -S 127.0.0.1:8000`).
4. Gunakan akun `admin@gmail.com` / `password123` (Admin) atau `devon@gmail.com` / `password123` (Member) untuk pengujian lengkap.
