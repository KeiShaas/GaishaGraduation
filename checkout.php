<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_db();
expire_overdue_bookings($pdo);

$code = trim((string)($_GET['code'] ?? 'GG-202612-001'));
$stmt = $pdo->prepare("
    SELECT b.*, p.name AS package_name, s.slot_date, s.start_time, s.end_time
    FROM bookings b
    JOIN packages p ON p.id = b.package_id
    JOIN schedule_slots s ON s.id = b.slot_id
    WHERE b.booking_code = :code
    LIMIT 1
");
$stmt->execute(['code' => $code]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('error', 'Kode booking "' . $code . '" tidak ditemukan.');
    redirect('cek-booking.php');
}

// Proses upload bukti transfer manual (FR-11)
$uploadErrors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_proof') {
    require_valid_csrf();

    if (!isset($_FILES['proof_file']) || $_FILES['proof_file']['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors[] = 'Silakan pilih file gambar bukti transfer (JPG/PNG).';
    } else {
        $file = $_FILES['proof_file'];
        if ($file['size'] > UPLOAD_MAX_BYTES) {
            $uploadErrors[] = 'Ukuran file terlalu besar. Maksimal 2 MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
            if (!isset($allowed[$mime])) {
                $uploadErrors[] = 'Format file tidak didukung. Gunakan gambar JPG atau PNG.';
            } else {
                if (!is_dir(UPLOAD_PROOF_DIR)) {
                    mkdir(UPLOAD_PROOF_DIR, 0775, true);
                }
                $filename = $booking['booking_code'] . '-' . time() . '.' . $allowed[$mime];
                $destPath = UPLOAD_PROOF_DIR . '/' . $filename;
                if (move_uploaded_file($file['tmp_name'], $destPath)) {
                    $relPath = 'assets/uploads/proofs/' . $filename;
                    $note = trim((string)($_POST['sender_note'] ?? ''));
                    $ins = $pdo->prepare('INSERT INTO payment_confirmations (booking_id, proof_image_path, sender_note, status) VALUES (:bid, :path, :note, "waiting")');
                    $ins->execute([
                        'bid' => (int)$booking['id'],
                        'path' => $relPath,
                        'note' => $note !== '' ? $note : null,
                    ]);
                    set_flash('success', 'Bukti transfer berhasil dikirim dan masuk antrean prioritas verifikasi Admin.');
                    redirect('checkout.php?code=' . urlencode($booking['booking_code']));
                } else {
                    $uploadErrors[] = 'Gagal menyimpan file bukti transfer ke server.';
                }
            }
        }
    }
}

// Ambil status konfirmasi manual terakhir
$confStmt = $pdo->prepare('SELECT * FROM payment_confirmations WHERE booking_id = :bid ORDER BY id DESC LIMIT 1');
$confStmt->execute(['bid' => (int)$booking['id']]);
$lastConfirmation = $confStmt->fetch();

$totalPrice = (int)$booking['total_price'];
$uniqueCode = (int)$booking['unique_code'];
$dpBase = (int)round($totalPrice * DP_PERCENTAGE);
$dpWithCode = $dpBase + $uniqueCode;
$fullWithCode = $totalPrice + $uniqueCode;
$isPending = ($booking['payment_status'] === 'PENDING');
$badge = payment_status_badge($booking['payment_status']);

$secondsLeft = max(0, strtotime($booking['soft_lock_expires_at']) - time());
$mm = str_pad((string)floor($secondsLeft / 60), 2, '0', STR_PAD_LEFT);
$ss = str_pad((string)($secondsLeft % 60), 2, '0', STR_PAD_LEFT);

$pageTitle = 'Pembayaran Bank Jago';
$layoutMode = 'customer';
$headerVariant = 'back';
$backUrl = base_url('schedule.php');
$backLabel = 'Kembali ke pilih jadwal';
$stepperStep = 3;
$extraScripts = ['assets/js/checkout.js'];

require __DIR__ . '/includes/header.php';
?>

    <!-- Soft-Lock Countdown Banner -->
    <div class="bg-accent-container border-b border-accent px-page-margin py-gutter-md flex items-center justify-between gap-gutter-md" role="timer" aria-live="off">
      <div class="flex items-center gap-gutter-sm">
        <span class="material-symbols-outlined text-[18px] text-on-accent-container" aria-hidden="true">timer</span>
        <span data-design-text-token="label-sm" class="font-label text-label-sm text-on-accent-container">
          <?= $isPending ? 'Slot dikunci untuk Anda (' . e($booking['campus_meeting_point']) . ')' : 'Status Pesanan: ' . e($badge['label']) ?>
        </span>
      </div>
      <?php if ($isPending): ?>
        <span id="soft-lock-timer" data-seconds-left="<?= $secondsLeft ?>" data-design-text-token="mono-md" class="font-mono text-mono-md text-on-accent-container tabular-nums"><?= e("$mm:$ss") ?></span>
      <?php endif; ?>
    </div>

    <!-- Main Checkout Content -->
    <main class="flex-1 flex flex-col gap-gutter-xl px-page-margin py-gutter-xl">

      <?php if (!empty($uploadErrors)): ?>
        <div class="bg-error-container border border-error rounded-sm p-gutter-md flex flex-col gap-1" role="alert">
          <?php foreach ($uploadErrors as $err): ?>
            <p class="font-label text-label-sm text-on-error-container">• <?= e($err) ?></p>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ((int)$booking['external_location_flag'] === 1): ?>
        <div class="bg-warning-container border border-warning rounded-sm p-gutter-md flex items-start gap-gutter-sm" role="status">
          <span class="material-symbols-outlined text-[18px] text-on-warning-container shrink-0 mt-0.5">directions_car</span>
          <p class="font-label text-label-sm text-on-warning-container">
            <strong>EXTERNAL_LOCATION:</strong> Lokasi di luar area kampus. Biaya transport saat ini: <?= e(format_rupiah((int)$booking['transport_fee'])) ?>.
          </p>
        </div>
      <?php endif; ?>

      <!-- Payment Scheme Selector -->
      <section id="scheme-selector" data-endpoint="<?= e(base_url('api/update_scheme.php')) ?>" data-booking-code="<?= e($booking['booking_code']) ?>" data-csrf="<?= e(csrf_token()) ?>" aria-labelledby="scheme-heading" class="flex flex-col gap-gutter-md">
        <h1 id="scheme-heading" data-design-text-token="headline-md" class="font-headline text-headline-md text-light-on-surface">Pilih Skema Pembayaran</h1>

        <div class="flex flex-col gap-gutter-sm" role="radiogroup" aria-label="Skema pembayaran">
          <!-- DP 50% -->
          <button type="button" role="radio" <?= $isPending ? '' : 'disabled' ?> aria-checked="<?= $booking['payment_scheme'] === 'dp' ? 'true' : 'false' ?>" data-scheme="dp" data-amount="<?= $dpWithCode ?>" class="scheme-card w-full text-left bg-light-surface <?= $booking['payment_scheme'] === 'dp' ? 'border-2 border-light-outline-strong' : 'border border-light-outline hover:border-light-outline-strong' ?> rounded-md p-gutter-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong transition-colors duration-state-change">
            <div class="flex items-center justify-between gap-gutter-md mb-1">
              <span data-design-text-token="title-md" class="font-title text-title-md text-light-on-surface">Bayar DP 50% Sekarang</span>
              <span data-design-text-token="mono-md" class="font-mono text-mono-md text-light-primary tabular-nums"><?= e(format_rupiah($dpBase)) ?></span>
            </div>
            <p data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">
              Pelunasan sisa 50% maksimal pada hari-H (<?= e(format_indo_date($booking['slot_date'])) ?>).
            </p>
          </button>

          <!-- Lunas 100% -->
          <button type="button" role="radio" <?= $isPending ? '' : 'disabled' ?> aria-checked="<?= $booking['payment_scheme'] === 'full' ? 'true' : 'false' ?>" data-scheme="full" data-amount="<?= $fullWithCode ?>" class="scheme-card w-full text-left bg-light-surface <?= $booking['payment_scheme'] === 'full' ? 'border-2 border-light-outline-strong' : 'border border-light-outline hover:border-light-outline-strong' ?> rounded-md p-gutter-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong transition-colors duration-state-change">
            <div class="flex items-center justify-between gap-gutter-md mb-1">
              <span data-design-text-token="title-md" class="font-title text-title-md text-light-on-surface">Bayar Lunas 100%</span>
              <span data-design-text-token="mono-md" class="font-mono text-mono-md text-light-on-surface tabular-nums"><?= e(format_rupiah($totalPrice)) ?></span>
            </div>
            <p data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">
              Langsung berstatus FULLY_PAID tanpa tagihan hari-H.
            </p>
          </button>
        </div>
      </section>

      <!-- Bank Jago Transfer Box -->
      <section aria-labelledby="transfer-heading" class="bg-light-surface-variant border border-light-outline-strong rounded-md p-gutter-lg flex flex-col gap-gutter-lg">
        <header class="flex items-center justify-between gap-gutter-md border-b border-light-outline pb-gutter-md">
          <div class="flex flex-col gap-gutter-xs">
            <h2 id="transfer-heading" data-design-text-token="title-md" class="font-title text-title-md text-light-on-surface">Transfer <?= e(BANK_NAME) ?></h2>
            <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">a.n. <?= e(BANK_ACCOUNT_HOLDER) ?></span>
          </div>
          <span data-component-id="badge-status" role="status" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full border <?= e($badge['bg']) ?>">
            <span class="material-symbols-outlined text-[14px]" aria-hidden="true"><?= e($badge['icon']) ?></span>
            <span data-design-text-token="label-sm" class="font-label text-label-sm uppercase tracking-wider"><?= e($badge['label']) ?></span>
          </span>
        </header>

        <!-- Account Number Row -->
        <div class="flex items-center justify-between gap-gutter-md bg-light-surface border border-light-outline rounded-sm px-3.5 py-3">
          <div class="flex flex-col gap-gutter-xs">
            <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">Nomor Rekening Tujuan</span>
            <span id="rekening-number" data-design-text-token="mono-md" class="font-mono text-mono-md text-light-on-surface tabular-nums"><?= e(BANK_ACCOUNT_DISPLAY) ?></span>
          </div>
          <button id="copy-rekening-btn" data-rekening="<?= e(BANK_ACCOUNT_RAW) ?>" type="button" aria-label="Salin nomor rekening Bank Jago <?= e(BANK_ACCOUNT_RAW) ?>" class="min-h-[40px] px-3 py-1.5 rounded-sm border border-light-outline hover:border-light-outline-strong bg-light-surface text-light-on-surface transition-colors duration-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong">
            <span data-design-text-token="label-sm" class="font-label text-label-sm">Salin</span>
          </button>
        </div>

        <!-- Exact Amount + 3-Digit Unique Code -->
        <div class="flex flex-col gap-gutter-sm bg-light-surface border border-light-outline rounded-sm p-gutter-lg">
          <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">Nominal Transfer Persis (Termasuk Kode Unik <?= $uniqueCode ?>)</span>
          <div class="flex items-baseline justify-between gap-gutter-md">
            <span id="exact-amount" data-amount="<?= (int)$booking['payable_amount'] ?>" data-design-text-token="mono-lg" class="font-mono text-mono-lg text-light-on-surface tabular-nums"><?= e(format_rupiah((int)$booking['payable_amount'])) ?></span>
            <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-primary">Wajib persis</span>
          </div>
          <button id="copy-amount-btn" data-component-id="button-secondary" data-component-type="button" data-component-variant="secondary" type="button" aria-label="Salin nominal transfer <?= e(format_rupiah((int)$booking['payable_amount'])) ?>" class="inline-flex items-center justify-center gap-2 min-h-[48px] w-full px-5 py-3 rounded-sm bg-light-secondary text-light-on-secondary hover:bg-light-on-surface-variant focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong transition-colors duration-state-change ease-state-change">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">content_copy</span>
            <span id="copy-amount-label" data-design-text-token="label-lg" class="text-label-lg">Salin Nominal Persis</span>
          </button>
        </div>

        <!-- Live Webhook Polling Status -->
        <div id="live-polling-box" data-poll-url="<?= e(base_url('api/payment_status.php?code=' . urlencode($booking['booking_code']))) ?>" data-status="<?= e($booking['payment_status']) ?>" class="flex items-center gap-gutter-sm bg-light-surface border border-light-outline rounded-sm px-3.5 py-3" role="status" aria-live="polite">
          <?php if ($isPending): ?>
            <span class="w-2.5 h-2.5 rounded-full bg-warning shrink-0 animate-pulse" aria-hidden="true"></span>
            <p data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface text-pretty">
              Memantau mutasi Bank Jago otomatis. Status terkonfirmasi setelah verifikasi.
            </p>
          <?php else: ?>
            <span class="material-symbols-outlined text-[18px] text-success shrink-0" aria-hidden="true">verified</span>
            <p data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface text-pretty">
              Pembayaran tercatat dengan status <strong><?= e($badge['label']) ?></strong>. Tim kru akan berkoordinasi via WhatsApp <?= e($booking['whatsapp']) ?>.
            </p>
          <?php endif; ?>
        </div>
      </section>

      <?php if ($lastConfirmation): ?>
        <div class="bg-light-surface-variant border border-light-outline rounded-sm p-gutter-md flex items-center justify-between gap-2">
          <div class="flex flex-col">
            <span class="font-label text-label-sm text-light-on-surface">Bukti Transfer Terkirim</span>
            <span class="font-label text-label-sm text-light-on-surface-variant">Status: <strong class="uppercase"><?= e($lastConfirmation['status']) ?></strong><?= $lastConfirmation['admin_note'] ? ' — ' . e($lastConfirmation['admin_note']) : '' ?></span>
          </div>
          <a href="<?= e(base_url($lastConfirmation['proof_image_path'])) ?>" target="_blank" class="font-label text-label-sm text-light-primary underline">Lihat</a>
        </div>
      <?php endif; ?>

      <!-- Fallback Manual Confirmation (FR-11 / Edge Case) -->
      <?php if ($isPending): ?>
        <section aria-label="Konfirmasi manual jika verifikasi tertunda" class="flex flex-col gap-gutter-sm border-t border-light-outline pt-gutter-lg">
          <button id="toggle-fallback-btn" type="button" aria-expanded="false" aria-controls="fallback-panel" class="inline-flex items-center justify-between w-full min-h-[48px] px-4 py-3 rounded-sm border border-light-outline bg-light-surface hover:border-light-outline-strong text-light-on-surface transition-colors duration-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong">
            <span data-design-text-token="label-lg" class="font-label text-label-lg">Sudah Transfer? Konfirmasi Manual</span>
            <span id="fallback-chevron" class="material-symbols-outlined text-[20px]" aria-hidden="true">expand_more</span>
          </button>

          <form method="POST" action="<?= e(base_url('checkout.php?code=' . urlencode($booking['booking_code']))) ?>" enctype="multipart/form-data" id="fallback-panel" class="hidden bg-light-surface-variant border border-light-outline rounded-md p-gutter-lg flex flex-col gap-gutter-md">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload_proof">
            <p data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant text-pretty">
              Jika status belum berubah setelah 2 menit atau nominal terlanjur tanpa kode unik, unggah bukti transfer agar masuk antrean prioritas Admin.
            </p>
            <label class="flex flex-col gap-1.5">
              <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Unggah Bukti Transfer (JPG/PNG, maks 2 MB)</span>
              <input type="file" name="proof_file" accept="image/jpeg,image/png" required class="block w-full text-label-sm text-light-on-surface file:mr-3 file:py-2 file:px-4 file:rounded-sm file:border file:border-light-outline-strong file:bg-light-surface file:text-light-on-surface file:font-label file:text-label-sm">
            </label>
            <label class="flex flex-col gap-1.5">
              <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Catatan Pengirim (Opsional)</span>
              <input type="text" name="sender_note" placeholder="Contoh: Transfer dari rekening a.n. Nadia" class="w-full min-h-[44px] px-3 py-2 rounded-sm bg-light-surface border border-light-outline text-body-md text-light-on-surface">
            </label>
            <button type="submit" class="inline-flex items-center justify-center min-h-[48px] w-full px-5 py-3 rounded-sm bg-light-primary text-light-on-primary hover:bg-accent-hover transition-colors duration-state-change">
              <span data-design-text-token="label-lg" class="text-label-lg">Kirim Bukti ke Admin</span>
            </button>
          </form>
        </section>
      <?php endif; ?>

    </main>

    <!-- Footer Booking Reference -->
    <footer class="mt-auto bg-light-surface-variant border-t border-light-outline px-page-margin py-gutter-md flex items-center justify-between gap-gutter-sm">
      <span data-design-text-token="mono-md" class="font-mono text-mono-md text-light-on-surface tabular-nums"><?= e($booking['booking_code']) ?></span>
      <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant"><?= e(format_indo_date($booking['slot_date'], false)) ?> • <?= e(substr($booking['start_time'], 0, 5)) ?> WIB</span>
    </footer>

<?php require __DIR__ . '/includes/footer.php'; ?>
