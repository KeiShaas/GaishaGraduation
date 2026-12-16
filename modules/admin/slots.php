<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/helpers.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

require_role(['admin']);
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_slot') {
        $date = trim((string)($_POST['slot_date'] ?? ''));
        $start = trim((string)($_POST['start_time'] ?? ''));
        $end = trim((string)($_POST['end_time'] ?? ''));
        $period = trim((string)($_POST['period_label'] ?? 'Pagi'));
        $teams = max(1, (int)($_POST['total_crew_teams'] ?? 2));

        if ($date !== '' && $start !== '' && $end !== '') {
            try {
                $stmt = $pdo->prepare('INSERT INTO schedule_slots (slot_date, start_time, end_time, period_label, total_crew_teams) VALUES (:d, :s, :e, :p, :t)');
                $stmt->execute(['d' => $date, 's' => $start, 'e' => $end, 'p' => $period, 't' => $teams]);
                set_flash('success', 'Slot jadwal berhasil ditambahkan.');
            } catch (PDOException $e) {
                set_flash('error', 'Slot pada tanggal dan jam mulai tersebut sudah ada.');
            }
        }
        redirect('modules/admin/slots.php');
    }

    if ($action === 'update_slot') {
        $id = (int)($_POST['slot_id'] ?? 0);
        $teams = max(1, (int)($_POST['total_crew_teams'] ?? 1));
        $locked = isset($_POST['is_manual_locked']) ? 1 : 0;
        $pdo->prepare('UPDATE schedule_slots SET total_crew_teams = :t, is_manual_locked = :l WHERE id = :id')->execute([
            't' => $teams, 'l' => $locked, 'id' => $id,
        ]);
        set_flash('success', 'Kuota & status kunci slot diperbarui.');
        redirect('modules/admin/slots.php');
    }
}

$slots = $pdo->query("
    SELECT s.*,
      (SELECT COUNT(*) FROM bookings b
       WHERE b.slot_id = s.id
         AND (b.payment_status IN ('DP_PAID', 'FULLY_PAID')
              OR (b.payment_status = 'PENDING' AND b.soft_lock_expires_at >= NOW()))
      ) AS used_teams
    FROM schedule_slots s
    ORDER BY s.slot_date ASC, s.start_time ASC
")->fetchAll();

$pageTitle = 'Manajemen Jadwal & Kuota Kru';
$layoutMode = 'admin';
$activeNav = 'slots';

require dirname(__DIR__, 2) . '/includes/header.php';
?>

<section class="bg-light-surface border border-light-outline rounded-md p-5 flex flex-col gap-4">
  <h2 class="font-title text-title-md text-light-on-surface">Tambah Slot Jadwal</h2>
  <form method="POST" class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add_slot">
    <input type="date" name="slot_date" required value="2026-12-15" class="min-h-[42px] px-3 py-2 rounded-sm border border-light-outline text-body-md">
    <input type="time" name="start_time" required value="07:30" class="min-h-[42px] px-3 py-2 rounded-sm border border-light-outline text-body-md">
    <input type="time" name="end_time" required value="09:00" class="min-h-[42px] px-3 py-2 rounded-sm border border-light-outline text-body-md">
    <select name="period_label" class="min-h-[42px] px-3 py-2 rounded-sm border border-light-outline text-body-md">
      <option value="Pagi">Pagi</option>
      <option value="Siang">Siang</option>
      <option value="Sore">Sore</option>
    </select>
    <input type="number" name="total_crew_teams" min="1" value="2" class="min-h-[42px] px-3 py-2 rounded-sm border border-light-outline text-body-md" title="Jumlah Tim Kru">
    <button type="submit" class="min-h-[42px] px-4 py-2 rounded-sm bg-light-primary text-light-on-primary font-label text-label-lg">Tambah Slot</button>
  </form>
</section>

<section class="bg-light-surface border border-light-outline rounded-md overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="bg-light-surface-variant border-b border-light-outline font-label text-label-sm text-light-on-surface-variant">
          <th class="px-4 py-3">Tanggal</th>
          <th class="px-4 py-3">Jam &amp; Sesi</th>
          <th class="px-4 py-3">Terpakai</th>
          <th class="px-4 py-3">Kuota Tim Kru &amp; Kunci Manual</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-light-outline font-body text-body-md">
        <?php foreach ($slots as $s): ?>
          <tr>
            <td class="px-4 py-3 font-label text-label-sm"><?= e(format_indo_date($s['slot_date'])) ?></td>
            <td class="px-4 py-3 font-mono text-mono-md"><?= e(substr($s['start_time'], 0, 5)) ?> – <?= e(substr($s['end_time'], 0, 5)) ?> (<?= e($s['period_label']) ?>)</td>
            <td class="px-4 py-3 font-mono text-label-sm"><?= (int)$s['used_teams'] ?> / <?= (int)$s['total_crew_teams'] ?></td>
            <td class="px-4 py-3">
              <form method="POST" class="flex flex-wrap items-center gap-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_slot">
                <input type="hidden" name="slot_id" value="<?= (int)$s['id'] ?>">
                <input type="number" name="total_crew_teams" min="1" value="<?= (int)$s['total_crew_teams'] ?>" class="w-20 min-h-[36px] px-2 py-1 rounded-sm border border-light-outline font-mono text-label-sm">
                <label class="flex items-center gap-1.5 font-label text-label-sm">
                  <input type="checkbox" name="is_manual_locked" <?= (int)$s['is_manual_locked'] === 1 ? 'checked' : '' ?>>
                  <span>Kunci Manual</span>
                </label>
                <button type="submit" class="min-h-[36px] px-3 py-1 rounded-sm bg-light-secondary text-light-on-secondary font-label text-label-sm">Simpan</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
