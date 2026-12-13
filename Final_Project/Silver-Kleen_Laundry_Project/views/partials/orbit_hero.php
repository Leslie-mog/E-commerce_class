<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Draft of the spinning card markup and inline icons.
 *
 * Independently developed:
 * - Homepage headline, actions, and stats, with admin photos in the ring when they have been uploaded.
 * - Glass cards for the fixed service highlights when a photo is not set.
 */
?>
<?php if (!function_exists('e')) { http_response_code(404); exit; } // partial: only usable inside a page ?>
<?php
// Orbit hero: editorial headline beside a portrait inside a slowly spinning 3D ring of glass and photo cards.
// Photos come from the admin "Homepage media" page; glass cards are fixed service highlights.
require_once __DIR__.'/../../classes/SiteMediaClass.php';
$heroMedia = landing_media();
$heroImages = $heroMedia['images'];
$portrait = $heroImages[0] ?? null;
$esc = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$icons = [
    'shirt'  => '<path d="M8 3 4 6l2 4 2-1v12h8V9l2 1 2-4-4-3c-.5 1.5-2 2.5-4 2.5S8.5 4.5 8 3Z"/>',
    'hanger' => '<path d="M12 7a2 2 0 1 1 2-2c0 1-2 1.5-2 3v1L3 15c-1 .6-.6 2 .5 2h17c1.1 0 1.5-1.4.5-2l-9-6"/>',
    'iron'   => '<path d="M3 17h17v-3a6 6 0 0 0-6-6H8l1-3h7"/><path d="M3 17l2-6h9"/>',
    'drop'   => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11Z"/>',
    'spark'  => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>',
];
$glass = [
    ['shirt','Shirts','Washed & pressed'], ['hanger','Suits','Dry cleaned'], ['spark','Kente & Agbada','Specialist care'],
    ['drop','Stains','Treated by hand'], ['iron','Pressing','Crisp finish'], ['hanger','Gowns','Bridal care'],
];
// Interleave photo tiles (when uploaded) with glass cards, 10 tiles around the ring.
$tiles = [];
for ($i = 0; $i < 10; $i++) {
    if ($heroImages && $i % 2 === 1) $tiles[] = ['photo', $heroImages[intdiv($i, 2) % count($heroImages)]];
    else $tiles[] = ['glass', $glass[$i % count($glass)]];
}
?>
<section class="orbit-hero" aria-labelledby="orbit-hero-title">
  <div class="orbit-copy">
    <span class="orbit-eyebrow sk-reveal" style="--d:0"><i></i> In-house garment care · North Legon</span>
    <h1 id="orbit-hero-title" class="sk-reveal" style="--d:1">Garments cared for,<br><em>beautifully.</em></h1>
    <p class="sk-reveal" style="--d:2">Laundry, dry cleaning and pressing, all handled by our own team in Accra. Book online, drop off in minutes, collect it perfect.</p>
    <div class="orbit-actions sk-reveal" style="--d:3">
      <a class="orbit-btn orbit-btn-primary" href="<?= $esc(base_url('views/all_products.php')) ?>">Book a service <span aria-hidden="true">→</span></a>
      <a class="orbit-btn orbit-btn-ghost" href="<?= $esc(base_url('views/all_products.php')) ?>">See prices</a>
    </div>
    <dl class="orbit-stats sk-reveal" style="--d:4">
      <div><dt>24h</dt><dd>Express turnaround</dd></div>
      <div><dt>100%</dt><dd>Cleaned on-site</dd></div>
      <div><dt>6 days</dt><dd>Open Mon–Sat</dd></div>
    </dl>
  </div>

  <div class="orbit-stage sk-reveal" style="--d:2" aria-hidden="true">
    <div class="orbit-scene">
      <div class="orbit-ring">
        <?php foreach ($tiles as $i => [$kind, $tile]): ?>
          <div class="orbit-tile orbit-tile-<?= $kind ?>" style="--i:<?= $i ?>"><div class="orbit-face">
            <?php if ($kind === 'photo'): ?>
              <img src="<?= $esc($tile['url']) ?>" alt="" loading="lazy">
            <?php else: ?>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><?= $icons[$tile[0]] ?></svg>
              <strong><?= $esc($tile[1]) ?></strong><small><?= $esc($tile[2]) ?></small>
            <?php endif; ?>
          </div></div>
        <?php endforeach; ?>
      </div>
      <div class="orbit-portrait">
        <?php if ($heroMedia['video']): ?>
          <video autoplay muted loop playsinline preload="metadata" <?= ($heroMedia['video']['poster'] ?? $portrait['url'] ?? null) ? 'poster="'.$esc($heroMedia['video']['poster'] ?? $portrait['url']).'"' : '' ?>><source src="<?= $esc($heroMedia['video']['url']) ?>" type="<?= $esc($heroMedia['video']['type']) ?>"></video>
        <?php elseif ($heroImages): foreach ($heroImages as $i => $image): ?>
          <img class="hero-slide<?= $i === 0 ? ' is-active' : '' ?>" src="<?= $esc($image['url']) ?>" alt="<?= $esc($image['alt']) ?>" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
        <?php endforeach; else: ?>
          <div class="orbit-portrait-fallback"><span>SK</span><small>Silver Kleen</small></div>
        <?php endif; ?>
      </div>
    </div>

    <svg class="orbit-lines" viewBox="0 0 560 560" preserveAspectRatio="none">
      <path d="M118 120 C 170 150, 200 190, 236 220"/>
      <path d="M470 300 C 430 300, 400 290, 360 280"/>
      <path d="M120 450 C 170 430, 200 400, 236 370"/>
    </svg>
    <div class="orbit-note orbit-note-a"><b>Ready in 24h</b><span>Express on most items</span></div>
    <div class="orbit-note orbit-note-b"><b>Free stain check</b><span>Every garment, on arrival</span></div>
    <div class="orbit-note orbit-note-c"><b>Kofi Annan Ave</b><span>North Legon, Accra</span></div>

    <svg class="orbit-badge" viewBox="0 0 120 120">
      <defs><path id="orbit-badge-path" d="M60 60 m-44 0 a44 44 0 1 1 88 0 a44 44 0 1 1 -88 0"/></defs>
      <circle cx="60" cy="60" r="58"/>
      <text><textPath href="#orbit-badge-path" textLength="272" lengthAdjust="spacingAndGlyphs">SILVER KLEEN · NORTH LEGON · GARMENT CARE ·</textPath></text>
      <text class="orbit-badge-mark" x="60" y="66" text-anchor="middle">SK</text>
    </svg>
  </div>
</section>
