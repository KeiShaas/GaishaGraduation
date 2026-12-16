# Laporan Pengujian — Gaisha Graduate Booking System

**Tanggal Uji:** 2 Desember 2026  
**URL Target:** `http://localhost/stitch_Gaisha/stitch_comprehensive_product_design_brief/`  
**Environment:** XAMPP (Apache `httpd`, MySQL `mysqld`, PHP CLI `php -l`)

---

## 1. Ringkasan Verifikasi Teknis
- **Apache & MySQL XAMPP:** Aktif (`httpd` & `mysqld` berjalan).
- **Import Database (`schema.sql` & `seed.sql`):** Berhasil tanpa error (`users`: 3 baris, `packages`: 3 baris, `addons`: 2 baris, `schedule_slots`: 25 baris, `bookings`: 3 baris awal + 1 hasil uji end-to-end, `booking_addons`: 2 baris awal + 1 hasil uji).
- **PHP Syntax Lint (`php -l`):** Seluruh 22 file `.php` lolos dengan `No syntax errors detected`.
- **Catatan Pengujian Browser Interaktif:** Server MCP `chrome_devtools` tidak tersedia pada sesi ini, sehingga verifikasi endpoint live, rendering HTML, session cookie, CSRF, otorisasi role, dan persistensi database dilakukan melalui pengujian HTTP terintegrasi (`Invoke-WebRequest` + `WebRequestSession`) terhadap server Apache/MySQL XAMPP yang berjalan.

---

## 2. Tabel Skenario Uji

| No | Skenario Uji | Ekspektasi | Hasil Aktual | Status |
|---|---|---|---|---|
| 1 | Akses `index.php` (Konsultasi AI) | HTTP 200, tidak ada error/warning PHP, token CSRF tersedia | HTTP 200, HTML bersih, token CSRF aktif | **LULUS** |
| 2 | `POST api/consult.php` ("Bandingkan Photo Only") | Mengembalikan JSON balasan AI + paket `Photo Only Editorial` | HTTP 200, JSON mengembalikan `Photo Only Editorial` | **LULUS** |
| 3 | Pilih paket + add-on (`POST index.php` → `schedule.php`) | Draft tersimpan di session, redirect ke `schedule.php` (HTTP 200) | HTTP 200, `schedule.php` tampil dengan slot default `11` | **LULUS** |
| 4 | Submit booking luar kampus (`POST schedule.php` → `checkout.php`) | Validasi lolos, `EXTERNAL_LOCATION` aktif, data tersimpan di MySQL, redirect ke `checkout.php` | HTTP 200, flag `EXTERNAL_LOCATION` tampil, record `GG-202612-004` tersimpan di tabel `bookings` | **LULUS** |
| 5 | `GET cek-booking.php` (`GG-202612-001`, `081227458910`) | Menampilkan ringkasan booking yang sesuai | HTTP 200, data `GG-202612-001` ditemukan dan tampil | **LULUS** |
| 6 | Uji Negatif: Akses `modules/admin/dashboard.php` tanpa login | Ditolak dan diarahkan ke `login.php` | Redirect ke `login.php` (form login tampil) | **LULUS** |
| 7 | Uji Negatif: Login dengan token CSRF lintas-session | Ditolak dengan HTTP 403 (`token CSRF tidak cocok`) | HTTP 403 dengan pesan error CSRF yang jelas | **LULUS** |
| 8 | Login sebagai Kru (`kru@gaisha.id` / `kru123`) | Masuk ke `modules/crew/schedule.php` (HTTP 200) | HTTP 200, halaman Daftar Penugasan tampil | **LULUS** |
| 9 | Uji Negatif: Kru mengakses `modules/admin/dashboard.php` | Ditolak dengan HTTP 403 | HTTP 403 (`Akses ditolak`) | **LULUS** |
| 10 | Login sebagai Admin (`admin@gaisha.id` / `admin123`) & buka seluruh modul (`dashboard`, `payments`, `bookings`, `packages`, `slots`) | Seluruh halaman merespons HTTP 200 tanpa error PHP | Seluruh 5 halaman Admin merespons HTTP 200 bersih | **LULUS** |

---

## 3. Verifikasi Visual (Disarankan di Browser Pengguna)
Silakan buka `http://localhost/stitch_Gaisha/stitch_comprehensive_product_design_brief/` di browser untuk meninjau tampilan visual & responsivitas secara langsung.
