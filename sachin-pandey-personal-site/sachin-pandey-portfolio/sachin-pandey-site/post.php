<?php
/**
 * Single post — /post.php?slug=my-poem
 */

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/visits.php';

$slug = trim((string) query('slug'));

$post = null;
if ($slug !== '') {
    $stmt = db()->prepare("SELECT * FROM posts WHERE slug = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$slug]);
    $post = $stmt->fetch() ?: null;
}

if (!$post) {
    http_response_code(404);
}

record_visit('/post.php');

$profile = profile();
$pageTitle = $post ? $post['title'] . ' · ' . $profile['full_name'] : 'Not found · ' . $profile['full_name'];
$metaDesc  = $post ? ($post['excerpt'] ?: excerpt($post['content'], 155)) : 'Post not found.';

// Previous / next published posts
$prev = $next = null;
if ($post) {
    $stmt = db()->prepare(
        "SELECT title, slug FROM posts
         WHERE status = 'published' AND COALESCE(published_at, created_at) < COALESCE(?, created_at)
         ORDER BY COALESCE(published_at, created_at) DESC LIMIT 1"
    );
    $stmt->execute([$post['published_at']]);
    $prev = $stmt->fetch() ?: null;

    $stmt = db()->prepare(
        "SELECT title, slug FROM posts
         WHERE status = 'published' AND COALESCE(published_at, created_at) > COALESCE(?, created_at)
         ORDER BY COALESCE(published_at, created_at) ASC LIMIT 1"
    );
    $stmt->execute([$post['published_at']]);
    $next = $stmt->fetch() ?: null;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($metaDesc) ?>" />
<meta name="robots" content="<?= $post ? 'index, follow' : 'noindex' ?>" />
<meta property="og:type" content="article" />
<meta property="og:title" content="<?= e($pageTitle) ?>" />
<meta property="og:description" content="<?= e($metaDesc) ?>" />
<link rel="icon" href="favicon.svg" type="image/svg+xml" />
<link rel="stylesheet" href="styles.css" />
</head>
<body>

<svg class="sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
  <symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.6v2.2M12 19.2v2.2M2.6 12h2.2M19.2 12h2.2M5.4 5.4l1.6 1.6M17 17l1.6 1.6M18.6 5.4L17 7M7 17l-1.6 1.6"/></symbol>
  <symbol id="i-moon" viewBox="0 0 24 24"><path d="M20 14.6A8.6 8.6 0 0 1 9.4 4a8.6 8.6 0 1 0 10.6 10.6z"/></symbol>
  <symbol id="i-arrow-right" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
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
    <div class="wrap" style="max-width:820px;">
      <?php if (!$post): ?>
        <div class="section-head">
          <p class="kicker">404</p>
          <h2>That piece doesn't exist</h2>
          <p class="section-sub">It may have been unpublished or the link is wrong.</p>
        </div>
        <a class="btn btn-primary" href="blog.php">Browse all writing</a>

      <?php else: ?>
        <p class="kicker"><?= e($post['category'] ?: 'Writing') ?></p>
        <h1 style="font-size:clamp(1.9rem,4vw,2.8rem);margin-bottom:12px;"><?= e($post['title']) ?></h1>
        <p style="color:var(--text-faint);font-size:.88rem;margin-bottom:28px;">
          <?= e(format_date($post['published_at'], 'd F Y')) ?>
        </p>

        <?php if (!empty($post['cover_image'])): ?>
        <div class="glass" style="overflow:hidden;margin-bottom:28px;border-radius:var(--radius);">
          <img src="<?= e(media_url($post['cover_image'])) ?>" alt="<?= e($post['title']) ?>" style="width:100%;height:auto;" />
        </div>
        <?php endif; ?>

        <article class="glass card-pad prose" style="font-size:1.02rem;line-height:1.8;">
          <?= e_paragraphs($post['content']) ?>
        </article>

        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:32px;justify-content:space-between;">
          <div>
            <?php if ($prev): ?>
            <a class="btn btn-ghost btn-sm" href="post.php?slug=<?= e(urlencode($prev['slug'])) ?>">← <?= e(excerpt($prev['title'], 30)) ?></a>
            <?php endif; ?>
          </div>
          <div>
            <?php if ($next): ?>
            <a class="btn btn-ghost btn-sm" href="post.php?slug=<?= e(urlencode($next['slug'])) ?>"><?= e(excerpt($next['title'], 30)) ?> →</a>
            <?php endif; ?>
          </div>
        </div>

        <div style="margin-top:32px;">
          <a class="btn btn-primary" href="blog.php">All writing</a>
        </div>
      <?php endif; ?>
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
