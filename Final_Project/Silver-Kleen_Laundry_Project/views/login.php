<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial email and password fields with the shared validation attributes.
 *
 * Independently developed:
 * - Single sign-in door, including where an already signed-in customer or admin is sent.
 * - Page copy and the photo beside the form.
 */
// Sign-in page: the single door into customer and admin areas.
require_once __DIR__ . '/../core/core.php';
if (is_logged_in()) redirect(is_admin() ? 'views/admin/orders.php' : 'views/account/my_account.php');
$pageTitle = 'Sign in';
include __DIR__ . '/layout/header.php';
?>
<section class="section">
  <div class="container auth-grid">
    <div class="auth-aside">
      <span class="eyebrow">Welcome back</span>
      <h1>Fresh starts <em>start here.</em></h1>
      <p>Sign in to check out, follow your orders and see their status as we work.</p>
      <?php $mediaPlacement = 'auth'; $mediaClass = 'media-soft'; include __DIR__ . '/partials/section_media.php'; ?>
    </div>
    <form class="card form-card" method="post" action="<?= e(base_url('actions/login_action.php')) ?>" data-validate>
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <h2>Sign in</h2>
      <div class="field">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" required maxlength="100" autocomplete="email" value="<?= old('email') ?>" data-msg-required="Enter your email address." data-msg-type="Enter a valid email address, for example name@example.com.">
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required maxlength="72" autocomplete="current-password" data-msg-required="Enter your password.">
      </div>
      <button class="btn btn-primary btn-block" type="submit">Sign in</button>
      <p class="form-alt">New to Silver Kleen? <a href="<?= e(base_url('views/register.php')) ?>">Create an account</a></p>
    </form>
  </div>
</section>
<?php include __DIR__ . '/layout/footer.php'; ?>
