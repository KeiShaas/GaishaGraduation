<?php
declare(strict_types=1);

/**
 * Header layout reusable.
 * Variabel opsional dari halaman pemanggil:
 * - $pageTitle (string)
 * - $layoutMode ('customer' | 'admin') default 'customer'
 * - $headerVariant ('brand' | 'back') default 'brand'
 * - $backUrl (string)
 * - $backLabel (string)
 * - $stepperStep (int|null) 1, 2, atau 3
 * - $activeNav (string) untuk sidebar admin/crew
 */

$pageTitle = $pageTitle ?? APP_NAME;
$layoutMode = $layoutMode ?? 'customer';
$headerVariant = $headerVariant ?? 'brand';
$backUrl = $backUrl ?? base_url('index.php');
$backLabel = $backLabel ?? 'Kembali';
$stepperStep = $stepperStep ?? null;
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script src="<?= e(base_url('assets/js/tailwind-config.js')) ?>"></script>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Instrument+Serif:ital@0;1&family=Spline+Sans+Mono:wght@500;600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/app.css')) ?>">
</head>
<body class="bg-light-surface text-light-on-surface font-body antialiased">

<?php if ($layoutMode === 'customer'): ?>
  <div class="min-h-screen max-w-md mx-auto flex flex-col bg-light-surface border-x border-light-outline">

    <?php if ($headerVariant === 'brand'): ?>
      <!-- Top App Header -->
      <header class="sticky top-0 z-20 bg-light-surface border-b border-light-outline px-page-margin h-14 flex items-center justify-between gap-4">
        <a href="<?= e(base_url('index.php')) ?>" class="flex items-baseline gap-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong">
          <span data-design-text-token="headline-md" class="font-display text-headline-md text-light-on-surface">Gaisha</span>
          <span data-design-text-token="label-sm" class="font-label text-label-sm uppercase tracking-widest text-light-primary">Graduate</span>
        </a>
        <div class="flex items-center gap-2">
          <a href="<?= e(base_url('cek-booking.php')) ?>" class="inline-flex items-center justify-center min-h-[40px] px-3 py-1.5 rounded-sm border border-light-outline hover:border-light-outline-strong text-light-on-surface transition-colors duration-state-change ease-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong">
            <span data-design-text-token="label-sm" class="font-label text-label-sm">Cek Booking</span>
          </a>
          <a href="<?= e(base_url('login.php')) ?>" title="Masuk Staff / Admin" aria-label="Masuk Staff atau Admin" class="inline-flex items-center justify-center w-10 h-10 rounded-sm border border-light-outline hover:border-light-outline-strong text-light-on-surface-variant hover:text-light-on-surface transition-colors duration-state-change">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">admin_panel_settings</span>
          </a>
        </div>
      </header>
    <?php else: ?>
      <!-- Contextual Task-Flow Header -->
      <header class="sticky top-0 z-20 bg-light-surface border-b border-light-outline px-page-margin h-14 flex items-center justify-between gap-gutter-md">
        <a href="<?= e($backUrl) ?>" aria-label="<?= e($backLabel) ?>" class="inline-flex items-center justify-center w-10 h-10 -ml-2 rounded-sm text-light-on-surface hover:bg-light-surface-variant focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span>
        </a>
        <span data-design-text-token="title-md" class="font-title text-title-md text-light-on-surface truncate"><?= e($pageTitle) ?></span>
        <span class="w-8" aria-hidden="true"></span>
      </header>
    <?php endif; ?>

    <?php if ($stepperStep !== null): ?>
      <!-- Booking Progress Stepper -->
      <nav aria-label="Tahap pemesanan" class="bg-light-surface-variant border-b border-light-outline px-page-margin py-gutter-md">
        <ol class="grid grid-cols-3 gap-gutter-sm items-center">
          <li class="flex items-center gap-1.5 <?= $stepperStep === 1 ? 'text-light-on-surface' : 'text-light-on-surface-variant' ?>" <?= $stepperStep === 1 ? 'aria-current="step"' : '' ?>>
            <?php if ($stepperStep > 1): ?>
              <span class="material-symbols-outlined text-[16px] text-success" aria-hidden="true">check_circle</span>
            <?php else: ?>
              <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-light-primary text-light-on-primary font-mono text-[10px]">1</span>
            <?php endif; ?>
            <span data-design-text-token="label-sm" class="font-label text-label-sm">1. Paket</span>
          </li>
          <li class="flex items-center gap-1.5 <?= $stepperStep === 2 ? 'text-light-on-surface' : ($stepperStep > 2 ? 'text-light-on-surface-variant' : 'text-light-muted') ?>" <?= $stepperStep === 2 ? 'aria-current="step"' : '' ?>>
            <?php if ($stepperStep > 2): ?>
              <span class="material-symbols-outlined text-[16px] text-success" aria-hidden="true">check_circle</span>
            <?php elseif ($stepperStep === 2): ?>
              <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-light-primary text-light-on-primary font-mono text-[10px]">2</span>
            <?php endif; ?>
            <span data-design-text-token="label-sm" class="font-label text-label-sm">2. Jadwal</span>
          </li>
          <li class="flex items-center gap-1.5 justify-end <?= $stepperStep === 3 ? 'text-light-on-surface' : 'text-light-muted' ?>" <?= $stepperStep === 3 ? 'aria-current="step"' : '' ?>>
            <?php if ($stepperStep === 3): ?>
              <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-light-primary text-light-on-primary font-mono text-[10px]">3</span>
            <?php endif; ?>
            <span data-design-text-token="label-sm" class="font-label text-label-sm">3. Bayar</span>
          </li>
        </ol>
      </nav>
    <?php endif; ?>

    <?php if ($flash): ?>
      <div class="mx-page-margin mt-gutter-lg p-gutter-md rounded-sm border <?= $flash['type'] === 'error' ? 'bg-error-container border-error text-on-error-container' : 'bg-success-container border-success text-on-success-container' ?> flex items-start gap-gutter-sm" role="alert">
        <span class="material-symbols-outlined text-[18px] shrink-0 mt-0.5" aria-hidden="true"><?= $flash['type'] === 'error' ? 'error' : 'check_circle' ?></span>
        <p class="font-label text-label-sm"><?= e($flash['message']) ?></p>
      </div>
    <?php endif; ?>

<?php else: ?>
  <!-- Layout Panel Admin / Kru -->
  <div class="min-h-screen flex flex-col md:flex-row bg-light-surface-variant">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="flex-1 flex flex-col min-w-0">
      <header class="sticky top-0 z-20 bg-light-surface border-b border-light-outline px-4 md:px-6 h-14 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <button type="button" id="mobile-menu-btn" aria-label="Buka menu navigasi" class="md:hidden inline-flex items-center justify-center w-10 h-10 rounded-sm border border-light-outline text-light-on-surface">
            <span class="material-symbols-outlined text-[20px]">menu</span>
          </button>
          <h1 class="font-title text-title-md text-light-on-surface truncate"><?= e($pageTitle) ?></h1>
        </div>
        <div class="flex items-center gap-3">
          <?php $u = current_user(); ?>
          <?php if ($u): ?>
            <span class="hidden sm:inline font-label text-label-sm text-light-on-surface-variant">
              <?= e($u['name']) ?> (<span class="uppercase font-semibold text-light-primary"><?= e($u['role']) ?></span>)
            </span>
          <?php endif; ?>
          <a href="<?= e(base_url('index.php')) ?>" class="inline-flex items-center gap-1 min-h-[36px] px-3 py-1 rounded-sm border border-light-outline hover:border-light-outline-strong font-label text-label-sm text-light-on-surface">
            <span class="material-symbols-outlined text-[16px]">open_in_new</span>
            <span class="hidden sm:inline">Lihat Situs</span>
          </a>
        </div>
      </header>
      <main class="flex-1 p-4 md:p-6 max-w-6xl w-full mx-auto flex flex-col gap-6">
        <?php if ($flash): ?>
          <div class="p-gutter-md rounded-sm border <?= $flash['type'] === 'error' ? 'bg-error-container border-error text-on-error-container' : 'bg-success-container border-success text-on-success-container' ?> flex items-start gap-gutter-sm" role="alert">
            <span class="material-symbols-outlined text-[18px] shrink-0 mt-0.5"><?= $flash['type'] === 'error' ? 'error' : 'check_circle' ?></span>
            <p class="font-label text-label-sm"><?= e($flash['message']) ?></p>
          </div>
        <?php endif; ?>
<?php endif; ?>
