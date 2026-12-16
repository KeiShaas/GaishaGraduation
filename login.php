<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    $u = current_user();
    if ($u['role'] === 'admin') {
        redirect('modules/admin/dashboard.php');
    } elseif ($u['role'] === 'crew') {
        redirect('modules/crew/schedule.php');
    }
    redirect('index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Email dan kata sandi wajib diisi.';
    } else {
        $pdo = get_db();
        $user = attempt_login($pdo, $email, $password);
        if ($user) {
            if ($user['role'] === 'admin') {
                redirect('modules/admin/dashboard.php');
            } elseif ($user['role'] === 'crew') {
                redirect('modules/crew/schedule.php');
            }
            redirect('index.php');
        } else {
            $error = 'Email atau kata sandi salah.';
        }
    }
}

$pageTitle = 'Masuk Staff & Admin';
$layoutMode = 'customer';
$headerVariant = 'back';
$backUrl = base_url('index.php');
$backLabel = 'Kembali ke beranda';

require __DIR__ . '/includes/header.php';
?>
<main class="flex-1 flex flex-col gap-gutter-xl px-page-margin py-gutter-xl">
  <section class="flex flex-col gap-gutter-sm border-b border-light-outline pb-gutter-lg">
    <h1 class="font-display text-display-lg-mobile text-light-on-surface">Masuk Panel Operasional</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">
      Gunakan akun Admin atau Kru Gaisha Graduate untuk mengelola jadwal, booking, dan verifikasi pembayaran.
    </p>
  </section>

  <?php if ($error !== ''): ?>
    <div class="bg-error-container border border-error rounded-sm p-gutter-md text-on-error-container font-label text-label-sm" role="alert">
      <?= e($error) ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="<?= e(base_url('login.php')) ?>" class="flex flex-col gap-gutter-md">
    <?= csrf_field() ?>
    <label class="flex flex-col gap-1.5">
      <span class="font-label text-label-lg text-light-on-surface">Email</span>
      <input type="email" name="email" value="<?= e($email) ?>" required placeholder="admin@gaisha.id" class="w-full min-h-[48px] px-3.5 py-2.5 rounded-sm bg-light-surface border border-light-outline text-body-md text-light-on-surface focus:border-light-outline-strong focus:ring-0">
    </label>
    <label class="flex flex-col gap-1.5">
      <span class="font-label text-label-lg text-light-on-surface">Kata Sandi</span>
      <input type="password" name="password" required placeholder="••••••••" class="w-full min-h-[48px] px-3.5 py-2.5 rounded-sm bg-light-surface border border-light-outline text-body-md text-light-on-surface focus:border-light-outline-strong focus:ring-0">
    </label>
    <button type="submit" class="inline-flex items-center justify-center gap-2 min-h-[48px] w-full px-6 py-3 rounded-sm bg-light-primary text-light-on-primary hover:bg-accent-hover transition-colors">
      <span class="material-symbols-outlined text-[18px]">login</span>
      <span class="font-label text-label-lg">Masuk Sekarang</span>
    </button>
  </form>

  <div class="bg-light-surface-variant border border-light-outline rounded-md p-gutter-md flex flex-col gap-1.5">
    <span class="font-label text-label-sm font-semibold text-light-on-surface">Akun Demo Pengujian:</span>
    <span class="font-mono text-[12px] text-light-on-surface-variant">Admin: admin@gaisha.id / admin123</span>
    <span class="font-mono text-[12px] text-light-on-surface-variant">Kru: kru@gaisha.id / kru123</span>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
