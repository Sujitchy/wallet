<?php
require_once __DIR__ . '/../inc/session.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/settings.php';
require_once __DIR__ . '/../inc/csrf.php';
$__user = current_user();
$current = basename($_SERVER['PHP_SELF'] ?? '');

// Maintenance mode enforcement for non-admins
$maintenance = get_setting('maintenance_mode', '0') === '1';
$isAdmin = is_admin_user($__user);
$isSuper = is_super_admin_user($__user);
$exempt = in_array($current, ['maintenance.php','login.php','logout.php'], true);
if ($maintenance && !$isAdmin && !$exempt) {
  header('Location: ' . base_url('maintenance.php'));
  exit;
}

$siteTitle = get_setting('site_title', $config['app']['name'] ?? 'SwiftPay');
$siteLogo = get_setting('site_logo', '');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($siteTitle) ?></title>
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            primary: '#00baf2', // Paytm blue
            primaryDark: '#002970', // Paytm dark navy
            dark: '#0f172a'
          },
          boxShadow: {
            soft: '0 10px 25px -5px rgba(2, 132, 199, 0.15)'
          }
        }
      }
    }
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <!-- Font Awesome 6 Free (Icons) -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <style> body { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif; } </style>
</head>
<body class="bg-slate-50 text-slate-800 dark:bg-slate-900 dark:text-slate-100 transition-colors">
  <script>
    // Apply saved theme early to avoid FOUC
    (function(){
      try {
        const theme = localStorage.getItem('theme');
        if (theme === 'dark' || (!theme && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
          document.documentElement.classList.add('dark');
        }
      } catch(_) {}
    })();
  </script>
  <header class="sticky top-0 z-30 backdrop-blur supports-[backdrop-filter]:bg-white/70 dark:supports-[backdrop-filter]:bg-slate-900/60 border-b border-slate-200/60 dark:border-slate-800">
    <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
      <a href="<?= e(base_url('index.php')) ?>" class="flex items-center gap-2">
        <?php if ($siteLogo): ?>
          <img src="<?= e(base_url('uploads/' . basename($siteLogo))) ?>" alt="logo" class="w-9 h-9 object-contain rounded">
        <?php else: ?>
          <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-primary to-sky-600 shadow-soft"></div>
        <?php endif; ?>
        <span class="font-extrabold text-xl bg-gradient-to-r from-primaryDark to-sky-600 bg-clip-text text-transparent dark:from-white dark:to-slate-300"><?= e($siteTitle) ?></span>
      </a>
      <div class="hidden md:flex items-center gap-4 text-sm">
        <a href="<?= e(base_url('about.php')) ?>" class="px-2 py-1 rounded hover:text-primary hover:bg-sky-50 dark:hover:bg-slate-800/60 transition">About</a>
        <a href="<?= e(base_url('contact.php')) ?>" class="px-2 py-1 rounded hover:text-primary hover:bg-sky-50 dark:hover:bg-slate-800/60 transition">Contact</a>
        <?php if ($__user): ?>
        <div class="relative">
          <button id="notifBtn" class="inline-flex items-center gap-2 px-3 py-2 rounded border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-primary hover:text-primary transition" aria-label="Notifications">
            <i class="fa-regular fa-bell"></i>
            <span id="notifBadge" class="hidden min-w-[18px] h-[18px] inline-flex items-center justify-center text-[10px] font-semibold text-white bg-rose-600 rounded-full translate-x-1 -translate-y-2">0</span>
          </button>
          <div id="notifPanel" class="hidden absolute right-0 mt-2 w-96 max-w-[90vw] bg-white dark:bg-slate-800 rounded-xl shadow ring-1 ring-slate-200/60 dark:ring-slate-700 overflow-hidden">
            <div class="px-3 py-2 text-sm font-medium border-b border-slate-200 dark:border-slate-700">Replies from Support</div>
            <div id="notifList" class="max-h-80 overflow-auto divide-y divide-slate-100 dark:divide-slate-700">
              <div class="px-3 py-3 text-sm text-slate-500">Loading...</div>
            </div>
            <div class="px-3 py-2 text-right">
              <button id="markAllRead" class="text-xs px-2 py-1 rounded border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/60">Mark all as read</button>
            </div>
          </div>
        </div>
        <?php endif; ?>
        <button id="themeToggle" class="ml-2 inline-flex items-center gap-2 px-3 py-2 rounded border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-primary hover:text-primary transition" aria-label="Toggle theme">
          <svg id="sunIcon" class="w-4 h-4 hidden" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24"><path d="M12 18a6 6 0 1 0 0-12 6 6 0 0 0 0 12Zm0 4a1 1 0 0 1-1-1v-1a1 1 0 1 1 2 0v1a1 1 0 0 1-1 1ZM12 4a1 1 0 0 1-1-1V2a1 1 0 1 1 2 0v1a1 1 0 0 1-1 1Zm8 8a1 1 0 0 1 1-1h1a1 1 0 1 1 0 2h-1a1 1 0 0 1-1-1ZM2 12a1 1 0 0 1 1-1H4a1 1 0 1 1 0 2H3a1 1 0 0 1-1-1Zm15.536 6.95a1 1 0 0 1 1.414 0l.707.708a1 1 0 0 1-1.414 1.414l-.707-.707a1 1 0 0 1 0-1.415ZM4.343 4.343a1 1 0 0 1 1.414 0l.707.707A1 1 0 0 1 5.05 6.464l-.707-.707a1 1 0 0 1 0-1.414Zm12.728-1.414a1 1 0 0 1 1.414 0l.707.707A1 1 0 0 1 18.364 5.05l-.707-.707a1 1 0 0 1 0-1.414ZM4.343 19.657a1 1 0 0 1 1.414 0l.707-.707A1 1 0 0 1 7.464 20.95l-.707.707a1 1 0 0 1-1.414-1.414Z"/></svg>
          <svg id="moonIcon" class="w-4 h-4 hidden" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 1 0 9.79 9.79Z"/></svg>
          Theme
        </button>
      </div>
      <?php if ($__user): ?>
      <button id="menuBtn" class="md:hidden inline-flex items-center gap-2 px-3 py-2 border rounded border-slate-200 dark:border-slate-700">
        <span class="w-5 h-5">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
        </span>
        Menu
      </button>
      <?php endif; ?>
    </div>
  </header>
  <main class="min-h-[80vh]">
  <?php if ($__user): ?>
    <div class="max-w-6xl mx-auto px-4 py-6 flex gap-6">
      <aside class="hidden md:block w-56 shrink-0 bg-white dark:bg-slate-800 rounded-2xl shadow p-4 h-fit sticky top-20 ring-1 ring-slate-200/60 dark:ring-slate-700">
        <div class="flex items-center gap-3 mb-4">
          <?php if (!empty($__user['profile_image'])): ?>
            <img src="<?= e(base_url('uploads/' . basename($__user['profile_image']))) ?>" class="w-10 h-10 rounded-full object-cover ring-2 ring-slate-200 dark:ring-slate-700" alt="avatar">
          <?php else: ?>
            <span class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-primary text-white text-sm shadow-soft">
              <?= isset($__user['name']) ? e(strtoupper(substr($__user['name'],0,1))) : 'P' ?>
            </span>
          <?php endif; ?>
          <div>
            <div class="font-semibold text-sm"><?= e($__user['name'] ?? 'User') ?></div>
            <div class="text-xs text-slate-500"><?= e($__user['email'] ?? '') ?></div>
          </div>
        </div>
        <nav class="space-y-1 text-sm">
          <a class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700/60 <?= $current==='dashboard.php' ? 'bg-sky-50 text-primary font-semibold dark:bg-slate-700/60' : '' ?>" href="<?= e(base_url('dashboard.php')) ?>">
            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75"/></svg>
            Dashboard
          </a>
          <a class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700/60 <?= $current==='contacts.php' ? 'bg-sky-50 text-primary font-semibold dark:bg-slate-700/60' : '' ?>" href="<?= e(base_url('contacts.php')) ?>">
            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9 9 0 100-14.256M15 19.128A9.06 9.06 0 0112 21a9.06 9.06 0 01-3-.5M15 19.128A9.06 9.06 0 0018 18m-6 3a9.06 9.06 0 01-3-.5M6 18a9.06 9.06 0 01-3-.5M3 12a9.06 9.06 0 01.5-3M3 12a9.06 9.06 0 00.5 3M21 12a9.06 9.06 0 00-.5-3M12 3a9.06 9.06 0 013 .5"/></svg>
            Contacts
          </a>
          <a class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700/60 <?= $current==='requests.php' ? 'bg-sky-50 text-primary font-semibold dark:bg-slate-700/60' : '' ?>" href="<?= e(base_url('requests.php')) ?>">
            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m6-6H6"/></svg>
            Requests
          </a>
          <a class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700/60 <?= $current==='scan.php' ? 'bg-sky-50 text-primary font-semibold dark:bg-slate-700/60' : '' ?>" href="<?= e(base_url('scan.php')) ?>">
            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25-15h17.25M6.75 4.5v3.75M17.25 4.5v3.75M6.75 15.75V19.5M17.25 15.75V19.5M4.5 9h15"/></svg>
            Scan & Pay
          </a>
          <a class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700/60 <?= $current==='add_money.php' ? 'bg-sky-50 text-primary font-semibold dark:bg-slate-700/60' : '' ?>" href="<?= e(base_url('add_money.php')) ?>">
            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18m9-9H3"/></svg>
            Add Money
          </a>
          <a class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700/60 <?= $current==='profile.php' ? 'bg-sky-50 text-primary font-semibold dark:bg-slate-700/60' : '' ?>" href="<?= e(base_url('profile.php')) ?>">
            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a8.25 8.25 0 0115 0"/></svg>
            Profile
          </a>
          <?php if ($isSuper): ?>
          <a class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700/60 <?= $current==='admin_settings.php' ? 'bg-sky-50 text-primary font-semibold dark:bg-slate-700/60' : '' ?>" href="<?= e(base_url('admin_settings.php')) ?>">
            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12a7.5 7.5 0 0015 0m-15 0a7.5 7.5 0 0115 0m-15 0H3m18 0h-1.5M10.5 12a1.5 1.5 0 003 0 1.5 1.5 0 00-3 0z"/></svg>
            Admin Settings
          </a>
          <?php endif; ?>
          <?php if ($isAdmin): ?>
          <a class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700/60 <?= $current==='admin_panel.php' ? 'bg-sky-50 text-primary font-semibold dark:bg-slate-700/60' : '' ?>" href="<?= e(base_url('admin_panel.php')) ?>">
            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 6.75h15m-15 4.5h15m-15 4.5H12"/></svg>
            Admin Panel
          </a>
          <a class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700/60 <?= $current==='admin_contacts.php' ? 'bg-sky-50 text-primary font-semibold dark:bg-slate-700/60' : '' ?>" href="<?= e(base_url('admin_contacts.php')) ?>">
            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3h9m-9 3h6M4.5 6A2.25 2.25 0 016.75 3.75h10.5A2.25 2.25 0 0119.5 6v12A2.25 2.25 0 0117.25 20.25H6.75A2.25 2.25 0 014.5 18V6z"/></svg>
            Contact Messages
          </a>
          <?php endif; ?>
          <a class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-900/20 text-red-600" href="<?= e(base_url('logout.php')) ?>">
            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6A2.25 2.25 0 005.25 5.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l3 3m0 0l-3 3m3-3H3"/></svg>
            Logout
          </a>
        </nav>
      </aside>
      <div class="flex-1">
  <?php endif; ?>

  <?php if ($__user): ?>
    <!-- Mobile dropdown menu -->
    <div id="mobileMenu" class="md:hidden hidden border-t bg-white dark:bg-slate-900/70">
      <div class="max-w-6xl mx-auto px-4 py-2 grid grid-cols-2 gap-2 text-sm">
        <a class="px-3 py-2 rounded border <?= $current==='dashboard.php' ? 'border-primary text-primary' : 'border-slate-200 dark:border-slate-700' ?>" href="<?= e(base_url('dashboard.php')) ?>">Dashboard</a>
        <a class="px-3 py-2 rounded border <?= $current==='contacts.php' ? 'border-primary text-primary' : 'border-slate-200 dark:border-slate-700' ?>" href="<?= e(base_url('contacts.php')) ?>">Contacts</a>
        <a class="px-3 py-2 rounded border <?= $current==='requests.php' ? 'border-primary text-primary' : 'border-slate-200 dark:border-slate-700' ?>" href="<?= e(base_url('requests.php')) ?>">Requests</a>
        <a class="px-3 py-2 rounded border <?= $current==='scan.php' ? 'border-primary text-primary' : 'border-slate-200 dark:border-slate-700' ?>" href="<?= e(base_url('scan.php')) ?>">Scan & Pay</a>
        <a class="px-3 py-2 rounded border <?= $current==='add_money.php' ? 'border-primary text-primary' : 'border-slate-200 dark:border-slate-700' ?>" href="<?= e(base_url('add_money.php')) ?>">Add Money</a>
        <a class="px-3 py-2 rounded border <?= $current==='profile.php' ? 'border-primary text-primary' : 'border-slate-200 dark:border-slate-700' ?>" href="<?= e(base_url('profile.php')) ?>">Profile</a>
        <?php if (!empty($__user['is_admin'])): ?>
        <a class="px-3 py-2 rounded border <?= ($current==='admin.php'||$current==='admin_users.php'||$current==='admin_settings.php'||$current==='admin_contacts.php') ? 'border-primary text-primary' : 'border-slate-200 dark:border-slate-700' ?>" href="<?= e(base_url('admin.php')) ?>">Admin</a>
        <a class="px-3 py-2 rounded border <?= $current==='admin_settings.php' ? 'border-primary text-primary' : 'border-slate-200 dark:border-slate-700' ?>" href="<?= e(base_url('admin_settings.php')) ?>">Settings</a>
        <a class="px-3 py-2 rounded border <?= $current==='admin_contacts.php' ? 'border-primary text-primary' : 'border-slate-200 dark:border-slate-700' ?>" href="<?= e(base_url('admin_contacts.php')) ?>">Contacts</a>
        <?php endif; ?>
        <button id="themeToggleMobile" class="px-3 py-2 rounded border border-slate-200 dark:border-slate-700">Toggle Theme</button>
        <a class="px-3 py-2 rounded border border-red-300 text-red-600" href="<?= e(base_url('logout.php')) ?>">Logout</a>
      </div>
    </div>
    <script>
      (function(){
        const btn = document.getElementById('menuBtn');
        const panel = document.getElementById('mobileMenu');
        if (btn && panel){ btn.addEventListener('click', ()=> panel.classList.toggle('hidden')); }

        function applyIcons(){
          const isDark = document.documentElement.classList.contains('dark');
          const sun = document.getElementById('sunIcon');
          const moon = document.getElementById('moonIcon');
          if (sun && moon){
            sun.classList.toggle('hidden', !isDark);
            moon.classList.toggle('hidden', isDark);
          }
        }
        function toggleTheme(){
          const el = document.documentElement;
          const isDark = el.classList.toggle('dark');
          try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch(_) {}
          applyIcons();
        }
        const toggleBtn = document.getElementById('themeToggle');
        const toggleBtnMobile = document.getElementById('themeToggleMobile');
        if (toggleBtn) toggleBtn.addEventListener('click', toggleTheme);
        if (toggleBtnMobile) toggleBtnMobile.addEventListener('click', toggleTheme);
        applyIcons();

        // Notifications (Admin Replies)
        const notifBtn = document.getElementById('notifBtn');
        const notifPanel = document.getElementById('notifPanel');
        const notifList = document.getElementById('notifList');
        const notifBadge = document.getElementById('notifBadge');
        const markAllBtn = document.getElementById('markAllRead');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        let lastReplyIds = [];

        async function loadReplies(){
          if (!notifList) return;
          notifList.innerHTML = '<div class="px-3 py-3 text-sm text-slate-500">Loading...</div>';
          try {
            const res = await fetch('<?= e(base_url('api/replies.php')) ?>');
            const data = await res.json();
            if (!data.success) throw new Error('Failed');
            lastReplyIds = (data.items || []).map(x=>x.reply_id);
            if (notifBadge){
              const c = data.unread_count || 0;
              notifBadge.textContent = String(c);
              notifBadge.classList.toggle('hidden', c === 0);
            }
            if (!data.items || data.items.length === 0) {
              notifList.innerHTML = '<div class="px-3 py-3 text-sm text-slate-500">No replies yet.</div>';
            } else {
              notifList.innerHTML = data.items.map(it => `
                <div class="px-3 py-2 text-sm">
                  <div class="text-xs text-slate-500">${it.created_at}</div>
                  <div class="mt-1 whitespace-pre-wrap">${it.reply_text}</div>
                  <div class="mt-1 text-xs text-slate-500">Regarding your message:</div>
                  <div class="text-xs whitespace-pre-wrap line-clamp-3">${it.original_message}</div>
                </div>
              `).join('');
            }
          } catch (e) {
            notifList.innerHTML = '<div class="px-3 py-3 text-sm text-rose-600">Failed to load replies.</div>';
          }
        }

        function toggleNotif(){
          if (!notifPanel) return;
          notifPanel.classList.toggle('hidden');
          if (!notifPanel.classList.contains('hidden')) {
            loadReplies();
          }
        }
        if (notifBtn) notifBtn.addEventListener('click', toggleNotif);

        async function markAllRead(){
          try {
            if (!lastReplyIds || lastReplyIds.length === 0) return;
            const fd = new FormData();
            fd.append('_token', csrf);
            fd.append('reply_ids', lastReplyIds.join(','));
            const res = await fetch('<?= e(base_url('api/replies_mark_read.php')) ?>', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success && notifBadge) {
              notifBadge.textContent = '0';
              notifBadge.classList.add('hidden');
            }
          } catch (_) {}
        }
        if (markAllBtn) markAllBtn.addEventListener('click', markAllRead);
      })();
    </script>
  <?php endif; ?>
