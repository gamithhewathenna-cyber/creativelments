<?php
// Packages page content — PHASE 1 (frontend approval) SOURCE.
//
// packages.php reads everything through getPackagesPageData() and never hardcodes
// content itself. In the backend phase this function's body is swapped to read the
// planned database tables (shapes noted below), so the page template won't change:
//   packages          — one row per entry in 'packages' (features stored as JSON)
//   package_faqs      — one row per entry in 'faqs'
//   settings          — page copy / section toggles under 'packages_*' keys
//   package_enquiries — form submissions (built in the backend phase)
//
// Phase 2 (subscriptions/payments) attaches to each package's 'slug' and
// 'billing_period' without changing the page structure.

function getPackagesPageData() {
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
            'image'        => '', // optional upload (uploads/sections/) — replaces the built-in device illustration
        ],

        'packages_section' => [
            'enabled' => true,
            'heading' => 'Monthly Packages',
        ],

        // 'currency' is shown before the price exactly as typed (e.g. "$", "AUD ", "LKR ").
        // Left empty for now to match the approved design — confirm before going live.
        'packages' => [
            [
                'slug'           => 'website',
                'name'           => 'Website',
                'description'    => 'A professional, modern website to showcase your business online.',
                'icon'           => 'website',
                'price'          => '999',
                'currency'       => '',
                'billing_period' => 'month',
                'features'       => [
                    'Custom one-page website',
                    'Mobile-responsive design',
                    'Hosting and SSL certificate',
                    'Basic SEO setup',
                    'Ongoing website maintenance',
                    'Technical support',
                ],
                'note'           => '',
                'cta_label'      => 'Talk to Our Team',
                'active'         => true,
            ],
            [
                'slug'           => 'google-ads',
                'name'           => 'Google Ads',
                'description'    => 'Get more customers with targeted Google advertising.',
                'icon'           => 'google-ads',
                'price'          => '800',
                'currency'       => '',
                'billing_period' => 'month',
                'features'       => [
                    'Campaign setup and management',
                    'Keyword research and targeting',
                    'Conversion tracking setup',
                    'Ongoing campaign optimisation',
                    'Monthly performance reporting',
                ],
                'note'           => 'Advertising budget is not included.',
                'cta_label'      => 'Talk to Our Team',
                'active'         => true,
            ],
            [
                'slug'           => 'meta-ads',
                'name'           => 'Meta Ads',
                'description'    => 'Grow your brand through Facebook and Instagram ads.',
                'icon'           => 'meta-ads',
                'price'          => '800',
                'currency'       => '',
                'billing_period' => 'month',
                'features'       => [
                    'Facebook and Instagram advertising',
                    'Campaign strategy and setup',
                    'Audience research and targeting',
                    'Campaign management and optimisation',
                    'Monthly performance reporting',
                ],
                'note'           => 'Advertising budget is not included.',
                'cta_label'      => 'Talk to Our Team',
                'active'         => true,
            ],
            [
                'slug'           => 'seo',
                'name'           => 'SEO',
                'description'    => 'Improve your search rankings and get more organic traffic.',
                'icon'           => 'seo',
                'price'          => '600',
                'currency'       => '',
                'billing_period' => 'month',
                'features'       => [
                    'Keyword research',
                    'On-page SEO optimisation',
                    'Technical SEO improvements',
                    'Search Console monitoring',
                    'Monthly ranking and traffic reports',
                ],
                'note'           => '',
                'cta_label'      => 'Talk to Our Team',
                'active'         => true,
            ],
        ],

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
