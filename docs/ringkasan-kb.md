# Ringkasan Knowledge Base — Gaisha Graduate Booking System

> **Catatan Sumber:** Tidak terdapat folder Knowledge Base terpisah pada paket ZIP/workspace ini. Seluruh aturan bisnis, entitas, istilah, dan alur proses berikut disarikan langsung dari 3 layar desain Google Stitch (`ai_consultation_package_recommender`, `real_time_slot_location_picker`, `checkout_bank_jago_live_verification`) serta konvensi domain pemesanan sesi foto/video wisuda **Gaisha Graduate** (area Yogyakarta & sekitarnya). Asumsi tambahan dicatat pada [pertanyaan-terbuka.md](file:///c:/xampp/htdocs/stitch_Gaisha/stitch_comprehensive_product_design_brief/docs/pertanyaan-terbuka.md).

---

## 1. Tujuan Sistem
Sistem web **Gaisha Graduate** adalah platform konsultasi paket wisuda berbasis AI/asisten interaktif, pemilihan jadwal & lokasi real-time (dengan mekanisme *soft-lock*), serta checkout dan verifikasi pembayaran Bank Jago (otomatis/kode unik 3 digit maupun konfirmasi manual oleh Admin).

## 2. Pengguna & Hak Akses (Role)
1. **Pelanggan / Wisudawan (`customer` / Guest tanpa login wajib saat konsultasi):**
   - Mengakses konsultasi paket AI, memilih paket & add-on.
   - Memilih tanggal, slot jam real-time, area lokasi (Area Kampus / Luar Kampus), titik temu, dan nomor WhatsApp.
   - Mengunci slot sementara (*soft-lock* 15 menit) dan masuk ke halaman pembayaran Bank Jago.
   - Memilih skema pembayaran (`DP 50%` atau `Lunas 100%`), menyalin rekening/nominal berkode unik, dan mengunggah bukti transfer jika verifikasi otomatis tertunda.
   - Mengecek status booking melalui fitur **Cek Booking** (berdasarkan kode booking & nomor WhatsApp) tanpa harus membuat akun terlebih dahulu, atau login sebagai pelanggan terdaftar.
2. **Admin (`admin`):**
   - Login ke panel manajemen (`/modules/admin/`).
   - Mengelola master paket wisuda, add-on, dan jadwal/slot sesi (termasuk jumlah kru tersedia).
   - Memverifikasi pembayaran manual (bukti transfer yang diunggah pelanggan) dan mengubah status pembayaran (`PENDING` → `DP_PAID` / `FULLY_PAID` / `REJECTED`).
   - Menangani penanda `EXTERNAL_LOCATION` (konfirmasi penyesuaian biaya transportasi luar kampus).
   - Mengelola daftar seluruh booking (cari, filter status, ubah status, batalkan/reschedule).
3. **Kru / Fotografer-Videografer (`crew`):**
   - Login ke panel kru untuk melihat jadwal sesi wisuda yang ditugaskan / aktif pada tanggal tertentu beserta titik temu dan nomor WhatsApp pelanggan.

## 3. Entitas Data Utama
1. **`users`**: Akun pengguna sistem (`admin`, `crew`, `customer`) dengan `password_hash`, nama, email/username, no_hp, role.
2. **`packages`**: Katalog paket wisuda (contoh: *Photo & Video Standard*, *Photo Only*, *Photo & Video Exclusive*), harga dasar, durasi menit, jumlah foto edit, durasi video, jumlah fotografer, jumlah videografer, URL/path foto preview, status aktif.
3. **`addons`**: Layanan tambahan opsional (contoh: *Tambah Durasi +30 Menit* Rp 150.000, *Tambah +10 Foto Edit* Rp 75.000).
4. **`schedule_slots`**: Slot tanggal & jam sesi (`slot_date`, `start_time`, `end_time`, `period_label` Pagi/Siang/Sore, `total_crew_teams`, `booked_count`, `is_locked_manual`).
5. **`bookings`**: Data pemesanan (`booking_code` mis. `GG-202612-001`, `package_id`, `slot_id`, `customer_name`, `whatsapp`, `campus_meeting_point`, `location_type` [`internal`/`external`], `external_location_flag`, `transport_fee`, `base_price`, `addons_total`, `total_price`, `payment_scheme` [`dp`/`full`], `unique_code`, `payable_amount`, `payment_status` [`PENDING`/`DP_PAID`/`FULLY_PAID`/`EXPIRED`/`CANCELLED`], `soft_lock_expires_at`, `created_at`).
6. **`booking_addons`**: Relasi many-to-many antara `bookings` dan `addons` beserta harga saat transaksi.
7. **`payment_confirmations`**: Catatan verifikasi pembayaran Bank Jago (kode unik, path file bukti transfer JPG/PNG, catatan admin, status `waiting`/`verified`/`rejected`, `verified_by`, `verified_at`).
8. **`consultation_logs`**: Riwayat percakapan konsultasi AI per sesi (`session_id`, `sender` `ai`/`user`, `message`, `recommended_package_id`, `created_at`).

## 4. Aturan Bisnis & Validasi
1. **Perhitungan Harga & DP (FR-04):**
   - `total_price = package.base_price + sum(selected addons) + transport_fee`.
   - Jika memilih skema **DP 50%**: `dp_amount = round(total_price * 0.5)`. Bersifat *non-refundable*, pelunasan maksimal pada hari-H, reschedule maksimal H-3.
   - Jika memilih skema **Lunas 100%**: status langsung menjadi `FULLY_PAID` setelah terverifikasi, tanpa tagihan hari-H.
2. **Kode Unik Transfer Bank Jago (3 Digit):**
   - Setiap transaksi menghasilkan kode unik 3 digit (mis. `318`, rentang `100`–`999`) yang ditambahkan ke nominal transfer (`payable_amount = base_payable + unique_code`), mis. `Rp 425.000 + 318 = Rp 425.318`.
   - Rekening tujuan resmi: Bank Jago `1089 4421 8890` a.n. `Gaisha Graduation`.
3. **Soft-Lock Slot 15 Menit:**
   - Saat pelanggan menekan *Kunci Jadwal & Bayar*, slot dikunci selama 15 menit (`soft_lock_expires_at = NOW() + 15 minutes`).
   - Selama masa *soft-lock* aktif atau sudah terbayar, kuota kru pada slot tersebut berkurang; jika habis maka slot tampil nonaktif (*Sedang dikunci*).
4. **Jeda Mobilisasi:**
   - Antar sesi terdapat jeda mobilisasi 30 menit (tercermin pada pilihan jam: `07:30–09:00`, `09:30–11:00`, `11:30–13:00`, `13:30–15:00`, `15:30–17:00`).
5. **Penanda Lokasi Luar Kampus (FR-08):**
   - Jika `location_type = 'external'` (Luar Kampus), flag `EXTERNAL_LOCATION` aktif dan tampil peringatan bahwa penyesuaian biaya transportasi area Yogyakarta akan dikonfirmasi oleh Admin.
6. **Konfirmasi Manual / Fallback (FR-11):**
   - Jika verifikasi otomatis mutasi Bank Jago tertunda > 2 menit atau nominal tanpa kode unik, pelanggan dapat mengunggah bukti transfer (JPG/PNG, maks 2 MB) untuk masuk antrean prioritas Admin.
7. **Validasi Input:**
   - Nomor WhatsApp wajib format angka Indonesia valid (`08...` / `628...`, 10–15 digit).
   - Titik temu kampus wajib diisi minimal 5 karakter.
   - Upload bukti transfer wajib bertipe `image/jpeg` atau `image/png` dengan ukuran maksimal 2 MB.
