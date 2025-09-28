<?php
require_once __DIR__ . '/inc/auth.php';
$user = current_user();
if ($user) { header('Location: dashboard.php'); exit; }
require_once __DIR__ . '/partials/header.php';
?>
<section class="max-w-6xl mx-auto px-4 py-12 grid md:grid-cols-2 gap-10 items-center">
  <div>
    <h1 class="text-4xl md:text-5xl font-extrabold leading-tight">Pay, recharge and more with SwiftPay</h1>
    <p class="mt-4 text-lg text-slate-600">Fast, secure and simple payments. Send and receive money using QR codes or contacts.</p>
    <div class="mt-6 flex gap-3">
      <a href="login.php" class="px-5 py-3 bg-primary text-white rounded-lg font-semibold">Login</a>
      <a href="register.php" class="px-5 py-3 border border-primary text-primary rounded-lg font-semibold">Create Account</a>
    </div>
  </div>
  <div class="bg-white rounded-2xl shadow p-6">
    <img class="rounded-xl" src="https://images.unsplash.com/photo-1556742044-3c52d6e88c62?q=80&w=1200&auto=format&fit=crop" alt="Payments">
  </div>
</section>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
