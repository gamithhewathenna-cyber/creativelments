-- ============================================================
-- Creative Elements — Packages table (Admin → Packages)
-- Run once in cPanel > phpMyAdmin > your database > SQL tab.
-- Safe to re-run: it won't duplicate the table or the packages.
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `packages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(100) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` varchar(500) DEFAULT '',
  `icon` varchar(50) DEFAULT 'website',
  `icon_image` varchar(255) DEFAULT '',
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(10) DEFAULT '',
  `billing_type` enum('monthly','one_time') NOT NULL DEFAULT 'monthly',
  `features` text,
  `note` varchar(255) DEFAULT '',
  `cta_label` varchar(100) DEFAULT 'Talk to Our Team',
  `sort_order` int(11) DEFAULT 0,
  `active` tinyint(1) DEFAULT 1,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `packages` (`slug`, `name`, `description`, `icon`, `price`, `currency`, `billing_type`, `features`, `note`, `cta_label`, `sort_order`, `active`) VALUES
('website', 'Website', 'A professional, modern website to showcase your business online.', 'website', 999.00, '', 'monthly',
 '["Custom one-page website","Mobile-responsive design","Hosting and SSL certificate","Basic SEO setup","Ongoing website maintenance","Technical support"]',
 '', 'Talk to Our Team', 1, 1),
('google-ads', 'Google Ads', 'Get more customers with targeted Google advertising.', 'google-ads', 800.00, '', 'monthly',
 '["Campaign setup and management","Keyword research and targeting","Conversion tracking setup","Ongoing campaign optimisation","Monthly performance reporting"]',
 'Advertising budget is not included.', 'Talk to Our Team', 2, 1),
('meta-ads', 'Meta Ads', 'Grow your brand through Facebook and Instagram ads.', 'meta-ads', 800.00, '', 'monthly',
 '["Facebook and Instagram advertising","Campaign strategy and setup","Audience research and targeting","Campaign management and optimisation","Monthly performance reporting"]',
 'Advertising budget is not included.', 'Talk to Our Team', 3, 1),
('seo', 'SEO', 'Improve your search rankings and get more organic traffic.', 'seo', 600.00, '', 'monthly',
 '["Keyword research","On-page SEO optimisation","Technical SEO improvements","Search Console monitoring","Monthly ranking and traffic reports"]',
 '', 'Talk to Our Team', 4, 1);
