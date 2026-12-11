<?php
// Served at /packages/ as a folder index, so the clean URL needs no .htaccess rewrite.
// Run from the site root so the relative includes below (and in header/404) resolve.
chdir(__DIR__ . '/..');
require_once 'includes/config.php';
require_once 'includes/packages-data.php';
require_once 'includes/csrf.php';

// The enquiry form posts back to /packages/ itself: the live server 301-redirects
// "*.php" URLs to extension-less ones, and a redirect turns a POST into a GET.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require 'package-enquiry-handler.php';
    exit;
}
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

$page     = getPackagesPageData($db);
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
        <div class="service-icon">
          <?php if (!empty($pkg['icon_image'])): ?>
            <img src="<?= SITE_URL ?>/uploads/packages/<?= sanitize($pkg['icon_image']) ?>" alt="" class="pkg-icon-img" width="30" height="30">
          <?php else: ?>
            <?= pkgIcon($pkg['icon'], 26) ?>
          <?php endif; ?>
        </div>
        <h3><?= sanitize($pkg['name']) ?></h3>
        <p><?= sanitize($pkg['description']) ?></p>
        <div class="pkg-price">
          <?php if ($pkg['currency'] !== ''): ?><span class="pkg-price-currency"><?= sanitize($pkg['currency']) ?></span><?php endif; ?>
          <span class="pkg-price-amount"><?= formatPackagePrice($pkg['price']) ?></span>
          <span class="pkg-price-period"><?= packagePeriodLabel($pkg) ?></span>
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
          <?= csrfField() ?>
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
