<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/helpers.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

require_role(['admin']);
$pdo = get_db();
expire_overdue_bookings($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';
    $user = current_user();

    if ($action === 'verify_proof') {
        $confId = (int)($_POST['confirmation_id'] ?? 0);
        $decision = $_POST['decision'] ?? '';
        $adminNote = trim((string)($_POST['admin_note'] ?? ''));

        $cStmt = $pdo->prepare('SELECT pc.*, b.payment_scheme FROM payment_confirmations pc JOIN bookings b ON b.id = pc.booking_id WHERE pc.id = :id LIMIT 1');
        $cStmt->execute(['id' => $confId]);
        $conf = $cStmt->fetch();

        if ($conf) {
            if ($decision === 'approve') {
                $newBookingStatus = $conf['payment_scheme'] === 'full' ? 'FULLY_PAID' : 'DP_PAID';
                $pdo->prepare("UPDATE payment_confirmations SET status = 'verified', admin_note = :note, verified_by = :uid, verified_at = NOW() WHERE id = :id")
                    ->execute(['note' => $adminNote ?: 'Terverifikasi Admin', 'uid' => $user['id'], 'id' => $confId]);
                $pdo->prepare('UPDATE bookings SET payment_status = :st WHERE id = :bid')
                    ->execute(['st' => $newBookingStatus, 'bid' => (int)$conf['booking_id']]);
                set_flash('success', 'Bukti transfer disetujui. Status booking diperbarui menjadi ' . $newBookingStatus . '.');
            } elseif ($decision === 'reject') {
                $pdo->prepare("UPDATE payment_confirmations SET status = 'rejected', admin_note = :note, verified_by = :uid, verified_at = NOW() WHERE id = :id")
                    ->execute(['note' => $adminNote ?: 'Bukti tidak valid / nominal tidak sesuai', 'uid' => $user['id'], 'id' => $confId]);
                set_flash('success', 'Bukti transfer ditolak.');
            }
        }
        redirect('modules/admin/payments.php');
    }

    if ($action === 'direct_confirm') {
        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $targetStatus = ($_POST['target_status'] ?? 'DP_PAID') === 'FULLY_PAID' ? 'FULLY_PAID' : 'DP_PAID';
        $pdo->prepare('UPDATE bookings SET payment_status = :st WHERE id = :id')->execute(['st' => $targetStatus, 'id' => $bookingId]);
        set_flash('success', 'Status mutasi Bank Jago booking dikonfirmasi menjadi ' . $targetStatus . '.');
        redirect('modules/admin/payments.php');
    }
}

$confirmations = $pdo->query("
    SELECT pc.*, b.booking_code, b.customer_name, b.payable_amount, b.payment_scheme, b.payment_status
    FROM payment_confirmations pc
    JOIN bookings b ON b.id = pc.booking_id
    ORDER BY FIELD(pc.status, 'waiting', 'verified', 'rejected'), pc.created_at DESC
")->fetchAll();

$pendingBookings = $pdo->query("
    SELECT b.*, p.name AS package_name
    FROM bookings b
    JOIN packages p ON p.id = b.package_id
    WHERE b.payment_status = 'PENDING'
    ORDER BY b.created_at DESC
")->fetchAll();

$pageTitle = 'Verifikasi Pembayaran Bank Jago';
$layoutMode = 'admin';
$activeNav = 'payments';

require dirname(__DIR__, 2) . '/includes/header.php';
?>

<section class="bg-light-surface border border-light-outline rounded-md overflow-hidden">
  <div class="px-5 py-4 border-b border-light-outline">
    <h2 class="font-title text-title-md text-light-on-surface">Antrean Konfirmasi Manual (Upload Bukti)</h2>
  </div>
  <?php if (empty($confirmations)): ?>
    <p class="p-5 font-body text-body-md text-light-on-surface-variant">Belum ada unggahan bukti transfer manual.</p>
  <?php else: ?>
    <div class="divide-y divide-light-outline">
      <?php foreach ($confirmations as $c): ?>
        <div class="p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
          <div class="flex flex-col gap-1">
            <div class="flex items-center gap-2">
              <span class="font-mono text-mono-md font-semibold"><?= e($c['booking_code']) ?></span>
              <span class="px-2 py-0.5 rounded-full border font-label text-label-sm uppercase <?= $c['status'] === 'waiting' ? 'bg-warning-container border-warning text-on-warning-container' : ($c['status'] === 'verified' ? 'bg-success-container border-success text-on-success-container' : 'bg-error-container border-error text-on-error-container') ?>">
                <?= e($c['status']) ?>
              </span>
            </div>
            <span class="font-body text-body-md"><?= e($c['customer_name']) ?> • Tagihan: <strong class="font-mono"><?= e(format_rupiah((int)$c['payable_amount'])) ?></strong> (<?= strtoupper(e($c['payment_scheme'])) ?>)</span>
            <?php if ($c['sender_note']): ?>
              <span class="font-label text-label-sm text-light-on-surface-variant">Catatan: <?= e($c['sender_note']) ?></span>
            <?php endif; ?>
            <a href="<?= e(base_url($c['proof_image_path'])) ?>" target="_blank" class="font-label text-label-sm text-light-primary underline w-fit">Buka Gambar Bukti Transfer</a>
          </div>

          <?php if ($c['status'] === 'waiting'): ?>
            <form method="POST" class="flex flex-wrap items-center gap-2">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="verify_proof">
              <input type="hidden" name="confirmation_id" value="<?= (int)$c['id'] ?>">
              <input type="text" name="admin_note" placeholder="Catatan admin (opsional)" class="min-h-[40px] px-3 py-1.5 rounded-sm border border-light-outline text-label-sm">
              <button type="submit" name="decision" value="approve" class="min-h-[40px] px-4 py-1.5 rounded-sm bg-success text-on-success font-label text-label-sm">Setujui</button>
              <button type="submit" name="decision" value="reject" class="min-h-[40px] px-4 py-1.5 rounded-sm bg-error text-on-error font-label text-label-sm">Tolak</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="bg-light-surface border border-light-outline rounded-md overflow-hidden">
  <div class="px-5 py-4 border-b border-light-outline">
    <h2 class="font-title text-title-md text-light-on-surface">Booking Menunggu Pembayaran (PENDING)</h2>
  </div>
  <?php if (empty($pendingBookings)): ?>
    <p class="p-5 font-body text-body-md text-light-on-surface-variant">Tidak ada booking berstatus PENDING saat ini.</p>
  <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-light-surface-variant border-b border-light-outline font-label text-label-sm text-light-on-surface-variant">
            <th class="px-4 py-3">Kode</th>
            <th class="px-4 py-3">Pelanggan</th>
            <th class="px-4 py-3">Nominal Persis (Kode Unik)</th>
            <th class="px-4 py-3">Aksi Mutasi Bank Jago</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-light-outline font-body text-body-md">
          <?php foreach ($pendingBookings as $pb): ?>
            <tr>
              <td class="px-4 py-3 font-mono text-mono-md"><?= e($pb['booking_code']) ?></td>
              <td class="px-4 py-3"><?= e($pb['customer_name']) ?> (<?= e($pb['whatsapp']) ?>)</td>
              <td class="px-4 py-3 font-mono text-mono-md"><?= e(format_rupiah((int)$pb['payable_amount'])) ?></td>
              <td class="px-4 py-3">
                <form method="POST" class="flex flex-wrap gap-2">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="direct_confirm">
                  <input type="hidden" name="booking_id" value="<?= (int)$pb['id'] ?>">
                  <button type="submit" name="target_status" value="DP_PAID" class="min-h-[36px] px-3 py-1 rounded-sm bg-light-secondary text-light-on-secondary font-label text-label-sm">Konfirmasi DP 50%</button>
                  <button type="submit" name="target_status" value="FULLY_PAID" class="min-h-[36px] px-3 py-1 rounded-sm bg-success text-on-success font-label text-label-sm">Konfirmasi Lunas</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
