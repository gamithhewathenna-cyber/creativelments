<?php
// Helpers for service-page FAQs, linking services/blog posts to Packages, and cleaning
// pasted blog HTML. Used by service.php, blog-post.php and admin/services.php.

// Which packages (by slug, from Admin → Packages) belong on each service page.
// Services not listed here show a general "see our packages" panel instead.
const SERVICE_PACKAGE_MAP = [
    'web-design-development'         => ['website'],
    'search-engine-optimisation-seo' => ['seo'],
    'digital-marketing'              => ['google-ads', 'meta-ads'],
];

// Keywords in a blog post's title/slug/category → the service it should link to.
// First match wins, so the more specific phrases come first.
const POST_SERVICE_KEYWORDS = [
    'shopify'      => 'shopify-store-setup',
    'menu board'   => 'digital-menu-boards',
    'seo'          => 'search-engine-optimisation-seo',
    'search engine'=> 'search-engine-optimisation-seo',
    'google ads'   => 'digital-marketing',
    'meta ads'     => 'digital-marketing',
    'digital marketing' => 'digital-marketing',
    'brand'        => 'branding-brand-identity',
    'graphic'      => 'graphic-design-subscriptions',
    'web design'   => 'web-design-development',
    'website'      => 'web-design-development',
];

// Admin FAQ text → [['q' => …, 'a' => …], …]
// Format: each FAQ starts with a line "Q: question", followed by "A: answer"
// (the answer may run over several lines). A blank line between FAQs is optional.
function parseFaqText($text) {
    $faqs = [];
    $current = null;
    foreach (preg_split('/\R/', (string)$text) as $line) {
        $line = trim($line);
        if (preg_match('/^Q\s*[:.]\s*(.+)$/i', $line, $m)) {
            if ($current && $current['a'] !== '') $faqs[] = $current;
            $current = ['q' => $m[1], 'a' => ''];
        } elseif ($current && preg_match('/^A\s*[:.]\s*(.*)$/i', $line, $m) && $current['a'] === '') {
            $current['a'] = $m[1];
        } elseif ($current && $current['a'] !== '' && $line !== '') {
            $current['a'] .= ' ' . $line;
        }
    }
    if ($current && $current['a'] !== '') $faqs[] = $current;
    return $faqs;
}

// FAQPage structured data, so Google can show the questions in search results.
function faqSchemaScript($faqs) {
    if (!$faqs) return '';
    $schema = [
        '@context'   => 'https://schema.org',
        '@type'      => 'FAQPage',
        'mainEntity' => array_map(fn($f) => [
            '@type' => 'Question',
            'name'  => $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
        ], $faqs),
    ];
    return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
}

// The packages to show on a service page (only ones that are active).
function packagesForService($serviceSlug, $packages) {
    $wanted = SERVICE_PACKAGE_MAP[$serviceSlug] ?? [];
    return array_values(array_filter($packages, fn($p) => in_array($p['slug'], $wanted, true)));
}

// The active service a blog post is most about, or null.
function serviceForPost($post, $services) {
    $haystack = strtolower($post['title'] . ' ' . str_replace('-', ' ', $post['slug']) . ' ' . ($post['category'] ?? ''));
    $bySlug = [];
    foreach ($services as $s) $bySlug[$s['slug']] = $s;
    foreach (POST_SERVICE_KEYWORDS as $keyword => $slug) {
        if (preg_match('/\b' . preg_quote($keyword, '/') . '/', $haystack) && isset($bySlug[$slug])) {
            return $bySlug[$slug];
        }
    }
    return null;
}

// Blog posts are often pasted in as complete web pages (<!DOCTYPE>, <head>, <title>,
// <style>…). Inside our page that gives Google two <title>s, two meta descriptions and
// two <h1>s, and the pasted CSS restyles the whole page. Strip the page-level parts and
// turn the post's own <h1>s into <h2>s — the page already has the post title as its <h1>.
function cleanPostHtml($html) {
    $html = preg_replace('~<!DOCTYPE[^>]*>~i', '', $html);
    $html = preg_replace('~<head\b[^>]*>.*?</head>~is', '', $html);
    $html = preg_replace('~<(title|style)\b[^>]*>.*?</\1>~is', '', $html);
    $html = preg_replace('~<(meta|link|base)\b[^>]*>~i', '', $html);
    $html = preg_replace('~</?(html|body)\b[^>]*>~i', '', $html);
    $html = preg_replace(['~<h1\b~i', '~</h1\s*>~i'], ['<h2', '</h2>'], $html);
    return $html;
}
