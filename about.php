<?php
require_once __DIR__ . '/partials/header.php';
?>
<section class="max-w-3xl mx-auto px-4 py-10">
  <h1 class="text-3xl font-bold mb-4">About Us</h1>
  <div class="prose max-w-none">
    <p><strong><?= e(get_setting('site_title', $config['app']['name'] ?? 'SwiftPay')) ?></strong> is a simple, secure wallet application to send and receive money with ease.</p>
    <p>Our mission is to make digital payments fast, reliable, and accessible for everyone. With features like QR payments, contacts, requests, and multi-method top-ups, we aim to simplify your everyday transactions.</p>
    <h2>What we offer</h2>
    <ul>
      <li>Instant transfers to wallet addresses</li>
      <li>Top-up with Card, Net Banking, or Crypto</li>
      <li>Payment requests and notifications</li>
      <li>Clean, modern interface</li>
    </ul>
    <h2>Contact</h2>
    <p>Have questions? <a href="<?= e(base_url('contact.php')) ?>" class="text-primary">Reach out to us</a> and we’ll get back to you soon.</p>
  </div>
</section>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
