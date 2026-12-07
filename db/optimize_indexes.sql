-- Optimize Indexes for ClubGo Database (Admin Panel, Website & Mobile API)
SET sql_mode='';

-- Fix any legacy 0000-00-00 datetime values
UPDATE tbl_event SET updated_at = CURRENT_TIMESTAMP WHERE updated_at IS NULL OR updated_at = '0000-00-00 00:00:00';
ALTER TABLE tbl_event MODIFY COLUMN updated_at datetime NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- tbl_user (95,000+ rows)
ALTER TABLE `tbl_user` ADD INDEX `idx_user_mobile` (`mobile`);
ALTER TABLE `tbl_user` ADD INDEX `idx_user_email` (`email`);
ALTER TABLE `tbl_user` ADD INDEX `idx_user_code` (`code`);
ALTER TABLE `tbl_user` ADD INDEX `idx_user_status_mobile` (`status`, `mobile`);
ALTER TABLE `tbl_user` ADD INDEX `idx_user_refercode` (`refercode`);
ALTER TABLE `tbl_user` ADD INDEX `idx_user_rdate` (`rdate`);
ALTER TABLE `tbl_user` ADD INDEX `idx_user_name` (`name`(50));

-- tbl_ticket
ALTER TABLE `tbl_ticket` ADD INDEX `idx_ticket_eid_uid` (`eid`, `uid`);
ALTER TABLE `tbl_ticket` ADD INDEX `idx_ticket_uid` (`uid`);
ALTER TABLE `tbl_ticket` ADD INDEX `idx_ticket_eid_type` (`eid`, `ticket_type`);
ALTER TABLE `tbl_ticket` ADD INDEX `idx_ticket_type_amt` (`ticket_type`, `total_amt`);
ALTER TABLE `tbl_ticket` ADD INDEX `idx_ticket_typeid` (`typeid`);
ALTER TABLE `tbl_ticket` ADD INDEX `idx_ticket_created` (`created_at`);

-- tbl_fav & tbl_fav_venue
ALTER TABLE `tbl_fav` ADD INDEX `idx_fav_uid_eid` (`uid`, `eid`);
ALTER TABLE `tbl_fav_venue` ADD INDEX `idx_fav_venue_uid_vid` (`uid`, `vid`);

-- tbl_event
ALTER TABLE `tbl_event` ADD COLUMN `priority` INT NOT NULL DEFAULT 0 AFTER `id`;
ALTER TABLE `tbl_event` ADD INDEX `idx_event_priority` (`status`, `priority`, `sdate`);
ALTER TABLE `tbl_event` ADD INDEX `idx_event_status_sdate` (`status`, `sdate`);
ALTER TABLE `tbl_event` ADD INDEX `idx_event_status_id` (`status`, `id`);
ALTER TABLE `tbl_event` ADD INDEX `idx_event_loc_id` (`loc_id`, `status`);
ALTER TABLE `tbl_event` ADD INDEX `idx_event_evstatus_sdate` (`event_status`, `sdate`);

-- tbl_type_price
ALTER TABLE `tbl_type_price` ADD INDEX `idx_typeprice_eid_price` (`eid`, `price`);

-- Media, Menu & Meta tables
ALTER TABLE `tbl_sponsore` ADD INDEX `idx_sponsore_eid_status` (`eid`, `status`);
ALTER TABLE `tbl_gallery` ADD INDEX `idx_gallery_eid_status` (`eid`, `status`);
ALTER TABLE `tbl_cover` ADD INDEX `idx_cover_eid_status` (`eid`, `status`);
ALTER TABLE `tbl_menu` ADD INDEX `idx_menu_eid_status` (`eid`, `status`);
ALTER TABLE `tbl_menu` ADD INDEX `idx_menu_cat` (`menu_cat_id`);
ALTER TABLE `tbl_venue_gallery` ADD INDEX `idx_vgal_vid_status` (`vid`, `status`);
ALTER TABLE `tbl_venue_menu` ADD INDEX `idx_vmenu_vid_status` (`vid`, `status`);
ALTER TABLE `tbl_venue_menu` ADD INDEX `idx_vmenu_cat` (`menu_cat_id`);

-- Notifications, Wallet, Coupons, Packages, FAQ
ALTER TABLE `tbl_notification` ADD INDEX `idx_notif_uid_id` (`uid`, `id`);
ALTER TABLE `wallet_report` ADD INDEX `idx_wallet_uid_id` (`uid`, `id`);
ALTER TABLE `tbl_coupon` ADD INDEX `idx_coupon_status_cdate` (`status`, `cdate`);
ALTER TABLE `tbl_package_items` ADD INDEX `idx_pkgitem_pkg_status` (`package_id`, `status`);
ALTER TABLE `tbl_faq` ADD INDEX `idx_faq_fid_status` (`fid`, `status`);

-- OTP verification (10,000+ rows)
ALTER TABLE `tbl_otp_verification` ADD INDEX `idx_otp_mobile` (`mobile`, `otp`);

-- Venue status, priority & city
ALTER TABLE `tbl_veneu` ADD COLUMN `priority` INT NOT NULL DEFAULT 0 AFTER `loc_id`;
ALTER TABLE `tbl_veneu` ADD INDEX `idx_venue_priority` (`loc_status`, `priority`, `loc_id`);
ALTER TABLE `tbl_veneu` ADD INDEX `idx_venue_status_id` (`loc_status`, `loc_id`);


-- tbl_blog (Blog & Nightlife Guides)
CREATE TABLE IF NOT EXISTS `tbl_blog` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `category` VARCHAR(100) NOT NULL DEFAULT 'Nightlife Guide',
  `excerpt` TEXT,
  `content` LONGTEXT NOT NULL,
  `cover_img` VARCHAR(255) NOT NULL DEFAULT '',
  `author` VARCHAR(120) NOT NULL DEFAULT 'ClubGo Editorial',
  `read_time` VARCHAR(40) NOT NULL DEFAULT '4 min read',
  `tags` VARCHAR(255) NOT NULL DEFAULT '',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `views` INT NOT NULL DEFAULT 0,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `published_at` DATE NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_blog_slug` (`slug`(191)),
  KEY `idx_blog_status_pub` (`status`, `is_featured`, `published_at`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- SEO columns across content entities (tbl_event, tbl_veneu, tbl_blog, tbl_page, tbl_cat, tbl_venue_category)
-- meta_title, meta_description, meta_keywords, og_title, og_description, og_image, canonical_url, meta_robots

-- Global Listing Pages SEO table
CREATE TABLE IF NOT EXISTS `tbl_seo_pages` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `page_key` VARCHAR(50) NOT NULL,
  `page_label` VARCHAR(100) NOT NULL,
  `meta_title` VARCHAR(255) NOT NULL DEFAULT '',
  `meta_description` TEXT,
  `meta_keywords` TEXT,
  `og_title` VARCHAR(255) NOT NULL DEFAULT '',
  `og_description` TEXT,
  `og_image` VARCHAR(255) NOT NULL DEFAULT '',
  `canonical_url` VARCHAR(500) NOT NULL DEFAULT '',
  `meta_robots` VARCHAR(50) NOT NULL DEFAULT 'index, follow',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_seo_page_key` (`page_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
