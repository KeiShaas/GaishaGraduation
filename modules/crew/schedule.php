<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/helpers.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

require_role(['crew', 'admin']);
$pdo = get_db();

$sessions = $pdo->query("
    SELECT b.*, p.name AS package_name, p.photographers_count, p.videographers_count,
           s.slot_date, s.start_time, s.end_time, s.period_label
    FROM bookings b
    JOIN packages p ON p.id = b.package_id
    JOIN schedule_slots s ON s.id = b.slot_id
    WHERE b.payment_status IN ('DP_PAID', 'FULLY_PAID', 'PENDING')
    ORDER BY s.slot_date ASC, s.start_time ASC
")->fetchAll();

$pageTitle = 'Jadwal Sesi Tugas Kru';
$layoutMode = 'admin';
$activeNav = 'crew_schedule';

require dirname(__DIR__, 2) . '/includes/header.php';
?>

<section class="bg-light-surface border border-light-outline rounded-md overflow-hidden">
  <div class="px-5 py-4 border-b border-light-outline">
    <h2 class="font-title text-title-md text-light-on-surface">Daftar Penugasan Sesi Wisuda</h2>
    <p class="font-label text-label-sm text-light-on-surface-variant">Kru diharapkan hadir 15–30 menit lebih awal di titik temu.</p>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="bg-light-surface-variant border-b border-light-outline font-label text-label-sm text-light-on-surface-variant">
          <th class="px-4 py-3">Kode</th>
          <th class="px-4 py-3">Tanggal &amp; Jam</th>
          <th class="px-4 py-3">Wisudawan &amp; WhatsApp</th>
          <th class="px-4 py-3">Titik Temu</th>
          <th class="px-4 py-3">Paket &amp; Kru</th>
          <th class="px-4 py-3">Status Bayar</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-light-outline font-body text-body-md">
        <?php foreach ($sessions as $row): ?>
          <?php $badge = payment_status_badge($row['payment_status']); ?>
          <tr>
            <td class="px-4 py-3 font-mono text-mono-md"><?= e($row['booking_code']) ?></td>
            <td class="px-4 py-3 font-label text-label-sm">
              <div><?= e(format_indo_date($row['slot_date'])) ?></div>
              <div class="font-mono"><?= e(substr($row['start_time'], 0, 5)) ?> – <?= e(substr($row['end_time'], 0, 5)) ?> WIB</div>
            </td>
            <td class="px-4 py-3">
              <div class="font-medium"><?= e($row['customer_name']) ?></div>
              <div class="font-mono text-label-sm text-light-on-surface-variant"><?= e($row['whatsapp']) ?></div>
            </td>
            <td class="px-4 py-3">
              <div><?= e($row['campus_meeting_point']) ?></div>
              <?php if ((int)$row['external_location_flag'] === 1): ?>
                <span class="inline-block mt-1 px-2 py-0.5 rounded-sm bg-warning-container text-on-warning-container font-label text-[11px] font-semibold">EXTERNAL_LOCATION</span>
              <?php endif; ?>
            </td>
            <td class="px-4 py-3 font-label text-label-sm">
              <div><?= e($row['package_name']) ?></div>
              <div class="text-light-on-surface-variant"><?= (int)$row['photographers_count'] ?> Fotografer<?= (int)$row['videographers_count'] > 0 ? ', ' . (int)$row['videographers_count'] . ' Videografer' : '' ?></div>
            </td>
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
