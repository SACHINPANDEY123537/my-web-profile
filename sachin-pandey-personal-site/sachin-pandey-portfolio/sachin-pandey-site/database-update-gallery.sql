-- ============================================================================
--  UPGRADE PATCH — Creative Gallery + project category/featured
--  Run this ONCE in phpMyAdmin if you already imported the original
--  database.sql. A fresh import of database.sql already includes all of it.
--
--  phpMyAdmin: select `sachin_portfolio` -> SQL tab -> paste -> Go
-- ============================================================================

USE `sachin_portfolio`;

-- ---------------------------------------------------------------------------
-- 1. Projects: category + featured flag
--    (If these columns already exist, MySQL reports "Duplicate column name" —
--     that is harmless, skip those two statements.)
-- ---------------------------------------------------------------------------
ALTER TABLE `projects`
  ADD COLUMN `category` VARCHAR(60) DEFAULT 'web' AFTER `tech_stack`,
  ADD COLUMN `is_featured` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status_label`;

ALTER TABLE `projects`
  ADD KEY `idx_project_cat` (`category`),
  ADD KEY `idx_project_featured` (`is_featured`);

-- ---------------------------------------------------------------------------
-- 2. Gallery
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `gallery` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`        VARCHAR(190) NOT NULL,
  `description`  TEXT,
  `media_type`   ENUM('image','video') NOT NULL DEFAULT 'image',
  `file_path`    VARCHAR(255) DEFAULT NULL,
  `thumbnail`    VARCHAR(255) DEFAULT NULL,
  `external_url` VARCHAR(255) DEFAULT NULL,
  `category`     VARCHAR(60) NOT NULL DEFAULT 'animation',
  `sort_order`   INT NOT NULL DEFAULT 0,
  `is_active`    TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gallery_cat` (`category`),
  KEY `idx_gallery_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 3. Optional: mark the two strongest existing projects as featured
-- ---------------------------------------------------------------------------
UPDATE `projects` SET `is_featured` = 1 WHERE `id` IN (1, 3);
UPDATE `projects` SET `category` = 'web'    WHERE `id` IN (1, 3, 4);
UPDATE `projects` SET `category` = 'concept' WHERE `id` = 2;

-- ============================================================================
--  DONE. The gallery is empty by design — upload your own work at
--  /admin/gallery.php. Nothing is invented on your behalf.
-- ============================================================================
