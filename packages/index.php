<?php
// Served at /packages/ as a folder index, so the clean URL needs no .htaccess rewrite.
// Run from the site root so the relative includes below (and in header/404) resolve.
chdir(__DIR__ . '/..');
require_once 'includes/config.php';
require_once 'includes/packages-data.php';
$db = getDB();

// The page stays hidden from visitors until it's published (settings key
// 'packages_published' = 1). Logged-in admin users can always preview it.
$publishedStmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key='packages_published'");
$publishedStmt->execute();
$isPublished = $publishedStmt->fetchColumn() === '1';
if (!$isPublished && !isLoggedIn()) {
    $currentPage = '404';
    require '404.php';
    exit;
}

$page     = getPackagesPageData();
$packages = array_values(array_filter($page['packages'], fn($p) => !empty($p['active'])));

$pageTitle      = 'Packages';
$seoTitle       = $page['seo']['title'];
$seoDescription = $page['seo']['description'];
if (!empty($page['seo']['og_image'])) {
    $ogImage = rtrim(SITE_URL, '/') . '/uploads/sections/' . $page['seo']['og_image'];
}
$pageStyles  = ['/assets/css/packages.css'];
$currentPage = 'packages'; // the script itself is index.php — tell header.php which page this is

require_once 'includes/header.php';

echo renderBreadcrumbs([
    ['label' => 'Home', 'url' => '/'],
    ['label' => 'Packages', 'url' => null],
]);

// Line icons in the same style as the rest of the site (stroke = currentColor).
function pkgIcon($name, $size = 24) {
    $svg = '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
    $icons = [
        'website'     => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',
        'google-ads'  => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'meta-ads'    => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>',
        'seo'         => '<polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>',
        'check'       => '<polyline points="20 6 9 17 4 12"/>',
        'arrow-down'  => '<line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/>',
        'chat'        => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'question'    => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 2-3 4"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'code'        => '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>',
        'cart'        => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
        'layers'      => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'target'      => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
        'palette'     => '<path d="M12 22a10 10 0 1 1 10-10c0 2.8-2.2 4-4 4h-1.8a2 2 0 0 0-1.4 3.4A1.6 1.6 0 0 1 12 22z"/><circle cx="7.5" cy="10.5" r="1"/><circle cx="12" cy="7.5" r="1"/><circle cx="16.5" cy="10.5" r="1"/>',
        'tag'         => '<path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
        'badge'       => '<circle cx="12" cy="8" r="7"/><polyline points="8.2 13.9 7 23 12 20 17 23 15.8 13.9"/>',
        'headset'     => '<path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>',
        'handshake'   => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'phone'       => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12 19.79 19.79 0 0 1 1.61 3.41 2 2 0 0 1 3.6 1h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 8.91a16 16 0 0 0 6 6l.81-.81a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'mail'        => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
        'refresh'     => '<polyline points="23 4 23 10 17 10"/><path d="M20.5 15a9 9 0 1 1-2.1-9.4L23 10"/>',
    ];
    return $svg . ($icons[$name] ?? $icons['check']) . '</svg>';
}

// "999 / month", with the currency in front when one is set
function pkgPriceLabel($pkg) {
    return $pkg['currency'] . $pkg['price'] . ' / ' . $pkg['billing_period'];
}

$hero   = $page['hero'];
$plans  = $page['packages_section'];
$how    = $page['how_it_works'];
$custom = $page['custom_solutions'];
$trust  = $page['trust'];
$faq    = $page['faq'];
$form   = $page['enquiry_form'];

if ($faq['enabled'] && $faq['items']) {
    $faqSchema = [
        '@context'   => 'https://schema.org',
        '@type'      => 'FAQPage',
        'mainEntity' => array_map(fn($f) => [
            '@type' => 'Question',
            'name'  => $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
        ], $faq['items']),
    ];
    echo '<script type="application/ld+json">' . json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
}
?>

<?php if (!$isPublished): ?>
<div class="pkg-preview-bar" role="status">Preview — this page is hidden from visitors until it is published.</div>
<?php endif; ?>

<?php if ($hero['enabled']): ?>
<section class="page-hero">
  <div class="container">
    <span class="section-label"><?= sanitize($hero['eyebrow']) ?></span>
    <h1><?= sanitize($hero['title_line1']) ?><br><?= sanitize($hero['title_line2']) ?></h1>
    <p><?= sanitize($hero['description']) ?></p>
    <div class="pkg-hero-actions">
      <a href="#packages" class="btn btn-primary"><?= sanitize($hero['primary_cta']) ?> <?= pkgIcon('arrow-down', 18) ?></a>
      <button type="button" class="btn btn-outline" data-enquire=""><?= pkgIcon('chat', 18) ?> <?= sanitize($hero['secondary_cta']) ?></button>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($plans['enabled'] && $packages): ?>
<!-- Monthly Packages -->
<section class="section pkg-plans" id="packages">
  <div class="container">
    <div class="section-header">
      <span class="section-label"><?= sanitize($plans['eyebrow']) ?></span>
      <h2><?= sanitize($plans['heading']) ?></h2>
    </div>
    <div class="pkg-grid">
      <?php foreach ($packages as $pkg): ?>
      <article class="service-card pkg-card" id="package-<?= sanitize($pkg['slug']) ?>">
        <div class="service-icon"><?= pkgIcon($pkg['icon'], 26) ?></div>
        <h3><?= sanitize($pkg['name']) ?></h3>
        <p><?= sanitize($pkg['description']) ?></p>
        <div class="pkg-price">
          <?php if ($pkg['currency'] !== ''): ?><span class="pkg-price-currency"><?= sanitize($pkg['currency']) ?></span><?php endif; ?>
          <span class="pkg-price-amount"><?= sanitize($pkg['price']) ?></span>
          <span class="pkg-price-period">/ <?= sanitize($pkg['billing_period']) ?></span>
        </div>
        <ul class="pkg-features">
          <?php foreach ($pkg['features'] as $feature): ?>
          <li><?= pkgIcon('check', 16) ?><span><?= sanitize($feature) ?></span></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($pkg['note'] !== ''): ?>
        <p class="pkg-note"><?= sanitize($pkg['note']) ?></p>
        <?php endif; ?>
        <button type="button" class="btn btn-primary pkg-card-cta" data-enquire="<?= sanitize($pkg['slug']) ?>">
          <?= pkgIcon('chat', 18) ?> <?= sanitize($pkg['cta_label']) ?>
        </button>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($how['enabled'] && $how['steps']): ?>
<!-- How It Works (same layout as the Services page) -->
<section class="section section-alt">
  <div class="container">
    <div class="section-header process-header">
      <span class="section-label"><?= sanitize($how['eyebrow']) ?></span>
      <h2><?= sanitize($how['heading']) ?></h2>
    </div>
    <div class="process-flow">
      <?php foreach ($how['steps'] as $i => $step): ?>
      <?php if ($i > 0): ?><div class="process-arrow">→</div><?php endif; ?>
      <div class="process-step">
        <div class="process-num"><?= sprintf('%02d', $i + 1) ?></div>
        <h3><?= sanitize($step['title']) ?></h3>
        <p><?= sanitize($step['text']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($custom['enabled']): ?>
<!-- Custom Solutions (same layout as the home page "Why Choose Us") -->
<section class="section">
  <div class="container">
    <div class="why-grid">
      <div>
        <span class="section-label"><?= sanitize($custom['eyebrow']) ?></span>
        <h2><?= sanitize($custom['heading']) ?></h2>
        <p class="pkg-custom-desc"><?= sanitize($custom['description']) ?></p>
        <button type="button" class="btn btn-primary" data-enquire="custom"><?= sanitize($custom['cta_label']) ?></button>
      </div>
      <div class="why-list pkg-custom-list">
        <?php foreach ($custom['services'] as $svc): ?>
        <div class="why-item">
          <div class="why-check"><?= pkgIcon($svc['icon'], 14) ?></div>
          <div><h3><?= sanitize($svc['title']) ?></h3></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($trust['enabled'] && $trust['items']): ?>
<!-- Trust -->
<section class="section section-alt">
  <div class="container">
    <div class="pkg-trust-grid">
      <?php foreach ($trust['items'] as $item): ?>
      <div class="service-card">
        <div class="service-icon"><?= pkgIcon($item['icon'], 26) ?></div>
        <h3><?= sanitize($item['title']) ?></h3>
        <p><?= sanitize($item['text']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($faq['enabled'] && $faq['items']): ?>
<!-- FAQ (same look as the location pages, collapsible) -->
<section class="section">
  <div class="container">
    <div class="section-header">
      <span class="section-label"><?= sanitize($faq['eyebrow']) ?></span>
      <h2><?= sanitize($faq['heading']) ?></h2>
    </div>
    <div class="pkg-faq">
      <?php foreach ($faq['items'] as $item): ?>
      <details class="location-faq-item pkg-faq-item">
        <summary>
          <span class="location-faq-icon"><?= pkgIcon('question', 20) ?></span>
          <span class="pkg-faq-q"><?= sanitize($item['q']) ?></span>
          <span class="pkg-faq-toggle" aria-hidden="true"></span>
        </summary>
        <p><?= nl2br(sanitize($item['a'])) ?></p>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Enquiry popup (same design as the site's contact popup) -->
<div class="contact-modal pkg-modal" id="pkgModal" role="dialog" aria-modal="true" aria-labelledby="pkgModalTitle">
  <button type="button" class="project-modal-close" id="pkgModalClose" aria-label="Close">&times;</button>
  <div class="contact-modal-inner">
    <div class="contact-card-wrap">
      <div class="contact-card-info">
        <div class="contact-card-info-inner">
          <h3 id="pkgModalTitle"><?= sanitize($form['heading']) ?></h3>
          <p><?= sanitize($form['intro']) ?></p>
          <div class="pkg-selected" id="pkgSelected" hidden>
            <span class="pkg-selected-label">Selected package</span>
            <strong id="pkgSelectedName"></strong>
            <span id="pkgSelectedPrice"></span>
          </div>
          <div class="contact-info-item">
            <?= pkgIcon('phone', 18) ?>
            <a href="tel:<?= sanitize($settings['phone'] ?? '') ?>"><?= sanitize($settings['phone'] ?? '') ?></a>
          </div>
          <div class="contact-info-item">
            <?= pkgIcon('mail', 18) ?>
            <a href="mailto:<?= sanitize($settings['email'] ?? '') ?>"><?= sanitize($settings['email'] ?? '') ?></a>
          </div>
        </div>
        <div class="contact-card-circle"></div>
      </div>

      <div class="contact-card-form">
        <div id="pkgFormSuccess" class="form-success"><?= sanitize($form['success']) ?></div>
        <div id="pkgFormError" class="form-error" role="alert"></div>
        <form class="contact-form contact-form-underline" id="pkgEnquiryForm" novalidate data-endpoint="<?= sanitize($form['endpoint']) ?>">
          <div class="form-row">
            <div class="form-group">
              <label for="pkg-name">Full Name *</label>
              <input type="text" id="pkg-name" name="full_name" autocomplete="name" required maxlength="120" placeholder="John Smith">
              <small class="pkg-field-error"></small>
            </div>
            <div class="form-group">
              <label for="pkg-business">Business Name *</label>
              <input type="text" id="pkg-business" name="business_name" autocomplete="organization" required maxlength="160" placeholder="Your business">
              <small class="pkg-field-error"></small>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="pkg-email">Email Address *</label>
              <input type="email" id="pkg-email" name="email" autocomplete="email" required maxlength="190" placeholder="you@example.com">
              <small class="pkg-field-error"></small>
            </div>
            <div class="form-group">
              <label for="pkg-phone">Contact Number *</label>
              <input type="tel" id="pkg-phone" name="phone" autocomplete="tel" required maxlength="30" placeholder="+61 400 000 000">
              <small class="pkg-field-error"></small>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="pkg-country">Country *</label>
              <input type="text" id="pkg-country" name="country" autocomplete="country-name" list="pkgCountries" required maxlength="80" placeholder="Australia">
              <datalist id="pkgCountries">
                <option value="Australia"><option value="New Zealand"><option value="United Kingdom"><option value="United States">
                <option value="United Arab Emirates"><option value="Sri Lanka"><option value="Canada"><option value="Singapore">
              </datalist>
              <small class="pkg-field-error"></small>
            </div>
            <div class="form-group">
              <label for="pkg-website">Existing Website (optional)</label>
              <input type="text" id="pkg-website" name="website" inputmode="url" autocomplete="url" maxlength="255" placeholder="yourbusiness.com">
              <small class="pkg-field-error"></small>
            </div>
          </div>
          <div class="form-group">
            <label for="pkg-package">Selected Package *</label>
            <select id="pkg-package" name="package" required>
              <option value="">Select a package…</option>
              <?php foreach ($packages as $pkg): ?>
              <option value="<?= sanitize($pkg['slug']) ?>" data-price="<?= sanitize(pkgPriceLabel($pkg)) ?>"><?= sanitize($pkg['name']) ?> — <?= sanitize(pkgPriceLabel($pkg)) ?></option>
              <?php endforeach; ?>
              <option value="custom">Custom solution</option>
              <option value="not-sure">Not sure yet</option>
            </select>
            <small class="pkg-field-error"></small>
          </div>
          <div class="form-group">
            <label for="pkg-requirements">Additional Requirements</label>
            <textarea id="pkg-requirements" name="requirements" maxlength="3000" placeholder="Tell us about your business and what you'd like to achieve"></textarea>
            <small class="pkg-field-error"></small>
          </div>
          <div class="form-group">
            <label for="pkg-captcha">Type the word shown *</label>
            <div class="captcha-row">
              <img id="pkgCaptchaImage" class="captcha-image" alt="Verification word" width="230" height="60">
              <button type="button" class="captcha-refresh" id="pkgCaptchaRefresh" aria-label="Show a different word">↻</button>
            </div>
            <input type="text" id="pkg-captcha" name="captcha" required maxlength="6" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Enter the word">
            <small class="pkg-field-error"></small>
          </div>

          <!-- Spam trap: hidden from people, often filled in by bots. Checked server-side. -->
          <div class="pkg-hp" aria-hidden="true">
            <label for="pkg-hp-field">Leave this field empty</label>
            <input type="text" id="pkg-hp-field" name="company_url" tabindex="-1" autocomplete="off">
          </div>

          <button type="submit" class="btn btn-primary"><?= sanitize($form['submit_label']) ?></button>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="/assets/js/packages.js?v=<?= @filemtime(__DIR__ . '/../assets/js/packages.js') ?: time() ?>" defer></script>

<?php require_once 'includes/footer.php'; ?>
