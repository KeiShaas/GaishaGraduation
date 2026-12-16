<?php
declare(strict_types=1);

$layoutMode = $layoutMode ?? 'customer';
$extraScripts = $extraScripts ?? [];
?>
<?php if ($layoutMode === 'customer'): ?>
  </div><!-- /.max-w-md -->
<?php else: ?>
      </main>
    </div>
  </div>
  <script>
    (function () {
      const btn = document.getElementById('mobile-menu-btn');
      const closeBtn = document.getElementById('mobile-menu-close');
      const sidebar = document.getElementById('admin-sidebar');
      if (btn && sidebar) {
        btn.addEventListener('click', function () {
          sidebar.classList.toggle('hidden');
          sidebar.classList.toggle('fixed');
          sidebar.classList.toggle('inset-y-0');
          sidebar.classList.toggle('left-0');
          sidebar.classList.toggle('z-40');
          sidebar.classList.toggle('w-64');
          sidebar.classList.toggle('flex');
          sidebar.classList.toggle('flex-col');
        });
      }
      if (closeBtn && sidebar) {
        closeBtn.addEventListener('click', function () {
          sidebar.classList.add('hidden');
          sidebar.classList.remove('fixed', 'inset-y-0', 'left-0', 'z-40', 'flex');
        });
      }
    })();
  </script>
<?php endif; ?>

<?php foreach ($extraScripts as $scriptPath): ?>
  <script src="<?= e(base_url($scriptPath)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
