<?php
declare(strict_types=1);

$user = current_user();
$role = $user['role'] ?? '';
$activeNav = $activeNav ?? '';

$navItems = [];
if ($role === 'admin') {
    $navItems = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'href' => base_url('modules/admin/dashboard.php')],
        ['key' => 'payments', 'label' => 'Verifikasi Bayar', 'icon' => 'verified', 'href' => base_url('modules/admin/payments.php')],
        ['key' => 'bookings', 'label' => 'Data Booking', 'icon' => 'receipt_long', 'href' => base_url('modules/admin/bookings.php')],
        ['key' => 'packages', 'label' => 'Paket & Add-on', 'icon' => 'photo_camera', 'href' => base_url('modules/admin/packages.php')],
        ['key' => 'slots', 'label' => 'Jadwal & Kru', 'icon' => 'calendar_month', 'href' => base_url('modules/admin/slots.php')],
    ];
} elseif ($role === 'crew') {
    $navItems = [
        ['key' => 'crew_schedule', 'label' => 'Jadwal Sesi Kru', 'icon' => 'event_available', 'href' => base_url('modules/crew/schedule.php')],
    ];
}
?>
<aside id="admin-sidebar" class="hidden md:flex md:w-64 md:flex-col bg-light-surface border-r border-light-outline shrink-0">
  <div class="h-14 px-5 border-b border-light-outline flex items-center justify-between">
    <a href="<?= e(base_url($role === 'admin' ? 'modules/admin/dashboard.php' : 'modules/crew/schedule.php')) ?>" class="flex items-baseline gap-2">
      <span class="font-display text-headline-md text-light-on-surface">Gaisha</span>
      <span class="font-label text-label-sm uppercase tracking-widest text-light-primary">Graduate</span>
    </a>
    <button type="button" id="mobile-menu-close" aria-label="Tutup menu" class="md:hidden text-light-on-surface">
      <span class="material-symbols-outlined text-[20px]">close</span>
    </button>
  </div>
  <nav class="flex-1 p-3 flex flex-col gap-1" aria-label="Navigasi Panel">
    <?php foreach ($navItems as $item): ?>
      <?php $isActive = ($activeNav === $item['key']); ?>
      <a href="<?= e($item['href']) ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-sm font-label text-label-lg transition-colors duration-state-change <?= $isActive ? 'bg-light-secondary text-light-on-secondary' : 'text-light-on-surface hover:bg-light-surface-variant' ?>">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true"><?= e($item['icon']) ?></span>
        <span><?= e($item['label']) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="p-3 border-t border-light-outline">
    <a href="<?= e(base_url('logout.php')) ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-sm font-label text-label-lg text-error hover:bg-error-container transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">logout</span>
      <span>Keluar</span>
    </a>
  </div>
</aside>
