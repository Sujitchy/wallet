<?php
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/csrf.php';
require_login();
require_once __DIR__ . '/partials/header.php';
?>
<section class="max-w-3xl mx-auto px-4 py-8">
  <div class="bg-white rounded-xl shadow p-6">
    <h2 class="text-2xl font-bold mb-4">Contacts</h2>
    <form id="addContact" class="grid md:grid-cols-3 gap-3">
      <?= csrf_field() ?>
      <input name="name" placeholder="Name" class="border rounded-lg px-3 py-2" required>
      <input name="address" placeholder="Wallet Address" class="border rounded-lg px-3 py-2 md:col-span-2" required>
      <button class="bg-primary text-white rounded-lg px-4 py-2 md:col-span-3">Add Contact</button>
    </form>
    <div id="msg" class="text-sm mt-3"></div>
    <div class="mt-6">
      <h3 class="text-lg font-semibold mb-2">Your Contacts</h3>
      <div id="list" class="divide-y"></div>
    </div>
  </div>
</section>
<script>
  const listDiv = document.getElementById('list');
  const msg = document.getElementById('msg');
  const CSRF = "<?= e(csrf_token()) ?>";
  async function refresh(){
    const r = await fetch('api/contacts.php');
    const data = await r.json();
    if (!data.success){ listDiv.innerHTML = '<div class="py-3 text-slate-500">Failed to load</div>'; return; }
    if (!data.items.length){ listDiv.innerHTML = '<div class="py-3 text-slate-500">No contacts yet.</div>'; return; }
    listDiv.innerHTML = data.items.map(c=>`
      <div class="py-3 flex items-center justify-between">
        <div>
          <div class="font-medium">${c.name}</div>
          <div class="text-xs font-mono text-slate-500">${c.address}</div>
        </div>
        <div class="flex gap-2">
          <a class="px-3 py-1 text-primary border border-primary rounded" href="dashboard.php?to=${encodeURIComponent(c.address)}">Pay</a>
          <button data-id="${c.id}" class="px-3 py-1 text-red-600 border border-red-600 rounded del">Delete</button>
        </div>
      </div>
    `).join('');
    document.querySelectorAll('.del').forEach(btn=>{
      btn.addEventListener('click', async ()=>{
        const fd = new FormData();
        fd.append('_token', CSRF);
        fd.append('action', 'delete');
        fd.append('id', btn.getAttribute('data-id'));
        const res = await fetch('api/contacts.php', { method:'POST', body: fd });
        const d = await res.json();
        msg.textContent = d.message || (d.success?'Deleted':'Failed');
        refresh();
      });
    })
  }
  refresh();
  document.getElementById('addContact').addEventListener('submit', async (e)=>{
    e.preventDefault();
    const fd = new FormData(e.target);
    fd.append('action', 'add');
    const res = await fetch('api/contacts.php', { method:'POST', body: fd });
    const data = await res.json();
    msg.textContent = data.message;
    if (data.success){ e.target.reset(); refresh(); }
  });
</script>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
