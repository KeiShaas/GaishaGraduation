<?php
declare(strict_types=1);

/**
 * Konfigurasi Aplikasi & Database Gaisha Graduate.
 * Sesuaikan kredensial database jika berbeda dari default XAMPP.
 */

define('APP_NAME', 'Gaisha Graduate');
define('BASE_PATH', '/stitch_Gaisha/stitch_comprehensive_product_design_brief');

// Konfigurasi Database MySQL XAMPP
define('DB_HOST', 'localhost');
define('DB_NAME', 'gaisha_graduate');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Konfigurasi Pembayaran Bank Jago
define('BANK_NAME', 'Bank Jago');
define('BANK_ACCOUNT_DISPLAY', '1089 4421 8890');
define('BANK_ACCOUNT_RAW', '108944218890');
define('BANK_ACCOUNT_HOLDER', 'Gaisha Graduation');

// Aturan Bisnis
define('SOFT_LOCK_MINUTES', 15);
define('DP_PERCENTAGE', 0.5);
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024); // 2 MB
define('UPLOAD_PROOF_DIR', dirname(__DIR__) . '/assets/uploads/proofs');
