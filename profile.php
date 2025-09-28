<?php
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/csrf.php';
require_login();
$user = current_user();
require_once __DIR__ . '/partials/header.php';
?>
<section class="max-w-3xl mx-auto px-4 py-8">
  <div class="bg-white rounded-xl shadow p-6">
    <h2 class="text-2xl font-bold mb-4">Profile</h2>
    <div class="flex items-start gap-6 flex-col md:flex-row">
      <div>
        <div class="w-24 h-24 rounded-full overflow-hidden bg-slate-200">
          <?php if (!empty($user['profile_image'])): ?>
            <img src="<?= e(base_url('uploads/' . basename($user['profile_image']))) ?>" class="w-full h-full object-cover" />
          <?php else: ?>
            <div class="w-full h-full flex items-center justify-center text-slate-500">No Image</div>
          <?php endif; ?>
        </div>
        <form class="mt-3" id="avatarForm" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input id="avatarInput" type="file" name="avatar" accept="image/*" class="block text-sm" required>
          <div id="cropperWrap" class="mt-3 hidden">
            <div class="text-sm text-slate-600 mb-2">Adjust crop</div>
            <div class="w-64 h-64 bg-slate-100 overflow-hidden">
              <img id="cropperImg" class="max-w-full" />
            </div>
          </div>
          <button id="uploadBtn" class="mt-2 px-4 py-2 bg-primary text-white rounded">Upload</button>
        </form>
        <div id="avatarMsg" class="text-sm mt-2"></div>
      </div>
      <div class="flex-1 w-full">
        <form id="nameForm" class="bg-slate-50 rounded p-4">
          <?= csrf_field() ?>
          <label class="block text-sm font-medium">Name</label>
          <input name="name" value="<?= e($user['name']) ?>" class="mt-1 w-full border rounded px-3 py-2">
          <button class="mt-3 px-4 py-2 bg-primary text-white rounded">Save</button>
        </form>
        <div id="nameMsg" class="text-sm mt-2"></div>

        <form id="passForm" class="bg-slate-50 rounded p-4 mt-6">
          <?= csrf_field() ?>
          <label class="block text-sm font-medium">Current Password</label>
          <input type="password" name="current" class="mt-1 w-full border rounded px-3 py-2">
          <label class="block text-sm font-medium mt-3">New Password</label>
          <input type="password" name="new" class="mt-1 w-full border rounded px-3 py-2">
          <label class="block text-sm font-medium mt-3">Confirm New Password</label>
          <input type="password" name="confirm" class="mt-1 w-full border rounded px-3 py-2">
          <button class="mt-3 px-4 py-2 bg-primary text-white rounded">Change Password</button>
        </form>
        <div id="passMsg" class="text-sm mt-2"></div>
      </div>
    </div>
  </div>
</section>
<link rel="stylesheet" href="https://unpkg.com/cropperjs@1.6.2/dist/cropper.min.css" />
<script src="https://unpkg.com/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script>
  const CSRF = "<?= e(csrf_token()) ?>";
  // Cropper setup
  let cropper = null;
  const inputEl = document.getElementById('avatarInput');
  const cropWrap = document.getElementById('cropperWrap');
  const cropImg = document.getElementById('cropperImg');
  inputEl.addEventListener('change', (e)=>{
    const file = e.target.files && e.target.files[0];
    if (!file) return;
    const url = URL.createObjectURL(file);
    cropImg.src = url;
    cropWrap.classList.remove('hidden');
    if (cropper) { cropper.destroy(); }
    cropper = new Cropper(cropImg, { aspectRatio: 1, viewMode: 1 });
  });
  // Name update
  document.getElementById('nameForm').addEventListener('submit', async (e)=>{
    e.preventDefault();
    const fd = new FormData(e.target);
    fd.append('action','name');
    const res = await fetch('api/profile.php', { method:'POST', body: fd });
    const data = await res.json();
    document.getElementById('nameMsg').textContent = data.message;
  });
  // Password change
  document.getElementById('passForm').addEventListener('submit', async (e)=>{
    e.preventDefault();
    const fd = new FormData(e.target);
    fd.append('action','password');
    const res = await fetch('api/profile.php', { method:'POST', body: fd });
    const data = await res.json();
    document.getElementById('passMsg').textContent = data.message;
  });
  // Avatar upload
  document.getElementById('avatarForm').addEventListener('submit', async (e)=>{
    e.preventDefault();
    const msg = document.getElementById('avatarMsg');
    const fd = new FormData();
    fd.append('_token', CSRF);
    fd.append('action','avatar');
    const file = inputEl.files && inputEl.files[0];
    if (!file) { msg.textContent = 'Please select an image'; return; }
    // If cropper active, crop to canvas and send as blob
    if (cropper) {
      const canvas = cropper.getCroppedCanvas({ width: 512, height: 512, imageSmoothingQuality: 'high' });
      const blob = await new Promise(r=> canvas.toBlob(r, 'image/jpeg', 0.9));
      fd.append('avatar', blob, 'avatar.jpg');
    } else {
      fd.append('avatar', file);
    }
    const res = await fetch('api/profile.php', { method:'POST', body: fd });
    const data = await res.json();
    msg.textContent = data.message;
    if (data.success) location.reload();
  });
</script>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
