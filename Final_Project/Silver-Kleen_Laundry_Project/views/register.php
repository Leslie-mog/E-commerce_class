<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial suggestions for the field list and confirm-password match.
 *
 * Independently developed:
 * - Account form for name, email, Ghana phone, and city, without signing the person in.
 * - Page copy and the note that a guest basket will be waiting after sign-in.
 */
// Registration. On success the user is sent to the login page (they are not signed in automatically).
require_once __DIR__ . '/../core/core.php';
if (is_logged_in()) redirect('views/account/my_account.php');
$pageTitle = 'Create an account';
include __DIR__ . '/layout/header.php';
?>
<section class="section">
  <div class="container auth-grid">
    <div class="auth-aside">
      <span class="eyebrow">Create account</span>
      <h1>Your laundry, <em>better organised.</em></h1>
      <p>One account to book, pay and follow every garment.</p>
      <ul class="tick-list"><li>Your basket is kept when you sign up</li><li>Live order tracking</li><li>Full order history</li></ul>
      <?php $mediaPlacement = 'auth'; $mediaClass = 'media-soft'; include __DIR__ . '/partials/section_media.php'; ?>
    </div>
    <form class="card form-card" method="post" action="<?= e(base_url('actions/register_action.php')) ?>" data-validate>
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <h2>Create your account</h2>
      <div class="field">
        <label for="name">Full name</label>
        <input id="name" name="name" required minlength="3" maxlength="100" autocomplete="name" value="<?= old('name') ?>" data-rule="person-name" data-msg-required="Enter your full name.">
      </div>
      <div class="field">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" required maxlength="100" autocomplete="email" value="<?= old('email') ?>" data-msg-required="Enter your email address." data-msg-type="Enter a valid email address, for example name@example.com.">
      </div>
      <div class="form-row">
        <div class="field">
          <label for="contact">Phone number</label>
          <input id="contact" name="contact" type="tel" required maxlength="20" autocomplete="tel" placeholder="024 123 4567" value="<?= old('contact') ?>" data-rule="phone-gh" data-msg-required="Enter your phone number.">
        </div>
        <div class="field">
          <label for="city">City / area</label>
          <input id="city" name="city" required minlength="2" maxlength="50" autocomplete="address-level2" value="<?= old('city', 'North Legon') ?>" data-rule="label" data-msg-required="Enter your city or area.">
        </div>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" data-rule="password" aria-describedby="password-hint" data-msg-required="Create a password.">
        <small class="field-hint" id="password-hint">8–72 characters with an uppercase letter, a lowercase letter and a number.</small>
      </div>
      <div class="field">
        <label for="confirm_password">Confirm password</label>
        <input id="confirm_password" name="confirm_password" type="password" required maxlength="72" autocomplete="new-password" data-match="password" data-msg-required="Type your password again.">
      </div>
      <button class="btn btn-primary btn-block" type="submit">Create account</button>
      <p class="form-alt">Already have an account? <a href="<?= e(base_url('views/login.php')) ?>">Sign in</a></p>
    </form>
  </div>
</section>
<?php include __DIR__ . '/layout/footer.php'; ?>
