<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Suggestion for a three-step band and a featured-services grid.
 *
 * Independently developed:
 * - Homepage story: how it works, why Silver Kleen, questions, and the North Legon service.
 * - Which sections use admin photos, and the four services loaded by the front page.
 */
?>
<?php if (!function_exists('e')) { http_response_code(404); exit; } // partial: only usable inside a page ?>
<?php // Home page body (included by index.php, which loads $products). ?>
<?php include __DIR__ . '/partials/orbit_hero.php'; ?>

<section class="steps-band" id="how" aria-labelledby="how-title">
  <div class="container">
    <div class="section-head center">
      <span class="eyebrow">How it works</span>
      <h2 id="how-title">Three steps to <em>fresh.</em></h2>
    </div>
    <?php $mediaPlacement = 'how'; $mediaClass = 'media-wide'; include __DIR__ . '/partials/section_media.php'; ?>
    <ol class="steps">
      <li><span class="step-no">01</span><h3>Choose your services</h3><p>Pick what needs care and see the full price before you pay anything.</p></li>
      <li><span class="step-no">02</span><h3>Book a drop-off slot</h3><p>Choose a day and time that suits you, then pay online or at the counter.</p></li>
      <li><span class="step-no">03</span><h3>Track and collect</h3><p>Follow each garment from received to ready in your account, then collect.</p></li>
    </ol>
  </div>
</section>

<section class="section" aria-labelledby="services-title">
  <div class="container">
    <div class="section-head split">
      <div><span class="eyebrow">Our services</span><h2 id="services-title">Care for every <em>kind of garment.</em></h2></div>
      <a class="link-arrow" href="<?= e(base_url('views/all_products.php')) ?>">View all services <span aria-hidden="true">→</span></a>
    </div>
    <?php if ($catalogError): ?>
      <p class="empty-state">Our service list is temporarily unavailable. Please try again in a moment.</p>
    <?php else: ?>
      <div class="service-grid">
        <?php foreach ($products as $p) include __DIR__ . '/partials/service_card.php'; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="why-band" aria-labelledby="why-title">
  <div class="container why-grid">
    <div>
      <span class="eyebrow eyebrow-light">Why Silver Kleen</span>
      <h2 id="why-title">Local care.<br><em>Better standards.</em></h2>
      <p>Every garment stays with our trained in-house team. No outsourcing, no surprises: just careful cleaning and clear communication.</p>
      <ul class="tick-list">
        <li>Zero garment outsourcing</li>
        <li>Itemised prices before checkout</li>
        <li>Live order tracking from your account</li>
      </ul>
      <a class="btn btn-accent" href="<?= e(base_url('views/all_products.php')) ?>">Explore services</a>
    </div>
    <?php $whyImgs = site_images('why'); ?>
    <div class="why-visual<?= $whyImgs ? ' has-media' : '' ?>">
    <?php $mediaPlacement = 'why'; $mediaClass = 'media-tall'; include __DIR__ . '/partials/section_media.php'; ?>
    <div class="quality-cards" aria-hidden="true">
      <div><span>01</span><strong>Received</strong><small>Every item checked and tagged</small></div>
      <div><span>02</span><strong>Cleaned</strong><small>Handled with specialist care</small></div>
      <div><span>03</span><strong>Ready</strong><small>Pressed, packed, waiting for you</small></div>
    </div>
    </div>
  </div>
</section>

<section class="section" id="faq" aria-labelledby="faq-title">
  <div class="container faq-grid">
    <div>
      <span class="eyebrow">FAQ</span><h2 id="faq-title">Questions,<br><em>answered.</em></h2>
      <?php $mediaPlacement = 'faq'; $mediaClass = 'media-soft'; include __DIR__ . '/partials/section_media.php'; ?>
    </div>
    <div class="faq-list">
      <details open><summary>Do you offer same-day service?</summary><p>Yes. Selected express services can be completed within 24 hours depending on the garment and drop-off time.</p></details>
      <details><summary>Can I wash duvets and curtains?</summary><p>Yes. We deep-clean household items, priced per item or per curtain panel.</p></details>
      <details><summary>How do I pay?</summary><p>Pay securely online with Paystack (Mobile Money or card), or choose Pay at Counter when you drop off.</p></details>
      <details><summary>Do I need an account?</summary><p>You can browse and fill your basket without one. We ask you to sign in at checkout so you can track your order, and your basket is kept.</p></details>
      <details><summary>Where is Silver Kleen located?</summary><p>Kofi Annan Avenue, North Legon, Accra. Open Monday to Saturday, 7:00 AM to 6:30 PM.</p></details>
    </div>
  </div>
</section>
