<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Metode tidak diizinkan']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '{}', true);
if (!is_array($data)) {
    $data = $_POST;
}

$token = $data['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!verify_csrf(is_string($token) ? $token : null)) {
    http_response_code(403);
    echo json_encode(['error' => 'Token CSRF tidak valid']);
    exit;
}

$message = trim((string)($data['message'] ?? ''));
if ($message === '') {
    http_response_code(422);
    echo json_encode(['error' => 'Pesan konsultasi tidak boleh kosong']);
    exit;
}

$pdo = get_db();
$sessionToken = session_id() ?: bin2hex(random_bytes(16));

// Deteksi intent sederhana berbasis knowledge base
$lower = mb_strtolower($message, 'UTF-8');
$targetSlug = 'photo-video-standard';
$reply = 'Untuk wisuda kampus dengan dokumentasi lengkap foto & video cinematic, saya rekomendasikan **Photo & Video Standard** (90 menit, 1 fotografer + 1 videografer).';

if (str_contains($lower, 'photo only') || str_contains($lower, 'foto saja') || str_contains($lower, 'hemat')) {
    $targetSlug = 'photo-only';
    $reply = 'Jika Anda hanya membutuhkan sesi foto editorial tanpa video, **Photo Only Editorial** (Rp 550.000 • 60 Menit • 30 Foto Edit) adalah pilihan paling ringkas dan hemat.';
} elseif (str_contains($lower, 'eksklusif') || str_contains($lower, 'exclusive') || str_contains($lower, 'keluarga besar') || str_contains($lower, '2 fotografer')) {
    $targetSlug = 'photo-video-exclusive';
    $reply = 'Untuk keluarga besar atau liputan lebih leluasa, **Photo & Video Exclusive** (Rp 1.350.000 • 120 Menit • 2 Fotografer + 1 Videografer • 70 Foto Edit) sangat disarankan.';
} elseif (str_contains($lower, 'luar kampus') || str_contains($lower, 'external') || str_contains($lower, 'transport')) {
    $targetSlug = 'photo-video-standard';
    $reply = 'Sesi di luar area kampus tetap dilayani (penanda EXTERNAL_LOCATION aktif saat pilih jadwal). Penyesuaian biaya transportasi area Yogyakarta akan dikonfirmasi oleh Admin setelah booking.';
} elseif (str_contains($lower, 'durasi') || str_contains($lower, 'add-on') || str_contains($lower, 'tambah')) {
    $targetSlug = 'photo-video-standard';
    $reply = 'Anda bisa menambah durasi +30 menit (+Rp 150.000) atau +10 foto edit (+Rp 75.000) langsung pada kartu paket di atas sebelum menekan Lanjut Booking.';
}

$stmt = $pdo->prepare('SELECT * FROM packages WHERE slug = :slug AND is_active = 1 LIMIT 1');
$stmt->execute(['slug' => $targetSlug]);
$package = $stmt->fetch();

if (!$package) {
    $package = $pdo->query('SELECT * FROM packages WHERE is_active = 1 ORDER BY is_recommended DESC, id ASC LIMIT 1')->fetch();
}

// Simpan log percakapan
$logStmt = $pdo->prepare('INSERT INTO consultation_logs (session_token, sender, message, recommended_package_id) VALUES (:st, :sender, :msg, :pkg)');
$logStmt->execute([
    'st' => $sessionToken,
    'sender' => 'user',
    'msg' => $message,
    'pkg' => null,
]);
$logStmt->execute([
    'st' => $sessionToken,
    'sender' => 'ai',
    'msg' => $reply,
    'pkg' => $package ? (int)$package['id'] : null,
]);

echo json_encode([
    'reply' => $reply,
    'package' => $package ?: null,
]);
