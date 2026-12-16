<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/helpers.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

require_role(['admin']);
$pdo = get_db();
expire_overdue_bookings($pdo);

$stats = [
    'total_bookings' => (int)$pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn(),
    'paid_bookings' => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE payment_status IN ('DP_PAID','FULLY_PAID')")->fetchColumn(),
    'waiting_proofs' => (int)$pdo->query("SELECT COUNT(*) FROM payment_confirmations WHERE status = 'waiting'")->fetchColumn(),
    'external_pending' => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE external_location_flag = 1 AND transport_fee = 0 AND payment_status != 'CANCELLED'")->fetchColumn(),
];

$recentBookings = $pdo->query("
    SELECT b.*, p.name AS package_name, s.slot_date, s.start_time
    FROM bookings b
    JOIN packages p ON p.id = b.package_id
    JOIN schedule_slots s ON s.id = b.slot_id
    ORDER BY b.created_at DESC
    LIMIT 6
")->fetchAll();

$pageTitle = 'Dashboard Admin';
$layoutMode = 'admin';
$activeNav = 'dashboard';

require dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
  <div class="bg-light-surface border border-light-outline rounded-md p-4 flex flex-col gap-1">
    <span class="font-label text-label-sm text-light-on-surface-variant">Total Booking</span>
    <span class="font-mono text-mono-lg text-light-on-surface"><?= $stats['total_bookings'] ?></span>
  </div>
  <div class="bg-light-surface border border-light-outline rounded-md p-4 flex flex-col gap-1">
    <span class="font-label text-label-sm text-light-on-surface-variant">Terkonfirmasi (DP/Lunas)</span>
    <span class="font-mono text-mono-lg text-success"><?= $stats['paid_bookings'] ?></span>
  </div>
  <div class="bg-light-surface border border-light-outline rounded-md p-4 flex flex-col gap-1">
    <span class="font-label text-label-sm text-light-on-surface-variant">Antrean Verifikasi Bukti</span>
    <span class="font-mono text-mono-lg text-light-primary"><?= $stats['waiting_proofs'] ?></span>
  </div>
  <div class="bg-light-surface border border-light-outline rounded-md p-4 flex flex-col gap-1">
    <span class="font-label text-label-sm text-light-on-surface-variant">External Location (Belum Set Transport)</span>
    <span class="font-mono text-mono-lg text-warning"><?= $stats['external_pending'] ?></span>
  </div>
</div>

<section class="bg-light-surface border border-light-outline rounded-md overflow-hidden">
  <div class="px-5 py-4 border-b border-light-outline flex items-center justify-between">
    <h2 class="font-title text-title-md text-light-on-surface">Booking Terbaru</h2>
    <a href="<?= e(base_url('modules/admin/bookings.php')) ?>" class="font-label text-label-sm text-light-primary hover:underline">Lihat Semua</a>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="bg-light-surface-variant border-b border-light-outline font-label text-label-sm text-light-on-surface-variant">
          <th class="px-4 py-3">Kode</th>
          <th class="px-4 py-3">Wisudawan</th>
          <th class="px-4 py-3">Paket</th>
          <th class="px-4 py-3">Jadwal</th>
          <th class="px-4 py-3">Tagihan</th>
          <th class="px-4 py-3">Status</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-light-outline font-body text-body-md">
        <?php foreach ($recentBookings as $b): ?>
          <?php $badge = payment_status_badge($b['payment_status']); ?>
          <tr>
            <td class="px-4 py-3 font-mono text-mono-md"><?= e($b['booking_code']) ?></td>
            <td class="px-4 py-3">
              <div class="font-medium"><?= e($b['customer_name']) ?></div>
              <div class="font-label text-label-sm text-light-on-surface-variant"><?= e($b['whatsapp']) ?></div>
            </td>
            <td class="px-4 py-3"><?= e($b['package_name']) ?></td>
            <td class="px-4 py-3 font-label text-label-sm"><?= e(format_indo_date($b['slot_date'], false)) ?> • <?= e(substr($b['start_time'], 0, 5)) ?></td>
            <td class="px-4 py-3 font-mono text-mono-md"><?= e(format_rupiah((int)$b['payable_amount'])) ?></td>
            <td class="px-4 py-3">
              <span class="inline-flex items-center px-2 py-0.5 rounded-full border <?= e($badge['bg']) ?> font-label text-label-sm"><?= e($badge['label']) ?></span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
