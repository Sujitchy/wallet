<?php
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/utils.php';
require_once __DIR__ . '/inc/settings.php';
require_once __DIR__ . '/inc/csrf.php';
require_login();
$user = current_user();
if (!is_admin_user($user)) { http_response_code(403); echo 'Forbidden'; exit; }
$readonly = !is_super_admin_user($user);
require_once __DIR__ . '/partials/header.php';

// Stats (visible to all admins)
$usersCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$walletsCount = (int)$pdo->query('SELECT COUNT(*) FROM wallets')->fetchColumn();
$txCount = (int)$pdo->query('SELECT COUNT(*) FROM transactions')->fetchColumn();
?>
<section class="max-w-7xl mx-auto px-4 py-8">
  <div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-extrabold tracking-tight flex items-center gap-2">
      Admin Panel
      <?php if ($readonly): ?>
        <span class="text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200">Read-only (admin)</span>
      <?php else: ?>
        <span class="text-xs px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Super Admin</span>
      <?php endif; ?>
    </h1>
    <nav class="flex items-center gap-2 text-sm">
      <a href="#" class="tab-link px-3 py-1.5 rounded border border-sky-200 text-primary bg-sky-50" data-tab="users">Users</a>
      <a href="<?= e(base_url('admin_contacts.php')) ?>" class="px-3 py-1.5 rounded border hover:bg-slate-50">Contacts</a>
      <a href="<?= e(base_url('admin_settings.php')) ?>" class="px-3 py-1.5 rounded border hover:bg-slate-50">Settings Overview</a>
    </nav>
  </div>

  <div class="grid md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-2xl shadow ring-1 ring-slate-200 p-5">
      <div class="text-slate-500">Total Users</div>
      <div class="text-3xl font-bold mt-1"><?= $usersCount ?></div>
    </div>
    <div class="bg-white rounded-2xl shadow ring-1 ring-slate-200 p-5">
      <div class="text-slate-500">Wallets</div>
      <div class="text-3xl font-bold mt-1"><?= $walletsCount ?></div>
    </div>
    <div class="bg-white rounded-2xl shadow ring-1 ring-slate-200 p-5">
      <div class="text-slate-500">Transactions</div>
      <div class="text-3xl font-bold mt-1"><?= $txCount ?></div>
    </div>
  </div>

  <div class="bg-white rounded-2xl shadow ring-1 ring-slate-200" id="tab-users">
    <div class="p-5 flex flex-col gap-3">
      <div class="flex flex-wrap items-center gap-2">
        <input id="f_q" placeholder="Search name or email" class="border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30 w-48">
        <select id="f_role" class="border border-slate-200 rounded-lg px-2 py-2 text-sm">
          <option value="all">All roles</option>
          <option value="super">Super Admin</option>
          <option value="admin">Admin</option>
          <option value="user">User</option>
        </select>
        <select id="f_status" class="border border-slate-200 rounded-lg px-2 py-2 text-sm">
          <option value="all">All status</option>
          <option value="active">Active</option>
          <option value="blocked">Blocked</option>
        </select>
        <button id="f_apply" class="px-3 py-2 text-sm rounded-lg bg-primary text-white">Apply</button>
        <?php if (!$readonly): ?>
        <div class="ml-auto flex items-center gap-2">
          <select id="bulk_op" class="border border-slate-200 rounded-lg px-2 py-2 text-sm">
            <option value="">Bulk action</option>
            <option value="toggle_admin">Toggle Admin</option>
            <option value="toggle_super_admin">Toggle Super</option>
            <option value="block">Block</option>
            <option value="unblock">Unblock</option>
            <option value="delete">Delete</option>
          </select>
          <button id="bulk_apply" class="px-3 py-2 text-sm rounded-lg border hover:bg-slate-50">Apply</button>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-slate-50">
          <tr>
            <th class="px-2 py-2"><input type="checkbox" id="chk_all"></th>
            <th class="text-left px-4 py-2">ID</th>
            <th class="text-left px-4 py-2">User</th>
            <th class="text-left px-4 py-2">Roles</th>
            <th class="text-left px-4 py-2">Status</th>
            <th class="text-left px-4 py-2">Joined</th>
            <th class="text-right px-4 py-2">Actions</th>
          </tr>
        </thead>
        <tbody id="users_tbody"></tbody>
      </table>
    </div>
    <div class="px-5 py-3 flex items-center justify-between text-sm">
      <div>Page <span id="pg_cur">1</span></div>
      <div class="flex items-center gap-2">
        <button id="pg_prev" class="px-3 py-1.5 rounded border disabled:opacity-50">Prev</button>
        <button id="pg_next" class="px-3 py-1.5 rounded border">Next</button>
      </div>
    </div>
  </div>
</section>
<script>
(function(){
  const CSRF = "<?= e(csrf_token()) ?>";
  const canEdit = <?= $readonly ? 'false' : 'true' ?>;
  const tbody = document.getElementById('users_tbody');
  const f_q = document.getElementById('f_q');
  const f_role = document.getElementById('f_role');
  const f_status = document.getElementById('f_status');
  const f_apply = document.getElementById('f_apply');
  const pg_cur = document.getElementById('pg_cur');
  const pg_prev = document.getElementById('pg_prev');
  const pg_next = document.getElementById('pg_next');
  const chk_all = document.getElementById('chk_all');
  const bulk_op = document.getElementById('bulk_op');
  const bulk_apply = document.getElementById('bulk_apply');
  let page = 1, per_page = 20, total = 0;

  function roleBadge(u){
    if (u.is_super_admin) return '<span class="text-xs text-white bg-purple-700 px-2 py-0.5 rounded">super admin</span>';
    if (u.is_admin) return '<span class="text-xs text-white bg-primary px-2 py-0.5 rounded">admin</span>';
    return '<span class="text-xs text-slate-600 bg-slate-100 px-2 py-0.5 rounded">user</span>';
  }
  function statusBadge(u){
    return u.is_blocked ? '<span class="text-xs text-white bg-rose-600 px-2 py-0.5 rounded">blocked</span>' : '<span class="text-xs text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded">active</span>';
  }
  function avatarCell(u){
    if (u.profile_image) {
      const src = '<?= e(base_url('uploads/')) ?>' + u.profile_image.split('/').pop();
      return `<img src="${src}" class="w-8 h-8 rounded-full object-cover" />`;
    }
    const letter = (u.name||'U').substring(0,1).toUpperCase();
    return `<span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-primary text-white text-sm">${letter}</span>`;
  }

  async function load(){
    tbody.innerHTML = '<tr><td colspan="7" class="px-5 py-6 text-slate-500">Loading...</td></tr>';
    const p = new URLSearchParams();
    p.set('q', f_q.value||'');
    p.set('role', f_role.value||'all');
    p.set('status', f_status.value||'all');
    p.set('page', String(page));
    p.set('per_page', String(per_page));
    const res = await fetch('api/admin_users.php?'+p.toString());
    const data = await res.json();
    if (!data.success) { tbody.innerHTML = '<tr><td colspan="7" class="px-5 py-6 text-rose-600">Failed to load</td></tr>'; return; }
    total = data.total||0;
    const items = data.items||[];
    if (!items.length) { tbody.innerHTML = '<tr><td colspan="7" class="px-5 py-6 text-slate-500">No users found.</td></tr>'; }
    else {
      tbody.innerHTML = items.map(u=>{
        const name = (u.name||'(no name)');
        const email = u.email||'';
        const joined = u.created_at || '';
        const actions = canEdit ? `
          <button data-id="${u.id}" data-act="toggle_admin" class="px-2 py-1 text-xs rounded border hover:bg-slate-50">Toggle Admin</button>
          <button data-id="${u.id}" data-act="toggle_super_admin" class="px-2 py-1 text-xs rounded border hover:bg-slate-50">Toggle Super</button>
          <button data-id="${u.id}" data-act="block" class="px-2 py-1 text-xs rounded border hover:bg-slate-50">Block</button>
          <button data-id="${u.id}" data-act="unblock" class="px-2 py-1 text-xs rounded border hover:bg-slate-50">Unblock</button>
          <button data-id="${u.id}" data-act="delete" class="px-2 py-1 text-xs rounded border border-rose-300 text-rose-700 hover:bg-rose-50">Delete</button>
        ` : '<span class="text-xs text-slate-400">No actions</span>';
        return `
          <tr class="border-t">
            <td class="px-2 py-2 align-top"><input type="checkbox" class="rowchk" value="${u.id}"></td>
            <td class="px-4 py-2 align-top">${u.id}</td>
            <td class="px-4 py-2 align-top">
              <div class="flex items-center gap-3">
                ${avatarCell(u)}
                <div>
                  <div class="font-medium truncate max-w-[220px]">${name}</div>
                  <div class="text-xs text-slate-500 truncate max-w-[220px]">${email}</div>
                </div>
              </div>
            </td>
            <td class="px-4 py-2 align-top">${roleBadge(u)}</td>
            <td class="px-4 py-2 align-top">${statusBadge(u)}</td>
            <td class="px-4 py-2 align-top text-slate-600">${joined}</td>
            <td class="px-4 py-2 align-top"><div class="flex items-center justify-end gap-2">${actions}</div></td>
          </tr>`;
      }).join('');
      attachRowActions();
    }
    pg_cur.textContent = String(page);
    const maxShown = page * per_page;
    pg_prev.disabled = page <= 1;
    pg_next.disabled = maxShown >= total;
    chk_all.checked = false;
  }

  function selectedIds(){
    return Array.from(document.querySelectorAll('.rowchk:checked')).map(cb=>parseInt(cb.value,10)).filter(Boolean);
  }
  function attachRowActions(){
    if (!canEdit) return;
    document.querySelectorAll('[data-act]').forEach(btn => {
      btn.addEventListener('click', async () => {
        const id = btn.getAttribute('data-id');
        const act = btn.getAttribute('data-act');
        if (act === 'delete' && !confirm('Delete this user permanently?')) return;
        const fd = new FormData();
        fd.append('_token', CSRF);
        fd.append('action', act);
        fd.append('id', id);
        const res = await fetch('api/admin_users.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (!data.success) { alert(data.message || 'Failed'); return; }
        load();
      });
    });
  }

  if (f_apply) f_apply.addEventListener('click', ()=>{ page = 1; load(); });
  pg_prev.addEventListener('click', ()=>{ if (page>1){ page--; load(); }});
  pg_next.addEventListener('click', ()=>{ page++; load(); });
  if (chk_all) chk_all.addEventListener('change', ()=>{
    document.querySelectorAll('.rowchk').forEach(cb=> cb.checked = chk_all.checked);
  });
  if (bulk_apply && canEdit){
    bulk_apply.addEventListener('click', async ()=>{
      const op = bulk_op.value;
      const ids = selectedIds();
      if (!op || ids.length===0) { alert('Choose an action and select at least one user.'); return; }
      if (op==='delete' && !confirm('Delete selected users?')) return;
      const fd = new FormData();
      fd.append('_token', CSRF);
      fd.append('action', 'bulk');
      fd.append('op', op);
      ids.forEach(id=> fd.append('ids[]', String(id)));
      const res = await fetch('api/admin_users.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (!data.success) { alert(data.message || 'Failed'); return; }
      load();
    });
  }

  // initial load
  load();
})();
</script>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
