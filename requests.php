<?php
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/csrf.php';
require_login();
require_once __DIR__ . '/partials/header.php';
?>
<section class="max-w-4xl mx-auto px-4 py-8">
  <div class="bg-white rounded-xl shadow p-6">
    <h2 class="text-2xl font-bold mb-4">Payment Requests</h2>

    <div class="grid md:grid-cols-3 gap-3">
      <?= csrf_field() ?>
      <input id="req_to" placeholder="Payer Wallet Address" class="border rounded-lg px-3 py-2 md:col-span-1" />
      <input id="req_amount" type="number" step="0.01" min="0" placeholder="Amount (₹)" class="border rounded-lg px-3 py-2" />
      <input id="req_note" placeholder="Note (optional)" class="border rounded-lg px-3 py-2" />
      <button id="req_btn" class="bg-primary text-white rounded-lg px-4 py-2 md:col-span-3">Create Request</button>
    </div>
    <div id="req_msg" class="text-sm mt-2"></div>

    <div class="mt-6 grid md:grid-cols-2 gap-6">
      <div>
        <h3 class="text-lg font-semibold mb-2">Incoming</h3>
        <div id="incoming" class="divide-y"></div>
      </div>
      <div>
        <h3 class="text-lg font-semibold mb-2">Outgoing</h3>
        <div id="outgoing" class="divide-y"></div>
      </div>
    </div>
  </div>
</section>
<script>
  const CSRF = "<?= e(csrf_token()) ?>";

  async function loadRequests(){
    const res = await fetch('api/requests.php');
    const data = await res.json();
    const incoming = document.getElementById('incoming');
    const outgoing = document.getElementById('outgoing');
    if (!data.success){ incoming.innerHTML = outgoing.innerHTML = '<div class="py-3 text-slate-500">Failed to load</div>'; return; }
    const items = data.items || [];
    function render(list){
      const rows = list.map(r=>{
        const isIncoming = !!r.is_incoming;
        const who = isIncoming ? (r.from_user || r.from_address) : (r.to_user || r.to_address);
        const role = isIncoming ? 'From' : 'To';
        const controls = isIncoming && r.status==='pending' ? `
          <div class="flex gap-2">
            <button data-id="${r.id}" data-act="accept" class="px-3 py-1 bg-green-600 text-white rounded">Accept</button>
            <button data-id="${r.id}" data-act="reject" class="px-3 py-1 border border-red-600 text-red-600 rounded">Reject</button>
          </div>
        ` : `<div class="text-xs text-slate-500">${r.status}</div>`;
        return `
          <div class="py-3 flex items-center justify-between">
            <div>
              <div class="font-medium">₹${Number(r.amount).toFixed(2)} · ${role}: ${who}</div>
              <div class="text-xs text-slate-500">${new Date(r.created_at).toLocaleString()}${r.note? ' · Note: '+r.note:''}</div>
            </div>
            ${controls}
          </div>
        `;
      }).join('');
      return rows || '<div class="py-3 text-slate-500">No requests</div>';
    }
    // incoming: I am payer (to_wallet)
    const incomingList = items.filter(r=>r.is_incoming==1);
    // outgoing: I am requester (from_wallet)
    const outgoingList = items.filter(r=>r.is_incoming==0);
    incoming.innerHTML = render(incomingList);
    outgoing.innerHTML = render(outgoingList);

    document.querySelectorAll('[data-act]').forEach(btn=>{
      btn.addEventListener('click', async ()=>{
        const act = btn.getAttribute('data-act');
        const id = btn.getAttribute('data-id');
        const fd = new FormData();
        fd.append('_token', CSRF);
        fd.append('action', act);
        fd.append('id', id);
        const r = await fetch('api/requests.php', { method:'POST', body: fd });
        const d = await r.json();
        alert(d.message || (d.success ? 'Done' : 'Failed'));
        loadRequests();
      });
    });
  }
  loadRequests();

  document.getElementById('req_btn').addEventListener('click', async ()=>{
    const fd = new FormData();
    fd.append('_token', CSRF);
    fd.append('action', 'create');
    fd.append('to_address', document.getElementById('req_to').value.trim());
    fd.append('amount', document.getElementById('req_amount').value);
    fd.append('note', document.getElementById('req_note').value.trim());
    const res = await fetch('api/requests.php', { method:'POST', body: fd });
    const data = await res.json();
    document.getElementById('req_msg').textContent = data.message;
    if (data.success) {
      document.getElementById('req_to').value = '';
      document.getElementById('req_amount').value = '';
      document.getElementById('req_note').value = '';
      loadRequests();
    }
  });
</script>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
