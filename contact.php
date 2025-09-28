<?php
require_once __DIR__ . '/inc/utils.php';
require_once __DIR__ . '/inc/csrf.php';
require_once __DIR__ . '/partials/header.php';
$ok = isset($_GET['success']) && $_GET['success']==='1';
?>
<section class="max-w-3xl mx-auto px-4 py-10">
  <h1 class="text-3xl font-bold mb-4">Contact Us</h1>
  <?php if ($ok): ?>
    <div class="mb-4 px-4 py-3 rounded bg-emerald-50 text-emerald-700 text-sm">Thanks! Your message has been sent.</div>
  <?php endif; ?>
  <form class="bg-white dark:bg-slate-800 rounded-2xl shadow ring-1 ring-slate-200/60 dark:ring-slate-700 p-5 space-y-4" action="api/contact_submit.php" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="hp_time" value="<?= time() ?>">
    <div class="hidden" aria-hidden="true">
      <label>Leave this field empty</label>
      <input type="text" name="hp_website" value="">
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Your Name</label>
      <input type="text" name="name" class="w-full border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary/40" required>
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Email</label>
      <input type="email" name="email" class="w-full border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary/40" required>
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Message</label>
      <textarea name="message" rows="5" class="w-full border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary/40" required></textarea>
    </div>
    <div>
      <button class="px-4 py-2 bg-primary text-white rounded">Send Message</button>
    </div>
  </form>

  <div class="mt-8">
    <h2 class="text-xl font-semibold mb-2">Replies from Support</h2>
    <div id="replyThread" class="bg-white dark:bg-slate-800 rounded-2xl shadow ring-1 ring-slate-200/60 dark:ring-slate-700">
      <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-700 text-sm">Latest replies (if you are logged in)</div>
      <div id="replyBody" class="max-h-96 overflow-auto divide-y divide-slate-100 dark:divide-slate-700">
        <div class="px-4 py-4 text-sm text-slate-500">Loading...</div>
      </div>
      <div class="px-4 py-3 text-right">
        <button id="markThreadRead" class="text-xs px-2 py-1 rounded border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/60">Mark all as read</button>
      </div>
    </div>
  </div>

  <div id="toast" class="fixed bottom-4 right-4 hidden bg-slate-900 text-white text-sm px-4 py-2 rounded shadow-lg"></div>
</section>
<script>
  (function(){
    const replyBody = document.getElementById('replyBody');
    const markBtn = document.getElementById('markThreadRead');
    const toast = document.getElementById('toast');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function showToast(msg){
      if (!toast) return;
      toast.textContent = msg;
      toast.classList.remove('hidden');
      setTimeout(()=> toast.classList.add('hidden'), 2500);
    }

    async function loadThread(){
      if (!replyBody) return;
      replyBody.innerHTML = '<div class="px-4 py-4 text-sm text-slate-500">Loading...</div>';
      try {
        const res = await fetch('api/replies.php');
        const data = await res.json();
        if (!data.success) throw new Error('Failed');
        const items = data.items || [];
        if (items.length === 0){
          replyBody.innerHTML = '<div class="px-4 py-6 text-sm text-slate-500">No replies yet. Once support replies, they will appear here and via the bell icon.</div>';
          return;
        }
        replyBody.innerHTML = items.map(it=>{
          const check = it.read ? '<i class="fa-solid fa-check-double text-emerald-500" title="Read"></i>' : '<i class="fa-solid fa-check text-slate-400" title="Unread"></i>';
          return `
            <div class="px-4 py-3 text-sm">
              <div class="flex items-center justify-between">
                <div class="text-xs text-slate-500">${it.created_at}</div>
                <div class="ml-2">${check}</div>
              </div>
              <div class="mt-1 whitespace-pre-wrap">${it.reply_text}</div>
              <div class="mt-2 text-xs text-slate-500">Regarding your message:</div>
              <div class="text-xs whitespace-pre-wrap line-clamp-3">${it.original_message}</div>
            </div>`;
        }).join('');
      } catch(e){
        replyBody.innerHTML = '<div class="px-4 py-4 text-sm text-rose-600">Failed to load replies. Please sign in to view your thread.</div>';
      }
    }

    async function markAll(){
      try {
        const res = await fetch('api/replies.php');
        const data = await res.json();
        if (!data.success) return;
        const ids = (data.items||[]).map(x=>x.reply_id);
        if (!ids.length) return;
        const fd = new FormData();
        fd.append('_token', csrf);
        fd.append('reply_ids', ids.join(','));
        const r2 = await fetch('api/replies_mark_read.php', { method:'POST', body: fd });
        const d2 = await r2.json();
        if (d2.success) { showToast('Marked as read'); loadThread(); }
      } catch(_){}
    }

    if (markBtn) markBtn.addEventListener('click', markAll);
    loadThread();
  })();
</script>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
