<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_db();

// Proses pilih paket & add-on -> simpan draft ke session dan arahkan ke pilih jadwal
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $packageId = (int)($_POST['package_id'] ?? 0);
    $addonIds = array_map('intval', $_POST['addon_ids'] ?? []);

    $stmt = $pdo->prepare('SELECT * FROM packages WHERE id = :id AND is_active = 1 LIMIT 1');
    $stmt->execute(['id' => $packageId]);
    $pkg = $stmt->fetch();

    if (!$pkg) {
        set_flash('error', 'Paket yang dipilih tidak valid atau sudah tidak aktif.');
        redirect('index.php');
    }

    $_SESSION['booking_draft'] = [
        'package_id' => (int)$pkg['id'],
        'addon_ids' => $addonIds,
    ];
    redirect('schedule.php');
}

// Ambil paket rekomendasi utama & daftar add-on aktif
$recommendedPkg = $pdo->query('SELECT * FROM packages WHERE is_active = 1 ORDER BY is_recommended DESC, id ASC LIMIT 1')->fetch();
$allPackages = $pdo->query('SELECT * FROM packages WHERE is_active = 1 ORDER BY base_price ASC')->fetchAll();
$addons = $pdo->query('SELECT * FROM addons WHERE is_active = 1 ORDER BY id ASC')->fetchAll();

if (!$recommendedPkg) {
    die('Belum ada paket aktif di database.');
}

$basePrice = (int)$recommendedPkg['base_price'];
$dpPrice = (int)round($basePrice * DP_PERCENTAGE);

$pageTitle = 'AI Consultation & Package Recommender';
$layoutMode = 'customer';
$headerVariant = 'brand';
$extraScripts = ['assets/js/consultation.js'];

require __DIR__ . '/includes/header.php';
?>

    <!-- Main Consultation Stream -->
    <main id="top" class="flex-1 flex flex-col gap-gutter-xl px-page-margin py-gutter-xl">

      <!-- Editorial Intro -->
      <section aria-labelledby="hero-title" class="flex flex-col gap-gutter-sm border-b border-light-outline pb-gutter-lg">
        <h1 id="hero-title" data-component-id="typography-display" data-component-type="typography" data-component-variant="display" data-design-text-token="display-lg-mobile" class="font-display text-display-lg-mobile text-light-on-surface text-balance">Konsultasi Paket Wisuda dalam 2 Menit</h1>
        <p data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant text-pretty">
          Sebutkan kampus, jumlah pendamping, dan kebutuhan foto atau video untuk mendapat rekomendasi resmi Gaisha.
        </p>
      </section>

      <!-- Conversation Thread -->
      <section aria-label="Percakapan Konsultasi AI" id="chat-stream" class="flex flex-col gap-gutter-lg">

        <!-- AI Greeting -->
        <div class="flex flex-col gap-gutter-xs max-w-[90%]">
          <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">Asisten Paket Gaisha</span>
          <div class="bg-light-surface-variant border border-light-outline rounded-md p-gutter-lg">
            <p data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface text-pretty">
              Halo! Wisuda di kampus mana dan tanggal berapa? Beri tahu juga apakah Anda butuh sesi foto saja atau sekaligus video cinematic.
            </p>
          </div>
        </div>

        <!-- User Message -->
        <div class="flex flex-col items-end gap-gutter-xs self-end max-w-[85%]">
          <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">Anda</span>
          <div class="bg-light-secondary text-light-on-secondary rounded-md p-gutter-lg">
            <p data-design-text-token="body-md" class="font-body text-body-md text-pretty">
              Wisuda UGM di Balairung sesi pagi, sama pasangan dan keluarga. Mau foto + video cinematic.
            </p>
          </div>
        </div>

        <!-- AI Recommendation Card -->
        <div class="flex flex-col gap-gutter-xs">
          <div class="flex items-center justify-between">
            <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">Rekomendasi Resmi Pricelist</span>
            <span data-component-id="badge-success" data-component-type="badge" data-component-variant="success" role="status" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-success-container text-on-success-container border border-success">
              <span class="material-symbols-outlined text-[14px]" aria-hidden="true">check_circle</span>
              <span data-design-text-token="label-sm" class="font-label text-label-sm">Paling Sesuai</span>
            </span>
          </div>

          <!-- COMPONENT: card-action -->
          <form method="POST" action="<?= e(base_url('index.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" id="selected-package-id" name="package_id" value="<?= (int)$recommendedPkg['id'] ?>">
            <input type="hidden" id="selected-package-price" value="<?= $basePrice ?>">

            <article data-component-id="card-action" data-component-type="card" data-component-variant="action" class="w-full bg-light-surface border border-light-outline-strong rounded-md overflow-hidden">
              <img src="<?= e(base_url($recommendedPkg['preview_image'])) ?>" alt="Potret wisudawan di depan pilar bangunan kampus Yogyakarta pada pagi hari" class="w-full h-40 object-cover rounded-none border-b border-light-outline">

              <div class="p-gutter-lg flex flex-col gap-gutter-lg">
                <header class="flex items-start justify-between gap-gutter-md">
                  <div class="flex flex-col gap-gutter-xs">
                    <h2 id="pkg-name" data-design-text-token="title-md" class="font-title text-title-md text-light-on-surface"><?= e($recommendedPkg['name']) ?></h2>
                    <p id="pkg-spec" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant"><?= e($recommendedPkg['summary_spec']) ?></p>
                  </div>
                  <span id="total-price-display" data-design-text-token="mono-md" class="font-mono text-mono-md text-light-on-surface tabular-nums whitespace-nowrap"><?= e(format_rupiah($basePrice)) ?></span>
                </header>

                <!-- Crew & Specs -->
                <div class="grid grid-cols-2 gap-gutter-sm bg-light-surface-variant border border-light-outline rounded-sm p-gutter-md">
                  <div class="flex items-center gap-gutter-sm">
                    <span class="material-symbols-outlined text-[18px] text-light-on-surface" aria-hidden="true">photo_camera</span>
                    <span id="pkg-photographers" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface"><?= (int)$recommendedPkg['photographers_count'] ?> Fotografer</span>
                  </div>
                  <div class="flex items-center gap-gutter-sm">
                    <span class="material-symbols-outlined text-[18px] text-light-on-surface" aria-hidden="true">videocam</span>
                    <span id="pkg-videographers" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface"><?= (int)$recommendedPkg['videographers_count'] > 0 ? (int)$recommendedPkg['videographers_count'] . ' Videografer' : 'Tanpa Videografer' ?></span>
                  </div>
                  <div class="flex items-center gap-gutter-sm col-span-2">
                    <span class="material-symbols-outlined text-[18px] text-light-on-surface" aria-hidden="true">location_on</span>
                    <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Area Balairung UGM (Tanpa Biaya Transport)</span>
                  </div>
                </div>

                <!-- Optional Add-ons -->
                <div class="flex flex-col gap-gutter-sm">
                  <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">Tambah Add-on (Opsional)</span>
                  <div class="flex flex-col gap-gutter-sm">
                    <?php foreach ($addons as $addon): ?>
                      <label class="flex items-center justify-between gap-gutter-sm min-h-[48px] px-3 py-2 rounded-sm border border-light-outline hover:border-light-outline-strong cursor-pointer transition-colors duration-state-change">
                        <span class="flex items-center gap-gutter-sm">
                          <input type="checkbox" name="addon_ids[]" value="<?= (int)$addon['id'] ?>" class="addon-toggle w-4 h-4 rounded-sm border-light-outline-strong text-light-primary focus:ring-light-outline-strong" data-price="<?= (int)$addon['price'] ?>">
                          <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface"><?= e($addon['name']) ?></span>
                        </span>
                        <span data-design-text-token="mono-md" class="font-mono text-mono-md text-light-on-surface-variant tabular-nums">+<?= e(format_rupiah((int)$addon['price'])) ?></span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                </div>

                <!-- Mandatory Terms Notice (FR-04) -->
                <div class="bg-accent-container border border-accent rounded-sm p-gutter-md flex items-start gap-gutter-sm">
                  <span class="material-symbols-outlined text-[18px] text-on-accent-container shrink-0 mt-0.5" aria-hidden="true">info</span>
                  <p data-design-text-token="label-sm" class="font-label text-label-sm text-on-accent-container text-pretty">
                    DP 50% (<span id="dp-price-display" class="font-mono tabular-nums font-semibold"><?= e(format_rupiah($dpPrice)) ?></span>) bersifat non-refundable. Pelunasan maks hari-H, reschedule maks H-3.
                  </p>
                </div>

                <!-- Primary Action -->
                <footer class="pt-gutter-sm border-t border-light-outline">
                  <button data-component-id="button-primary" data-component-type="button" data-component-variant="primary" type="submit" class="inline-flex items-center justify-center gap-2 min-h-[48px] w-full px-6 py-3 rounded-sm bg-light-primary text-light-on-primary hover:bg-accent-hover active:scale-[0.99] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong transition-colors duration-state-change ease-state-change">
                    <span data-design-text-token="label-lg" class="text-label-lg">Lanjut Booking Paket Ini</span>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                  </button>
                </footer>
              </div>
            </article>
          </form>
        </div>

        <!-- Quick-Reply Chips -->
        <div class="flex flex-wrap gap-gutter-sm" role="group" aria-label="Pertanyaan lanjutan cepat">
          <button type="button" class="quick-chip min-h-[40px] px-3.5 py-2 rounded-full bg-light-surface border border-light-outline hover:border-light-outline-strong text-light-on-surface transition-colors duration-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong">
            <span data-design-text-token="label-sm" class="font-label text-label-sm">Bandingkan Photo Only</span>
          </button>
          <button type="button" class="quick-chip min-h-[40px] px-3.5 py-2 rounded-full bg-light-surface border border-light-outline hover:border-light-outline-strong text-light-on-surface transition-colors duration-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong">
            <span data-design-text-token="label-sm" class="font-label text-label-sm">Jika lokasi luar kampus?</span>
          </button>
          <button type="button" class="quick-chip min-h-[40px] px-3.5 py-2 rounded-full bg-light-surface border border-light-outline hover:border-light-outline-strong text-light-on-surface transition-colors duration-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong">
            <span data-design-text-token="label-sm" class="font-label text-label-sm">Paket keluarga besar eksklusif</span>
          </button>
        </div>

      </section>
    </main>

    <!-- Sticky Bottom Chat Input Bar -->
    <footer class="sticky bottom-0 z-20 bg-light-surface border-t border-light-outline p-gutter-md">
      <form id="chat-form" data-endpoint="<?= e(base_url('api/consult.php')) ?>" data-csrf="<?= e(csrf_token()) ?>" class="flex items-center gap-gutter-sm">
        <label for="chat-input" class="sr-only">Tulis pertanyaan paket wisuda</label>
        <input id="chat-input" type="text" placeholder="Tanya durasi, spot foto, atau add-on..." class="flex-1 min-h-[48px] px-3.5 py-2.5 rounded-sm bg-light-surface-variant border border-light-outline text-body-md text-light-on-surface placeholder:text-light-muted focus:bg-light-surface focus:border-light-outline-strong focus:ring-0 focus:outline-none">
        <button data-component-id="button-icon" data-component-type="button" data-component-variant="icon" type="submit" aria-label="Kirim pesan konsultasi" class="inline-flex items-center justify-center w-12 h-12 shrink-0 rounded-sm bg-light-secondary text-light-on-secondary hover:bg-light-on-surface-variant focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong transition-colors duration-state-change ease-state-change">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">send</span>
        </button>
      </form>
    </footer>

<?php require __DIR__ . '/includes/footer.php'; ?>
