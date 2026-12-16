# Pertanyaan Terbuka & Asumsi Teknis

Karena tidak terdapat folder Knowledge Base terpisah pada arsip ZIP yang diunggah, beberapa detail operasional diasumsikan secara masuk akal agar sistem dapat berjalan end-to-end di XAMPP:

1. **Integrasi Mutasi Bank Jago (Webhook Live Verification):**
   - *Ambiguitas:* Pada desain checkout disebutkan *"Memantau mutasi Bank Jago otomatis. Status terkonfirmasi dalam < 60 detik setelah transfer"*, namun tidak ada kredensial API/webhook Bank Jago eksternal pada environment lokal XAMPP.
   - *Asumsi:* Sistem menyediakan endpoint polling real-time (`api/payment_status.php`) yang membaca status database secara berkala, serta **Verifikasi Manual Admin** (`modules/admin/payments.php`) dan tombol simulasi/aksi konfirmasi Admin untuk menguji transisi status `PENDING` → `DP_PAID` / `FULLY_PAID` secara nyata di database.

2. **Model AI Consultation Recommender:**
   - *Ambiguitas:* Tidak ada API key LLM eksternal yang disertakan.
   - *Asumsi:* Konsultasi AI diimplementasikan dengan *rule-based NLP/keyword matcher* berbahasa Indonesia pada `api/consult.php` yang mencocokkan kata kunci kampus, sesi pagi/siang/sore, jumlah pendamping, dan kebutuhan foto/video dengan katalog resmi tabel `packages` di MySQL, serta menyimpan riwayat percakapan ke `consultation_logs`.

3. **Autentikasi Pelanggan vs Guest Checkout:**
   - *Ambiguitas:* Desain 3 layar utama adalah alur cepat pelanggan (tanpa form login di awal), namun spesifikasi teknis meminta autentikasi per role dan halaman admin/kru.
   - *Asumsi:* Pelanggan dapat langsung berkonsultasi, memesan, dan mengecek status booking (`cek-booking.php`) tanpa wajib login (menggunakan `booking_code` + nomor WhatsApp sebagai verifikasi ringan). Sementara itu, **Admin** dan **Kru** wajib login melalui `login.php` dengan proteksi session, CSRF, dan pembatasan role.

4. **Aset Eksternal (Tailwind CDN & Google Fonts & Preview Image):**
   - *Ambiguitas:* File HTML Stitch memuat Tailwind via `cdn.tailwindcss.com`, Google Fonts, dan gambar preview dari `lh3.googleusercontent.com`.
   - *Asumsi:* Kita tetap menyertakan konfigurasi token Tailwind persis seperti Stitch. Untuk gambar preview paket, kita akan mengunduh/menyediakan fallback lokal di `assets/img/` agar tidak terjadi broken image jika offline, serta memastikan seluruh CSS/JS kustom berada lokal di `assets/`.
