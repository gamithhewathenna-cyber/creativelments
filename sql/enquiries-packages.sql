-- ============================================================
-- Creative Elements — Packages enquiries (Admin → Enquiries)
-- Adds the extra details collected by the "Talk to Our Team" form on /packages/.
-- Run once in cPanel > phpMyAdmin > your database > SQL tab.
-- If it says "Duplicate column name", it has already been run — nothing else to do.
-- ============================================================

ALTER TABLE `enquiries`
  ADD COLUMN `source` varchar(20) NOT NULL DEFAULT 'contact' AFTER `id`,
  ADD COLUMN `business_name` varchar(160) DEFAULT '' AFTER `phone`,
  ADD COLUMN `country` varchar(80) DEFAULT '' AFTER `business_name`,
  ADD COLUMN `website` varchar(255) DEFAULT '' AFTER `country`,
  ADD COLUMN `package` varchar(100) DEFAULT '' AFTER `website`,
  ADD COLUMN `package_price` varchar(60) DEFAULT '' AFTER `package`;

-- Label any package enquiries received before this update.
UPDATE `enquiries` SET `source` = 'packages' WHERE `service` LIKE 'Package: %';
