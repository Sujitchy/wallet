<?php
require_once __DIR__ . '/inc/auth.php';
require_login();
require_once __DIR__ . '/partials/header.php';
?>
<section class="max-w-xl mx-auto px-4 py-10">
  <div class="bg-white dark:bg-slate-800 rounded-2xl shadow ring-1 ring-slate-200/60 dark:ring-slate-700 p-6">
    <h2 class="text-2xl font-bold mb-2">Scan QR to Pay</h2>
    <p class="text-slate-600 dark:text-slate-300 mb-4">Point your camera at a SwiftPay wallet QR code.</p>
    <div id="reader" class="w-full rounded-lg ring-1 ring-slate-200/60 dark:ring-slate-700 overflow-hidden bg-slate-50 dark:bg-slate-900" style="min-height: 320px;"></div>
    <div id="scanMsg" class="mt-3 text-sm text-slate-600 dark:text-slate-300"></div>
  </div>
</section>
<!-- Html5-Qrcode library -->
<script src="https://unpkg.com/html5-qrcode@2.3.10/html5-qrcode.min.js"></script>
<script>
  const msg = document.getElementById('scanMsg');
  function onScanSuccess(decodedText) {
    msg.textContent = 'Scanned: ' + decodedText;
    const url = new URL('<?= e(base_url('dashboard.php')) ?>', window.location.origin);
    url.searchParams.set('to', decodedText);
    window.location.href = url.toString();
  }
  function onScanFailure(error) { /* ignore continuous failures */ }
  // Try using Html5QrcodeScanner first
  try {
    const html5QrcodeScanner = new Html5QrcodeScanner('reader', { fps: 10, qrbox: 250, rememberLastUsedCamera: true }, false);
    html5QrcodeScanner.render(onScanSuccess, onScanFailure);
  } catch (e) {
    // Fallback to manual camera start
    try {
      Html5Qrcode.getCameras().then(cams => {
        if (!cams || !cams.length) { msg.textContent = 'No camera found. Ensure permissions are granted.'; return; }
        const camId = cams[0].id;
        const qr = new Html5Qrcode('reader');
        qr.start(camId, { fps:10, qrbox: 250 }, onScanSuccess, onScanFailure).catch(err=>{
          msg.textContent = 'Failed to start camera: ' + err;
        });
      }).catch(err => {
        msg.textContent = 'Unable to access camera: ' + err + '. If prompted, allow camera access. On some browsers, camera requires HTTPS or localhost.';
      });
    } catch (err) {
      msg.textContent = 'Scanner initialization error: ' + err;
    }
  }
</script>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
