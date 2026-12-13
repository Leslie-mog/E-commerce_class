<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Suggestion to load the shared scripts at the end of the page.
 *
 * Independently developed:
 * - Footer content: North Legon address, hours, and links.
 * - Sticky form values cleared after the page that needed them.
 */
?>
<?php if (!function_exists('e')) { http_response_code(404); exit; } // partial: only usable inside a page ?>
<?php // Shared footer and scripts. ?>
</main>
<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-brand">
      <a class="brand brand-light" href="<?= e(base_url('index.php')) ?>">
        <span class="brand-mark">SK</span>
        <span class="brand-text"><strong>Silver Kleen</strong><small>Laundry &amp; Dry Cleaning</small></span>
      </a>
      <p>Every garment is cleaned by our own team in North Legon. No outsourcing, clear prices, careful hands.</p>
    </div>
    <div>
      <h2>Visit us</h2>
      <p>Kofi Annan Avenue<br>North Legon, Accra</p>
      <p><a href="tel:+233302904795">+233 30 290 4795</a></p>
    </div>
    <div>
      <h2>Opening hours</h2>
      <p>Monday to Saturday<br>7:00 AM – 6:30 PM</p>
      <p>Closed on Sundays</p>
    </div>
    <div>
      <h2>Explore</h2>
      <ul>
        <li><a href="<?= e(base_url('views/all_products.php')) ?>">Services &amp; prices</a></li>
        <li><a href="<?= e(base_url('index.php')) ?>#how">How it works</a></li>
        <li><a href="<?= e(base_url('index.php')) ?>#faq">FAQ</a></li>
        <li><a href="<?= e(base_url('views/cart.php')) ?>">My basket</a></li>
        <li><a href="<?= e(base_url(is_logged_in() ? 'views/account/my_account.php' : 'views/login.php')) ?>"><?= is_logged_in() ? 'My orders' : 'Sign in' ?></a></li>
        <li><a href="mailto:djolene99@gmail.com">Email us</a></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <span>© <?= date('Y') ?> Silver Kleen Laundry &amp; Dry Cleaning</span>
    <span>North Legon · Accra · Ghana</span>
  </div>
</footer>
<script src="<?= e(base_url('js/validate.js')) ?>"></script>
<script src="<?= e(base_url('js/cart.js')) ?>"></script>
</body>
</html>
<?php forget_input(); // sticky values are only for the page right after a failed submit ?>
