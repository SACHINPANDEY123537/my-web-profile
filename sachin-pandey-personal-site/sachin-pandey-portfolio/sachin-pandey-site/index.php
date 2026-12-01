<?php
/**
 * Public homepage — all content is loaded from MySQL.
 * The markup, classes and structure are identical to the original index.html.
 */

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/visits.php';

record_visit('/');

$profile = profile();

$education  = db()->query('SELECT * FROM education WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$technical  = db()->query("SELECT * FROM skills WHERE category = 'technical' AND is_active = 1 ORDER BY sort_order, id")->fetchAll();
$creative   = db()->query("SELECT * FROM skills WHERE category = 'creative' AND is_active = 1 ORDER BY sort_order, id")->fetchAll();
$business   = db()->query("SELECT * FROM skills WHERE category = 'business' AND is_active = 1 ORDER BY sort_order, id")->fetchAll();
$projects   = db()->query('SELECT * FROM projects WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$experience = db()->query('SELECT * FROM experience WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$interests  = db()->query('SELECT * FROM interests WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$socials    = db()->query('SELECT * FROM social_links WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();

// Gallery degrades gracefully if the upgrade patch has not been run yet.
try {
    $gallery = db()->query('SELECT * FROM gallery WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
} catch (Throwable $e) {
    $gallery = [];
}

$galleryCatNames = [
    'animation' => 'Animation',
    'video'     => 'Video editing',
    'graphic'   => 'Graphic design',
    'image'     => 'Creative images',
    'content'   => 'Digital content',
];

// Languages are stored as "Nepali|Native, English|Fluent"
$languages = [];
foreach (split_list(setting('languages')) as $pair) {
    $bits = array_map('trim', explode('|', $pair));
    if ($bits[0] !== '') {
        $languages[] = ['name' => $bits[0], 'level' => $bits[1] ?? ''];
    }
}

$whatsappDigits = preg_replace('/\D+/', '', (string) $profile['whatsapp']);
$cvLink = $profile['cv_file'] ? media_url($profile['cv_file']) : 'cv.php';

$pageTitle = setting('site_title', 'Sachin Pandey — Technology Meets Creativity');
$metaDesc  = setting('meta_description', '');
$siteUrl   = rtrim(setting('site_url', BASE_URL), '/');
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?= e($pageTitle) ?></title>

<meta name="description" content="<?= e($metaDesc) ?>" />
<meta name="author" content="<?= e($profile['full_name']) ?>" />
<meta name="keywords" content="Sachin Pandey, BCSIT, IT student Nepal, web developer Bhaktapur, portfolio, animation, motion graphics, entrepreneurship" />
<meta name="robots" content="index, follow" />
<link rel="canonical" href="<?= e($siteUrl) ?>/" />

<meta property="og:type" content="website" />
<meta property="og:site_name" content="<?= e($profile['full_name']) ?>" />
<meta property="og:title" content="<?= e($pageTitle) ?>" />
<meta property="og:description" content="<?= e($metaDesc) ?>" />
<meta property="og:url" content="<?= e($siteUrl) ?>/" />
<meta property="og:image" content="<?= e($siteUrl) ?>/assets/og-image.png" />

<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="<?= e($pageTitle) ?>" />
<meta name="twitter:description" content="<?= e($metaDesc) ?>" />
<meta name="twitter:image" content="<?= e($siteUrl) ?>/assets/og-image.png" />

<meta name="theme-color" content="#060a14" />
<link rel="icon" href="favicon.svg" type="image/svg+xml" />
<link rel="apple-touch-icon" href="favicon.svg" />
<link rel="stylesheet" href="styles.css" />
<link rel="stylesheet" href="assets/gallery.css" />

<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Person",
  "name": <?= json_encode($profile['full_name']) ?>,
  "jobTitle": "IT Student & Aspiring Developer",
  "description": <?= json_encode(excerpt($profile['short_intro'], 200)) ?>,
  "url": <?= json_encode($siteUrl . '/') ?>,
  "email": <?= json_encode('mailto:' . $profile['email']) ?>,
  "address": {
    "@type": "PostalAddress",
    "addressLocality": <?= json_encode($profile['location']) ?>,
    "addressCountry": "NP"
  },
  "alumniOf": {
    "@type": "CollegeOrUniversity",
    "name": <?= json_encode($education[0]['institution'] ?? 'Shubhashree College of Management') ?>
  },
  "knowsLanguage": <?= json_encode(array_column($languages, 'name')) ?>
}
</script>
</head>
<body>

<div class="scroll-progress" id="scroll-progress" aria-hidden="true"></div>
<a class="skip-link" href="#main">Skip to content</a>

<svg class="sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
  <symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.6v2.2M12 19.2v2.2M2.6 12h2.2M19.2 12h2.2M5.4 5.4l1.6 1.6M17 17l1.6 1.6M18.6 5.4L17 7M7 17l-1.6 1.6"/></symbol>
  <symbol id="i-moon" viewBox="0 0 24 24"><path d="M20 14.6A8.6 8.6 0 0 1 9.4 4a8.6 8.6 0 1 0 10.6 10.6z"/></symbol>
  <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
  <symbol id="i-close" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></symbol>
  <symbol id="i-arrow-right" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
  <symbol id="i-arrow-up-right" viewBox="0 0 24 24"><path d="M7 17L17 7M8 7h9v9"/></symbol>
  <symbol id="i-download" viewBox="0 0 24 24"><path d="M12 3v12M7 11l5 5 5-5M4 20h16"/></symbol>
  <symbol id="i-phone" viewBox="0 0 24 24"><path d="M6.5 3.5h3l1.5 4-2 1.5a12 12 0 0 0 6 6l1.5-2 4 1.5v3a2 2 0 0 1-2.2 2A17 17 0 0 1 4.5 5.7 2 2 0 0 1 6.5 3.5z"/></symbol>
  <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3.5 7l8.5 6 8.5-6"/></symbol>
  <symbol id="i-whatsapp" viewBox="0 0 24 24"><path d="M20.5 11.6a8.5 8.5 0 0 1-12.6 7.5L3.5 20.5l1.4-4.3A8.5 8.5 0 1 1 20.5 11.6z"/><path d="M8.8 8.4c.3-.7.6-.7.9-.7h.7c.2 0 .5 0 .7.5l.8 1.9c.1.3 0 .5-.1.7l-.5.6c-.2.2-.3.4-.1.7a6.4 6.4 0 0 0 2.9 2.5c.3.1.5.1.7-.1l.7-.8c.2-.2.4-.2.6-.1l1.8.9c.3.1.4.3.4.5a2 2 0 0 1-1.4 1.8c-.6.2-1.4.2-3.9-.9a9.4 9.4 0 0 1-4-3.9c-.5-.9-.7-1.7-.7-2.4 0-.7.3-1.2.5-1.5z"/></symbol>
  <symbol id="i-facebook" viewBox="0 0 24 24"><path d="M14.5 8.5h2.2V5.6h-2.6c-2.3 0-3.6 1.4-3.6 3.7v1.6H8.2v3h2.3V21h3.2v-7.1h2.4l.4-3h-2.8V9.6c0-.7.3-1.1.8-1.1z"/></symbol>
  <symbol id="i-instagram" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17" cy="7" r="1.1" fill="currentColor" stroke="none"/></symbol>
  <symbol id="i-linkedin" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="3.5"/><path d="M8 10.5V17M8 7.6v.1M12 17v-3.6c0-1.2.8-2 1.9-2s1.9.8 1.9 2V17"/></symbol>
  <symbol id="i-github" viewBox="0 0 24 24"><path d="M9.2 20.4c-3.6 1.1-3.6-1.9-5-2.3m10 4.2v-3.4c0-1 .1-1.4-.5-2 2.4-.3 4.6-1.2 4.6-5.2a4 4 0 0 0-1.1-2.8 3.7 3.7 0 0 0-.1-2.8s-.9-.3-3 1.1a10.3 10.3 0 0 0-5.4 0C6.6 5.8 5.7 6.1 5.7 6.1a3.7 3.7 0 0 0-.1 2.8A4 4 0 0 0 4.5 11.7c0 4 2.2 4.9 4.6 5.2-.6.6-.6 1.2-.5 2v3.4"/></symbol>
  <symbol id="i-youtube" viewBox="0 0 24 24"><rect x="2.8" y="6" width="18.4" height="12" rx="4"/><path d="M10.4 9.6l4.6 2.4-4.6 2.4z"/></symbol>
  <symbol id="i-tiktok" viewBox="0 0 24 24"><path d="M14.2 3.5v10.9a3.6 3.6 0 1 1-3.6-3.6c.3 0 .6 0 .9.1"/><path d="M14.2 3.5c.3 2.3 1.9 3.9 4.2 4.1"/></symbol>
  <symbol id="i-code" viewBox="0 0 24 24"><path d="M9 7l-5 5 5 5M15 7l5 5-5 5"/></symbol>
  <symbol id="i-palette" viewBox="0 0 24 24"><path d="M12 3.5a8.5 8.5 0 0 0 0 17c1.4 0 2-.9 2-1.8 0-1.4-1.3-1.7-1.3-2.9 0-.9.7-1.6 1.7-1.6h1.3a4.3 4.3 0 0 0 4.3-4.3c0-3.6-3.6-6.4-8-6.4z"/><circle cx="8" cy="10" r="1.1" fill="currentColor" stroke="none"/><circle cx="12" cy="7.6" r="1.1" fill="currentColor" stroke="none"/><circle cx="15.8" cy="9.6" r="1.1" fill="currentColor" stroke="none"/></symbol>
  <symbol id="i-briefcase" viewBox="0 0 24 24"><rect x="3" y="7.5" width="18" height="12" rx="2.5"/><path d="M9 7.5V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1.5M3 12.5h18"/></symbol>
  <symbol id="i-film" viewBox="0 0 24 24"><rect x="3" y="4.5" width="18" height="15" rx="2.5"/><path d="M7.5 4.5v15M16.5 4.5v15M3 9.5h4.5M3 14.5h4.5M16.5 9.5H21M16.5 14.5H21"/></symbol>
  <symbol id="i-sparkles" viewBox="0 0 24 24"><path d="M12 3.5l1.9 4.6 4.6 1.9-4.6 1.9L12 16.5l-1.9-4.6L5.5 10l4.6-1.9L12 3.5z"/><path d="M18.5 15.5l.8 2 2 .8-2 .8-.8 2-.8-2-2-.8 2-.8.8-2z"/></symbol>
  <symbol id="i-book" viewBox="0 0 24 24"><path d="M4 5.5A2 2 0 0 1 6 3.5h5v17H6a2 2 0 0 0-2 2z"/><path d="M20 5.5a2 2 0 0 0-2-2h-5v17h5a2 2 0 0 1 2 2z"/></symbol>
  <symbol id="i-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.4 2.3 3.6 5.2 3.6 8.5S14.4 18.2 12 20.5c-2.4-2.3-3.6-5.2-3.6-8.5S9.6 5.8 12 3.5z"/></symbol>
  <symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8.5" r="3.2"/><path d="M3.5 19.5c0-3 2.5-5 5.5-5s5.5 2 5.5 5"/><path d="M16 5.6a3.2 3.2 0 0 1 0 6M17.5 14.9c2 .5 3.2 2.2 3.2 4.6"/></symbol>
  <symbol id="i-cap" viewBox="0 0 24 24"><path d="M2.5 9L12 4.5 21.5 9 12 13.5 2.5 9z"/><path d="M6.5 11v4.5c0 1.4 2.5 2.5 5.5 2.5s5.5-1.1 5.5-2.5V11"/><path d="M21.5 9v5"/></symbol>
  <symbol id="i-check" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7"/></symbol>
  <symbol id="i-chart" viewBox="0 0 24 24"><path d="M4 19.5V13m5 6.5V8m5 11.5v-4.5m5 4.5V5"/></symbol>
  <symbol id="i-megaphone" viewBox="0 0 24 24"><path d="M4 10.5v3a1.5 1.5 0 0 0 1.5 1.5H8l8 4V5.5l-8 4H5.5A1.5 1.5 0 0 0 4 11z"/><path d="M8 15v4.5"/></symbol>
  <symbol id="i-rocket" viewBox="0 0 24 24"><path d="M14.5 4.5c3 0 5 2 5 5 0 4.5-4 8-7.5 9.5L9 16 5.5 12.5C7 9 10.5 4.5 14.5 4.5z"/><circle cx="15" cy="9" r="1.6"/><path d="M8 16l-3.5 3.5M6 13.5L3 16"/></symbol>
  <symbol id="i-heart" viewBox="0 0 24 24"><path d="M12 20s-7.5-4.4-7.5-9.4A4.1 4.1 0 0 1 12 7.6a4.1 4.1 0 0 1 7.5 3C19.5 15.6 12 20 12 20z"/></symbol>
  <symbol id="i-ball" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="M12 3.5c2 2.5 2 14.5 0 17M3.5 12h17"/></symbol>
  <symbol id="i-pen" viewBox="0 0 24 24"><path d="M4 20l1-4.5L16 4.5a2.1 2.1 0 0 1 3 3L8 18.5 4 20z"/></symbol>
  <symbol id="i-cpu" viewBox="0 0 24 24"><rect x="6.5" y="6.5" width="11" height="11" rx="2"/><path d="M10 3.5v3M14 3.5v3M10 17.5v3M14 17.5v3M3.5 10h3M3.5 14h3M17.5 10h3M17.5 14h3"/></symbol>
  <symbol id="i-camera" viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="12.5" rx="3"/><circle cx="12" cy="13.2" r="3.4"/><path d="M8.5 7l1.2-2h4.6L15.5 7"/></symbol>
  <symbol id="i-cube" viewBox="0 0 24 24"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M12 12l8-4.5M12 12v9M12 12L4 7.5"/></symbol>
</svg>

<canvas id="bg-canvas" aria-hidden="true"></canvas>
<div class="bg-orbs" aria-hidden="true"><span></span><span></span><span></span></div>

<header class="site-header" id="site-header">
  <div class="wrap header-inner">
    <a class="brand" href="#home" aria-label="<?= e($profile['full_name']) ?> — home">
      <span class="brand-mark" aria-hidden="true">SP</span>
      <span class="brand-text"><?= e($profile['full_name']) ?></span>
    </a>

    <nav class="nav" aria-label="Primary">
      <a href="#about">About</a>
      <a href="#skills">Skills</a>
      <a href="#creative">Creative</a>
      <a href="#business">Business</a>
      <a href="#projects">Projects</a>
      <a href="#gallery">Gallery</a>
      <a href="blog.php">Writing</a>
      <a href="#contact">Contact</a>
    </nav>

    <div class="header-actions">
      <a class="btn btn-sm btn-ghost hide-sm" href="cv.php">
        <svg class="ico" aria-hidden="true"><use href="#i-download"/></svg> CV
      </a>
      <button class="icon-btn theme-toggle" type="button" aria-label="Switch to light theme" aria-pressed="true">
        <svg class="ico i-sun" aria-hidden="true"><use href="#i-sun"/></svg>
        <svg class="ico i-moon" aria-hidden="true"><use href="#i-moon"/></svg>
      </button>
      <button class="icon-btn menu-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="mobile-nav">
        <svg class="ico i-open" aria-hidden="true"><use href="#i-menu"/></svg>
        <svg class="ico i-shut" aria-hidden="true"><use href="#i-close"/></svg>
      </button>
    </div>
  </div>

  <nav class="mobile-nav" id="mobile-nav" aria-label="Mobile" hidden>
    <a href="#about">About</a>
    <a href="#education">Education</a>
    <a href="#skills">Technology</a>
    <a href="#creative">Creative World</a>
    <a href="#business">Business</a>
    <a href="#projects">Projects</a>
    <a href="#gallery">Gallery</a>
    <a href="#experience">Experience</a>
    <a href="#interests">Interests</a>
    <a href="blog.php">Writing</a>
    <a href="#contact">Contact</a>
    <a href="cv.php">Download CV</a>
  </nav>
</header>

<main id="main">

  <!-- ============ HOME ============ -->
  <section class="hero" id="home">
    <div class="wrap hero-grid">
      <div class="hero-copy">
        <p class="eyebrow"><span class="pulse" aria-hidden="true"></span> <?= e($profile['location']) ?> · <?= e($profile['availability']) ?></p>

        <h1>
          <span class="h1-name"><?= e($profile['full_name']) ?></span>
          <span class="h1-tag"><?= nl2br(e($profile['tagline'])) ?></span>
        </h1>

        <p class="lede"><?= e($profile['short_intro']) ?></p>

        <div class="hero-actions">
          <a class="btn btn-primary" href="#projects">
            Explore My Work <svg class="ico" aria-hidden="true"><use href="#i-arrow-right"/></svg>
          </a>
          <a class="btn btn-ghost" href="#about">About Me</a>
          <a class="btn btn-ghost" href="#contact">Contact Me</a>
          <a class="btn btn-outline" href="<?= e($cvLink) ?>">
            <svg class="ico" aria-hidden="true"><use href="#i-download"/></svg> Download CV
          </a>
        </div>

        <ul class="hero-facts">
          <li><svg class="ico" aria-hidden="true"><use href="#i-cap"/></svg> <?= e($education[0]['degree'] ?? 'BCSIT') ?></li>
          <li><svg class="ico" aria-hidden="true"><use href="#i-code"/></svg> Web Development</li>
          <li><svg class="ico" aria-hidden="true"><use href="#i-film"/></svg> Animation &amp; Motion</li>
          <li><svg class="ico" aria-hidden="true"><use href="#i-briefcase"/></svg> Business Minded</li>
        </ul>
      </div>

      <div class="hero-visual">
        <div class="portrait-frame">
          <div class="ring ring-1" aria-hidden="true"></div>
          <div class="ring ring-2" aria-hidden="true"></div>
          <div class="portrait">
            <img src="<?= e(media_url($profile['profile_image'])) ?>" alt="<?= e($profile['full_name']) ?>" width="420" height="420" />
          </div>
          <div class="float-chip chip-a"><svg class="ico" aria-hidden="true"><use href="#i-cpu"/></svg> Tech</div>
          <div class="float-chip chip-b"><svg class="ico" aria-hidden="true"><use href="#i-palette"/></svg> Design</div>
          <div class="float-chip chip-c"><svg class="ico" aria-hidden="true"><use href="#i-rocket"/></svg> Business</div>
        </div>
      </div>
    </div>

    <div class="wrap">
      <div class="marquee" aria-hidden="true">
        <div class="marquee-track">
          <span>Technology</span><span>•</span><span>Creativity</span><span>•</span><span>Business</span><span>•</span><span>Innovation</span><span>•</span>
          <span>Technology</span><span>•</span><span>Creativity</span><span>•</span><span>Business</span><span>•</span><span>Innovation</span><span>•</span>
          <span>Technology</span><span>•</span><span>Creativity</span><span>•</span><span>Business</span><span>•</span><span>Innovation</span><span>•</span>
        </div>
      </div>
    </div>
  </section>

  <!-- ============ ABOUT ============ -->
  <section class="section" id="about">
    <div class="wrap">
      <div class="section-head">
        <p class="kicker">About Me</p>
        <h2>A curious mind across technology and business.</h2>
      </div>

      <div class="about-grid">
        <div class="glass card-pad prose">
          <?= e_paragraphs($profile['about_text']) ?>
          <ul class="checklist">
            <li>Practical, project-first learner</li>
            <li>Comfortable moving between technical and creative work</li>
            <li>Values communication and teamwork</li>
            <li>Interested in how technology creates business value</li>
          </ul>
        </div>

        <div class="about-side">
          <div class="glass stat-card">
            <span class="stat-label">Currently</span>
            <strong><?= e($education[0]['status'] ?? 'Studying') ?></strong>
            <span class="stat-sub"><?= e($education[0]['institution'] ?? '') ?></span>
          </div>
          <div class="glass stat-card">
            <span class="stat-label">Based in</span>
            <strong><?= e($profile['location']) ?></strong>
            <span class="stat-sub">Open to remote collaboration</span>
          </div>
          <div class="glass stat-card">
            <span class="stat-label">Focus</span>
            <strong>Tech × Creativity × Business</strong>
            <span class="stat-sub">Building, designing, learning</span>
          </div>
          <div class="glass stat-card">
            <span class="stat-label">Languages</span>
            <strong><?= e(implode(' · ', array_column($languages, 'name'))) ?></strong>
            <span class="stat-sub">See the languages section below</span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ============ EDUCATION ============ -->
  <section class="section section-alt" id="education">
    <div class="wrap">
      <div class="section-head">
        <p class="kicker">Education</p>
        <h2>Academic background</h2>
        <p class="section-sub">Formal study in computer systems and information technology.</p>
      </div>

      <?php foreach ($education as $edu): ?>
      <div class="edu-card glass">
        <div class="edu-icon" aria-hidden="true"><svg class="ico"><use href="#i-cap"/></svg></div>
        <div class="edu-body">
          <div class="edu-top">
            <h3><?= e($edu['degree']) ?></h3>
            <?php if ($edu['status']): ?>
            <span class="badge badge-live"><span class="pulse" aria-hidden="true"></span> <?= e($edu['status']) ?></span>
            <?php endif; ?>
          </div>
          <p class="edu-org"><?= e($edu['institution']) ?></p>
          <?php if ($edu['affiliation']): ?>
          <p class="edu-meta"><?= e($edu['affiliation']) ?></p>
          <?php endif; ?>
          <?php if ($edu['description']): ?>
          <p class="edu-desc"><?= e($edu['description']) ?></p>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ============ TECHNOLOGY ============ -->
  <section class="section" id="skills">
    <div class="wrap">
      <div class="section-head">
        <p class="kicker">Technology &amp; Programming</p>
        <h2>Skills in progress</h2>
        <p class="section-sub">
          These are developing abilities, not expert-level claims. The labels below
          describe where I honestly am with each one today.
        </p>
      </div>

      <div class="skills-grid">
        <?php foreach ($technical as $skill):
            $label = strtolower($skill['level_label'] ?? '');
            $levelClass = 'level-mid';
            if (in_array($label, ['comfortable', 'good', 'strong'], true)) { $levelClass = 'level-good'; }
            if (in_array($label, ['new', 'growing', 'exploring'], true)) { $levelClass = 'level-new'; }
        ?>
        <article class="glass skill-card">
          <div class="skill-top">
            <h3><?= e($skill['name']) ?></h3>
            <?php if ($skill['level_label']): ?>
            <span class="level <?= e($levelClass) ?>"><?= e($skill['level_label']) ?></span>
            <?php endif; ?>
          </div>
          <p><?= e($skill['description']) ?></p>
          <div class="meter" role="img" aria-label="<?= e($skill['name'] . ': ' . $skill['level_label']) ?>">
            <span style="--v:<?= (int) ($skill['level_percent'] ?? 50) ?>%"></span>
          </div>
        </article>
        <?php endforeach; ?>

        <article class="glass skill-card skill-note">
          <div class="skill-top"><h3>Always adding</h3><span class="level level-new">Growing</span></div>
          <p>I'm actively learning and would rather show honest progress than overstate it. New skills get added here as I build with them.</p>
          <div class="meter" role="img" aria-label="Continuous learning"><span style="--v:100%" class="meter-anim"></span></div>
        </article>
      </div>
    </div>
  </section>

  <!-- ============ CREATIVE WORLD ============ -->
  <section class="section section-alt" id="creative">
    <div class="wrap">
      <div class="section-head">
        <p class="kicker">Creative World</p>
        <h2>Where ideas get a visual form</h2>
        <p class="section-sub">
          Beyond code, this is the space I keep coming back to — motion, visuals and
          storytelling. These are interests I'm actively exploring and practising.
        </p>
      </div>

      <div class="creative-grid">
        <?php foreach ($creative as $i => $tile): ?>
        <article class="creative-tile tile-<?= ($i % 8) + 1 ?>">
          <div class="tile-art" aria-hidden="true"><svg class="ico"><use href="#<?= e($tile['icon'] ?: 'i-sparkles') ?>"/></svg></div>
          <h3><?= e($tile['name']) ?></h3>
          <p><?= e($tile['description']) ?></p>
        </article>
        <?php endforeach; ?>
      </div>

    </div>
  </section>

  <!-- ============ CREATIVE GALLERY ============ -->
  <section class="section" id="gallery">
    <div class="wrap">
      <div class="section-head">
        <p class="kicker">Creative Gallery</p>
        <h2>Work in progress, shown honestly</h2>
        <p class="section-sub">
          Animation, video edits, graphic design and digital content — pieces I'm
          building and practising with. Everything shown here is my own work.
        </p>
      </div>

      <?php if ($gallery): ?>
        <?php
        $galleryCats = [];
        foreach ($gallery as $g) {
            $galleryCats[$g['category']] = true;
        }
        ?>
        <?php if (count($galleryCats) > 1): ?>
        <div class="gallery-filters" role="group" aria-label="Filter gallery by category">
          <button class="gallery-filter" type="button" data-gallery-filter="all" aria-pressed="true">All work</button>
          <?php foreach (array_keys($galleryCats) as $catKey): ?>
          <button class="gallery-filter" type="button" data-gallery-filter="<?= e($catKey) ?>" aria-pressed="false"><?= e($galleryCatNames[$catKey] ?? ucfirst($catKey)) ?></button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="gallery-grid" data-gallery-grid>
          <?php foreach ($gallery as $item):
              $src    = $item['file_path'] ? media_url($item['file_path']) : null;
              $poster = $item['thumbnail'] ? media_url($item['thumbnail']) : null;
          ?>
          <figure class="gallery-item" data-category="<?= e($item['category']) ?>">
            <?php if ($item['media_type'] === 'video' && $src): ?>
            <div class="gallery-media">
              <video controls preload="metadata" playsinline<?= $poster ? ' poster="' . e($poster) . '"' : '' ?>>
                <source src="<?= e($src) ?>" />
                Your browser does not support embedded video.
              </video>
              <span class="gallery-badge">Video</span>
            </div>
            <?php elseif ($src): ?>
            <a class="gallery-media" href="<?= e($src) ?>" data-lightbox data-alt="<?= e($item['title']) ?>">
              <img src="<?= e($poster ?: $src) ?>" alt="<?= e($item['title']) ?>" loading="lazy" />
              <span class="gallery-badge">Image</span>
            </a>
            <?php elseif ($item['external_url']): ?>
            <a class="gallery-media" href="<?= e($item['external_url']) ?>" target="_blank" rel="noopener noreferrer">
              <?php if ($poster): ?><img src="<?= e($poster) ?>" alt="<?= e($item['title']) ?>" loading="lazy" /><?php endif; ?>
              <span class="gallery-badge">External</span>
            </a>
            <?php endif; ?>

            <figcaption class="gallery-caption">
              <h3><?= e($item['title']) ?></h3>
              <?php if ($item['description']): ?><p><?= e($item['description']) ?></p><?php endif; ?>
              <span class="gallery-cat"><?= e($galleryCatNames[$item['category']] ?? $item['category']) ?></span>
            </figcaption>
          </figure>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
      <div class="gallery-empty">
        The gallery is ready and waiting for its first piece of work. Animation,
        video edits and designs can be uploaded from the admin dashboard — nothing
        is invented here on your behalf.
      </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ============ BUSINESS ============ -->
  <section class="section" id="business">
    <div class="wrap">
      <div class="section-head">
        <p class="kicker">Business &amp; Entrepreneurship</p>
        <h2>Technology is only half the picture.</h2>
        <p class="section-sub">
          A product nobody can sell is a hobby. I'm deliberately learning the business
          side alongside the technical side.
        </p>
      </div>

      <div class="business-grid">
        <?php foreach ($business as $biz): ?>
        <article class="glass biz-card">
          <div class="biz-ico"><svg class="ico" aria-hidden="true"><use href="#<?= e($biz['icon'] ?: 'i-briefcase') ?>"/></svg></div>
          <h3><?= e($biz['name']) ?></h3>
          <p><?= e($biz['description']) ?></p>
        </article>
        <?php endforeach; ?>
      </div>

      <div class="glass callout">
        <h3>How I want to combine technology with business</h3>
        <p>
          My goal is to be the person who can build the product <em>and</em> explain why
          it matters. That means understanding the customer problem, designing a clean
          solution, building it, and then communicating its value clearly. Technology
          gives me the ability to make things; business knowledge tells me what is
          worth making — and how to sustain it.
        </p>
      </div>
    </div>
  </section>

  <!-- ============ PROJECTS ============ -->
  <section class="section section-alt" id="projects">
    <div class="wrap">
      <div class="section-head">
        <p class="kicker">My Projects</p>
        <h2>Things I'm building</h2>
        <p class="section-sub">
          Learning projects and coursework. Descriptions reflect intent and scope —
          links and screenshots are placeholders until each project is published.
        </p>
      </div>

      <div class="projects-grid">
        <?php foreach ($projects as $project): ?>
        <article class="project-card glass">
          <div class="project-shot">
            <img src="<?= e(media_url($project['image'], 'assets/project-expense.svg')) ?>"
                 alt="<?= e($project['title']) ?>"
                 width="640" height="360" loading="lazy" />
          </div>
          <div class="project-body">
            <div class="project-head">
              <h3><?= e($project['title']) ?></h3>
              <?php if (!empty($project['is_featured'])): ?>
              <span class="badge badge-live"><span class="pulse" aria-hidden="true"></span> Featured</span>
              <?php elseif ($project['status_label']): ?>
              <span class="badge"><?= e($project['status_label']) ?></span>
              <?php endif; ?>
            </div>
            <p><?= e($project['description']) ?></p>
            <?php if (split_list($project['tech_stack'])): ?>
            <ul class="chips">
              <?php foreach (split_list($project['tech_stack']) as $tech): ?>
              <li><?= e($tech) ?></li>
              <?php endforeach; ?>
            </ul>
            <?php endif; ?>
            <div class="project-links">
              <?php if (!empty($project['github_url'])): ?>
              <a class="link-plain" href="<?= e($project['github_url']) ?>" target="_blank" rel="noopener noreferrer">GitHub <svg class="ico" aria-hidden="true"><use href="#i-arrow-up-right"/></svg></a>
              <?php else: ?>
              <a class="link-plain" href="#" data-placeholder="GitHub repository">GitHub <svg class="ico" aria-hidden="true"><use href="#i-arrow-up-right"/></svg></a>
              <?php endif; ?>

              <?php if (!empty($project['demo_url'])): ?>
              <a class="link-plain" href="<?= e($project['demo_url']) ?>" target="_blank" rel="noopener noreferrer">Live Demo <svg class="ico" aria-hidden="true"><use href="#i-arrow-up-right"/></svg></a>
              <?php else: ?>
              <a class="link-plain" href="#" data-placeholder="Live demo URL">Live Demo <svg class="ico" aria-hidden="true"><use href="#i-arrow-up-right"/></svg></a>
              <?php endif; ?>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ============ EXPERIENCE ============ -->
  <section class="section" id="experience">
    <div class="wrap">
      <div class="section-head">
        <p class="kicker">Experience &amp; Teamwork</p>
        <h2>Where I've learned so far</h2>
        <p class="section-sub">
          I'm a fresher — I have no formal professional employment yet. What I do have
          is project experience, teamwork, and a clear willingness to learn.
        </p>
      </div>

      <div class="exp-grid">
        <?php foreach ($experience as $exp): ?>
        <article class="glass exp-card">
          <div class="exp-ico"><svg class="ico" aria-hidden="true"><use href="#<?= e($exp['icon'] ?: 'i-check') ?>"/></svg></div>
          <h3><?= e($exp['title']) ?></h3>
          <?php if ($exp['period']): ?><p class="edu-meta"><?= e($exp['period']) ?></p><?php endif; ?>
          <p><?= e($exp['description']) ?></p>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ============ INTERESTS ============ -->
  <section class="section section-alt" id="interests">
    <div class="wrap">
      <div class="section-head">
        <p class="kicker">Personal Interests</p>
        <h2>Outside the syllabus</h2>
      </div>

      <div class="interest-grid">
        <?php foreach ($interests as $interest): ?>
        <div class="interest">
          <svg class="ico" aria-hidden="true"><use href="#<?= e($interest['icon'] ?: 'i-sparkles') ?>"/></svg>
          <span><?= e($interest['name']) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ============ LANGUAGES ============ -->
  <section class="section" id="languages">
    <div class="wrap">
      <div class="section-head">
        <p class="kicker">Languages</p>
        <h2>How I communicate</h2>
      </div>

      <div class="lang-grid">
        <?php foreach ($languages as $lang): ?>
        <div class="glass lang-card">
          <span class="lang-code" aria-hidden="true"><?= e(strtoupper(mb_substr($lang['name'], 0, 2))) ?></span>
          <h3><?= e($lang['name']) ?></h3>
          <p><?= e($lang['level']) ?></p>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ============ CV ============ -->
  <section class="section section-alt" id="cv">
    <div class="wrap">
      <div class="glass cv-banner">
        <div class="cv-copy">
          <p class="kicker">Curriculum Vitae</p>
          <h2>Take my CV with you</h2>
          <p>
            A one-page CV built from the same information on this site — education,
            technical skills, projects, languages and interests. No invented
            certificates, grades or employment.
          </p>
          <div class="cv-actions">
            <?php if ($profile['cv_file']): ?>
            <a class="btn btn-primary" href="<?= e(media_url($profile['cv_file'])) ?>" download>
              <svg class="ico" aria-hidden="true"><use href="#i-download"/></svg> Download CV (PDF)
            </a>
            <?php else: ?>
            <a class="btn btn-primary" href="cv.php">
              <svg class="ico" aria-hidden="true"><use href="#i-download"/></svg> Open &amp; Download CV
            </a>
            <?php endif; ?>
            <a class="btn btn-ghost" href="cv.php" target="_blank" rel="noopener">View in new tab</a>
          </div>
          <p class="cv-hint">
            <?php if ($profile['cv_file']): ?>
              A PDF CV is available for direct download.
            <?php else: ?>
              The CV page has a <strong>Download as PDF</strong> button — it opens your
              browser's print dialog, where you choose "Save as PDF".
            <?php endif; ?>
          </p>
        </div>
        <div class="cv-preview" aria-hidden="true">
          <div class="paper">
            <div class="paper-line w60"></div>
            <div class="paper-line w40 dim"></div>
            <div class="paper-rule"></div>
            <div class="paper-line w90 dim"></div>
            <div class="paper-line w80 dim"></div>
            <div class="paper-line w70 dim"></div>
            <div class="paper-rule"></div>
            <div class="paper-line w50 dim"></div>
            <div class="paper-line w85 dim"></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ============ CONTACT ============ -->
  <section class="section" id="contact">
    <div class="wrap">
      <div class="section-head">
        <p class="kicker">Contact</p>
        <h2>Let's talk</h2>
        <p class="section-sub"><?= e(setting('contact_intro')) ?></p>
      </div>

      <div class="contact-grid">
        <div class="contact-left">
          <ul class="contact-list">
            <li>
              <span class="ci"><svg class="ico" aria-hidden="true"><use href="#i-mail"/></svg></span>
              <div><span class="cl-label">Email</span><a href="mailto:<?= e($profile['email']) ?>"><?= e($profile['email']) ?></a></div>
            </li>
            <li>
              <span class="ci"><svg class="ico" aria-hidden="true"><use href="#i-phone"/></svg></span>
              <div><span class="cl-label">Phone</span><a href="tel:<?= e($profile['phone']) ?>"><?= e($profile['phone']) ?></a></div>
            </li>
            <li>
              <span class="ci"><svg class="ico" aria-hidden="true"><use href="#i-whatsapp"/></svg></span>
              <div><span class="cl-label">WhatsApp</span><a href="https://wa.me/<?= e($whatsappDigits) ?>" target="_blank" rel="noopener">Message me</a></div>
            </li>
            <li>
              <span class="ci"><svg class="ico" aria-hidden="true"><use href="#i-globe"/></svg></span>
              <div><span class="cl-label">Location</span><span class="cl-value"><?= e($profile['location']) ?></span></div>
            </li>
          </ul>

          <div class="social-block">
            <p class="cl-label">Find me online</p>
            <div class="socials">
              <?php foreach ($socials as $social): ?>
              <a href="<?= e($social['url']) ?>" aria-label="<?= e($social['platform']) ?>" title="<?= e($social['platform']) ?>" target="_blank" rel="noopener noreferrer">
                <svg class="ico" aria-hidden="true"><use href="#<?= e($social['icon']) ?>"/></svg>
              </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div class="contact-right">
          <?php if (isset($_GET['contact'])): ?>
          <div class="form-status show <?= $_GET['contact'] === 'sent' ? 'ok' : 'err' ?>" role="status">
            <?= $_GET['contact'] === 'sent'
                ? 'Thanks — your message has been sent. Sachin will reply by email.'
                : 'Sorry, your message could not be sent. Please try again or email directly.' ?>
          </div>
          <?php endif; ?>

          <form class="glass contact-form" id="contact-form"
                action="contact.php" method="POST"
                data-fallback-email="<?= e($profile['email']) ?>">
            <?= csrf_field() ?>
            <div class="form-status" id="form-status" role="status" aria-live="polite"></div>

            <div class="field">
              <label for="name">Your name</label>
              <input id="name" name="name" type="text" autocomplete="name" required placeholder="Full name" maxlength="120" />
            </div>
            <div class="field">
              <label for="email">Your email</label>
              <input id="email" name="email" type="email" autocomplete="email" required placeholder="you@example.com" maxlength="190" />
            </div>
            <div class="field">
              <label for="subject">Subject</label>
              <input id="subject" name="subject" type="text" placeholder="What is this about?" maxlength="190" />
            </div>
            <div class="field">
              <label for="message">Message</label>
              <textarea id="message" name="message" rows="5" required placeholder="Tell me what you have in mind…" maxlength="5000"></textarea>
            </div>

            <input type="text" name="_gotcha" tabindex="-1" autocomplete="off" aria-hidden="true" class="hp" />

            <button class="btn btn-primary btn-block" type="submit" id="submit-btn">
              Send message <svg class="ico" aria-hidden="true"><use href="#i-arrow-right"/></svg>
            </button>
            <p class="form-fineprint">
              Your details are only used to reply to you. No newsletter, no sharing.
            </p>
          </form>
        </div>
      </div>
    </div>
  </section>

</main>

<footer class="site-footer">
  <div class="wrap footer-inner">
    <div class="footer-brand">
      <span class="brand-mark" aria-hidden="true">SP</span>
      <div>
        <p class="footer-title"><?= e(setting('footer_title')) ?></p>
        <p class="footer-tag"><?= e(setting('footer_tagline')) ?></p>
      </div>
    </div>

    <div class="footer-right">
      <div class="socials socials-sm">
        <?php foreach (array_slice($socials, 0, 4) as $social): ?>
        <a href="<?= e($social['url']) ?>" aria-label="<?= e($social['platform']) ?>" target="_blank" rel="noopener noreferrer">
          <svg class="ico" aria-hidden="true"><use href="#<?= e($social['icon']) ?>"/></svg>
        </a>
        <?php endforeach; ?>
      </div>
      <p class="footer-meta">© <span id="year"><?= date('Y') ?></span> <?= e($profile['full_name']) ?> · <?= e($profile['location']) ?></p>
    </div>
  </div>
</footer>

<a class="to-top" href="#home" aria-label="Back to top"><svg class="ico" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>

<script src="script.js" defer></script>
<script src="assets/gallery.js" defer></script>
</body>
</html>
