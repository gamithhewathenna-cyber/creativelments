<?php
// Builds sitemap.xml with the site's real page addresses. The live server serves pages
// without ".php" (e.g. /about, /service?slug=seo) and 301-redirects the ".php" versions,
// so the sitemap must list the clean addresses or Google is handed redirects.
// (Replaces buildSitemapXml()/regenerateSitemap() in config.php, which list .php URLs.)

function buildCleanSitemapXml($db) {
    $url = function ($path, $lastmod = null, $changefreq = 'weekly', $priority = '0.7') {
        return "  <url>\n"
             . '    <loc>' . htmlspecialchars(rtrim(SITE_URL, '/') . $path, ENT_XML1, 'UTF-8') . "</loc>\n"
             . ($lastmod ? '    <lastmod>' . date('Y-m-d', strtotime($lastmod)) . "</lastmod>\n" : '')
             . "    <changefreq>{$changefreq}</changefreq>\n"
             . "    <priority>{$priority}</priority>\n"
             . "  </url>\n";
    };

    $services  = $db->query("SELECT slug, created_at FROM services WHERE active=1 AND slug IS NOT NULL AND slug != ''")->fetchAll();
    $posts     = $db->query("SELECT slug, created_at FROM posts WHERE status='published'")->fetchAll();
    $locations = $db->query("SELECT slug, created_at FROM locations WHERE active=1 AND slug IS NOT NULL AND slug != ''")->fetchAll();

    // The Packages page is listed only once it's published (Admin setting packages_published).
    $published = $db->prepare("SELECT setting_value FROM settings WHERE setting_key='packages_published'");
    $published->execute();
    $packagesLive = $published->fetchColumn() === '1';

    $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    $xml .= $url('/', null, 'weekly', '1.0');
    $xml .= $url('/services', null, 'monthly', '0.9');
    if ($packagesLive) $xml .= $url('/packages/', null, 'monthly', '0.9');
    $xml .= $url('/about', null, 'monthly', '0.8');
    $xml .= $url('/our-work', null, 'weekly', '0.8');
    $xml .= $url('/blog', null, 'weekly', '0.7');
    $xml .= $url('/contact', null, 'monthly', '0.6');
    foreach ($services as $s) {
        $xml .= $url('/service?slug=' . urlencode($s['slug']), $s['created_at'] ?? null, 'monthly', '0.8');
    }
    foreach ($posts as $p) {
        $xml .= $url('/blog-post?slug=' . urlencode($p['slug']), $p['created_at'] ?? null, 'monthly', '0.6');
    }
    foreach ($locations as $l) {
        $xml .= $url('/location?slug=' . urlencode($l['slug']), $l['created_at'] ?? null, 'monthly', '0.7');
    }
    $xml .= "</urlset>\n";
    return $xml;
}

// Rewrites the real sitemap.xml file in the site root.
function regenerateCleanSitemap($db) {
    file_put_contents(__DIR__ . '/../sitemap.xml', buildCleanSitemapXml($db));
}
