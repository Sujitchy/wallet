<?php
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/csrf.php';
require_login();
$user = current_user();
$wallet = user_wallet($user);
require_once __DIR__ . '/partials/header.php';
?>
<section class="max-w-6xl mx-auto px-4 py-8">
  <div class="grid md:grid-cols-3 gap-6">
    <div class="md:col-span-2 space-y-6">
      <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-lg ring-1 ring-slate-200/60 dark:ring-slate-700 p-5 flex items-center justify-between">
        <div>
          <div class="text-slate-500">Available Balance</div>
          <div class="text-3xl font-extrabold mt-1 tracking-tight">₹ <span id="balance"><?= number_format((float)$wallet['balance'], 2) ?></span></div>
          <div class="text-slate-500 dark:text-slate-400 text-sm">Wallet: <span class="font-mono select-all"><?= e($wallet['address']) ?></span></div>
        </div>
        <div class="flex gap-3">
          <a href="#send" class="px-4 py-2 rounded-lg bg-gradient-to-r from-primary to-sky-600 text-white shadow hover:opacity-95 active:scale-[.98] transition"><i class="fa-solid fa-paper-plane mr-2"></i>Send</a>
          <a href="scan.php" class="px-4 py-2 rounded-lg border border-primary/70 text-primary hover:bg-sky-50 dark:hover:bg-slate-700/60 transition"><i class="fa-solid fa-qrcode mr-2"></i>Receive</a>
          <button id="addFundsBtn" type="button" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white shadow active:scale-[.98] transition"><i class="fa-solid fa-circle-plus mr-2"></i>Add Money</button>
        </div>
      </div>

      <div id="send" class="bg-white dark:bg-slate-800 rounded-2xl shadow ring-1 ring-slate-200/60 dark:ring-slate-700 p-5">
        <h3 class="text-xl font-semibold mb-3">Send Money</h3>
        <form id="sendForm" class="grid md:grid-cols-2 gap-4">
          <?= csrf_field() ?>
          <div>
            <label class="block text-sm font-medium">Recipient Wallet Address</label>
            <input id="to_address" name="to_address" class="mt-1 w-full border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary/40" placeholder="Scan or paste address">
            <a class="text-primary text-sm" href="scan.php">Scan QR</a>
          </div>
          <div>
            <label class="block text-sm font-medium">Or choose from Contacts</label>
            <select id="contactSelect" class="mt-1 w-full border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary/40">
              <option value="">-- Select contact --</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium">Amount (₹)</label>
            <input id="amount" name="amount" type="number" step="0.01" min="0" class="mt-1 w-full border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary/40">
          </div>
          <div class="md:col-span-2">
            <label class="block text-sm font-medium">Note (optional)</label>
            <input id="note" name="note" class="mt-1 w-full border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary/40">
          </div>
          <div class="md:col-span-2">
            <button class="w-full bg-gradient-to-r from-primary to-sky-600 text-white py-2 rounded-lg font-semibold shadow hover:opacity-95 active:scale-[.98] transition">Send</button>
          </div>
        </form>
        <div id="sendMsg" class="mt-3 text-sm text-slate-600 dark:text-slate-300"></div>
      </div>

      <div class="bg-white dark:bg-slate-800 rounded-2xl shadow ring-1 ring-slate-200/60 dark:ring-slate-700 p-5">
        <h3 class="text-xl font-semibold mb-3">Recent Transactions</h3>
        <div class="flex items-center gap-2 mb-3">
          <button data-type="all" class="txf px-3 py-1 rounded-md border border-primary/70 text-primary hover:bg-sky-50 dark:hover:bg-slate-700/60 transition">All</button>
          <button data-type="topup" class="txf px-3 py-1 rounded-md border hover:bg-slate-50 dark:hover:bg-slate-700/60 transition">Top-ups</button>
          <button data-type="payment" class="txf px-3 py-1 rounded-md border hover:bg-slate-50 dark:hover:bg-slate-700/60 transition">Payments</button>
          <select id="methodFilter" class="ml-auto border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 rounded px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40">
            <option value="">All Methods</option>
            <option value="card">Card</option>
            <option value="netbanking">Net Banking</option>
            <option value="crypto">Crypto</option>
          </select>
        </div>
        <div id="txList" class="divide-y divide-slate-100 dark:divide-slate-700"></div>
        <div class="flex items-center justify-between mt-3">
          <button id="prevPage" class="px-3 py-1 border rounded-md disabled:opacity-50 hover:bg-slate-50 dark:hover:bg-slate-700/60 transition">Prev</button>
          <div class="text-sm text-slate-600 dark:text-slate-300">Page <span id="pageNum">1</span></div>
          <button id="nextPage" class="px-3 py-1 border rounded-md hover:bg-slate-50 dark:hover:bg-slate-700/60 transition">Next</button>
        </div>
      </div>
    </div>

    <div id="receive" class="space-y-6">
      <div class="bg-white dark:bg-slate-800 rounded-2xl shadow ring-1 ring-slate-200/60 dark:ring-slate-700 p-5">
        <h3 class="text-xl font-semibold">Receive Money</h3>
        <p class="text-slate-600 mt-1">Show this QR to receive payments to your wallet.</p>
        <div class="mt-4 flex items-center justify-center">
          <div id="qr" class="bg-white dark:bg-slate-900 p-2 rounded-lg ring-1 ring-slate-200/60 dark:ring-slate-700"></div>
        </div>
        <div class="mt-3 text-center">
          <div class="text-sm text-slate-600">Wallet Address</div>
          <div class="font-mono text-sm select-all text-slate-700 dark:text-slate-300"><?= e($wallet['address']) ?></div>
        </div>
      </div>

      <div class="bg-white rounded-xl shadow p-5">
        <h3 class="text-xl font-semibold">Actions</h3>
        <a class="mt-3 inline-block px-4 py-2 border rounded-lg text-primary border-primary" href="scan.php">Scan & Pay</a>
      </div>
    </div>
  </div>
</section>
<script>
  // Generate QR
  const address = "<?= e($wallet['address']) ?>";
  const qrContainer = document.getElementById('qr');
  if (qrContainer && window.QRCode) {
    qrContainer.innerHTML = '';
    new QRCode(qrContainer, { text: address, width: 180, height: 180 });
  }
  // Prefill recipient from URL (?to=...)
  try {
    const params = new URLSearchParams(location.search);
    const to = params.get('to');
    if (to) {
      const toInput = document.getElementById('to_address');
      if (toInput) toInput.value = to;
    }
  } catch (e) {}
  // Load contacts into dropdown
  const contactSelect = document.getElementById('contactSelect');
  if (contactSelect) {
    fetch('api/contacts.php').then(r=>r.json()).then(res=>{
      if (res.success && res.items.length) {
        res.items.forEach(c=>{
          const opt = document.createElement('option');
          opt.value = c.address;
          opt.textContent = `${c.name} (${c.address.substring(0,8)}...)`;
          contactSelect.appendChild(opt);
        });
      }
    });
    contactSelect.addEventListener('change', ()=>{
      const v = contactSelect.value;
      if (v) document.getElementById('to_address').value = v;
    });
  }
  // Transactions with pagination
  let txType = 'all';
  let page = 1;
  const txList = document.getElementById('txList');
  const prevBtn = document.getElementById('prevPage');
  const nextBtn = document.getElementById('nextPage');
  const pageNum = document.getElementById('pageNum');
  const methodSelect = document.getElementById('methodFilter');

  function methodBadge(m){
    if (!m) return '';
    const map = { card: 'bg-blue-100 text-blue-800', netbanking: 'bg-emerald-100 text-emerald-800', crypto: 'bg-purple-100 text-purple-800' };
    const cls = map[m] || 'bg-slate-100 text-slate-800';
    const label = m==='netbanking' ? 'Net Banking' : (m.charAt(0).toUpperCase()+m.slice(1));
    return `<span class="inline-block text-xs px-2 py-0.5 rounded ${cls}">${label}</span>`;
  }

  async function loadTx(){
    if (!txList) return;
    txList.innerHTML = '<div class="py-4 text-sm text-slate-500 dark:text-slate-400 animate-pulse">Loading transactions...</div>';
    try {
      const params = new URLSearchParams();
      params.set('page', String(page));
      params.set('per_page', '5');
      params.set('type', txType);
      const method = methodSelect ? (methodSelect.value || '') : '';
      if (method) params.set('method', method);
      const res = await fetch('api/transactions.php?' + params.toString());
      const data = await res.json();
      if (!data.success) throw new Error('Failed to load');

      const items = data.items || [];
      if (!items.length) {
        txList.innerHTML = '<div class="py-6 text-center text-slate-500">No transactions found.</div>';
      } else {
        txList.innerHTML = items.map(it => {
          const sign = it.direction === 'in' ? '+' : '-';
          const color = it.direction === 'in' ? 'text-emerald-600' : 'text-rose-600';
          const who = it.counterparty ? it.counterparty : (it.direction === 'in' ? 'Unknown sender' : 'Unknown recipient');
          const note = it.note ? `<div class="text-xs text-slate-500 mt-0.5">${it.note}</div>` : '';
          return `
            <div class="py-3 flex items-center justify-between hover:bg-slate-50 dark:hover:bg-slate-700/40 px-2 rounded-lg transition">
              <div>
                <div class="font-medium">${it.type} ${methodBadge(it.method)}</div>
                <div class="text-sm text-slate-600">${who}</div>
                <div class="text-xs text-slate-500">${it.time}</div>
                ${note}
              </div>
              <div class="text-right">
                <div class="font-semibold ${color}">${sign} ₹ ${Number(it.amount).toFixed(2)}</div>
              </div>
            </div>`;
        }).join('');
      }

      if (pageNum) pageNum.textContent = String(data.page || page);
      const total = data.total || 0;
      const per = data.per_page || 5;
      if (prevBtn) prevBtn.disabled = page <= 1;
      if (nextBtn) nextBtn.disabled = page * per >= total;
    } catch (e) {
      txList.innerHTML = '<div class="py-6 text-center text-rose-600">Error loading transactions.</div>';
    }
  }

  if (prevBtn) {
    prevBtn.addEventListener('click', ()=>{ if (page>1){ page--; loadTx(); }});
  }
  if (nextBtn) {
    nextBtn.addEventListener('click', ()=>{ page++; loadTx(); });
  }
  if (methodSelect) {
    methodSelect.addEventListener('change', ()=>{ page = 1; loadTx(); });
  }
  document.querySelectorAll('.txf').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      document.querySelectorAll('.txf').forEach(b=> b.classList.remove('border-primary','text-primary'));
      btn.classList.add('border-primary','text-primary');
      txType = btn.getAttribute('data-type');
      page = 1;
      loadTx();
    });
  });
  loadTx();
  // Handle send form
  document.getElementById('sendForm').addEventListener('submit', async (e)=>{
    e.preventDefault();
    const fd = new FormData(e.target);
    const msg = document.getElementById('sendMsg');
    msg.textContent = 'Processing...';
    const res = await fetch('api/send.php', { method:'POST', body: fd });
    const data = await res.json();
    msg.textContent = data.message;
    if (data.success) { location.reload(); }
  });
  // CSRF token for JS requests
  const CSRF = "<?= e(csrf_token()) ?>";
  // Add money (prompt for amount)
  const addBtn = document.getElementById('addFundsBtn');
  if (addBtn) {
    addBtn.addEventListener('click', async ()=>{
      addBtn.disabled = true;
      const orig = addBtn.textContent;
      try {
        let amt = prompt('Enter amount to add (INR):');
        if (amt === null) { return; }
        amt = amt.trim();
        if (!amt || isNaN(amt) || Number(amt) <= 0) {
          alert('Please enter a valid positive amount');
          return;
        }
        // Choose payment method
        const choice = prompt('Choose method: 1) Card  2) Net Banking  3) Crypto', '1');
        let method = 'card';
        if (choice === '2') method = 'netbanking';
        else if (choice === '3') method = 'crypto';
        addBtn.textContent = 'Adding...';
        const fd = new FormData();
        fd.append('_token', CSRF);
        fd.append('amount', String(amt));
        fd.append('method', method);

        const res = await fetch('api/add_funds.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
          addBtn.textContent = 'Added Successfully';
          // Reload to update balance and transactions
          location.reload();
        } else {
          addBtn.textContent = orig;
          alert(data.message || 'Failed to add funds.');
        }
      } catch (err) {
        console.error(err);
        alert('An unexpected error occurred while adding funds.');
        addBtn.textContent = orig;
      } finally {
        addBtn.disabled = false;
      }
    });
  }
</script>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
