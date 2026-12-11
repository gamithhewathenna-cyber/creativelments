<?php
require_once 'includes/config.php';
require_once 'includes/packages-data.php';
require_once 'includes/seo-content.php';
$db = getDB();
$slug = $_GET['slug'] ?? '';
$stmt = $db->prepare("SELECT * FROM services WHERE slug=? AND active=1");
$stmt->execute([$slug]);
$service = $stmt->fetch();
if (!$service) {
    header('HTTP/1.0 404 Not Found');
    $pageTitle = '404';
} else {
    $pageTitle      = $service['title'];
    $seoTitle       = $service['seo_title'] ?? '';
    $seoDescription = $service['meta_description'] ?? '';
    if (!empty($service['detail_image1'])) {
        $ogImage = rtrim(SITE_URL, '/') . '/uploads/services/' . $service['detail_image1'];
    }
    // Package cards use the Packages page styles.
    $pageStyles = ['/assets/css/packages.css'];
}

require_once 'includes/header.php';

if ($service) {
    echo renderBreadcrumbs([
        ['label' => 'Home', 'url' => '/'],
        ['label' => 'Services', 'url' => '/services'],
        ['label' => $service['title'], 'url' => null],
    ]);
    $relatedServices = $db->prepare("SELECT * FROM services WHERE active=1 AND id != ? ORDER BY RAND() LIMIT 3");
    $relatedServices->execute([$service['id']]);
    $relatedServices = $relatedServices->fetchAll();

    // FAQs (Admin → Services) and the matching packages, shown further down the page.
    $serviceFaqs = parseFaqText($service['faqs'] ?? '');
    $packagesLive = ($settings['packages_published'] ?? '') === '1';
    $servicePackages = $packagesLive ? packagesForService($service['slug'], getPackages($db)) : [];
    echo faqSchemaScript($serviceFaqs);
}

if ($service):
    $serviceSchema = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Service',
        'name'        => $service['title'],
        'description' => $service['description'],
        'provider'    => ['@type' => 'LocalBusiness', 'name' => SITE_NAME, 'url' => SITE_URL],
        'url'         => $canonicalUrl,
    ];
    echo '<script type="application/ld+json">' . json_encode($serviceSchema, JSON_UNESCAPED_SLASHES) . '</script>';
endif;

$icons = [
    'monitor'      => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>',
    'pen-tool'     => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19l7-7 3 3-7 7-3-3z"/><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/><circle cx="11" cy="11" r="2"/></svg>',
    'trending-up'  => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>',
    'shopping-bag' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>',
    'share-2'      => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>',
    'tablet'       => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>',
    'star'         => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
];
?>

<?php if ($service): ?>
<section class="page-hero">
  <div class="container">
    <span class="section-label">Services</span>
    <h1><?= sanitize($service['title']) ?></h1>
    <?php if ($service['description']): ?><p><?= sanitize($service['description']) ?></p><?php endif; ?>
  </div>
</section>

<!-- Section 1 -->
<section class="section">
  <div class="container">
    <div class="why-grid">
      <div>
        <div class="service-icon" style="margin-bottom:1.25rem"><?= $icons[$service['icon']] ?? $icons['star'] ?></div>
        <?php if (!empty($service['content_heading'])): ?><h2><?= sanitize($service['content_heading']) ?></h2><?php endif; ?>
        <div style="line-height:1.85;font-size:.97rem;color:#313131;margin-top:<?= !empty($service['content_heading']) ? '1rem' : '0' ?>">
          <?= nl2br(sanitize($service['content'] ?: $service['description'])) ?>
        </div>
      </div>
      <div class="why-visual">
        <?php if (!empty($service['detail_image1'])): ?>
          <img src="<?= SITE_URL ?>/uploads/services/<?= sanitize($service['detail_image1']) ?>" alt="<?= sanitize($service['title']) ?>" class="why-visual-image" loading="lazy">
        <?php else: ?>
          <div class="why-visual-placeholder">Upload an image from<br>Admin → Services</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- Section 2 -->
<?php if (!empty($service['content2']) || !empty($service['detail_image2'])): ?>
<section class="section section-alt">
  <div class="container">
    <div class="why-grid">
      <div class="why-visual" style="order:-1">
        <?php if (!empty($service['detail_image2'])): ?>
          <img src="<?= SITE_URL ?>/uploads/services/<?= sanitize($service['detail_image2']) ?>" alt="<?= sanitize($service['title']) ?>" class="why-visual-image" loading="lazy">
        <?php else: ?>
          <div class="why-visual-placeholder">Upload an image from<br>Admin → Services</div>
        <?php endif; ?>
      </div>
      <div>
        <?php if (!empty($service['content2_heading'])): ?><h2><?= sanitize($service['content2_heading']) ?></h2><?php endif; ?>
        <div style="line-height:1.85;font-size:.97rem;color:#313131;margin-top:<?= !empty($service['content2_heading']) ? '1rem' : '0' ?>">
          <?= nl2br(sanitize($service['content2'])) ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($packagesLive): ?>
<!-- Pricing: the matching package(s) from Admin → Packages, or a general link -->
<section class="section pkg-plans">
  <div class="container">
    <div class="section-header">
      <span class="section-label">Pricing</span>
      <h2><?= $servicePackages ? sanitize($service['title']) . ' Pricing' : 'Packages &amp; Pricing' ?></h2>
      <p><?= $servicePackages
          ? 'Clear, upfront pricing. Talk to our team and we will confirm exactly what your business needs.'
          : 'See our transparent packages, or talk to our team about a solution tailored to your business.' ?></p>
    </div>
    <?php if ($servicePackages): ?>
    <div class="pkg-grid pkg-grid-<?= count($servicePackages) ?>">
      <?php foreach ($servicePackages as $pkg): ?>
      <article class="service-card pkg-card">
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
        <a href="/packages/?enquire=<?= urlencode($pkg['slug']) ?>" class="btn btn-primary pkg-card-cta">
          <?= pkgIcon('chat', 18) ?> <?= sanitize($pkg['cta_label']) ?>
        </a>
      </article>
      <?php endforeach; ?>
    </div>
    <p style="text-align:center;margin-top:1.75rem"><a href="/packages/" class="btn btn-outline" style="color:#0A0F1E;border-color:#E2E8F0">View All Packages</a></p>
    <?php else: ?>
    <p style="text-align:center"><a href="/packages/" class="btn btn-primary">View Packages &amp; Pricing</a></p>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- How to get started (same steps as the Packages page) -->
<section class="section section-alt">
  <div class="container">
    <div class="section-header process-header">
      <span class="section-label">How It Works</span>
      <h2>Getting started is simple</h2>
    </div>
    <div class="process-flow">
      <div class="process-step">
        <div class="process-num">01</div>
        <h3><?= $packagesLive ? 'Choose Your Package' : 'Get in Touch' ?></h3>
        <p><?= $packagesLive ? 'Explore our packages and select the right solution for your business.' : 'Tell us about your business and what you would like to achieve.' ?></p>
      </div>
      <div class="process-arrow">→</div>
      <div class="process-step">
        <div class="process-num">02</div>
        <h3>Talk to Our Team</h3>
        <p>Discuss your business requirements with our digital experts.</p>
      </div>
      <div class="process-arrow">→</div>
      <div class="process-step">
        <div class="process-num">03</div>
        <h3>Let's Get to Work</h3>
        <p>Once everything is confirmed, our team will begin your project.</p>
      </div>
    </div>
  </div>
</section>

<?php if ($serviceFaqs): ?>
<section class="section">
  <div class="container" style="max-width:900px">
    <div class="location-faqs" style="margin-top:0">
      <div class="section-header" style="margin-bottom:0">
        <span class="section-label">FAQ</span>
        <h2><?= sanitize($service['title']) ?> — Frequently Asked Questions</h2>
      </div>
      <?php foreach ($serviceFaqs as $f): ?>
      <div class="location-faq-item">
        <h3><span class="location-faq-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 2-3 4"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></span><?= sanitize($f['q']) ?></h3>
        <p><?= sanitize($f['a']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($relatedServices): ?>
<section class="section section-alt">
  <div class="container">
    <div class="section-header"><h2>Other Services You Might Need</h2></div>
    <div class="services-grid">
      <?php foreach ($relatedServices as $rs): ?>
      <div class="service-card">
        <div class="service-icon"><?= $icons[$rs['icon']] ?? $icons['star'] ?></div>
        <h3><?= sanitize($rs['title']) ?></h3>
        <p><?= sanitize($rs['description']) ?></p>
        <div style="margin-top:1.25rem">
          <?php if (!empty($rs['slug'])): ?>
          <a href="/service?slug=<?= urlencode($rs['slug']) ?>" class="btn btn-primary btn-sm" style="font-size:.82rem;padding:.6rem 1.2rem">Learn More</a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section" style="text-align:center;padding-top:0">
  <div class="container" style="display:flex;gap:1rem;flex-wrap:wrap;justify-content:center">
    <a href="/packages/" class="btn btn-primary">Get Pricing</a>
    <a href="/contact" class="btn btn-outline" style="color:#0A0F1E;border-color:#E2E8F0">Contact Us</a>
    <a href="/services" class="btn btn-dark">← Back to Services</a>
  </div>
</section>
<?php else: ?>
<section class="section" style="text-align:center">
  <h2>Service not found</h2>
  <a href="/services" class="btn btn-dark" style="margin-top:1.5rem">← Back to Services</a>
</section>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
