# Rencana Implementasi Sistem — Gaisha Graduate

## 1. Daftar Fitur
1. **Konsultasi AI & Rekomendasi Paket (`index.php`)**:
   - Chat interaktif dengan rule-based AI Recommender berbasis keyword kampus/sesi/kebutuhan (foto/video/jumlah orang) yang mencocokkan paket dari database MySQL.
   - Quick-reply chips fungsional yang langsung mengirim pertanyaan dan mendapat jawaban otomatis dari backend/JS.
   - Kalkulator add-on dinamis (update harga total & DP 50% secara real-time) dan meneruskan pilihan ke tahap pilih jadwal.
2. **Pemilihan Jadwal & Lokasi Real-Time (`schedule.php`)**:
   - Menampilkan tanggal tersedia dan slot jam dengan hitungan kuota kru real-time (otomatis memperhitungkan booking lunas/DP dan *soft-lock* aktif 15 menit).
   - Toggle `Area Kampus` vs `Luar Kampus` (mengaktifkan flag `EXTERNAL_LOCATION` + peringatan biaya transport).
   - Validasi server-side titik temu & nomor WhatsApp, lalu membuat booking dengan kode unik 3 digit dan *soft-lock* 15 menit.
3. **Checkout & Verifikasi Bank Jago (`checkout.php`)**:
   - Countdown *soft-lock* akurat berdasarkan `soft_lock_expires_at` dari server.
   - Pilihan skema `DP 50%` atau `Lunas 100%` yang tersimpan ke database via AJAX/POST.
   - Tombol salin rekening & nominal persis (termasuk kode unik 3 digit).
   - Polling status pembayaran otomatis setiap 5 detik (`api/payment_status.php`).
   - Panel konfirmasi manual: upload bukti transfer (JPG/PNG, maks 2 MB) ke `assets/uploads/proofs/` dan simpan ke `payment_confirmations`.
4. **Cek Booking (`cek-booking.php`)**:
   - Pencarian status pesanan berdasarkan `booking_code` dan `whatsapp` (tanpa perlu login).
5. **Autentikasi & Panel Admin/Kru (`login.php`, `modules/admin/`, `modules/crew/`)**:
   - Login aman (`password_hash`/`password_verify`, `session_regenerate_id(true)`, proteksi CSRF).
   - **Admin**:
     - Dashboard statistik (total booking, pendapatan terverifikasi, antrean verifikasi manual, slot hari ini).
     - Verifikasi pembayaran manual (Setujui sebagai DP 50% / Lunas 100%, atau Tolak dengan catatan).
     - Manajemen Booking (cari, filter status, ubah status, set biaya transport `EXTERNAL_LOCATION`, hapus/batalkan).
     - CRUD Paket Wisuda & Add-ons.
     - CRUD Slot Jadwal & Kuota Kru.
   - **Kru**:
     - Melihat daftar jadwal sesi wisuda aktif (tanggal, jam, paket, titik temu, no. WhatsApp pelanggan).

## 2. Skema Database (ERD Teks)
Database: `gaisha_graduate` (`utf8mb4_unicode_ci`)

```text
[users]
- id (PK, INT AI)
- name (VARCHAR 100)
- email (VARCHAR 120, UNIQUE)
- password_hash (VARCHAR 255)
- role (ENUM: 'admin', 'crew', 'customer')
- whatsapp (VARCHAR 20)
- created_at (TIMESTAMP)

[packages]
- id (PK, INT AI)
- slug (VARCHAR 60, UNIQUE)
- name (VARCHAR 120)
- summary_spec (VARCHAR 160)
- base_price (INT)
- duration_minutes (INT)
- edited_photos_count (INT)
- video_duration_sec (INT)
- photographers_count (INT)
- videographers_count (INT)
- preview_image (VARCHAR 255)
- is_recommended (TINYINT(1))
- is_active (TINYINT(1))

[addons]
- id (PK, INT AI)
- name (VARCHAR 120)
- price (INT)
- is_active (TINYINT(1))

[schedule_slots]
- id (PK, INT AI)
- slot_date (DATE)
- start_time (TIME)
- end_time (TIME)
- period_label (VARCHAR 30) -- Pagi / Siang / Sore
- total_crew_teams (INT)
- is_manual_locked (TINYINT(1))
- INDEX(slot_date, start_time)

[bookings]
- id (PK, INT AI)
- booking_code (VARCHAR 30, UNIQUE) -- e.g. GG-202612-001
- package_id (FK -> packages.id)
- slot_id (FK -> schedule_slots.id)
- customer_name (VARCHAR 100)
- whatsapp (VARCHAR 20)
- campus_meeting_point (VARCHAR 200)
- location_type (ENUM: 'internal', 'external')
- external_location_flag (TINYINT(1))
- transport_fee (INT DEFAULT 0)
- base_price (INT)
- addons_total (INT DEFAULT 0)
- total_price (INT)
- payment_scheme (ENUM: 'dp', 'full')
- unique_code (SMALLINT)
- payable_amount (INT)
- payment_status (ENUM: 'PENDING', 'DP_PAID', 'FULLY_PAID', 'EXPIRED', 'CANCELLED')
- soft_lock_expires_at (DATETIME)
- created_at (TIMESTAMP)

[booking_addons]
- id (PK, INT AI)
- booking_id (FK -> bookings.id ON DELETE CASCADE)
- addon_id (FK -> addons.id)
- price_at_booking (INT)

[payment_confirmations]
- id (PK, INT AI)
- booking_id (FK -> bookings.id ON DELETE CASCADE)
- proof_image_path (VARCHAR 255)
- sender_note (VARCHAR 255)
- status (ENUM: 'waiting', 'verified', 'rejected')
- admin_note (VARCHAR 255)
- verified_by (FK -> users.id NULL)
- verified_at (DATETIME NULL)
- created_at (TIMESTAMP)

[consultation_logs]
- id (PK, INT AI)
- session_token (VARCHAR 64)
- sender (ENUM: 'ai', 'user')
- message (TEXT)
- recommended_package_id (FK -> packages.id NULL)
- created_at (TIMESTAMP)
```

## 3. Struktur Folder Proyek
```text
stitch_comprehensive_product_design_brief/
├── ai_consultation_package_recommender/   (READ-ONLY desain asli)
├── real_time_slot_location_picker/        (READ-ONLY desain asli)
├── checkout_bank_jago_live_verification/  (READ-ONLY desain asli)
├── assets/
│   ├── css/
│   │   └── app.css                        (Token desain & utilitas custom)
│   ├── js/
│   │   ├── tailwind-config.js             (Konfigurasi Tailwind token Stitch)
│   │   ├── consultation.js
│   │   ├── schedule.js
│   │   └── checkout.js
│   ├── img/
│   │   └── package-preview.jpg            (Salinan lokal gambar preview agar tidak bergantung CDN eksternal)
│   └── uploads/
│       └── proofs/                        (Bukti transfer pelanggan)
├── config/
│   ├── config.php                         (Konstanta aplikasi, rekening, path base URL)
│   └── database.php                       (Koneksi PDO MySQL XAMPP)
├── includes/
│   ├── auth.php                           (Session, login guard, role check, CSRF)
│   ├── helpers.php                        (Format Rupiah, sanitasi, flash message, validasi)
│   ├── header.php                         (Head + Tailwind config + header mobile/admin)
│   ├── sidebar.php                        (Navigasi panel Admin/Kru)
│   └── footer.php                         (Penutup layout & script)
├── api/
│   ├── consult.php                        (Endpoint AJAX konsultasi AI)
│   ├── payment_status.php                 (Endpoint JSON polling status pembayaran)
│   └── update_scheme.php                  (Endpoint JSON ubah skema DP/Lunas)
├── modules/
│   ├── admin/
│   │   ├── dashboard.php
│   │   ├── bookings.php
│   │   ├── payments.php
│   │   ├── packages.php
│   │   └── slots.php
│   └── crew/
│       └── schedule.php
├── database/
│   ├── schema.sql
│   └── seed.sql
├── docs/
│   ├── ringkasan-kb.md
│   ├── inventaris-halaman.md
│   ├── rencana.md
│   ├── pertanyaan-terbuka.md
│   └── laporan-pengujian.md
├── index.php                              (Halaman 1: Konsultasi AI & Rekomendasi Paket)
├── schedule.php                           (Halaman 2: Pilih Jadwal & Lokasi)
├── checkout.php                           (Halaman 3: Checkout & Verifikasi Bank Jago)
├── cek-booking.php                        (Pencarian status booking pelanggan)
├── login.php                              (Login Admin & Kru)
├── logout.php
└── README.md
```

## 4. Routing & Alur Navigasi
- `GET /` (`index.php`) → Konsultasi AI & Rekomendasi Paket. Submit form memilih paket + add-ons → simpan ke `$_SESSION['booking_draft']` → redirect ke `schedule.php`.
- `GET/POST /schedule.php` → Pilih tanggal, slot jam, area, titik temu, no. WhatsApp → validasi server-side → insert ke `bookings` & `booking_addons` dengan `soft_lock_expires_at = NOW() + 15m` → redirect ke `checkout.php?code=GG-...`.
- `GET/POST /checkout.php?code=...` → Tampilkan timer *soft-lock*, skema DP/Lunas, rekening Bank Jago, nominal + kode unik, polling status, dan upload bukti transfer manual.
- `GET /cek-booking.php` → Cek status pesanan pelanggan via kode booking + WhatsApp.
- `GET/POST /login.php` → Autentikasi Admin/Kru → redirect ke `modules/admin/dashboard.php` atau `modules/crew/schedule.php`.

## 5. Matriks Hak Akses per Role
| Fitur / Endpoint | Guest / Customer | Crew (`crew`) | Admin (`admin`) |
|---|---|---|---|
| Konsultasi AI (`index.php`, `api/consult.php`) | Ya | Ya | Ya |
| Pilih Jadwal & Checkout (`schedule.php`, `checkout.php`) | Ya | Tidak (opsional) | Ya |
| Cek Booking (`cek-booking.php`) | Ya (dengan kode + WA) | Tidak | Ya |
| Jadwal Tugas Kru (`modules/crew/schedule.php`) | Ditolak (403/Redirect) | Ya | Ya |
| Dashboard & Verifikasi Pembayaran (`modules/admin/*`) | Ditolak (403/Redirect) | Ditolak (403) | Ya |
| CRUD Paket, Add-on, Slot, Booking (`modules/admin/*`) | Ditolak (403/Redirect) | Ditolak (403) | Ya |
