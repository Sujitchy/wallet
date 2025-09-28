<?php
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/csrf.php';
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['_token'] ?? null)) {
        $error = 'Invalid CSRF token';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm'] ?? '';
        if ($password !== $confirm) {
            $error = 'Passwords do not match';
        } else {
            [$ok, $msg] = register($name, $email, $password);
            if ($ok) {
                $success = 'Registered successfully. Please log in.';
            } else {
                $error = $msg;
            }
        }
    }
}
require_once __DIR__ . '/partials/header.php';
?>
<section class="max-w-md mx-auto px-4 py-12">
  <div class="bg-white shadow rounded-xl p-6">
    <h2 class="text-2xl font-bold mb-4">Create account</h2>
    <?php if ($error): ?>
      <div class="mb-4 p-3 rounded bg-red-50 text-red-700 text-sm"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="mb-4 p-3 rounded bg-green-50 text-green-700 text-sm"><?= e($success) ?></div>
    <?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label class="block text-sm font-medium">Name</label>
      <input required name="name" class="mt-1 w-full border rounded-lg px-3 py-2">
      <label class="block text-sm font-medium mt-4">Email</label>
      <input required name="email" type="email" class="mt-1 w-full border rounded-lg px-3 py-2">
      <label class="block text-sm font-medium mt-4">Password</label>
      <input required name="password" type="password" class="mt-1 w-full border rounded-lg px-3 py-2">
      <label class="block text-sm font-medium mt-4">Confirm Password</label>
      <input required name="confirm" type="password" class="mt-1 w-full border rounded-lg px-3 py-2">
      <button class="mt-6 w-full bg-primary text-white py-2 rounded-lg font-semibold">Register</button>
      <p class="text-sm text-slate-600 mt-3">Already have an account? <a class="text-primary" href="login.php">Login</a></p>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
