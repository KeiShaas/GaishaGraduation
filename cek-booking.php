<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_db();
expire_overdue_bookings($pdo);

$code = strtoupper(trim((string)($_GET['code'] ?? '')));
$wa = normalize_whatsapp((string)($_GET['whatsapp'] ?? ''));
$booking = null;
$searched = ($code !== '' || $wa !== '');

if ($code !== '' && $wa !== '') {
    $stmt = $pdo->prepare("
        SELECT b.*, p.name AS package_name, s.slot_date, s.start_time, s.end_time
        FROM bookings b
        JOIN packages p ON p.id = b.package_id
        JOIN schedule_slots s ON s.id = b.slot_id
        WHERE b.booking_code = :code AND b.whatsapp = :wa
        LIMIT 1
    ");
    $stmt->execute(['code' => $code, 'wa' => $wa]);
    $booking = $stmt->fetch();
}

$pageTitle = 'Cek Status Booking';
$layoutMode = 'customer';
$headerVariant = 'back';
$backUrl = base_url('index.php');
$backLabel = 'Kembali ke konsultasi';

require __DIR__ . '/includes/header.php';
?>
<main class="flex-1 flex flex-col gap-gutter-xl px-page-margin py-gutter-xl">
  <section class="flex flex-col gap-gutter-sm border-b border-light-outline pb-gutter-lg">
    <h1 class="font-display text-display-lg-mobile text-light-on-surface">Cek Status Booking</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">
      Masukkan kode booking dan nomor WhatsApp yang Anda daftarkan untuk melihat jadwal dan status pembayaran.
    </p>
  </section>

  <form method="GET" action="<?= e(base_url('cek-booking.php')) ?>" class="flex flex-col gap-gutter-md">
    <label class="flex flex-col gap-1.5">
      <span class="font-label text-label-lg text-light-on-surface">Kode Booking</span>
      <input type="text" name="code" value="<?= e($code) ?>" required placeholder="Contoh: GG-202612-001" class="w-full min-h-[48px] px-3.5 py-2.5 rounded-sm bg-light-surface border border-light-outline font-mono text-mono-md text-light-on-surface focus:border-light-outline-strong focus:ring-0">
    </label>
    <label class="flex flex-col gap-1.5">
      <span class="font-label text-label-lg text-light-on-surface">Nomor WhatsApp</span>
      <input type="tel" name="whatsapp" value="<?= e($wa) ?>" required placeholder="081227458910" class="w-full min-h-[48px] px-3.5 py-2.5 rounded-sm bg-light-surface border border-light-outline text-body-md text-light-on-surface focus:border-light-outline-strong focus:ring-0">
    </label>
    <button type="submit" class="inline-flex items-center justify-center gap-2 min-h-[48px] w-full px-6 py-3 rounded-sm bg-light-primary text-light-on-primary hover:bg-accent-hover transition-colors">
      <span class="material-symbols-outlined text-[18px]">search</span>
      <span class="font-label text-label-lg">Cari Booking</span>
    </button>
  </form>

  <?php if ($searched && !$booking): ?>
    <div class="bg-error-container border border-error rounded-sm p-gutter-md text-on-error-container font-label text-label-sm" role="alert">
      Data booking tidak ditemukan. Pastikan kode booking dan nomor WhatsApp sesuai.
    </div>
  <?php elseif ($booking): ?>
    <?php $badge = payment_status_badge($booking['payment_status']); ?>
    <article class="bg-light-surface border border-light-outline-strong rounded-md p-gutter-lg flex flex-col gap-gutter-md">
      <div class="flex items-center justify-between gap-2 border-b border-light-outline pb-gutter-sm">
        <span class="font-mono text-mono-md text-light-on-surface"><?= e($booking['booking_code']) ?></span>
        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full border <?= e($badge['bg']) ?> font-label text-label-sm">
          <?= e($badge['label']) ?>
        </span>
      </div>
      <div class="flex flex-col gap-1">
        <span class="font-title text-title-md text-light-on-surface"><?= e($booking['package_name']) ?></span>
        <span class="font-label text-label-sm text-light-on-surface-variant"><?= e(format_indo_date($booking['slot_date'])) ?> • <?= e(substr($booking['start_time'], 0, 5)) ?> – <?= e(substr($booking['end_time'], 0, 5)) ?> WIB</span>
        <span class="font-label text-label-sm text-light-on-surface-variant">Titik Temu: <?= e($booking['campus_meeting_point']) ?></span>
      </div>
      <div class="flex items-center justify-between pt-2 border-t border-light-outline">
        <span class="font-label text-label-sm text-light-on-surface-variant">Tagihan (<?= strtoupper(e($booking['payment_scheme'])) ?>)</span>
        <span class="font-mono text-mono-md text-light-on-surface"><?= e(format_rupiah((int)$booking['payable_amount'])) ?></span>
      </div>
      <a href="<?= e(base_url('checkout.php?code=' . urlencode($booking['booking_code']))) ?>" class="inline-flex items-center justify-center min-h-[44px] w-full px-4 py-2 rounded-sm bg-light-secondary text-light-on-secondary font-label text-label-lg">
        Buka Halaman Pembayaran
      </a>
    </article>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
