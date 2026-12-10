<?php
// Packages — shared data + helpers for the public page (packages/index.php)
// and the admin page (admin/packages.php).
//
// Packages themselves live in the `packages` database table (Admin → Packages).
// Until that table is created, getPackages() falls back to the built-in defaults
// below, so the public page keeps working either way.
//
// The rest of the page copy (hero, How It Works, FAQ…) is still set in
// getPackagesPageData() below — moving it into the admin panel is a later step.
//
// Phase 2 (online subscriptions/payments) attaches to each package's `slug`,
// `price` (stored as a number) and `billing_type`.

// Preset icons an admin can pick for a package (key => label).
const PACKAGE_ICON_CHOICES = [
    'website'    => 'Monitor (website)',
    'google-ads' => 'Search (Google Ads)',
    'meta-ads'   => 'Share (social / Meta Ads)',
    'seo'        => 'Growth chart (SEO)',
    'cart'       => 'Shopping cart',
    'code'       => 'Code',
    'target'     => 'Target',
    'palette'    => 'Palette',
    'layers'     => 'Layers',
    'tag'        => 'Price tag',
];

const PACKAGE_BILLING_TYPES = [
    'monthly'  => 'Monthly',
    'one_time' => 'One-time',
];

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

// Built-in packages — shown until the `packages` table exists, and the same rows
// the install SQL seeds the table with.
function getDefaultPackages() {
    $row = fn($slug, $name, $desc, $icon, $price, $features, $note, $sort) => [
        'id' => null, 'slug' => $slug, 'name' => $name, 'description' => $desc,
        'icon' => $icon, 'icon_image' => '', 'price' => $price, 'currency' => '',
        'billing_type' => 'monthly', 'features' => $features, 'note' => $note,
        'cta_label' => 'Talk to Our Team', 'sort_order' => $sort, 'active' => 1,
    ];
    return [
        $row('website', 'Website', 'A professional, modern website to showcase your business online.', 'website', '999', [
            'Custom one-page website', 'Mobile-responsive design', 'Hosting and SSL certificate',
            'Basic SEO setup', 'Ongoing website maintenance', 'Technical support',
        ], '', 1),
        $row('google-ads', 'Google Ads', 'Get more customers with targeted Google advertising.', 'google-ads', '800', [
            'Campaign setup and management', 'Keyword research and targeting', 'Conversion tracking setup',
            'Ongoing campaign optimisation', 'Monthly performance reporting',
        ], 'Advertising budget is not included.', 2),
        $row('meta-ads', 'Meta Ads', 'Grow your brand through Facebook and Instagram ads.', 'meta-ads', '800', [
            'Facebook and Instagram advertising', 'Campaign strategy and setup', 'Audience research and targeting',
            'Campaign management and optimisation', 'Monthly performance reporting',
        ], 'Advertising budget is not included.', 3),
        $row('seo', 'SEO', 'Improve your search rankings and get more organic traffic.', 'seo', '600', [
            'Keyword research', 'On-page SEO optimisation', 'Technical SEO improvements',
            'Search Console monitoring', 'Monthly ranking and traffic reports',
        ], '', 4),
    ];
}

function packagesTableExists($db) {
    try {
        $db->query("SELECT 1 FROM packages LIMIT 1");
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Packages in display order. Rows come back with `features` as an array.
function getPackages($db, $activeOnly = true) {
    if (!packagesTableExists($db)) {
        return getDefaultPackages();
    }
    $rows = $db->query("SELECT * FROM packages" . ($activeOnly ? " WHERE active=1" : "") . " ORDER BY sort_order, id")->fetchAll();
    foreach ($rows as &$r) {
        $r['features'] = json_decode($r['features'] ?? '[]', true) ?: [];
    }
    return $rows;
}

// 999.00 → "999", 1499.5 → "1,499.50"
function formatPackagePrice($price) {
    $n = (float) $price;
    return number_format($n, fmod($n, 1) == 0 ? 0 : 2);
}

// "/ month" for monthly packages, "one-time" for one-off ones
function packagePeriodLabel($pkg) {
    return ($pkg['billing_type'] ?? 'monthly') === 'one_time' ? 'one-time' : '/ month';
}

// Currency + amount, e.g. "$999" or "USD 999" (a space only after letter codes)
function pkgAmountLabel($pkg) {
    $cur = trim($pkg['currency'] ?? '');
    $sep = preg_match('/\p{L}$/u', $cur) ? ' ' : '';
    return $cur . $sep . formatPackagePrice($pkg['price']);
}

// Full price text, e.g. "999 / month", "$1,500 one-time"
function pkgPriceLabel($pkg) {
    return pkgAmountLabel($pkg) . ' ' . packagePeriodLabel($pkg);
}

function getPackagesPageData($db) {
    return [
        'seo' => [
            'title'       => 'Monthly Digital Marketing & Website Packages | Creative Elements',
            'description' => 'Transparent monthly packages for websites, Google Ads, Meta Ads and SEO. Predictable pricing and dedicated expert support from Creative Elements.',
            'og_image'    => '', // filename in uploads/sections/ — falls back to the site logo
        ],

        'hero' => [
            'enabled'      => true,
            'eyebrow'      => 'Your Digital Growth Partner',
            'title_line1'  => 'Big ambitions.',
            'title_line2'  => 'Simple monthly plans.',
            'description'  => 'Professional digital services designed to grow your business. Transparent pricing, predictable monthly costs and dedicated expert support.',
            'primary_cta'  => 'View Packages',
            'secondary_cta'=> 'Talk to Our Team',
        ],

        'packages_section' => [
            'enabled' => true,
            'eyebrow' => 'Monthly Packages',
            'heading' => 'Transparent Monthly Pricing',
        ],

        'packages' => getPackages($db), // Admin → Packages

        'how_it_works' => [
            'enabled' => true,
            'eyebrow' => 'How It Works',
            'heading' => 'Getting started is simple',
            'steps'   => [
                ['title' => 'Choose Your Package', 'text' => 'Explore our digital service packages and select the right solution for your business.'],
                ['title' => 'Talk to Our Team',    'text' => 'Discuss your business requirements with our digital experts.'],
                ['title' => "Let's Get to Work",   'text' => 'Once everything is confirmed, our team will begin your project.'],
            ],
        ],

        'custom_solutions' => [
            'enabled'     => true,
            'eyebrow'     => 'Custom Solutions',
            'heading'     => 'Need Something More Tailored?',
            'description' => 'Every business is different. We develop customised digital solutions designed around your unique business requirements and growth objectives.',
            'cta_label'   => 'Request a Custom Quote',
            'services'    => [
                ['icon' => 'code',     'title' => 'Custom Website Development'],
                ['icon' => 'cart',     'title' => 'E-commerce Development'],
                ['icon' => 'layers',   'title' => 'ERP & Software Development'],
                ['icon' => 'target',   'title' => 'Digital Marketing Strategy'],
                ['icon' => 'palette',  'title' => 'Branding & Creative Services'],
            ],
        ],

        'trust' => [
            'enabled' => true,
            'items'   => [
                ['icon' => 'tag',       'title' => 'Transparent Pricing',            'text' => 'Clear monthly prices, so you always know what you are paying for.'],
                ['icon' => 'badge',     'title' => 'Professional Digital Solutions', 'text' => 'Work delivered to the standards we hold for every client project.'],
                ['icon' => 'headset',   'title' => 'Dedicated Expert Support',       'text' => 'Real people who know your account and answer your questions.'],
                ['icon' => 'handshake', 'title' => 'Long-Term Digital Partnership',  'text' => 'We work alongside you as your business grows, month after month.'],
            ],
        ],

        // Answers stick to what has been confirmed. Items marked CONFIRM avoid stating a
        // policy (setup fees, combined pricing) until the business confirms one.
        'faq' => [
            'enabled' => true,
            'eyebrow' => 'FAQ',
            'heading' => 'Frequently Asked Questions',
            'items'   => [
                [
                    'q' => 'What is included in each package?',
                    'a' => "Each package card lists exactly what is included in the monthly price. If you would like more detail on any item, talk to our team and we will walk you through it.",
                ],
                [
                    'q' => 'Is the advertising budget included?',
                    'a' => "No. The Google Ads and Meta Ads packages cover our campaign management services. Your advertising budget is separate and is not included in the monthly package price.",
                ],
                [
                    // CONFIRM: combined-package pricing/discounts not yet decided — none implied.
                    'q' => 'Can I combine multiple packages?',
                    'a' => "You can enquire about more than one package. Select the package you are most interested in and mention the others in your enquiry — our team will discuss the best combination for your business.",
                ],
                [
                    // CONFIRM: setup-fee policy not yet decided — answer neither promises nor denies one.
                    'q' => 'Are there any initial setup fees?',
                    'a' => "Our team will confirm the full cost of your chosen package, including any one-off costs, before you commit to anything.",
                ],
                [
                    'q' => 'Can I request a customised package?',
                    'a' => "Yes. If our standard packages don't quite fit, use Request a Custom Quote and tell us what your business needs.",
                ],
                [
                    'q' => 'How do I get started?',
                    'a' => "Choose a package and click Talk to Our Team to send us an enquiry. We will discuss your requirements with you, and once everything is confirmed, our team will begin your project.",
                ],
            ],
        ],

        'enquiry_form' => [
            'heading'      => 'Talk to Our Team',
            'intro'        => "Tell us a little about your business and we'll get back to you within 24 hours.",
            'submit_label' => 'Send Enquiry',
            'success'      => "Thank you! Your enquiry has been received. We've sent a confirmation to your email and our team will be in touch within 24 hours.",
            'endpoint'     => '', // empty during frontend approval — the backend phase sets the handler URL
        ],
    ];
}
