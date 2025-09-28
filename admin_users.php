<?php
require_once __DIR__ . '/inc/auth.php';
require_login();
$user = current_user();
require_once __DIR__ . '/partials/header.php';
if (!is_super_admin_user($user)) {
  echo '<section class="max-w-3xl mx-auto px-4 py-12">'
     . '<h1 class="text-2xl font-bold mb-3">Manage Users</h1>'
     . '<div class="rounded-xl border border-amber-200 bg-amber-50 text-amber-800 p-5">'
     . 'You are signed in as an admin. User management is restricted to Super Admins. '
     . 'You can still manage <a class="underline" href="'. e(base_url('admin_contacts.php')) .'">Contact Messages</a>.'
     . '</div>'
     . '</section>';
  require_once __DIR__ . '/partials/footer.php';
  exit;
}
?>
<section class="max-w-6xl mx-auto px-4 py-8">
  <h1 class="text-2xl font-bold mb-4">Manage Users</h1>
  <div class="bg-white rounded-xl shadow p-5">
    <div class="flex items-center gap-3 mb-4">
      <input id="search" placeholder="Search name or email" class="border rounded px-3 py-2 w-full md:w-80" />
      <button id="searchBtn" class="px-4 py-2 bg-primary text-white rounded">Search</button>
    </div>
    <div id="msg" class="text-sm mb-2"></div>
    <div id="list" class="divide-y"></div>
  </div>
</section>
<script>
  const CSRF = "<?= e(csrf_token()) ?>";
  async function load(q=''){
    const r = await fetch('api/admin_users.php?q='+encodeURIComponent(q));
    const d = await r.json();
    if (!d.success) { list.innerHTML = '<div class="py-3 text-slate-500">Failed to load</div>'; return; }
    if (!d.items.length) { list.innerHTML = '<div class="py-3 text-slate-500">No users found</div>'; return; }
    list.innerHTML = d.items.map(u=>`
      <div class="py-3 flex items-center justify-between">
        <div class="flex items-center gap-3">
          ${u.profile_image ? `<img src=\"<?= e(base_url('uploads/')) ?>${u.profile_image.split('/').pop()}\" class=\"w-8 h-8 rounded-full object-cover\" />` : `<span class=\"inline-flex items-center justify-center w-8 h-8 rounded-full bg-primary text-white text-sm\">${(u.name||'U').substring(0,1).toUpperCase()}</span>`}
          <div>
            <div class="font-medium">${u.name || '(no name)'} ${u.is_super_admin?'<span class="text-xs text-white bg-purple-700 px-2 py-0.5 rounded ml-1">super admin</span>':(u.is_admin?'<span class="text-xs text-white bg-primary px-2 py-0.5 rounded ml-1">admin</span>':'')} ${u.is_blocked?'<span class="text-xs text-white bg-red-600 px-2 py-0.5 rounded ml-1">blocked</span>':''}</div>
            <div class="text-xs text-slate-500">ID: ${u.id} · ${u.email}</div>
          </div>
        </div>
        <div class="relative">
          <button class="menu px-2 py-1 border rounded" aria-haspopup="true">⋮</button>
          <div class="panel hidden absolute right-0 mt-2 bg-white border rounded shadow-md w-48 z-10">
            <button data-id="${u.id}" data-act="toggle_admin" class="block w-full text-left px-3 py-2 hover:bg-slate-50">Toggle Admin</button>
            ${<?= is_super_admin_user($user) ? 'true' : 'false' ?> && (u.id !== <?= (int)$user['id'] ?>) ? `<button data-id="${u.id}" data-act="toggle_super_admin" class="block w-full text-left px-3 py-2 hover:bg-slate-50">Toggle Super Admin</button>` : ''}
            <button data-id="${u.id}" data-act="update_name" class="block w-full text-left px-3 py-2 hover:bg-slate-50">Update Name</button>
            <button data-id="${u.id}" data-act="update_email" class="block w-full text-left px-3 py-2 hover:bg-slate-50">Update Email</button>
            <button data-id="${u.id}" data-act="clear_avatar" class="block w-full text-left px-3 py-2 hover:bg-slate-50">Clear Avatar</button>
            <button data-id="${u.id}" data-act="reset_password" class="block w-full text-left px-3 py-2 hover:bg-slate-50">Reset Password</button>
            ${u.is_blocked ? `<button data-id="${u.id}" data-act="unblock" class="block w-full text-left px-3 py-2 hover:bg-slate-50">Unblock</button>` : `<button data-id="${u.id}" data-act="block" class="block w-full text-left px-3 py-2 hover:bg-slate-50">Block</button>`}
            <button data-id="${u.id}" data-act="delete" class="block w-full text-left px-3 py-2 text-red-600 hover:bg-red-50">Delete</button>
          </div>
        </div>
      </div>
    `).join('');
    attachHandlers();
  }
  function attachHandlers(){
    const msg = document.getElementById('msg');
    // dropdown menus
    document.querySelectorAll('.menu').forEach(btn=>{
      btn.addEventListener('click', (e)=>{
        const panel = e.currentTarget.parentElement.querySelector('.panel');
        document.querySelectorAll('.panel').forEach(p=>{ if(p!==panel) p.classList.add('hidden'); });
        panel.classList.toggle('hidden');
      });
    });
    document.querySelectorAll('[data-act]').forEach(btn=>{
      btn.addEventListener('click', async ()=>{
        const id = btn.getAttribute('data-id');
        const act = btn.getAttribute('data-act');
        if (act === 'update_name') {
          const name = prompt('Enter new name');
          if (!name) return;
          const fd = new FormData(); fd.append('_token', CSRF); fd.append('action','update_name'); fd.append('id', id); fd.append('name', name);
          const r = await fetch('api/admin_users.php', { method:'POST', body: fd }); const d = await r.json();
          msg.textContent = d.message || (d.success? 'Done':'Failed'); load(document.getElementById('search').value);
          return;
        }
        if (act === 'update_email') {
          const email = prompt('Enter new email');
          if (!email) return;
          const fd = new FormData(); fd.append('_token', CSRF); fd.append('action','update_email'); fd.append('id', id); fd.append('email', email);
          const r = await fetch('api/admin_users.php', { method:'POST', body: fd }); const d = await r.json();
          msg.textContent = d.message || (d.success? 'Done':'Failed'); load(document.getElementById('search').value);
          return;
        }
        const fd = new FormData(); fd.append('_token', CSRF); fd.append('action', act); fd.append('id', id);
        const r = await fetch('api/admin_users.php', { method:'POST', body: fd }); const d = await r.json();
        msg.textContent = d.message || (d.success? 'Done':'Failed');
        if (act === 'reset_password' && d.success && d.temp_password){
          alert('Temporary password for user ID '+id+': '+d.temp_password);
        }
        load(document.getElementById('search').value);
      });
    });
  }
  document.getElementById('searchBtn').addEventListener('click', ()=> load(document.getElementById('search').value));
  load();
</script>
