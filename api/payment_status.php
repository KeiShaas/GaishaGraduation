<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

$code = trim((string)($_GET['code'] ?? ''));
if ($code === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Kode booking wajib diisi']);
    exit;
}

$pdo = get_db();
expire_overdue_bookings($pdo);

$stmt = $pdo->prepare('SELECT payment_status, payable_amount FROM bookings WHERE booking_code = :code LIMIT 1');
$stmt->execute(['code' => $code]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    echo json_encode(['error' => 'Booking tidak ditemukan']);
    exit;
}

$badge = payment_status_badge($row['payment_status']);
echo json_encode([
    'payment_status' => $row['payment_status'],
    'badge_label' => $badge['label'],
    'is_paid' => in_array($row['payment_status'], ['DP_PAID', 'FULLY_PAID'], true),
    'payable_amount' => (int)$row['payable_amount'],
]);
