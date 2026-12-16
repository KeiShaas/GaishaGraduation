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

    if ($action === 'save_package') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $slug = trim((string)($_POST['slug'] ?? ''));
        $spec = trim((string)($_POST['summary_spec'] ?? ''));
        $price = max(0, (int)($_POST['base_price'] ?? 0));
        $duration = max(30, (int)($_POST['duration_minutes'] ?? 90));
        $photos = max(1, (int)($_POST['edited_photos_count'] ?? 40));
        $video = max(0, (int)($_POST['video_duration_sec'] ?? 60));
        $photog = max(1, (int)($_POST['photographers_count'] ?? 1));
        $videog = max(0, (int)($_POST['videographers_count'] ?? 0));
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '' || $slug === '' || $price <= 0) {
            set_flash('error', 'Nama, slug, dan harga paket wajib diisi dengan benar.');
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE packages SET slug=:slug, name=:name, summary_spec=:spec, base_price=:price, duration_minutes=:dur, edited_photos_count=:ph, video_duration_sec=:vid, photographers_count=:pg, videographers_count=:vg, is_active=:act WHERE id=:id');
                $stmt->execute([
                    'slug' => $slug, 'name' => $name, 'spec' => $spec, 'price' => $price,
                    'dur' => $duration, 'ph' => $photos, 'vid' => $video,
                    'pg' => $photog, 'vg' => $videog, 'act' => $isActive, 'id' => $id,
                ]);
                set_flash('success', 'Paket berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO packages (slug, name, summary_spec, base_price, duration_minutes, edited_photos_count, video_duration_sec, photographers_count, videographers_count, is_active) VALUES (:slug, :name, :spec, :price, :dur, :ph, :vid, :pg, :vg, :act)');
                $stmt->execute([
                    'slug' => $slug, 'name' => $name, 'spec' => $spec, 'price' => $price,
                    'dur' => $duration, 'ph' => $photos, 'vid' => $video,
                    'pg' => $photog, 'vg' => $videog, 'act' => $isActive,
                ]);
                set_flash('success', 'Paket baru berhasil ditambahkan.');
            }
        }
        redirect('modules/admin/packages.php');
    }

    if ($action === 'save_addon') {
        $name = trim((string)($_POST['addon_name'] ?? ''));
        $price = max(0, (int)($_POST['addon_price'] ?? 0));
        if ($name !== '' && $price > 0) {
            $pdo->prepare('INSERT INTO addons (name, price, is_active) VALUES (:n, :p, 1)')->execute(['n' => $name, 'p' => $price]);
            set_flash('success', 'Add-on baru berhasil ditambahkan.');
        } else {
            set_flash('error', 'Nama dan harga add-on wajib diisi.');
        }
        redirect('modules/admin/packages.php');
    }

    if ($action === 'toggle_addon') {
        $aid = (int)($_POST['addon_id'] ?? 0);
        $pdo->prepare('UPDATE addons SET is_active = 1 - is_active WHERE id = :id')->execute(['id' => $aid]);
        set_flash('success', 'Status add-on diperbarui.');
        redirect('modules/admin/packages.php');
    }
}

$packages = $pdo->query('SELECT * FROM packages ORDER BY id ASC')->fetchAll();
$addons = $pdo->query('SELECT * FROM addons ORDER BY id ASC')->fetchAll();

$pageTitle = 'Manajemen Paket & Add-on';
$layoutMode = 'admin';
$activeNav = 'packages';

require dirname(__DIR__, 2) . '/includes/header.php';
?>

<section class="bg-light-surface border border-light-outline rounded-md p-5 flex flex-col gap-4">
  <h2 class="font-title text-title-md text-light-on-surface">Tambah Paket Baru</h2>
  <form method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_package">
    <input type="text" name="name" required placeholder="Nama Paket" class="min-h-[42px] px-3 py-2 rounded-sm border border-light-outline text-body-md">
    <input type="text" name="slug" required placeholder="slug-paket" class="min-h-[42px] px-3 py-2 rounded-sm border border-light-outline font-mono text-label-sm">
    <input type="text" name="summary_spec" required placeholder="90 Menit • 40 Foto • Video" class="min-h-[42px] px-3 py-2 rounded-sm border border-light-outline text-body-md">
    <input type="number" name="base_price" required min="50000" step="10000" placeholder="Harga (Rp)" class="min-h-[42px] px-3 py-2 rounded-sm border border-light-outline font-mono text-body-md">
    <input type="number" name="duration_minutes" value="90" min="30" placeholder="Durasi (menit)" class="min-h-[42px] px-3 py-2 rounded-sm border border-light-outline text-body-md">
    <input type="number" name="edited_photos_count" value="40" min="1" placeholder="Jml Foto Edit" class="min-h-[42px] px-3 py-2 rounded-sm border border-light-outline text-body-md">
    <input type="number" name="photographers_count" value="1" min="1" placeholder="Jml Fotografer" class="min-h-[42px] px-3 py-2 rounded-sm border border-light-outline text-body-md">
    <div class="flex items-center gap-3">
      <label class="flex items-center gap-2 font-label text-label-sm"><input type="checkbox" name="is_active" checked> Aktif</label>
      <button type="submit" class="flex-1 min-h-[42px] px-4 py-2 rounded-sm bg-light-primary text-light-on-primary font-label text-label-lg">Tambah Paket</button>
    </div>
  </form>
</section>

<section class="bg-light-surface border border-light-outline rounded-md overflow-hidden">
  <div class="px-5 py-4 border-b border-light-outline">
    <h2 class="font-title text-title-md text-light-on-surface">Daftar Paket Resmi</h2>
  </div>
  <div class="divide-y divide-light-outline">
    <?php foreach ($packages as $p): ?>
      <form method="POST" class="p-4 grid grid-cols-1 md:grid-cols-6 gap-3 items-center">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_package">
        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
        <input type="hidden" name="slug" value="<?= e($p['slug']) ?>">
        <input type="hidden" name="duration_minutes" value="<?= (int)$p['duration_minutes'] ?>">
        <input type="hidden" name="edited_photos_count" value="<?= (int)$p['edited_photos_count'] ?>">
        <input type="hidden" name="video_duration_sec" value="<?= (int)$p['video_duration_sec'] ?>">
        <input type="hidden" name="photographers_count" value="<?= (int)$p['photographers_count'] ?>">
        <input type="hidden" name="videographers_count" value="<?= (int)$p['videographers_count'] ?>">
        <input type="text" name="name" value="<?= e($p['name']) ?>" class="md:col-span-2 min-h-[38px] px-3 py-1.5 rounded-sm border border-light-outline text-body-md">
        <input type="text" name="summary_spec" value="<?= e($p['summary_spec']) ?>" class="md:col-span-2 min-h-[38px] px-3 py-1.5 rounded-sm border border-light-outline text-label-sm">
        <input type="number" name="base_price" value="<?= (int)$p['base_price'] ?>" class="min-h-[38px] px-3 py-1.5 rounded-sm border border-light-outline font-mono text-label-sm">
        <div class="flex items-center gap-2">
          <label class="flex items-center gap-1 font-label text-label-sm"><input type="checkbox" name="is_active" <?= (int)$p['is_active'] === 1 ? 'checked' : '' ?>> Aktif</label>
          <button type="submit" class="min-h-[38px] px-3 py-1.5 rounded-sm bg-light-secondary text-light-on-secondary font-label text-label-sm">Simpan</button>
        </div>
      </form>
    <?php endforeach; ?>
  </div>
</section>

<section class="bg-light-surface border border-light-outline rounded-md p-5 flex flex-col gap-4">
  <h2 class="font-title text-title-md text-light-on-surface">Daftar Add-on</h2>
  <form method="POST" class="flex flex-col sm:flex-row gap-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_addon">
    <input type="text" name="addon_name" required placeholder="Nama Add-on baru" class="flex-1 min-h-[42px] px-3 py-2 rounded-sm border border-light-outline text-body-md">
    <input type="number" name="addon_price" required min="10000" step="5000" placeholder="Harga (Rp)" class="w-44 min-h-[42px] px-3 py-2 rounded-sm border border-light-outline font-mono text-body-md">
    <button type="submit" class="min-h-[42px] px-5 py-2 rounded-sm bg-light-primary text-light-on-primary font-label text-label-lg">Tambah Add-on</button>
  </form>

  <div class="divide-y divide-light-outline border-t border-light-outline">
    <?php foreach ($addons as $ad): ?>
      <div class="py-3 flex items-center justify-between gap-4">
        <div>
          <span class="font-body text-body-md font-medium"><?= e($ad['name']) ?></span>
          <span class="ml-2 font-mono text-label-sm text-light-on-surface-variant"><?= e(format_rupiah((int)$ad['price'])) ?></span>
        </div>
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="toggle_addon">
          <input type="hidden" name="addon_id" value="<?= (int)$ad['id'] ?>">
          <button type="submit" class="px-3 py-1 rounded-sm border border-light-outline font-label text-label-sm <?= (int)$ad['is_active'] === 1 ? 'bg-success-container text-on-success-container border-success' : 'bg-light-surface-variant text-light-muted' ?>">
            <?= (int)$ad['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
          </button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
