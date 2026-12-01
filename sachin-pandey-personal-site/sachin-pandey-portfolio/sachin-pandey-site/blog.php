<?php
/**
 * Writing — list of published posts (poems, stories, articles).
 */

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/visits.php';

record_visit('/blog.php');

$profile = profile();

$posts = db()->query(
    "SELECT id, title, slug, excerpt, content, cover_image, category, published_at
     FROM posts
     WHERE status = 'published'
     ORDER BY COALESCE(published_at, created_at) DESC"
)->fetchAll();

$pageTitle = 'Writing · ' . $profile['full_name'];
$metaDesc  = 'Poems, stories and articles by ' . $profile['full_name'] . '.';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($metaDesc) ?>" />
<meta name="robots" content="index, follow" />
<link rel="icon" href="favicon.svg" type="image/svg+xml" />
<link rel="stylesheet" href="styles.css" />
</head>
<body>

<svg class="sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
  <symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.6v2.2M12 19.2v2.2M2.6 12h2.2M19.2 12h2.2M5.4 5.4l1.6 1.6M17 17l1.6 1.6M18.6 5.4L17 7M7 17l-1.6 1.6"/></symbol>
  <symbol id="i-moon" viewBox="0 0 24 24"><path d="M20 14.6A8.6 8.6 0 0 1 9.4 4a8.6 8.6 0 1 0 10.6 10.6z"/></symbol>
  <symbol id="i-arrow-right" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
  <symbol id="i-arrow-up-right" viewBox="0 0 24 24"><path d="M7 17L17 7M8 7h9v9"/></symbol>
  <symbol id="i-pen" viewBox="0 0 24 24"><path d="M4 20l1-4.5L16 4.5a2.1 2.1 0 0 1 3 3L8 18.5 4 20z"/></symbol>
</svg>

<canvas id="bg-canvas" aria-hidden="true"></canvas>
<div class="bg-orbs" aria-hidden="true"><span></span><span></span><span></span></div>

<header class="site-header scrolled">
  <div class="wrap header-inner">
    <a class="brand" href="index.php">
      <span class="brand-mark" aria-hidden="true">SP</span>
      <span class="brand-text"><?= e($profile['full_name']) ?></span>
    </a>
    <nav class="nav" aria-label="Primary">
      <a href="index.php">Home</a>
      <a href="index.php#projects">Projects</a>
      <a href="blog.php" class="active">Writing</a>
      <a href="index.php#contact">Contact</a>
    </nav>
    <div class="header-actions">
      <button class="icon-btn theme-toggle" type="button" aria-label="Switch to light theme" aria-pressed="true">
        <svg class="ico i-sun" aria-hidden="true"><use href="#i-sun"/></svg>
        <svg class="ico i-moon" aria-hidden="true"><use href="#i-moon"/></svg>
      </button>
    </div>
  </div>
</header>

<main id="main">
  <section class="section">
    <div class="wrap">
      <div class="section-head">
        <p class="kicker">Writing</p>
        <h2>Poems, stories &amp; notes</h2>
        <p class="section-sub">
          Creative writing and longer thoughts — the narrative side of the work.
        </p>
      </div>

      <?php if (!$posts): ?>
      <div class="glass card-pad">
        <p style="margin:0;color:var(--text-dim);">
          Nothing published yet. Add your first poem or story from the admin panel
          (<code>admin/posts.php</code>) and set its status to <strong>Published</strong>.
        </p>
      </div>
      <?php else: ?>
      <div class="projects-grid">
        <?php foreach ($posts as $post): ?>
        <article class="project-card glass">
          <?php if (!empty($post['cover_image'])): ?>
          <div class="project-shot">
            <img src="<?= e(media_url($post['cover_image'])) ?>" alt="<?= e($post['title']) ?>" width="640" height="360" loading="lazy" />
          </div>
          <?php endif; ?>
          <div class="project-body">
            <div class="project-head">
              <h3><?= e($post['title']) ?></h3>
              <?php if ($post['category']): ?>
              <span class="badge"><?= e($post['category']) ?></span>
              <?php endif; ?>
            </div>
            <p><?= e($post['excerpt'] ?: excerpt($post['content'], 150)) ?></p>
            <div class="project-links">
              <a class="link-plain" href="post.php?slug=<?= e(urlencode($post['slug'])) ?>">
                Read <svg class="ico" aria-hidden="true"><use href="#i-arrow-right"/></svg>
              </a>
              <span style="margin-left:auto;font-size:.78rem;color:var(--text-faint);">
                <?= e(format_date($post['published_at'], 'd M Y')) ?>
              </span>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div style="margin-top:36px;">
        <a class="btn btn-ghost" href="index.php">← Back to the site</a>
      </div>
    </div>
  </section>
</main>

<footer class="site-footer">
  <div class="wrap footer-inner">
    <p class="footer-title"><?= e(setting('footer_title')) ?></p>
    <p class="footer-meta">© <?= date('Y') ?> <?= e($profile['full_name']) ?></p>
  </div>
</footer>

<script src="script.js" defer></script>
</body>
</html>
