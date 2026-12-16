<?php
declare(strict_types=1);

/**
 * Helper umum untuk sanitasi output, format angka/tanggal, validasi, dan redirect.
 */

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function base_url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return $clean === '' ? BASE_PATH . '/' : BASE_PATH . '/' . $clean;
}

function redirect(string $path): never
{
    $target = str_starts_with($path, 'http') || str_starts_with($path, '/')
        ? $path
        : base_url($path);
    header('Location: ' . $target);
    exit;
}

function format_rupiah(int|float $amount): string
{
    return 'Rp ' . number_format((int)round($amount), 0, ',', '.');
}

function format_indo_day_short(string $dateStr): string
{
    $days = [
        'Sun' => 'Min',
        'Mon' => 'Sen',
        'Tue' => 'Sel',
        'Wed' => 'Rab',
        'Thu' => 'Kam',
        'Fri' => 'Jum',
        'Sat' => 'Sab',
    ];
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    return $days[date('D', $ts)] ?? date('D', $ts);
}

function format_indo_date(string $dateStr, bool $withYear = true): string
{
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $dayName = format_indo_day_short($dateStr);
    $d = (int)date('j', $ts);
    $m = $months[(int)date('n', $ts)] ?? date('M', $ts);
    $y = date('Y', $ts);
    return $withYear ? "$dayName, $d $m $y" : "$dayName, $d $m";
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Validasi nomor WhatsApp Indonesia (08xx / 628xx, 10-15 digit).
 */
function normalize_whatsapp(string $raw): string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if (str_starts_with($digits, '62')) {
        $digits = '0' . substr($digits, 2);
    }
    return $digits;
}

function is_valid_whatsapp(string $raw): bool
{
    $digits = normalize_whatsapp($raw);
    return (bool)preg_match('/^08[0-9]{8,13}$/', $digits);
}

/**
 * Membuat kode booking unik berformat GG-YYYYMM-XXX.
 */
function generate_booking_code(PDO $pdo): string
{
    $prefix = 'GG-' . date('Ym') . '-';
    $stmt = $pdo->prepare('SELECT booking_code FROM bookings WHERE booking_code LIKE :prefix ORDER BY id DESC LIMIT 1');
    $stmt->execute(['prefix' => $prefix . '%']);
    $last = $stmt->fetchColumn();

    $nextNum = 1;
    if (is_string($last) && preg_match('/-(\d+)$/', $last, $m)) {
        $nextNum = (int)$m[1] + 1;
    }
    return $prefix . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
}

function generate_unique_code(): int
{
    return random_int(100, 999);
}

/**
 * Sinkronisasi otomatis booking yang melewati batas soft-lock 15 menit menjadi EXPIRED.
 */
function expire_overdue_bookings(PDO $pdo): void
{
    $pdo->exec("UPDATE bookings SET payment_status = 'EXPIRED' WHERE payment_status = 'PENDING' AND soft_lock_expires_at < NOW()");
}

function payment_status_badge(string $status): array
{
    return match ($status) {
        'DP_PAID' => ['label' => 'DP 50% LUNAS', 'bg' => 'bg-success-container text-on-success-container border-success', 'icon' => 'check_circle'],
        'FULLY_PAID' => ['label' => 'FULLY_PAID', 'bg' => 'bg-success-container text-on-success-container border-success', 'icon' => 'verified'],
        'EXPIRED' => ['label' => 'KEDALUWARSA', 'bg' => 'bg-error-container text-on-error-container border-error', 'icon' => 'timer_off'],
        'CANCELLED' => ['label' => 'DIBATALKAN', 'bg' => 'bg-error-container text-on-error-container border-error', 'icon' => 'cancel'],
        default => ['label' => 'PENDING', 'bg' => 'bg-warning-container text-on-warning-container border-warning', 'icon' => 'schedule'],
    };
}
