<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_db();
expire_overdue_bookings($pdo);

// Ambil paket dari draft session atau fallback ke paket rekomendasi utama
$draft = $_SESSION['booking_draft'] ?? null;
$packageId = (int)($draft['package_id'] ?? 0);
$addonIds = array_map('intval', $draft['addon_ids'] ?? []);

$pkgStmt = $packageId > 0
    ? $pdo->prepare('SELECT * FROM packages WHERE id = :id AND is_active = 1 LIMIT 1')
    : $pdo->prepare('SELECT * FROM packages WHERE is_active = 1 ORDER BY is_recommended DESC, id ASC LIMIT 1');
if ($packageId > 0) {
    $pkgStmt->execute(['id' => $packageId]);
} else {
    $pkgStmt->execute();
}
$package = $pkgStmt->fetch();

if (!$package) {
    set_flash('error', 'Paket belum dipilih.');
    redirect('index.php');
}

// Hitung harga add-ons terpilih
$selectedAddons = [];
$addonsTotal = 0;
if (!empty($addonIds)) {
    $placeholders = implode(',', array_fill(0, count($addonIds), '?'));
    $addonStmt = $pdo->prepare("SELECT * FROM addons WHERE id IN ($placeholders) AND is_active = 1");
    $addonStmt->execute($addonIds);
    $selectedAddons = $addonStmt->fetchAll();
    foreach ($selectedAddons as $ad) {
        $addonsTotal += (int)$ad['price'];
    }
}

$totalPrice = (int)$package['base_price'] + $addonsTotal;

// Proses Submit Kunci Jadwal & Bayar (Soft-Lock 15 Menit)
$formErrors = [];
$oldInput = [
    'customer_name' => 'Wisudawan Gaisha',
    'campus_meeting_point' => 'UGM — Tangga Depan Balairung',
    'whatsapp' => '081227458910',
    'location_type' => 'internal',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $slotId = (int)($_POST['slot_id'] ?? 0);
    $locationType = ($_POST['location_type'] ?? 'internal') === 'external' ? 'external' : 'internal';
    $meetingPoint = trim((string)($_POST['campus_meeting_point'] ?? ''));
    $whatsappRaw = trim((string)($_POST['whatsapp'] ?? ''));
    $customerName = trim((string)($_POST['customer_name'] ?? 'Wisudawan Gaisha'));
    if ($customerName === '') {
        $customerName = 'Wisudawan Gaisha';
    }

    $oldInput = [
        'customer_name' => $customerName,
        'campus_meeting_point' => $meetingPoint,
        'whatsapp' => $whatsappRaw,
        'location_type' => $locationType,
    ];

    if ($slotId <= 0) {
        $formErrors[] = 'Silakan pilih tanggal dan jam sesi yang tersedia.';
    }
    if (mb_strlen($meetingPoint, 'UTF-8') < 5) {
        $formErrors[] = 'Kampus & titik temu spesifik wajib diisi minimal 5 karakter.';
    }
    if (!is_valid_whatsapp($whatsappRaw)) {
        $formErrors[] = 'Nomor WhatsApp tidak valid. Gunakan format Indonesia (contoh: 081227458910).';
    }

    if (empty($formErrors)) {
        try {
            $pdo->beginTransaction();

            $slotCheck = $pdo->prepare("
                SELECT s.*,
                  (SELECT COUNT(*) FROM bookings b
                   WHERE b.slot_id = s.id
                     AND (b.payment_status IN ('DP_PAID', 'FULLY_PAID')
                          OR (b.payment_status = 'PENDING' AND b.soft_lock_expires_at >= NOW()))
                  ) AS used_teams
                FROM schedule_slots s
                WHERE s.id = :id
                FOR UPDATE
            ");
            $slotCheck->execute(['id' => $slotId]);
            $slotRow = $slotCheck->fetch();

            if (!$slotRow || (int)$slotRow['is_manual_locked'] === 1 || ((int)$slotRow['total_crew_teams'] - (int)$slotRow['used_teams']) <= 0) {
                $pdo->rollBack();
                $formErrors[] = 'Maaf, slot jam yang Anda pilih baru saja terkunci atau penuh. Silakan pilih jam lain.';
            } else {
                $bookingCode = generate_booking_code($pdo);
                $uniqueCode = generate_unique_code();
                $dpAmount = (int)round($totalPrice * DP_PERCENTAGE);
                $payableAmount = $dpAmount + $uniqueCode;
                $waNormalized = normalize_whatsapp($whatsappRaw);
                $extFlag = $locationType === 'external' ? 1 : 0;

                $insertStmt = $pdo->prepare("
                    INSERT INTO bookings (
                        booking_code, package_id, slot_id, customer_name, whatsapp,
                        campus_meeting_point, location_type, external_location_flag,
                        transport_fee, base_price, addons_total, total_price,
                        payment_scheme, unique_code, payable_amount, payment_status, soft_lock_expires_at
                    ) VALUES (
                        :code, :pkg_id, :slot_id, :cname, :wa,
                        :mp, :loc_type, :ext_flag,
                        0, :base_price, :addons_total, :total_price,
                        'dp', :ucode, :payable, 'PENDING', DATE_ADD(NOW(), INTERVAL " . SOFT_LOCK_MINUTES . " MINUTE)
                    )
                ");
                $insertStmt->execute([
                    'code' => $bookingCode,
                    'pkg_id' => (int)$package['id'],
                    'slot_id' => $slotId,
                    'cname' => $customerName,
                    'wa' => $waNormalized,
                    'mp' => $meetingPoint,
                    'loc_type' => $locationType,
                    'ext_flag' => $extFlag,
                    'base_price' => (int)$package['base_price'],
                    'addons_total' => $addonsTotal,
                    'total_price' => $totalPrice,
                    'ucode' => $uniqueCode,
                    'payable' => $payableAmount,
                ]);

                $newBookingId = (int)$pdo->lastInsertId();
                if (!empty($selectedAddons)) {
                    $baStmt = $pdo->prepare('INSERT INTO booking_addons (booking_id, addon_id, price_at_booking) VALUES (:bid, :aid, :price)');
                    foreach ($selectedAddons as $ad) {
                        $baStmt->execute([
                            'bid' => $newBookingId,
                            'aid' => (int)$ad['id'],
                            'price' => (int)$ad['price'],
                        ]);
                    }
                }

                $pdo->commit();
                unset($_SESSION['booking_draft']);
                redirect('checkout.php?code=' . urlencode($bookingCode));
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $formErrors[] = 'Gagal menyimpan pemesanan. Silakan coba kembali.';
        }
    }
}

// Ambil seluruh slot aktif dan hitung sisa tim kru real-time
$slotsRaw = $pdo->query("
    SELECT s.*,
      (SELECT COUNT(*) FROM bookings b
       WHERE b.slot_id = s.id
         AND (b.payment_status IN ('DP_PAID', 'FULLY_PAID')
              OR (b.payment_status = 'PENDING' AND b.soft_lock_expires_at >= NOW()))
      ) AS used_teams
    FROM schedule_slots s
    ORDER BY s.slot_date ASC, s.start_time ASC
")->fetchAll();

$slotsByDate = [];
foreach ($slotsRaw as $row) {
    $slotsByDate[$row['slot_date']][] = $row;
}

$datesList = array_keys($slotsByDate);
$defaultDateIso = in_array('2026-12-12', $datesList, true) ? '2026-12-12' : ($datesList[0] ?? '');

// Tentukan slot default terpilih pada tanggal default
$defaultSlot = null;
if ($defaultDateIso !== '' && !empty($slotsByDate[$defaultDateIso])) {
    foreach ($slotsByDate[$defaultDateIso] as $s) {
        $rem = (int)$s['total_crew_teams'] - (int)$s['used_teams'];
        if ((int)$s['is_manual_locked'] === 0 && $rem > 0) {
            $defaultSlot = $s;
            break;
        }
    }
}

$defaultDateFormatted = $defaultDateIso ? format_indo_date($defaultDateIso) : '';
$defaultTimeFormatted = $defaultSlot
    ? substr($defaultSlot['start_time'], 0, 5) . ' – ' . substr($defaultSlot['end_time'], 0, 5) . ' WIB'
    : '';

$pageTitle = 'Pilih Jadwal & Lokasi';
$layoutMode = 'customer';
$headerVariant = 'back';
$backUrl = base_url('index.php');
$backLabel = 'Kembali ke konsultasi AI';
$stepperStep = 2;
$extraScripts = ['assets/js/schedule.js'];

require __DIR__ . '/includes/header.php';
?>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col gap-gutter-xl px-page-margin py-gutter-xl">

      <?php if (!empty($formErrors)): ?>
        <div class="bg-error-container border border-error rounded-sm p-gutter-md flex flex-col gap-1" role="alert">
          <?php foreach ($formErrors as $err): ?>
            <p class="font-label text-label-sm text-on-error-container">• <?= e($err) ?></p>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Selected Package Strip -->
      <section aria-label="Paket terpilih" class="bg-light-surface-variant border border-light-outline rounded-md p-gutter-md flex items-center justify-between gap-gutter-md">
        <div class="flex flex-col gap-gutter-xs">
          <span data-design-text-token="title-md" class="font-title text-title-md text-light-on-surface"><?= e($package['name']) ?></span>
          <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">
            <?= (int)$package['duration_minutes'] ?> Menit • <?= (int)$package['photographers_count'] ?> Fotografer<?= (int)$package['videographers_count'] > 0 ? ' + ' . (int)$package['videographers_count'] . ' Videografer' : '' ?>
          </span>
        </div>
        <span data-design-text-token="mono-md" class="font-mono text-mono-md text-light-on-surface tabular-nums whitespace-nowrap"><?= e(format_rupiah($totalPrice)) ?></span>
      </section>

      <form method="POST" action="<?= e(base_url('schedule.php')) ?>" id="schedule-form" class="flex flex-col gap-gutter-xl">
        <?= csrf_field() ?>
        <input type="hidden" id="selected-slot-id" name="slot_id" value="<?= $defaultSlot ? (int)$defaultSlot['id'] : '' ?>">
        <input type="hidden" id="location-type-input" name="location_type" value="<?= e($oldInput['location_type']) ?>">

        <!-- Date Picker -->
        <section aria-labelledby="date-heading" class="flex flex-col gap-gutter-md">
          <div class="flex items-baseline justify-between gap-gutter-sm">
            <h1 id="date-heading" data-design-text-token="headline-md" class="font-headline text-headline-md text-light-on-surface">Tanggal Wisuda</h1>
            <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">Desember 2026</span>
          </div>

          <div class="grid grid-cols-5 gap-gutter-sm" role="radiogroup" aria-label="Pilih tanggal sesi">
            <?php foreach (array_slice($datesList, 0, 5) as $dateIso): ?>
              <?php
                $isSelectedDate = ($dateIso === $defaultDateIso);
                $dayShort = format_indo_day_short($dateIso);
                $dayNum = date('j', strtotime($dateIso));
                $fullLabel = format_indo_date($dateIso);
              ?>
              <button type="button" role="radio" aria-checked="<?= $isSelectedDate ? 'true' : 'false' ?>" data-date-iso="<?= e($dateIso) ?>" data-date="<?= e($fullLabel) ?>" class="date-cell flex flex-col items-center justify-center min-h-[64px] p-2 rounded-sm <?= $isSelectedDate ? 'border-2 border-light-outline-strong bg-light-secondary text-light-on-secondary' : 'border border-light-outline bg-light-surface hover:border-light-outline-strong' ?> transition-colors duration-state-change">
                <span data-design-text-token="label-sm" class="font-label text-label-sm <?= $isSelectedDate ? 'opacity-80' : 'text-light-on-surface-variant' ?>"><?= e($dayShort) ?></span>
                <span data-design-text-token="mono-md" class="font-mono text-mono-md tabular-nums <?= $isSelectedDate ? '' : 'text-light-on-surface' ?>"><?= e($dayNum) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
        </section>

        <!-- Real-Time Time Slot Grid -->
        <section aria-labelledby="slot-heading" class="flex flex-col gap-gutter-md">
          <div class="flex flex-col gap-gutter-xs">
            <div class="flex items-center justify-between gap-gutter-sm">
              <h2 id="slot-heading" data-design-text-token="headline-md" class="font-headline text-headline-md text-light-on-surface">Jam Tersedia Real-Time</h2>
              <span data-design-text-token="label-sm" class="font-label text-label-sm text-success">Live</span>
            </div>
            <p data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">
              Sudah termasuk jeda mobilisasi 30 menit antar sesi.
            </p>
          </div>

          <?php foreach ($slotsByDate as $dateIso => $daySlots): ?>
            <div class="slot-grid-for-date grid grid-cols-2 gap-gutter-sm <?= $dateIso === $defaultDateIso ? '' : 'hidden' ?>" data-date-iso="<?= e($dateIso) ?>" role="radiogroup" aria-label="Pilih jam sesi wisuda">
              <?php foreach ($daySlots as $slot): ?>
                <?php
                  $remaining = max(0, (int)$slot['total_crew_teams'] - (int)$slot['used_teams']);
                  $isLocked = ((int)$slot['is_manual_locked'] === 1 || $remaining <= 0);
                  $isSelectedSlot = ($defaultSlot && (int)$defaultSlot['id'] === (int)$slot['id']);
                  $timeShort = substr($slot['start_time'], 0, 5) . ' – ' . substr($slot['end_time'], 0, 5);
                  $timeFull = $timeShort . ' WIB';
                ?>
                <?php if ($isLocked): ?>
                  <button type="button" role="radio" aria-checked="false" aria-disabled="true" disabled class="flex flex-col items-start justify-center min-h-[60px] px-3.5 py-2.5 rounded-sm border border-light-outline bg-light-surface-variant text-light-muted cursor-not-allowed">
                    <span data-design-text-token="mono-md" class="font-mono text-mono-md tabular-nums line-through"><?= e($timeShort) ?></span>
                    <span data-design-text-token="label-sm" class="font-label text-label-sm">Sedang dikunci</span>
                  </button>
                <?php else: ?>
                  <button type="button" role="radio" aria-checked="<?= $isSelectedSlot ? 'true' : 'false' ?>" data-slot-id="<?= (int)$slot['id'] ?>" data-time="<?= e($timeFull) ?>" class="slot-pill flex flex-col items-start justify-center min-h-[60px] px-3.5 py-2.5 rounded-sm <?= $isSelectedSlot ? 'border-2 border-light-outline-strong bg-light-secondary text-light-on-secondary' : 'border border-light-outline bg-light-surface hover:border-light-outline-strong text-light-on-surface' ?> transition-colors duration-state-change">
                    <span data-design-text-token="mono-md" class="font-mono text-mono-md tabular-nums"><?= e($timeShort) ?></span>
                    <?php if ($remaining === 1): ?>
                      <span data-design-text-token="label-sm" class="font-label text-label-sm <?= $isSelectedSlot ? 'opacity-90' : 'text-warning' ?>">Sisa 1 tim kru</span>
                    <?php else: ?>
                      <span data-design-text-token="label-sm" class="font-label text-label-sm <?= $isSelectedSlot ? 'opacity-80' : 'text-light-on-surface-variant' ?>"><?= e($slot['period_label']) ?> • <?= $remaining ?> kru siap</span>
                    <?php endif; ?>
                  </button>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </section>

        <!-- Location & Meeting Point -->
        <section aria-labelledby="location-heading" class="flex flex-col gap-gutter-md border-t border-light-outline pt-gutter-xl">
          <h2 id="location-heading" data-design-text-token="headline-md" class="font-headline text-headline-md text-light-on-surface">Lokasi &amp; Titik Temu</h2>

          <!-- Area Toggle -->
          <div class="grid grid-cols-2 gap-gutter-sm" role="radiogroup" aria-label="Area lokasi sesi">
            <button type="button" role="radio" aria-checked="<?= $oldInput['location_type'] === 'internal' ? 'true' : 'false' ?>" data-area="internal" class="area-btn min-h-[48px] px-3 py-2 rounded-sm <?= $oldInput['location_type'] === 'internal' ? 'border-2 border-light-outline-strong bg-light-secondary text-light-on-secondary' : 'border border-light-outline bg-light-surface hover:border-light-outline-strong text-light-on-surface' ?> transition-colors duration-state-change">
              <span data-design-text-token="label-lg" class="font-label text-label-lg">Area Kampus</span>
            </button>
            <button type="button" role="radio" aria-checked="<?= $oldInput['location_type'] === 'external' ? 'true' : 'false' ?>" data-area="external" class="area-btn min-h-[48px] px-3 py-2 rounded-sm <?= $oldInput['location_type'] === 'external' ? 'border-2 border-light-outline-strong bg-light-secondary text-light-on-secondary' : 'border border-light-outline bg-light-surface hover:border-light-outline-strong text-light-on-surface' ?> transition-colors duration-state-change">
              <span data-design-text-token="label-lg" class="font-label text-label-lg">Luar Kampus</span>
            </button>
          </div>

          <!-- External Location Warning (FR-08) -->
          <div id="external-location-alert" class="<?= $oldInput['location_type'] === 'external' ? '' : 'hidden' ?> bg-warning-container border border-warning rounded-sm p-gutter-md flex items-start gap-gutter-sm" role="status">
            <span class="material-symbols-outlined text-[18px] text-on-warning-container shrink-0 mt-0.5" aria-hidden="true">directions_car</span>
            <p data-design-text-token="label-sm" class="font-label text-label-sm text-on-warning-container text-pretty">
              Penanda <strong>EXTERNAL_LOCATION</strong> aktif. Penyesuaian biaya transportasi area Yogyakarta akan dikonfirmasi oleh Admin.
            </p>
          </div>

          <label class="flex flex-col gap-1.5">
            <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface">Nama Wisudawan</span>
            <input type="text" name="customer_name" value="<?= e($oldInput['customer_name']) ?>" required placeholder="Nama lengkap wisudawan" class="w-full min-h-[48px] px-3.5 py-2.5 rounded-sm bg-light-surface border border-light-outline text-body-md text-light-on-surface placeholder:text-light-muted focus:border-light-outline-strong focus:ring-0 focus:outline-none">
          </label>

          <label data-component-id="input-field-text" data-component-type="input-field" data-component-variant="text" class="flex flex-col gap-1.5">
            <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface">Kampus &amp; Titik Temu Spesifik</span>
            <input type="text" name="campus_meeting_point" value="<?= e($oldInput['campus_meeting_point']) ?>" required placeholder="Contoh: Tangga Depan Balairung UGM" aria-describedby="meeting-point-hint" class="w-full min-h-[48px] px-3.5 py-2.5 rounded-sm bg-light-surface border border-light-outline text-body-md text-light-on-surface placeholder:text-light-muted focus:border-light-outline-strong focus:ring-0 focus:outline-none">
            <span id="meeting-point-hint" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">Fotografer akan hadir 15–30 menit lebih awal di titik ini.</span>
          </label>

          <label data-component-id="input-field-text-wa" data-component-type="input-field" data-component-variant="text" class="flex flex-col gap-1.5">
            <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface">Nomor WhatsApp Aktif</span>
            <input type="tel" name="whatsapp" inputmode="numeric" value="<?= e($oldInput['whatsapp']) ?>" required placeholder="0812xxxxxxxx" aria-describedby="wa-hint" class="w-full min-h-[48px] px-3.5 py-2.5 rounded-sm bg-light-surface border border-light-outline text-body-md text-light-on-surface placeholder:text-light-muted focus:border-light-outline-strong focus:ring-0 focus:outline-none">
            <span id="wa-hint" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">Dicantumkan di undangan Google Calendar untuk koordinasi hari-H.</span>
          </label>
        </section>

        <!-- Bottom Summary & Soft-Lock CTA -->
        <footer class="mt-auto bg-light-surface border-t border-light-outline pt-gutter-lg flex flex-col gap-gutter-sm">
          <div class="flex items-center justify-between gap-gutter-sm">
            <span id="summary-datetime" data-default-date="<?= e($defaultDateFormatted) ?>" data-default-time="<?= e($defaultTimeFormatted) ?>" data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface"><?= e($defaultDateFormatted) ?> • <?= e($defaultTimeFormatted) ?></span>
            <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-primary">Soft-lock 15 mnt</span>
          </div>
          <button data-component-id="button-primary" data-component-type="button" data-component-variant="primary" type="submit" class="inline-flex items-center justify-center gap-2 min-h-[48px] w-full px-6 py-3 rounded-sm bg-light-primary text-light-on-primary hover:bg-accent-hover active:scale-[0.99] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong transition-colors duration-state-change ease-state-change">
            <span data-design-text-token="label-lg" class="text-label-lg">Kunci Jadwal &amp; Bayar</span>
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">lock</span>
          </button>
        </footer>
      </form>

    </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
