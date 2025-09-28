<?php
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/csrf.php';
require_login();
$user = current_user();
require_once __DIR__ . '/partials/header.php';
?>
<section class="max-w-3xl mx-auto px-4 py-8">
  <div class="bg-white rounded-xl shadow p-6">
    <h2 class="text-2xl font-bold">Add Money</h2>
    <p class="text-slate-600 mt-1">Securely add money to your SwiftPay wallet.</p>

    <div class="mt-6 grid md:grid-cols-3 gap-3">
      <button data-amt="500" class="preset px-4 py-3 rounded border hover:border-primary hover:text-primary">₹500</button>
      <button data-amt="1000" class="preset px-4 py-3 rounded border hover:border-primary hover:text-primary">₹1000</button>
      <button data-amt="2000" class="preset px-4 py-3 rounded border hover:border-primary hover:text-primary">₹2000</button>
    </div>

    <form id="addForm" class="mt-6">
      <?= csrf_field() ?>
      <label class="block text-sm font-medium">Amount (₹)</label>
      <input id="amount" name="amount" type="number" step="0.01" min="0" class="mt-1 w-full border rounded-lg px-3 py-2" placeholder="Enter amount">
      <div class="mt-4">
        <div class="text-sm font-medium mb-2">Payment Method</div>
        <div class="grid md:grid-cols-3 gap-2">
          <label class="flex items-center gap-2 border rounded px-3 py-2 cursor-pointer hover:border-primary">
            <input type="radio" name="method" value="card" class="accent-primary" checked>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="w-4 h-4 text-blue-600" fill="currentColor" aria-hidden="true">
              <path d="M3 5.75A2.75 2.75 0 0 1 5.75 3h12.5A2.75 2.75 0 0 1 21 5.75v12.5A2.75 2.75 0 0 1 18.25 21H5.75A2.75 2.75 0 0 1 3 18.25V5.75Zm2.75-.25a.25.25 0 0 0-.25.25v2.5h13V5.75a.25.25 0 0 0-.25-.25H5.75ZM18.5 10H5.5v8.25c0 .138.112.25.25.25h12.5a.25.25 0 0 0 .25-.25V10ZM6.75 15.5h4a.75.75 0 0 1 0 1.5h-4a.75.75 0 0 1 0-1.5Z"/>
            </svg>
            <span>Card</span>
          </label>
          <label class="flex items-center gap-2 border rounded px-3 py-2 cursor-pointer hover:border-primary">
            <input type="radio" name="method" value="netbanking" class="accent-primary">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="w-4 h-4 text-emerald-700" fill="currentColor" aria-hidden="true">
              <path d="M12 3 3 7v2h18V7l-9-4Zm-7 6h14v8h1.5a.5.5 0 0 1 0 1H3.5a.5.5 0 0 1 0-1H5V9Zm2 0v8h10V9H7Z"/>
            </svg>
            <span>Net Banking</span>
          </label>
          <label class="flex items-center gap-2 border rounded px-3 py-2 cursor-pointer hover:border-primary">
            <input type="radio" name="method" value="crypto" class="accent-primary">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="w-4 h-4 text-purple-700" fill="currentColor" aria-hidden="true">
              <path d="M12 2 3 7v10l9 5 9-5V7l-9-5Zm0 2.236L19 8v8l-7 3.764L5 16V8l7-3.764ZM9 9h4a3 3 0 1 1 0 6H9V9Zm2 2v2h2a1 1 0 1 0 0-2h-2Z"/>
            </svg>
            <span>Crypto</span>
          </label>
        </div>
        <div class="text-xs text-slate-500 mt-2">Demo flow: funds are credited instantly and the selected method is recorded in the transaction note.</div>
      </div>
      <button class="mt-4 w-full bg-primary text-white py-2 rounded-lg font-semibold">Add Money</button>
    </form>
    <div id="msg" class="text-sm mt-3"></div>
  </div>

  <div class="bg-white rounded-xl shadow p-6 mt-6">
    <h3 class="text-xl font-semibold mb-3">Recent Top-ups</h3>
    <div id="topupList" class="divide-y"></div>
  </div>
</section>
<script>
  const CSRF = "<?= e(csrf_token()) ?>";
  document.querySelectorAll('.preset').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      document.getElementById('amount').value = btn.getAttribute('data-amt');
    });
  });
  document.getElementById('addForm').addEventListener('submit', async (e)=>{
    e.preventDefault();
    const msg = document.getElementById('msg');
    const amount = document.getElementById('amount').value.trim();
    if (!amount || isNaN(amount) || Number(amount) <= 0){ msg.textContent = 'Enter a valid amount'; return; }
    const fd = new FormData();
    fd.append('_token', CSRF);
    fd.append('amount', amount);
    const method = (new FormData(document.getElementById('addForm')).get('method')) || 'card';
    fd.append('method', method);
    msg.textContent = 'Processing...';
    try {
      const res = await fetch('api/add_funds.php', { method: 'POST', body: fd });
      const data = await res.json();
      msg.textContent = data.message || (data.success ? 'Added' : 'Failed');
      if (data.success) {
        document.getElementById('amount').value='';
        loadTopups();
      }
    } catch (err) {
      msg.textContent = 'Network error';
    }
  });
  async function loadTopups(){
    const r = await fetch('api/transactions.php?type=topup&per_page=10');
    const d = await r.json();
    const list = document.getElementById('topupList');
    if (!d.success || !d.items.length) { list.innerHTML = '<div class="py-3 text-slate-500">No top-ups yet.</div>'; return; }
    const badge = (m)=>{
      if (!m) return '';
      const map = { card: 'bg-blue-100 text-blue-800', netbanking: 'bg-emerald-100 text-emerald-800', crypto: 'bg-purple-100 text-purple-800' };
      const cls = map[m] || 'bg-slate-100 text-slate-800';
      const label = m==='netbanking' ? 'Net Banking' : (m.charAt(0).toUpperCase()+m.slice(1));
      const icon = m==='card'
        ? '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="w-3 h-3 mr-1 inline" fill="currentColor"><path d="M3 5.75A2.75 2.75 0 0 1 5.75 3h12.5A2.75 2.75 0 0 1 21 5.75v12.5A2.75 2.75 0 0 1 18.25 21H5.75A2.75 2.75 0 0 1 3 18.25V5.75Zm2.75-.25a.25.25 0 0 0-.25.25v2.5h13V5.75a.25.25 0 0 0-.25-.25H5.75ZM18.5 10H5.5v8.25c0 .138.112.25.25.25h12.5a.25.25 0 0 0 .25-.25V10ZM6.75 15.5h4a.75.75 0 0 1 0 1.5h-4a.75.75 0 0 1 0-1.5Z"/></svg>'
        : m==='netbanking'
        ? '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="w-3 h-3 mr-1 inline" fill="currentColor"><path d="M12 3 3 7v2h18V7l-9-4Zm-7 6h14v8h1.5a.5.5 0 0 1 0 1H3.5a.5.5 0 0 1 0-1H5V9Zm2 0v8h10V9H7Z"/></svg>'
        : '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="w-3 h-3 mr-1 inline" fill="currentColor"><path d="M12 2 3 7v10l9 5 9-5V7l-9-5Zm0 2.236L19 8v8l-7 3.764L5 16V8l7-3.764ZM9 9h4a3 3 0 1 1 0 6H9V9Zm2 2v2h2a1 1 0 1 0 0-2h-2Z"/></svg>';
      return `<span class="inline-flex items-center gap-1 text-xs px-2 py-0.5 rounded ${cls}">${icon}${label}</span>`;
    };
    list.innerHTML = d.items.map(it=>`
      <div class="py-3 flex items-center justify-between">
        <div>
          <div class="font-medium">₹${Number(it.amount).toFixed(2)} top-up ${badge(it.method)}</div>
          <div class="text-xs text-slate-500">${it.time}</div>
          ${it.note ? `<div class=\"text-xs text-slate-500\">${it.note}</div>` : ''}
        </div>
      </div>
    `).join('');
  }
  loadTopups();
</script>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
