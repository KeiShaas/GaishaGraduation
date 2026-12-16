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
    $id = (int)($_POST['booking_id'] ?? 0);

    if ($action === 'update_booking' && $id > 0) {
        $status = $_POST['payment_status'] ?? 'PENDING';
        $allowed = ['PENDING', 'DP_PAID', 'FULLY_PAID', 'EXPIRED', 'CANCELLED'];
        if (!in_array($status, $allowed, true)) {
            $status = 'PENDING';
        }
        $transportFee = max(0, (int)($_POST['transport_fee'] ?? 0));

        $bStmt = $pdo->prepare('SELECT base_price, addons_total, payment_scheme, unique_code FROM bookings WHERE id = :id LIMIT 1');
        $bStmt->execute(['id' => $id]);
        $bRow = $bStmt->fetch();

        if ($bRow) {
            $newTotal = (int)$bRow['base_price'] + (int)$bRow['addons_total'] + $transportFee;
            $basePayable = $bRow['payment_scheme'] === 'full' ? $newTotal : (int)round($newTotal * DP_PERCENTAGE);
            $newPayable = $basePayable + (int)$bRow['unique_code'];

            $upd = $pdo->prepare('UPDATE bookings SET payment_status = :st, transport_fee = :tf, total_price = :tp, payable_amount = :pa WHERE id = :id');
            $upd->execute([
                'st' => $status,
                'tf' => $transportFee,
                'tp' => $newTotal,
                'pa' => $newPayable,
                'id' => $id,
            ]);
            set_flash('success', 'Data booking berhasil diperbarui.');
        }
        redirect('modules/admin/bookings.php');
    }

    if ($action === 'delete_booking' && $id > 0) {
        $pdo->prepare('DELETE FROM bookings WHERE id = :id')->execute(['id' => $id]);
        set_flash('success', 'Data booking berhasil dihapus.');
        redirect('modules/admin/bookings.php');
    }
}

// Pencarian, Filter, & Pagination
$q = trim((string)($_GET['q'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 8;
$offset = ($page - 1) * $perPage;

$where = ['1=1'];
$params = [];

if ($q !== '') {
    $where[] = '(b.booking_code LIKE :q1 OR b.customer_name LIKE :q2 OR b.whatsapp LIKE :q3)';
    $params['q1'] = "%$q%";
    $params['q2'] = "%$q%";
    $params['q3'] = "%$q%";
}
if ($statusFilter !== '') {
    $where[] = 'b.payment_status = :st';
    $params['st'] = $statusFilter;
}

$whereSql = implode(' AND ', $where);
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings b WHERE $whereSql");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

$listSql = "
    SELECT b.*, p.name AS package_name, s.slot_date, s.start_time, s.end_time
    FROM bookings b
    JOIN packages p ON p.id = b.package_id
    JOIN schedule_slots s ON s.id = b.slot_id
    WHERE $whereSql
    ORDER BY b.created_at DESC
    LIMIT $perPage OFFSET $offset
";
$listStmt = $pdo->prepare($listSql);
$listStmt->execute($params);
$bookings = $listStmt->fetchAll();

$pageTitle = 'Data Booking';
$layoutMode = 'admin';
$activeNav = 'bookings';

require dirname(__DIR__, 2) . '/includes/header.php';
?>

<form method="GET" class="bg-light-surface border border-light-outline rounded-md p-4 flex flex-col sm:flex-row gap-3">
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari kode booking, nama, atau WhatsApp..." class="flex-1 min-h-[42px] px-3 py-2 rounded-sm border border-light-outline text-body-md">
  <select name="status" class="min-h-[42px] px-3 py-2 rounded-sm border border-light-outline text-body-md">
    <option value="">Semua Status</option>
    <?php foreach (['PENDING', 'DP_PAID', 'FULLY_PAID', 'EXPIRED', 'CANCELLED'] as $stOpt): ?>
      <option value="<?= $stOpt ?>" <?= $statusFilter === $stOpt ? 'selected' : '' ?>><?= $stOpt ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="min-h-[42px] px-5 py-2 rounded-sm bg-light-secondary text-light-on-secondary font-label text-label-lg">Filter</button>
</form>

<section class="bg-light-surface border border-light-outline rounded-md overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="bg-light-surface-variant border-b border-light-outline font-label text-label-sm text-light-on-surface-variant">
          <th class="px-4 py-3">Kode &amp; Tanggal</th>
          <th class="px-4 py-3">Pelanggan &amp; Lokasi</th>
          <th class="px-4 py-3">Paket</th>
          <th class="px-4 py-3">Transport &amp; Status</th>
          <th class="px-4 py-3">Hapus</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-light-outline font-body text-body-md">
        <?php if (empty($bookings)): ?>
          <tr><td colspan="5" class="px-4 py-6 text-center text-light-on-surface-variant">Tidak ada data booking yang cocok.</td></tr>
        <?php endif; ?>
        <?php foreach ($bookings as $b): ?>
          <tr>
            <td class="px-4 py-3 align-top">
              <div class="font-mono text-mono-md font-semibold"><?= e($b['booking_code']) ?></div>
              <div class="font-label text-label-sm text-light-on-surface-variant"><?= e(format_indo_date($b['slot_date'], false)) ?> • <?= e(substr($b['start_time'], 0, 5)) ?></div>
            </td>
            <td class="px-4 py-3 align-top">
              <div class="font-medium"><?= e($b['customer_name']) ?> (<?= e($b['whatsapp']) ?>)</div>
              <div class="font-label text-label-sm text-light-on-surface-variant"><?= e($b['campus_meeting_point']) ?></div>
              <?php if ((int)$b['external_location_flag'] === 1): ?>
                <span class="inline-block mt-1 px-2 py-0.5 rounded-sm bg-warning-container text-on-warning-container font-label text-[11px] font-semibold">EXTERNAL_LOCATION</span>
              <?php endif; ?>
            </td>
            <td class="px-4 py-3 align-top">
              <div><?= e($b['package_name']) ?></div>
              <div class="font-mono text-label-sm text-light-on-surface-variant">Total: <?= e(format_rupiah((int)$b['total_price'])) ?></div>
            </td>
            <td class="px-4 py-3 align-top">
              <form method="POST" class="flex flex-wrap items-center gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_booking">
                <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                <input type="number" name="transport_fee" min="0" step="5000" value="<?= (int)$b['transport_fee'] ?>" title="Biaya Transport" class="w-28 min-h-[36px] px-2 py-1 rounded-sm border border-light-outline font-mono text-label-sm">
                <select name="payment_status" class="min-h-[36px] px-2 py-1 rounded-sm border border-light-outline text-label-sm">
                  <?php foreach (['PENDING', 'DP_PAID', 'FULLY_PAID', 'EXPIRED', 'CANCELLED'] as $stOpt): ?>
                    <option value="<?= $stOpt ?>" <?= $b['payment_status'] === $stOpt ? 'selected' : '' ?>><?= $stOpt ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="min-h-[36px] px-3 py-1 rounded-sm bg-light-primary text-light-on-primary font-label text-label-sm">Simpan</button>
              </form>
            </td>
            <td class="px-4 py-3 align-top">
              <form method="POST" onsubmit="return confirm('Hapus booking ini secara permanen?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_booking">
                <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                <button type="submit" class="min-h-[36px] px-3 py-1 rounded-sm border border-error text-error hover:bg-error-container font-label text-label-sm">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalPages > 1): ?>
    <div class="px-4 py-3 border-t border-light-outline flex items-center justify-between">
      <span class="font-label text-label-sm text-light-on-surface-variant">Halaman <?= $page ?> dari <?= $totalPages ?> (<?= $totalRows ?> data)</span>
      <div class="flex gap-2">
        <?php if ($page > 1): ?>
          <a href="?q=<?= urlencode($q) ?>&status=<?= urlencode($statusFilter) ?>&page=<?= $page - 1 ?>" class="px-3 py-1 rounded-sm border border-light-outline font-label text-label-sm">Sebelumnya</a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
          <a href="?q=<?= urlencode($q) ?>&status=<?= urlencode($statusFilter) ?>&page=<?= $page + 1 ?>" class="px-3 py-1 rounded-sm border border-light-outline font-label text-label-sm">Berikutnya</a>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</section>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
