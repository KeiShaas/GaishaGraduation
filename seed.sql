-- Seed Data Gaisha Graduate Booking System
USE `gaisha_graduate`;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `consultation_logs`;
TRUNCATE TABLE `payment_confirmations`;
TRUNCATE TABLE `booking_addons`;
TRUNCATE TABLE `bookings`;
TRUNCATE TABLE `schedule_slots`;
TRUNCATE TABLE `addons`;
TRUNCATE TABLE `packages`;
TRUNCATE TABLE `users`;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `whatsapp`) VALUES
(1, 'Admin Gaisha', 'admin@gaisha.id', '$2y$10$mftrQLC/ZDD/dkpGHL170.rKv4ObuR5f9cH43IU7MOutEa/AJkAcq', 'admin', '081122334455'),
(2, 'Raka (Lead Photographer)', 'kru@gaisha.id', '$2y$10$foCiqlNJrFFa34EVrq8haeTbMkGnPki/CGz/6BpmmmgIzSsHSnvvm', 'crew', '081234567890'),
(3, 'Nadia Putri', 'wisudawan@gaisha.id', '$2y$10$foCiqlNJrFFa34EVrq8haeTbMkGnPki/CGz/6BpmmmgIzSsHSnvvm', 'customer', '081227458910');

INSERT INTO `packages` (`id`, `slug`, `name`, `summary_spec`, `base_price`, `duration_minutes`, `edited_photos_count`, `video_duration_sec`, `photographers_count`, `videographers_count`, `preview_image`, `is_recommended`, `is_active`) VALUES
(1, 'photo-video-standard', 'Photo & Video Standard', '90 Menit • 40 Foto Edit • Video 60d', 850000, 90, 40, 60, 1, 1, 'assets/img/package-preview.svg', 1, 1),
(2, 'photo-only', 'Photo Only Editorial', '60 Menit • 30 Foto Edit', 550000, 60, 30, 0, 1, 0, 'assets/img/package-preview.svg', 0, 1),
(3, 'photo-video-exclusive', 'Photo & Video Exclusive', '120 Menit • 70 Foto Edit • Video 120d', 1350000, 120, 70, 120, 2, 1, 'assets/img/package-preview.svg', 0, 1);

INSERT INTO `addons` (`id`, `name`, `price`, `is_active`) VALUES
(1, 'Tambah Durasi +30 Menit', 150000, 1),
(2, 'Tambah +10 Foto Edit', 75000, 1);

-- Jadwal Wisuda 10-14 Desember 2026 (5 slot per hari dengan jeda mobilisasi 30 menit)
INSERT INTO `schedule_slots` (`slot_date`, `start_time`, `end_time`, `period_label`, `total_crew_teams`, `is_manual_locked`) VALUES
('2026-12-10', '07:30:00', '09:00:00', 'Pagi', 2, 0),
('2026-12-10', '09:30:00', '11:00:00', 'Pagi', 2, 0),
('2026-12-10', '11:30:00', '13:00:00', 'Siang', 2, 0),
('2026-12-10', '13:30:00', '15:00:00', 'Siang', 3, 0),
('2026-12-10', '15:30:00', '17:00:00', 'Sore', 2, 0),

('2026-12-11', '07:30:00', '09:00:00', 'Pagi', 2, 0),
('2026-12-11', '09:30:00', '11:00:00', 'Pagi', 1, 0),
('2026-12-11', '11:30:00', '13:00:00', 'Siang', 2, 0),
('2026-12-11', '13:30:00', '15:00:00', 'Siang', 3, 0),
('2026-12-11', '15:30:00', '17:00:00', 'Sore', 2, 0),

('2026-12-12', '07:30:00', '09:00:00', 'Pagi', 3, 0),
('2026-12-12', '09:30:00', '11:00:00', 'Pagi', 1, 0),
('2026-12-12', '11:30:00', '13:00:00', 'Siang', 2, 1),
('2026-12-12', '13:30:00', '15:00:00', 'Siang', 3, 0),
('2026-12-12', '15:30:00', '17:00:00', 'Sore', 2, 0),

('2026-12-13', '07:30:00', '09:00:00', 'Pagi', 2, 0),
('2026-12-13', '09:30:00', '11:00:00', 'Pagi', 2, 0),
('2026-12-13', '11:30:00', '13:00:00', 'Siang', 2, 0),
('2026-12-13', '13:30:00', '15:00:00', 'Siang', 2, 0),
('2026-12-13', '15:30:00', '17:00:00', 'Sore', 2, 0),

('2026-12-14', '07:30:00', '09:00:00', 'Pagi', 2, 0),
('2026-12-14', '09:30:00', '11:00:00', 'Pagi', 2, 0),
('2026-12-14', '11:30:00', '13:00:00', 'Siang', 2, 0),
('2026-12-14', '13:30:00', '15:00:00', 'Siang', 2, 0),
('2026-12-14', '15:30:00', '17:00:00', 'Sore', 2, 0);

-- Contoh Booking
INSERT INTO `bookings` (`id`, `booking_code`, `package_id`, `slot_id`, `customer_name`, `whatsapp`, `campus_meeting_point`, `location_type`, `external_location_flag`, `transport_fee`, `base_price`, `addons_total`, `total_price`, `payment_scheme`, `unique_code`, `payable_amount`, `payment_status`, `soft_lock_expires_at`) VALUES
(1, 'GG-202612-001', 1, 11, 'Nadia Putri', '081227458910', 'UGM — Tangga Depan Balairung', 'internal', 0, 0, 850000, 0, 850000, 'dp', 318, 425318, 'PENDING', DATE_ADD(NOW(), INTERVAL 15 MINUTE)),
(2, 'GG-202612-002', 3, 14, 'Bagas Pratama', '081398765432', 'UNY — Halaman Rektorat Sayap Timur', 'internal', 0, 0, 1350000, 150000, 1500000, 'dp', 412, 750412, 'DP_PAID', DATE_ADD(NOW(), INTERVAL 15 MINUTE)),
(3, 'GG-202612-003', 2, 15, 'Sinta Maharani', '085611223344', 'Taman Sari Yogyakarta (Luar Kampus)', 'external', 1, 50000, 550000, 75000, 675000, 'full', 205, 675205, 'FULLY_PAID', DATE_ADD(NOW(), INTERVAL 15 MINUTE));

INSERT INTO `booking_addons` (`booking_id`, `addon_id`, `price_at_booking`) VALUES
(2, 1, 150000),
(3, 2, 75000);
