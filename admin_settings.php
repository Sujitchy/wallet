<?php
require_once __DIR__ . '/inc/auth.php';
require_login();
$user = current_user();
// Super admin can edit; admin can view read-only
if (!is_admin_user($user)) { http_response_code(403); echo 'Forbidden'; exit; }
$readonly = !is_super_admin_user($user);
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/utils.php';
require_once __DIR__ . '/inc/csrf.php';
require_once __DIR__ . '/inc/settings.php';
require_once __DIR__ . '/partials/header.php';

$siteTitle = get_setting('site_title', $config['app']['name'] ?? 'SwiftPay');
$logoPath = get_setting('site_logo', '');
$maintenance = get_setting('maintenance_mode', '0') === '1';
$supportEmail = get_setting('support_email', '');
?>
<section class="max-w-4xl mx-auto px-4 py-8">
  <h1 class="text-2xl font-bold mb-6 flex items-center gap-2">
    Admin Settings
    <?php if ($readonly): ?>
      <span class="text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200">Read-only (admin)</span>
    <?php endif; ?>
  </h1>
  <form id="settingsForm" class="bg-white rounded-xl shadow p-5 space-y-6" method="post" action="api/admin_settings_save.php" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium mb-1">Site Title</label>
            <input type="text" name="site_title" value="<?= e($siteTitle) ?>" class="w-full border rounded px-3 py-2 <?= $readonly ? 'bg-slate-100 cursor-not-allowed' : '' ?>" <?= $readonly ? 'disabled' : '' ?> required>
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Support Email</label>
            <input type="email" name="support_email" value="<?= e($supportEmail) ?>" placeholder="support@example.com" class="w-full border rounded px-3 py-2 <?= $readonly ? 'bg-slate-100 cursor-not-allowed' : '' ?>" <?= $readonly ? 'disabled' : '' ?> autocomplete="email">
        <p class="text-xs text-slate-500 mt-1">Used for contact notifications. Leave blank to disable email notifications.</p>
      </div>
      <div class="md:col-span-2">
        <label class="block text-sm font-medium mb-2">Logo Upload (PNG/JPG/SVG)</label>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
          <div>
            <?php if ($logoPath): ?>
              <div class="flex items-center gap-3">
                <img src="<?= e(base_url('uploads/' . basename($logoPath))) ?>" class="h-12 object-contain" alt="logo">
                <span class="text-xs text-slate-500">Current logo</span>
              </div>
            <?php else: ?>
              <div class="h-12 w-12 rounded bg-slate-100 flex items-center justify-center text-xs text-slate-500">No logo</div>
            <?php endif; ?>
          </div>
          <div>
            <p class="text-xs text-slate-500 mt-1">Allowed types: PNG, JPG/JPEG, SVG. Max size: 1MB. Uploading a new file replaces the current logo (old logo is archived).</p>
            <p id="logoError" class="hidden text-xs mt-1 text-rose-600">Invalid file. Please choose PNG, JPG/JPEG, or SVG up to 1MB.</p>
          </div>
        </div>
      </div>
      <?php
        // Archived logos list
        $archiveDir = __DIR__ . '/uploads/archive';
        $archived = [];
        if (is_dir($archiveDir)) {
          foreach (scandir($archiveDir) as $f) {
            if ($f === '.' || $f === '..') continue;
            $p = $archiveDir . '/' . $f;
            if (is_file($p)) {
              $archived[] = [
                'name' => $f,
                'mtime' => filemtime($p) ?: 0,
                'size' => filesize($p) ?: 0,
              ];
            }
          }
        }
        if (!empty($archived)) {
          // sort newest first
          usort($archived, function($a,$b){ return $b['mtime'] <=> $a['mtime']; });
      ?>
      <div class="md:col-span-2">
        <div class="mt-2">
          <div class="flex items-center justify-between mb-2">
            <h2 class="text-sm font-semibold">Archived Logos</h2>
            <?php if (!$readonly): ?>
            <form method="post" action="api/admin_logo_cleanup.php" class="inline">
              <?= csrf_field() ?>
              <button class="px-3 py-1.5 text-xs rounded border border-rose-300 text-rose-700 hover:bg-rose-50" title="Delete archived files older than 60 days">Delete older than 60 days</button>
            </form>
            <?php endif; ?>
          </div>
          <div class="overflow-x-auto ring-1 ring-slate-200 rounded-xl">
            <table class="min-w-full text-sm">
              <thead class="bg-slate-50">
                <tr>
                  <th class="text-left px-3 py-2">File</th>
                  <th class="text-left px-3 py-2">Size</th>
                  <th class="text-left px-3 py-2">Archived At</th>
                  <th class="px-3 py-2 text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($archived as $item): ?>
                  <tr class="border-t">
                    <td class="px-3 py-2 align-top break-all"><?= e($item['name']) ?></td>
                    <td class="px-3 py-2 align-top"><?php
                        $sz = (int)$item['size'];
                        if ($sz > 1024*1024) { echo number_format($sz/(1024*1024), 2).' MB'; }
                        elseif ($sz > 1024) { echo number_format($sz/1024, 2).' KB'; }
                        else { echo $sz.' B'; }
                      ?></td>
                    <td class="px-3 py-2 align-top"><?= date('Y-m-d H:i:s', (int)$item['mtime']) ?></td>
                    <td class="px-3 py-2 align-top text-right">
                      <div class="flex gap-2 justify-end">
                        <?php if (!$readonly): ?>
                          <form method="post" action="api/admin_logo_restore.php" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="file" value="<?= e($item['name']) ?>">
                            <button class="px-3 py-1.5 text-xs rounded border border-sky-300 text-sky-700 hover:bg-sky-50">Restore</button>
                          </form>
                          <form method="post" action="api/admin_logo_delete.php" class="inline" onsubmit="return confirm('Delete this archived logo permanently?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="file" value="<?= e($item['name']) ?>">
                            <button class="px-3 py-1.5 text-xs rounded border border-rose-300 text-rose-700 hover:bg-rose-50">Delete</button>
                          </form>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <?php } ?>
      <div class="md:col-span-2">
        <div class="flex items-center gap-2">
          <input id="maintenance" type="checkbox" name="maintenance_mode" value="1" <?= $maintenance ? 'checked' : '' ?> class="w-4 h-4" <?= $readonly ? 'disabled' : '' ?>>
          <label for="maintenance" class="text-sm">Enable Maintenance Mode
            <?php if ($readonly): ?>
              <span class="ml-2 align-middle text-slate-400" title="Read-only for admins">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4"><path d="M12 1.5A4.5 4.5 0 0 0 7.5 6v3H7a2 2 0 0 0-2 2v7A2 2 0 0 0 7 20h10a2 2 0 0 0 2-2v-7a2 2 0 0 0-2-2h-.5V6A4.5 4.5 0 0 0 12 1.5Zm0 3A1.5 1.5 0 0 1 13.5 6v3h-3V6A1.5 1.5 0 0 1 12 4.5Z"/></svg>
              </span>
            <?php endif; ?>
          </label>
        </div>
      </div>
    </div>
    <?php if (!$readonly): ?>
      <div id="errorSummary" class="hidden mb-3 px-4 py-3 rounded border bg-rose-50 text-rose-700 border-rose-200 text-sm"></div>
      <div class="pt-2">
        <button class="px-4 py-2 bg-primary text-white rounded">Save Settings</button>
      </div>
    <?php else: ?>
      <div class="mt-2 text-xs text-slate-500">Read-only view. Only super admins can change settings.</div>
    <?php endif; ?>
  </form>
  <script>
    (function(){
      const form = document.getElementById('settingsForm');
      const email = form?.querySelector('input[name="support_email"]');
      const logo = document.getElementById('logoInput');
      const logoError = document.getElementById('logoError');

      function validateEmail(val){
        if (!val) return true; // optional
        // Simple RFC5322-inspired pattern for client-side hinting
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
        return re.test(val);
      }

      function validateLogoFile(file){
        if (!file) return true; // optional
        const max = 1024 * 1024; // 1MB
        const okSize = file.size <= max;
        const type = (file.type || '').toLowerCase();
        const okType = type === 'image/png' || type === 'image/jpeg' || type === 'image/svg+xml';
        return okSize && okType;
      }

      function updateLogoError(){
        if (!logo) return true;
        const file = logo.files && logo.files[0];
        const valid = validateLogoFile(file);
        if (logoError){ logoError.classList.toggle('hidden', valid); }
        return valid;
      }

      if (logo) {
        logo.addEventListener('change', updateLogoError);
      }

      if (form && <?= $readonly ? 'false' : 'true' ?>){
        form.addEventListener('submit', function(e){
          const errors = [];
          if (email && !validateEmail(email.value)) {
            errors.push('Please enter a valid Support Email (or leave it blank).');
          }
          if (!updateLogoError()) {
            errors.push('Logo must be PNG, JPG/JPEG, or SVG and not exceed 1MB.');
          }
          const summary = document.getElementById('errorSummary');
          if (summary){
            if (errors.length) {
              summary.innerHTML = '<ul class="list-disc pl-5">' + errors.map(x=>'<li>'+x+'</li>').join('') + '</ul>';
              summary.classList.remove('hidden');
            } else {
              summary.classList.add('hidden');
              summary.innerHTML = '';
            }
          }
          if (errors.length) {
            e.preventDefault();
            if (email && !validateEmail(email.value)) { email.focus(); }
          }
        });
      }
    })();
  </script>
</section>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
