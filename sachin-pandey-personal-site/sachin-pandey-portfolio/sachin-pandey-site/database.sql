-- ============================================================================
--  SACHIN PANDEY — PERSONAL PORTFOLIO
--  MySQL database schema + seed data
--  Import this file once via phpMyAdmin (Import tab) or the MySQL CLI.
--
--  CLI:  mysql -u root -p < database.sql
--  phpMyAdmin: select the "sachin_portfolio" database -> Import -> choose file
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `sachin_portfolio`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sachin_portfolio`;

-- ---------------------------------------------------------------------------
-- 1. ADMINS
--    No default account is inserted. Create the first admin at
--    /admin/setup.php — it self-disables once one admin exists.
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(60)  NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `email`         VARCHAR(190) DEFAULT NULL,
  `last_login`    DATETIME     DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 2. PROFILE  (single row, id = 1)
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `profile`;
CREATE TABLE `profile` (
  `id`              TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `full_name`       VARCHAR(120) NOT NULL DEFAULT 'Sachin Pandey',
  `tagline`         VARCHAR(255) NOT NULL DEFAULT '',
  `short_intro`     TEXT,
  `about_text`      TEXT,
  `location`        VARCHAR(120) DEFAULT 'Bhaktapur, Nepal',
  `email`           VARCHAR(190) DEFAULT NULL,
  `phone`           VARCHAR(40)  DEFAULT NULL,
  `whatsapp`        VARCHAR(40)  DEFAULT NULL,
  `profile_image`   VARCHAR(255) DEFAULT NULL,
  `cv_file`         VARCHAR(255) DEFAULT NULL,
  `availability`    VARCHAR(120) DEFAULT 'Open to opportunities',
  `updated_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `profile`
  (`id`,`full_name`,`tagline`,`short_intro`,`about_text`,`location`,`email`,`phone`,`whatsapp`,`profile_image`,`cv_file`,`availability`)
VALUES
  (1,
   'Sachin Pandey',
   'Technology Meets Creativity — Building Ideas Into Reality.',
   'I''m an ambitious IT student with a passion for technology, creative design, business and innovation. I explore new technologies, build websites, experiment with animation, create digital content, and learn how technology can solve real-world problems.',
   'I am interested in both technical and non-technical fields. My academic background is in Information Technology, but my curiosity extends well beyond it — into business, finance, marketing, entrepreneurship, creative storytelling and digital media.\n\nI enjoy learning through practical experience and collaborating with others. Rather than memorising theory in isolation, I prefer to build something small, break it, understand why it broke, and improve it. That loop is where I learn fastest.\n\nI believe in continuous learning, clear communication, creativity and personal growth. My long-term goal is to work at the intersection of technology and business — building products that are genuinely useful and explaining them in a way people understand.',
   'Bhaktapur, Nepal',
   'psachinpandey012@gmail.com',
   '+9779800000000',
   '9779800000000',
   'assets/profile-placeholder.svg',
   NULL,
   'Open to opportunities');

-- ---------------------------------------------------------------------------
-- 3. EDUCATION
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `education`;
CREATE TABLE `education` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `degree`      VARCHAR(190) NOT NULL,
  `institution` VARCHAR(190) NOT NULL,
  `affiliation` VARCHAR(190) DEFAULT NULL,
  `status`      VARCHAR(60)  DEFAULT NULL,
  `description` TEXT,
  `sort_order`  INT NOT NULL DEFAULT 0,
  `is_active`   TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `education` (`degree`,`institution`,`affiliation`,`status`,`description`,`sort_order`) VALUES
('BCSIT — Bachelor in Computer System and Information Technology','Shubhashree College of Management','Affiliated with Pokhara University · Nepal','Currently studying','A programme covering programming fundamentals, computer systems, databases, networking and software development — the foundation I''m building my technical work on.',1);

-- ---------------------------------------------------------------------------
-- 4. EXPERIENCE
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `experience`;
CREATE TABLE `experience` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`        VARCHAR(190) NOT NULL,
  `organisation` VARCHAR(190) DEFAULT NULL,
  `period`       VARCHAR(60)  DEFAULT NULL,
  `description`  TEXT,
  `icon`         VARCHAR(40)  DEFAULT 'i-check',
  `sort_order`   INT NOT NULL DEFAULT 0,
  `is_active`    TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `experience` (`title`,`organisation`,`period`,`description`,`icon`,`sort_order`) VALUES
('College project teamwork',NULL,NULL,'Working in small groups on coursework — dividing tasks, reviewing each other''s work and delivering to a deadline.','i-users',1),
('Project planning',NULL,NULL,'Breaking an assignment into steps, deciding what to build first, and adjusting when something takes longer than expected.','i-check',2),
('Basic development experience',NULL,NULL,'Building practice websites and small programs — enough to understand the full path from idea to something that runs.','i-code',3),
('Communication & presentation',NULL,NULL,'Explaining work to classmates and teachers, presenting project outcomes, and giving and receiving feedback.','i-megaphone',4),
('Willingness to learn',NULL,NULL,'Comfortable being a beginner. I ask questions, take notes, and follow up until I actually understand.','i-rocket',5),
('Interest in sales & client communication',NULL,NULL,'An interest, not formal experience: I enjoy talking to people, understanding what they need and explaining things clearly.','i-heart',6);

-- ---------------------------------------------------------------------------
-- 5. SKILLS  (technical / creative / business)
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `skills`;
CREATE TABLE `skills` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(120) NOT NULL,
  `category`      ENUM('technical','creative','business') NOT NULL DEFAULT 'technical',
  `level_label`   VARCHAR(40)  DEFAULT NULL,
  `level_percent` TINYINT UNSIGNED DEFAULT NULL,
  `description`   TEXT,
  `icon`          VARCHAR(40)  DEFAULT NULL,
  `sort_order`    INT NOT NULL DEFAULT 0,
  `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_skill_cat` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `skills` (`name`,`category`,`level_label`,`level_percent`,`description`,`icon`,`sort_order`) VALUES
('HTML','technical','Comfortable',72,'Structuring semantic, accessible pages — the part of web development I use most.',NULL,1),
('CSS','technical','Comfortable',68,'Layout, responsive design, transitions and visual polish with modern CSS.',NULL,2),
('Java','technical','Learning',48,'Object-oriented fundamentals, classes and core programming concepts through coursework.',NULL,3),
('Python','technical','Learning',42,'Basic scripting, logic building and small practice programs.',NULL,4),
('Basic Computer Skills','technical','Comfortable',80,'Everyday productivity tools, file management and general digital literacy.',NULL,5),
('Website Development','technical','Developing',58,'Building complete static and simple dynamic sites — layout, styling and basic interactivity.',NULL,6),
('Programming Fundamentals','technical','Learning',52,'Variables, control flow, functions, data structures and problem solving.',NULL,7),
('2D Animation','creative',NULL,NULL,'Frame-by-frame motion, character movement and simple animated sequences.','i-film',1),
('3D Animation','creative',NULL,NULL,'Exploring 3D scenes, lighting and camera work as a beginner.','i-cube',2),
('Motion Graphics','creative',NULL,NULL,'Kinetic typography, transitions and animated graphics for content.','i-sparkles',3),
('Video Editing','creative',NULL,NULL,'Cutting, pacing and assembling footage into something watchable.','i-camera',4),
('Graphic Design','creative',NULL,NULL,'Layout, colour and typography for posters, thumbnails and social posts.','i-palette',5),
('AI Video Creation','creative',NULL,NULL,'Experimenting with AI tools to generate and support visual content.','i-cpu',6),
('Digital Content Creation','creative',NULL,NULL,'Planning, producing and publishing content across digital platforms.','i-megaphone',7),
('Creative Storytelling','creative',NULL,NULL,'Writing poems and stories — the narrative layer under every visual.','i-pen',8),
('Business Management','business',NULL,NULL,'How organisations plan, organise and operate day to day.','i-briefcase',1),
('Financial Management','business',NULL,NULL,'Budgets, cash flow and the basics of keeping money healthy.','i-chart',2),
('Sales & Marketing','business',NULL,NULL,'Understanding customers, positioning and communicating value.','i-megaphone',3),
('Entrepreneurship','business',NULL,NULL,'Turning an idea into something people would actually pay for.','i-rocket',4),
('Communication','business',NULL,NULL,'Explaining technical ideas clearly to non-technical people.','i-users',5),
('Leadership','business',NULL,NULL,'Taking responsibility, coordinating and keeping a team moving.','i-cap',6),
('Relationship Building','business',NULL,NULL,'Trust, follow-through and long-term professional relationships.','i-heart',7),
('Innovation','business',NULL,NULL,'Looking for better ways instead of accepting the default.','i-sparkles',8);

-- ---------------------------------------------------------------------------
-- 6. PROJECTS
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `projects`;
CREATE TABLE `projects` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`        VARCHAR(190) NOT NULL,
  `description`  TEXT,
  `tech_stack`   VARCHAR(255) DEFAULT NULL,
  `image`        VARCHAR(255) DEFAULT NULL,
  `github_url`   VARCHAR(255) DEFAULT NULL,
  `demo_url`     VARCHAR(255) DEFAULT NULL,
  `status_label` VARCHAR(60)  DEFAULT NULL,
  `category`     VARCHAR(60)  NOT NULL DEFAULT 'web',
  `is_featured`  TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order`   INT NOT NULL DEFAULT 0,
  `is_active`    TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `projects` (`title`,`description`,`tech_stack`,`image`,`github_url`,`demo_url`,`status_label`,`sort_order`) VALUES
('Expense Tracker / Money Management','A personal finance tool for recording daily expenses, grouping them by category, and seeing where money actually goes each month.','HTML, CSS, JavaScript','assets/project-expense.svg',NULL,NULL,'In progress',1),
('Money Saving & Distribution App','An idea for splitting income into savings, spending and goals automatically — helping people build a saving habit instead of deciding manually each month.','Concept Design, UI Planning, JavaScript','assets/project-savings.svg',NULL,NULL,'Concept',2),
('Travel Agency Website','A multi-page website for a travel agency — destinations, packages and an enquiry flow — built to practise responsive layout and content structure.','HTML, CSS, Responsive Design','assets/project-travel.svg',NULL,NULL,'Practice build',3),
('College Programming Projects','A collection of academic exercises in Java and Python covering core programming concepts, problem solving and small console applications.','Java, Python, Problem Solving','assets/project-college.svg',NULL,NULL,'Coursework',4);

-- Category + featured flags (kept out of the INSERT above so the column list stays readable)
UPDATE `projects` SET `category` = 'web',     `is_featured` = 1 WHERE `id` = 1;
UPDATE `projects` SET `category` = 'concept', `is_featured` = 0 WHERE `id` = 2;
UPDATE `projects` SET `category` = 'web',     `is_featured` = 1 WHERE `id` = 3;
UPDATE `projects` SET `category` = 'coursework', `is_featured` = 0 WHERE `id` = 4;

-- ---------------------------------------------------------------------------
-- 7. INTERESTS
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `interests`;
CREATE TABLE `interests` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(120) NOT NULL,
  `icon`       VARCHAR(40) DEFAULT 'i-sparkles',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active`  TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `interests` (`name`,`icon`,`sort_order`) VALUES
('Technology & innovation','i-cpu',1),
('Animation & creative design','i-palette',2),
('Writing poems, stories & creative content','i-pen',3),
('Reading literature','i-book',4),
('Learning about business & finance','i-chart',5),
('Communication & meeting new people','i-users',6),
('Football & cricket','i-ball',7),
('Digital content creation','i-sparkles',8);

-- ---------------------------------------------------------------------------
-- 8. SOCIAL LINKS
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `social_links`;
CREATE TABLE `social_links` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `platform`   VARCHAR(60)  NOT NULL,
  `url`        VARCHAR(255) NOT NULL,
  `icon`       VARCHAR(40)  NOT NULL DEFAULT 'i-globe',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active`  TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `social_links` (`platform`,`url`,`icon`,`sort_order`) VALUES
('Facebook','https://facebook.com/sachinpandey','i-facebook',1),
('Instagram','https://instagram.com/sachinpandey','i-instagram',2),
('LinkedIn','https://linkedin.com/in/sachinpandey','i-linkedin',3),
('GitHub','https://github.com/sachinpandey','i-github',4),
('YouTube','https://youtube.com/@sachinpandey','i-youtube',5),
('TikTok','https://tiktok.com/@sachinpandey','i-tiktok',6);

-- ---------------------------------------------------------------------------
-- 9. MESSAGES  (contact form submissions)
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `messages`;
CREATE TABLE `messages` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(120) NOT NULL,
  `email`      VARCHAR(190) NOT NULL,
  `subject`    VARCHAR(190) DEFAULT NULL,
  `message`    TEXT NOT NULL,
  `ip_address` VARCHAR(45)  DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `is_read`    TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_msg_read` (`is_read`),
  KEY `idx_msg_date` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 10. SITE SETTINGS  (key/value)
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `site_settings`;
CREATE TABLE `site_settings` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key`   VARCHAR(80)  NOT NULL,
  `setting_value` TEXT,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `site_settings` (`setting_key`,`setting_value`) VALUES
('site_title','Sachin Pandey — Technology Meets Creativity'),
('meta_description','Sachin Pandey — BCSIT student in Bhaktapur, Nepal. Aspiring developer, creative thinker and animation enthusiast building ideas into reality with technology, design and business thinking.'),
('site_url','http://localhost/sachin-pandey-site'),
('footer_title','Sachin Pandey | Technology • Creativity • Business • Innovation'),
('footer_tagline','Designed to Learn. Inspired to Create. Driven to Innovate.'),
('languages','Nepali|Native, English|Fluent, Hindi|Fluent'),
('contact_intro','Open to internships, collaborations, freelance practice projects and conversations about technology, design or business.'),
('stats_enabled','1');

-- ---------------------------------------------------------------------------
-- 11. VISITS  (visitor statistics)
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `visits`;
CREATE TABLE `visits` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `visit_date` DATE NOT NULL,
  `path`       VARCHAR(190) NOT NULL DEFAULT '/',
  `ip_hash`    CHAR(64) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_visit_date` (`visit_date`),
  KEY `idx_visit_ip` (`ip_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 12. GALLERY  (creative work: images and video)
--     Empty by design — nothing is invented on the owner's behalf.
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `gallery`;
CREATE TABLE `gallery` (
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

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
--  DONE.
--  Next: open http://localhost/sachin-pandey-site/admin/setup.php
--  and create your admin account.
-- ============================================================================
