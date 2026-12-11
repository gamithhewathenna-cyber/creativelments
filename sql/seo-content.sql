-- ============================================================
-- Creative Elements — SEO content update
-- 1) Adds FAQs to service pages (Admin → Services → FAQs)
-- 2) Sets search titles, meta descriptions and FAQs for the 7 service pages
-- 3) Sets the home page and blog page meta descriptions (Admin → SEO)
-- Run once in cPanel > phpMyAdmin > your database > SQL tab.
-- Everything here can be edited afterwards in the admin.
-- If step 1 says "Duplicate column name", it has already been run — run the rest on its own.
-- ============================================================

SET NAMES utf8mb4;

-- 1) FAQ column ------------------------------------------------
ALTER TABLE `services` ADD COLUMN `faqs` text AFTER `meta_description`;

-- 2) Service pages ---------------------------------------------
UPDATE `services` SET
  `focus_keyphrase`  = 'web design melbourne',
  `seo_title`        = 'Web Design Melbourne & Sydney | Fast, SEO-Ready Websites',
  `meta_description` = 'Custom, mobile-first websites for Australian businesses: fast, secure and built to rank on Google and turn visitors into enquiries. See our website packages.',
  `faqs` = 'Q: What platforms do you build websites on?
A: We build on WordPress, Shopify and custom PHP, using modern JavaScript where it helps. We recommend the platform that best suits your business, your budget and how you want to manage the site.

Q: Will my website work on mobile phones?
A: Yes. Every website we build is mobile-responsive and designed to work smoothly on phones, tablets and desktops.

Q: Is SEO included when you build a website?
A: Every website is built with an SEO-friendly structure, optimised code and fast loading speeds, so it starts on a strong footing. For ongoing work to grow your rankings, see our SEO service.

Q: Do you look after the website after it launches?
A: Yes. We offer ongoing website maintenance and technical support after launch, so your site stays secure, up to date and working well.

Q: How much does a website cost?
A: See our Packages page for current website pricing and what is included. For larger or custom projects, talk to our team and we will put together a tailored quote.'
WHERE `slug` = 'web-design-development';

UPDATE `services` SET
  `focus_keyphrase`  = 'seo services melbourne',
  `seo_title`        = 'SEO Services Melbourne & Sydney | Rank Higher on Google',
  `meta_description` = 'Data-driven SEO for Australian businesses: keyword research, technical SEO, on-page optimisation and content that brings qualified traffic and more enquiries.',
  `faqs` = 'Q: How long does SEO take to work?
A: SEO is a long-term strategy. Most businesses see early signals within the first few months and more meaningful growth in traffic and enquiries over six to twelve months, depending on competition and the starting state of the website.

Q: What is included in your SEO service?
A: Keyword research, on-page optimisation, technical SEO improvements, content strategy, metadata, internal linking and image optimisation, with ongoing performance monitoring and transparent reporting.

Q: Do you guarantee first-page rankings?
A: No one can honestly guarantee rankings, because no one controls Google''s results. We focus on proven, sustainable SEO work and report clearly on the progress your website is making.

Q: Can you help with local SEO?
A: Yes. Whether you want to reach customers in your local area or expand into international markets, we tailor the SEO strategy to the customers you want to attract.

Q: How much does SEO cost?
A: See our Packages page for current SEO pricing and what is included, or talk to our team about a plan tailored to your business.'
WHERE `slug` = 'search-engine-optimisation-seo';

UPDATE `services` SET
  `focus_keyphrase`  = 'digital marketing agency',
  `seo_title`        = 'Digital Marketing Agency | Google Ads & Meta Ads Management',
  `meta_description` = 'Targeted Google Ads, Meta ads, social media and email campaigns for Australian businesses, with transparent reporting and ongoing optimisation for better ROI.',
  `faqs` = 'Q: Which digital marketing channels do you manage?
A: Google Ads, Meta (Facebook and Instagram) advertising, social media management, content marketing and email campaigns. We tailor the mix to your goals and your customers.

Q: Is the advertising budget included in your packages?
A: No. Our Google Ads and Meta Ads packages cover campaign setup, management and optimisation. The advertising budget you spend with Google or Meta is separate.

Q: Should I use Google Ads or Meta Ads?
A: It depends on your goals. Google Ads reach people who are already searching for what you offer, while Meta Ads are strong for building awareness and demand. Many businesses use both, and we can advise on the right balance.

Q: How will I know if my campaigns are working?
A: We track campaign performance, optimise continuously and provide transparent performance reporting, so you can see what your marketing investment is delivering.'
WHERE `slug` = 'digital-marketing';

UPDATE `services` SET
  `focus_keyphrase`  = 'shopify store setup',
  `seo_title`        = 'Shopify Store Setup & Design | Shopify Experts Australia',
  `meta_description` = 'Launch a Shopify store ready to sell: custom design, payments, shipping, product imports and SEO set up for you, plus ongoing support as your store grows.',
  `faqs` = 'Q: What does Shopify store setup include?
A: Store setup and theme customisation, product organisation and imports, payment gateway configuration, shipping setup, app integration and SEO optimisation, so your store is ready to sell from day one.

Q: Can you move my existing online store to Shopify?
A: Yes. We help businesses migrating from other platforms as well as those launching a brand-new store.

Q: Can you customise my Shopify theme?
A: Yes. We customise themes and can develop custom theme features so your store reflects your brand and is easy for customers to use.

Q: Do you offer support after the store launches?
A: Yes. We provide ongoing technical support so your store keeps running smoothly as your business grows.'
WHERE `slug` = 'shopify-store-setup';

UPDATE `services` SET
  `focus_keyphrase`  = 'digital menu boards',
  `seo_title`        = 'Digital Menu Boards for Restaurants & Cafés | Cloud Managed',
  `meta_description` = 'Eye-catching digital menu boards for restaurants, cafés and retail. Update menus, prices and promotions on any screen instantly with Display Manager Pro.',
  `faqs` = 'Q: What screens do your digital menu boards work with?
A: Our Display Manager Pro platform works with standard smart TVs and web browsers, which keeps setup quick and cost-effective.

Q: Can I update my menu and prices myself?
A: Yes. You update content from a secure online dashboard, from anywhere, and publish changes to one or more screens in seconds.

Q: Can I manage screens across multiple locations?
A: Yes. You can schedule content, organise playlists and update displays at every location from one place, without visiting each site.

Q: What types of businesses use digital menu boards?
A: Restaurants, cafés, retail stores, supermarkets, clinics, salons, hotels and showrooms, as well as any business that wants to show menus, promotions or announcements on screen.'
WHERE `slug` = 'digital-menu-boards';

UPDATE `services` SET
  `focus_keyphrase`  = 'branding agency',
  `seo_title`        = 'Branding & Logo Design | Brand Identity Agency Australia',
  `meta_description` = 'Strategic brand identity design: logo, colour palette, typography and messaging, plus consistent branding across print and digital so customers remember you.',
  `faqs` = 'Q: What is included in a brand identity?
A: Brand strategy, logo design, colour palette, typography and messaging, designed to work together as one consistent identity.

Q: Can you refresh an existing brand?
A: Yes. We work with new businesses creating their first brand and with established businesses refreshing an existing one.

Q: Do you design branded print and marketing materials?
A: Yes. We design business cards, brochures, packaging, signage, social media graphics and advertising creatives so your brand looks consistent everywhere.'
WHERE `slug` = 'branding-brand-identity';

UPDATE `services` SET
  `focus_keyphrase`  = 'graphic design subscription',
  `seo_title`        = 'Graphic Design Subscription | Unlimited Monthly Design',
  `meta_description` = 'On-demand graphic design for one simple monthly plan: social media posts, ads, brochures, flyers and banners. On-brand, fast turnaround, no hiring needed.',
  `faqs` = 'Q: What can I request with a graphic design subscription?
A: Social media posts, digital advertisements, brochures, flyers, presentations, banners and other promotional materials.

Q: Is there a limit on design requests?
A: You can make unlimited design requests within your plan.

Q: Why choose a subscription instead of a freelancer or in-house designer?
A: You get predictable monthly pricing, consistent on-brand design and a dependable creative team, without the cost of hiring or the hassle of managing freelancers.'
WHERE `slug` = 'graphic-design-subscriptions';

-- 3) Home page and blog page descriptions (only set if currently empty) ---
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('seo_meta_index', 'Web design, SEO, Google Ads and branding for Melbourne & Sydney businesses. Global-standard work, clear packages and a team focused on real results.'),
('seo_meta_blog',  'Practical guides on web design, SEO, Google Ads and digital marketing for Australian and UK businesses, from the Creative Elements team.')
ON DUPLICATE KEY UPDATE `setting_value` = IF(`setting_value` IS NULL OR `setting_value` = '', VALUES(`setting_value`), `setting_value`);
