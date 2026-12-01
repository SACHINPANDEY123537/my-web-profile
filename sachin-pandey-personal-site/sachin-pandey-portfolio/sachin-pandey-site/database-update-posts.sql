-- ============================================================================
--  UPDATE — adds the Writing / Blog module
--  Import this ONCE via phpMyAdmin (Import tab) into `sachin_portfolio`.
--  Safe to run on an existing database: it only creates a new table.
-- ============================================================================

USE `sachin_portfolio`;

DROP TABLE IF EXISTS `posts`;
CREATE TABLE `posts` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`        VARCHAR(190) NOT NULL,
  `slug`         VARCHAR(190) NOT NULL,
  `excerpt`      VARCHAR(300) DEFAULT NULL,
  `content`      LONGTEXT,
  `cover_image`  VARCHAR(255) DEFAULT NULL,
  `category`     VARCHAR(60)  DEFAULT 'Writing',
  `status`       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  `published_at` DATETIME DEFAULT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_post_slug` (`slug`),
  KEY `idx_post_status` (`status`, `published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A starter draft so the admin panel is not empty.
INSERT INTO `posts` (`title`,`slug`,`excerpt`,`content`,`category`,`status`) VALUES
('A first note', 'a-first-note', 'An empty draft to show you how the writing section works. Edit or delete it from the admin panel.',
'This is a draft post. Open the admin panel, go to Writing, and replace this text with your own poem, story or article.

Leave a blank line between paragraphs — each one becomes its own paragraph on the page.

When you are ready, set the status to Published and it will appear on the Writing page.', 'Writing', 'draft');
