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

$data = json_decode(file_get_contents('php://input') ?: '{}', true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['error' => 'Payload tidak valid']);
    exit;
}

if (!verify_csrf($data['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['error' => 'Token CSRF tidak valid']);
    exit;
}

$code = trim((string)($data['booking_code'] ?? ''));
$scheme = ($data['scheme'] ?? '') === 'full' ? 'full' : 'dp';

$pdo = get_db();
$stmt = $pdo->prepare('SELECT id, total_price, unique_code, payment_status FROM bookings WHERE booking_code = :code LIMIT 1');
$stmt->execute(['code' => $code]);
$booking = $stmt->fetch();

if (!$booking || $booking['payment_status'] !== 'PENDING') {
    http_response_code(404);
    echo json_encode(['error' => 'Booking tidak ditemukan atau sudah diproses']);
    exit;
}

$basePayable = $scheme === 'full'
    ? (int)$booking['total_price']
    : (int)round((int)$booking['total_price'] * DP_PERCENTAGE);
$payableAmount = $basePayable + (int)$booking['unique_code'];

$upd = $pdo->prepare('UPDATE bookings SET payment_scheme = :scheme, payable_amount = :payable WHERE id = :id');
$upd->execute([
    'scheme' => $scheme,
    'payable' => $payableAmount,
    'id' => (int)$booking['id'],
]);

echo json_encode([
    'ok' => true,
    'payment_scheme' => $scheme,
    'payable_amount' => $payableAmount,
]);
