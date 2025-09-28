<?php
require_once __DIR__ . '/../inc/auth.php';
$__user = current_user();
?>
  <?php if ($__user): ?>
      </div>
    </div>
  <?php endif; ?>
  </main>
  <footer class="border-t bg-white/80 dark:bg-slate-900/60 backdrop-blur supports-[backdrop-filter]:bg-white/70 dark:supports-[backdrop-filter]:bg-slate-900/60">
    <div class="max-w-6xl mx-auto px-4 py-6 text-sm text-slate-600 dark:text-slate-400 flex items-center justify-between">
      <span>© <?php echo date('Y'); ?> SwiftPay</span>
      <div class="flex items-center gap-4">
        <a href="<?= e(base_url('about.php')) ?>" class="hover:text-primary transition">About Us</a>
        <a href="<?= e(base_url('contact.php')) ?>" class="hover:text-primary transition">Contact Us</a>
        <span class="hidden md:inline">Built with Tailwind</span>
      </div>
    </div>
  </footer>
  <script src="https://unpkg.com/qrjs2@0.1.2/qrjs2.min.js"></script>
</body>
</html>
