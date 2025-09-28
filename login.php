<?php
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/csrf.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['_token'] ?? null)) {
        $error = 'Invalid CSRF token';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if (login($email, $password)) {
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Invalid credentials';
    }
}
require_once __DIR__ . '/partials/header.php';
?>
<section class="max-w-md mx-auto px-4 py-12">
  <div class="bg-white shadow rounded-xl p-6">
    <h2 class="text-2xl font-bold mb-4">Login</h2>
    <?php if ($error): ?>
      <div class="mb-4 p-3 rounded bg-red-50 text-red-700 text-sm"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label class="block text-sm font-medium">Email</label>
      <input required name="email" type="email" class="mt-1 w-full border rounded-lg px-3 py-2">
      <label class="block text-sm font-medium mt-4">Password</label>
      <input required name="password" type="password" class="mt-1 w-full border rounded-lg px-3 py-2">
      <button class="mt-6 w-full bg-primary text-white py-2 rounded-lg font-semibold">Sign in</button>
      <p class="text-sm text-slate-600 mt-3">No account? <a class="text-primary" href="register.php">Register</a></p>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
