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

// Minimal line icons (24×24, stroke = currentColor) plus the two ad-platform marks.
function pkgIcon($name, $size = 24) {
    $stroke = '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
    $icons = [
        'website'    => $stroke . '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>',
        'seo'        => $stroke . '<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg>',
        'google-ads' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" aria-hidden="true"><line x1="10.6" y1="5.6" x2="5.6" y2="14.2" stroke="#FBBC04" stroke-width="5" stroke-linecap="round"/><line x1="10.6" y1="5.6" x2="17.6" y2="17.6" stroke="#4285F4" stroke-width="5" stroke-linecap="round"/><circle cx="5.6" cy="17.8" r="2.6" fill="#34A853"/></svg>',
        'meta-ads'   => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="#0866FF" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M3.5 12c0-3 1.7-5 3.7-5 3.3 0 6.3 10 9.6 10 2 0 3.7-2 3.7-5s-1.7-5-3.7-5c-3.3 0-6.3 10-9.6 10-2 0-3.7-2-3.7-5z"/></svg>',
        'check'      => $stroke . '<polyline points="20 6 9 17 4 12"/></svg>',
        'arrow-down' => $stroke . '<line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>',
        'arrow-right'=> $stroke . '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>',
        'chat'       => $stroke . '<path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5z"/></svg>',
        'code'       => $stroke . '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>',
        'cart'       => $stroke . '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>',
        'layers'     => $stroke . '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>',
        'target'     => $stroke . '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/></svg>',
        'palette'    => $stroke . '<path d="M12 22a10 10 0 1 1 10-10c0 2.8-2.2 4-4 4h-1.8a2 2 0 0 0-1.4 3.4A1.6 1.6 0 0 1 12 22z"/><circle cx="7.5" cy="10.5" r="1"/><circle cx="12" cy="7.5" r="1"/><circle cx="16.5" cy="10.5" r="1"/></svg>',
        'tag'        => $stroke . '<path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>',
        'badge'      => $stroke . '<circle cx="12" cy="8" r="7"/><polyline points="8.2 13.9 7 23 12 20 17 23 15.8 13.9"/></svg>',
        'headset'    => $stroke . '<path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>',
        'handshake'  => $stroke . '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/></svg>',
        'refresh'    => $stroke . '<polyline points="23 4 23 10 17 10"/><path d="M20.5 15a9 9 0 1 1-2.1-9.4L23 10"/></svg>',
    ];
    return $icons[$name] ?? $icons['check'];
}

$hero   = $page['hero'];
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
<!-- ===== HERO ===== -->
<section class="pkg-hero no-reveal">
  <div class="container pkg-hero-grid">
    <div class="pkg-hero-content">
      <span class="pkg-eyebrow"><?= sanitize($hero['eyebrow']) ?></span>
      <h1 class="pkg-hero-title">
        <span><?= sanitize($hero['title_line1']) ?></span>
        <span class="pkg-hero-title-accent"><?= sanitize($hero['title_line2']) ?></span>
      </h1>
      <p class="pkg-hero-desc"><?= sanitize($hero['description']) ?></p>
      <div class="pkg-hero-actions">
        <a href="#packages" class="pkg-btn pkg-btn-yellow"><?= sanitize($hero['primary_cta']) ?> <?= pkgIcon('arrow-down', 18) ?></a>
        <button type="button" class="pkg-btn pkg-btn-outline" data-enquire=""><?= pkgIcon('chat', 18) ?> <?= sanitize($hero['secondary_cta']) ?></button>
      </div>
    </div>

    <div class="pkg-hero-visual" aria-hidden="true">
      <?php if (!empty($hero['image'])): ?>
        <img src="<?= SITE_URL ?>/uploads/sections/<?= sanitize($hero['image']) ?>" alt="" class="pkg-hero-img" width="640" height="480">
      <?php else: ?>
      <div class="pkg-visual-glow"></div>
      <div class="pkg-laptop">
        <div class="pkg-laptop-screen">
          <div class="pkg-mock-nav">
            <?php if (!empty($settings['logo'])): ?>
              <img src="<?= SITE_URL ?>/uploads/branding/<?= sanitize($settings['logo']) ?>" alt="" class="pkg-mock-logo">
            <?php else: ?>
              <span class="pkg-mock-brand">creative<b>elements.</b></span>
            <?php endif; ?>
            <span class="pkg-mock-links"><i></i><i></i><i></i></span>
          </div>
          <div class="pkg-mock-body">
            <div class="pkg-mock-copy">
              <strong>Grow Your<br>Business Online</strong>
              <span class="pkg-mock-line"></span>
              <span class="pkg-mock-line short"></span>
              <span class="pkg-mock-btn">Get Started</span>
            </div>
            <div class="pkg-mock-chart">
              <span style="height:38%"></span><span style="height:52%"></span><span style="height:46%"></span><span style="height:68%"></span><span style="height:82%"></span>
            </div>
          </div>
          <svg class="pkg-mock-wave" viewBox="0 0 400 80" preserveAspectRatio="none"><path d="M0 50 C80 10 160 80 240 40 S360 20 400 30 L400 80 L0 80Z"/></svg>
        </div>
        <div class="pkg-laptop-base"></div>
      </div>
      <div class="pkg-phone">
        <div class="pkg-phone-screen">
          <span class="pkg-phone-notch"></span>
          <strong>Grow Your Business Online</strong>
          <span class="pkg-mock-line"></span>
          <span class="pkg-mock-btn">Get Started</span>
          <svg class="pkg-mock-wave" viewBox="0 0 100 60" preserveAspectRatio="none"><path d="M0 35 C25 10 50 55 75 25 S100 20 100 20 L100 60 L0 60Z"/></svg>
        </div>
      </div>
      <div class="pkg-float-chip">
        <span class="pkg-float-chip-icon"><?= pkgIcon('check', 14) ?></span>
        Transparent monthly pricing
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($page['packages_section']['enabled'] && $packages): ?>
<!-- ===== PACKAGES ===== -->
<section class="pkg-plans" id="packages" aria-labelledby="packagesHeading">
  <div class="container">
    <h2 id="packagesHeading" class="sr-only"><?= sanitize($page['packages_section']['heading']) ?></h2>
    <div class="pkg-grid">
      <?php foreach ($packages as $pkg): ?>
      <article class="pkg-card" id="package-<?= sanitize($pkg['slug']) ?>">
        <div class="pkg-card-icon pkg-icon-<?= sanitize($pkg['icon']) ?>"><?= pkgIcon($pkg['icon'], 26) ?></div>
        <h3 class="pkg-card-title"><?= sanitize($pkg['name']) ?></h3>
        <p class="pkg-card-desc"><?= sanitize($pkg['description']) ?></p>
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
        <p class="pkg-card-note"><?= sanitize($pkg['note']) ?></p>
        <?php endif; ?>
        <button type="button" class="pkg-btn pkg-btn-blue pkg-card-cta" data-enquire="<?= sanitize($pkg['slug']) ?>">
          <?= pkgIcon('chat', 18) ?> <?= sanitize($pkg['cta_label']) ?>
        </button>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($how['enabled'] && $how['steps']): ?>
<!-- ===== HOW IT WORKS ===== -->
<section class="pkg-section pkg-section-alt">
  <div class="container">
    <div class="pkg-section-head">
      <span class="pkg-eyebrow"><?= sanitize($how['eyebrow']) ?></span>
      <h2><?= sanitize($how['heading']) ?></h2>
    </div>
    <ol class="pkg-steps">
      <?php foreach ($how['steps'] as $i => $step): ?>
      <li class="pkg-step">
        <span class="pkg-step-num"><?= sprintf('%02d', $i + 1) ?></span>
        <h3><?= sanitize($step['title']) ?></h3>
        <p><?= sanitize($step['text']) ?></p>
      </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
<?php endif; ?>

<?php if ($custom['enabled']): ?>
<!-- ===== CUSTOM SOLUTIONS ===== -->
<section class="pkg-section">
  <div class="container">
    <div class="pkg-custom">
      <div class="pkg-custom-copy">
        <span class="pkg-eyebrow pkg-eyebrow-light"><?= sanitize($custom['eyebrow']) ?></span>
        <h2><?= sanitize($custom['heading']) ?></h2>
        <p><?= sanitize($custom['description']) ?></p>
        <button type="button" class="pkg-btn pkg-btn-yellow" data-enquire="custom"><?= sanitize($custom['cta_label']) ?> <?= pkgIcon('arrow-right', 18) ?></button>
      </div>
      <ul class="pkg-custom-list">
        <?php foreach ($custom['services'] as $svc): ?>
        <li><span class="pkg-custom-icon"><?= pkgIcon($svc['icon'], 20) ?></span><?= sanitize($svc['title']) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($trust['enabled'] && $trust['items']): ?>
<!-- ===== TRUST ===== -->
<section class="pkg-section pkg-trust-section">
  <div class="container">
    <div class="pkg-trust">
      <?php foreach ($trust['items'] as $item): ?>
      <div class="pkg-trust-item">
        <span class="pkg-trust-icon"><?= pkgIcon($item['icon'], 24) ?></span>
        <h3><?= sanitize($item['title']) ?></h3>
        <p><?= sanitize($item['text']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($faq['enabled'] && $faq['items']): ?>
<!-- ===== FAQ ===== -->
<section class="pkg-section pkg-section-alt">
  <div class="container">
    <div class="pkg-section-head">
      <span class="pkg-eyebrow"><?= sanitize($faq['eyebrow']) ?></span>
      <h2><?= sanitize($faq['heading']) ?></h2>
    </div>
    <div class="pkg-faq">
      <?php foreach ($faq['items'] as $item): ?>
      <details class="pkg-faq-item">
        <summary><?= sanitize($item['q']) ?><span class="pkg-faq-toggle" aria-hidden="true"></span></summary>
        <div class="pkg-faq-answer"><p><?= nl2br(sanitize($item['a'])) ?></p></div>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ===== ENQUIRY POPUP ===== -->
<div class="pkg-modal" id="pkgModal" role="dialog" aria-modal="true" aria-labelledby="pkgModalTitle" hidden>
  <div class="pkg-modal-dialog">
    <button type="button" class="pkg-modal-close" id="pkgModalClose" aria-label="Close">&times;</button>

    <div class="pkg-modal-head">
      <h2 id="pkgModalTitle"><?= sanitize($form['heading']) ?></h2>
      <p><?= sanitize($form['intro']) ?></p>
    </div>

    <div class="pkg-form-success" id="pkgFormSuccess" hidden>
      <span class="pkg-form-success-icon"><?= pkgIcon('check', 28) ?></span>
      <h3>Enquiry sent</h3>
      <p><?= sanitize($form['success']) ?></p>
      <button type="button" class="pkg-btn pkg-btn-blue" data-modal-close>Done</button>
    </div>

    <form class="pkg-form" id="pkgEnquiryForm" novalidate data-endpoint="<?= sanitize($form['endpoint']) ?>">
      <div class="pkg-form-status" id="pkgFormStatus" role="alert" hidden></div>

      <div class="pkg-form-grid">
        <div class="pkg-field">
          <label for="pkg-name">Full name <span aria-hidden="true">*</span></label>
          <input type="text" id="pkg-name" name="full_name" autocomplete="name" required maxlength="120">
          <small class="pkg-field-error"></small>
        </div>
        <div class="pkg-field">
          <label for="pkg-business">Business name <span aria-hidden="true">*</span></label>
          <input type="text" id="pkg-business" name="business_name" autocomplete="organization" required maxlength="160">
          <small class="pkg-field-error"></small>
        </div>
        <div class="pkg-field">
          <label for="pkg-email">Email address <span aria-hidden="true">*</span></label>
          <input type="email" id="pkg-email" name="email" autocomplete="email" required maxlength="190">
          <small class="pkg-field-error"></small>
        </div>
        <div class="pkg-field">
          <label for="pkg-phone">Contact number <span aria-hidden="true">*</span></label>
          <input type="tel" id="pkg-phone" name="phone" autocomplete="tel" required maxlength="30">
          <small class="pkg-field-error"></small>
        </div>
        <div class="pkg-field">
          <label for="pkg-country">Country <span aria-hidden="true">*</span></label>
          <input type="text" id="pkg-country" name="country" autocomplete="country-name" list="pkgCountries" required maxlength="80">
          <datalist id="pkgCountries">
            <option value="Australia"><option value="New Zealand"><option value="United Kingdom"><option value="United States">
            <option value="United Arab Emirates"><option value="Sri Lanka"><option value="Canada"><option value="Singapore">
          </datalist>
          <small class="pkg-field-error"></small>
        </div>
        <div class="pkg-field">
          <label for="pkg-website">Existing website <span class="pkg-optional">(optional)</span></label>
          <input type="text" id="pkg-website" name="website" inputmode="url" autocomplete="url" placeholder="yourbusiness.com" maxlength="255">
          <small class="pkg-field-error"></small>
        </div>
        <div class="pkg-field pkg-field-full">
          <label for="pkg-package">Selected package <span aria-hidden="true">*</span></label>
          <select id="pkg-package" name="package" required>
            <option value="">Select a package…</option>
            <?php foreach ($packages as $pkg): ?>
            <option value="<?= sanitize($pkg['slug']) ?>"><?= sanitize($pkg['name']) ?><?= $pkg['currency'] . $pkg['price'] !== '' ? ' — ' . sanitize($pkg['currency'] . $pkg['price']) . ' / ' . sanitize($pkg['billing_period']) : '' ?></option>
            <?php endforeach; ?>
            <option value="custom">Custom solution</option>
            <option value="not-sure">Not sure yet</option>
          </select>
          <small class="pkg-field-error"></small>
        </div>
        <div class="pkg-field pkg-field-full">
          <label for="pkg-requirements">Additional requirements</label>
          <textarea id="pkg-requirements" name="requirements" rows="4" maxlength="3000" placeholder="Tell us about your business and what you'd like to achieve"></textarea>
          <small class="pkg-field-error"></small>
        </div>
        <div class="pkg-field pkg-field-full">
          <label for="pkg-captcha">Type the word shown <span aria-hidden="true">*</span></label>
          <div class="pkg-captcha-row">
            <img id="pkgCaptchaImage" class="pkg-captcha-image" alt="Verification word" width="230" height="60">
            <button type="button" class="pkg-captcha-refresh" id="pkgCaptchaRefresh" aria-label="Show a different word"><?= pkgIcon('refresh', 18) ?></button>
            <input type="text" id="pkg-captcha" name="captcha" required maxlength="6" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Enter the word">
          </div>
          <small class="pkg-field-error"></small>
        </div>
      </div>

      <!-- Spam trap: hidden from people, often filled in by bots. Checked server-side. -->
      <div class="pkg-hp" aria-hidden="true">
        <label for="pkg-hp-field">Leave this field empty</label>
        <input type="text" id="pkg-hp-field" name="company_url" tabindex="-1" autocomplete="off">
      </div>

      <button type="submit" class="pkg-btn pkg-btn-blue pkg-form-submit"><?= sanitize($form['submit_label']) ?> <?= pkgIcon('arrow-right', 18) ?></button>
    </form>
  </div>
</div>

<script src="/assets/js/packages.js?v=<?= @filemtime(__DIR__ . '/../assets/js/packages.js') ?: time() ?>" defer></script>

<?php require_once 'includes/footer.php'; ?>
