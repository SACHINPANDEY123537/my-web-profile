<?php
/**
 * Admin layout — opening half.
 * Expects: $pageTitle (string), $active (string key)
 */

if (!defined('ADMIN_LAYOUT')) {
    define('ADMIN_LAYOUT', true);
}

$admin  = current_admin();
$flashes = take_flashes();

$unreadCount = 0;
try {
    $unreadCount = (int) db()->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
} catch (Throwable $e) {
    $unreadCount = 0;
}

$nav = [
    ['key' => 'dashboard', 'label' => 'Dashboard',      'href' => 'index.php',     'icon' => 'M3 10.5L12 3l9 7.5M5.5 9.5V21h13V9.5'],
    ['key' => 'profile',   'label' => 'Profile',        'href' => 'profile.php',   'icon' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4.5 21c0-3.6 3.4-6 7.5-6s7.5 2.4 7.5 6'],
    ['key' => 'education', 'label' => 'Education',      'href' => 'education.php', 'icon' => 'M2.5 9L12 4.5 21.5 9 12 13.5 2.5 9zM6.5 11v4.5c0 1.4 2.5 2.5 5.5 2.5s5.5-1.1 5.5-2.5V11'],
    ['key' => 'skills',    'label' => 'Skills & Interests', 'href' => 'skills.php', 'icon' => 'M4 19.5V13m5 6.5V8m5 11.5v-4.5m5 4.5V5'],
    ['key' => 'projects',  'label' => 'Projects',       'href' => 'projects.php',  'icon' => 'M3 7.5h18v12H3zM9 7.5V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1.5'],
    ['key' => 'gallery',   'label' => 'Gallery',        'href' => 'gallery.php',   'icon' => 'M3 5h18v14H3zM3 9.5h18M9 5v14'],
    ['key' => 'experience','label' => 'Experience',     'href' => 'experience.php','icon' => 'M4 7h16v13H4zM9 7V5h6v2M4 12h16'],
    ['key' => 'posts',     'label' => 'Writing',        'href' => 'posts.php',     'icon' => 'M4 20l1-4.5L16 4.5a2.1 2.1 0 0 1 3 3L8 18.5 4 20z'],
    ['key' => 'messages',  'label' => 'Messages',       'href' => 'messages.php',  'icon' => 'M3 5h18v14H3zM3.5 7l8.5 6 8.5-6'],
    ['key' => 'social',    'label' => 'Social Links',   'href' => 'social.php',    'icon' => 'M12 3.5a8.5 8.5 0 1 0 0 17 8.5 8.5 0 0 0 0-17zM3.5 12h17M12 3.5c2.4 2.3 3.6 5.2 3.6 8.5S14.4 18.2 12 20.5c-2.4-2.3-3.6-5.2-3.6-8.5S9.6 5.8 12 3.5z'],
    ['key' => 'settings',  'label' => 'Site Settings',  'href' => 'settings.php',  'icon' => 'M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2 2 2 0 1 1-4 0 1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3 15a2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.4-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 10 4a2 2 0 1 1 4 0 1.7 1.7 0 0 0 2.9 1.4l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 21 11a2 2 0 1 1 0 4z'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?= e($pageTitle ?? 'Admin') ?> · <?= e(profile()['full_name']) ?> Admin</title>
<meta name="robots" content="noindex, nofollow" />
<link rel="icon" href="../favicon.svg" type="image/svg+xml" />
<link rel="stylesheet" href="assets/admin.css" />
<link rel="stylesheet" href="assets/admin-extra.css" />
</head>
<body class="admin-body">

<aside class="sidebar" id="sidebar">
  <div class="side-brand">
    <span class="side-mark" aria-hidden="true">SP</span>
    <div>
      <strong><?= e(profile()['full_name']) ?></strong>
      <span>Admin Panel</span>
    </div>
  </div>

  <nav class="side-nav" aria-label="Admin">
    <?php foreach ($nav as $item): ?>
    <a class="side-link <?= ($active ?? '') === $item['key'] ? 'active' : '' ?>" href="<?= e($item['href']) ?>">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= e($item['icon']) ?>"/></svg>
      <?= e($item['label']) ?>
      <?php if ($item['key'] === 'messages' && $unreadCount > 0): ?>
      <span class="badge-count"><?= (int) $unreadCount ?></span>
      <?php endif; ?>
    </a>
    <?php endforeach; ?>
  </nav>

  <div class="side-foot">
    <a class="side-link" href="../index.php" target="_blank" rel="noopener">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17L17 7M8 7h9v9"/></svg>
      View site
    </a>
    <a class="side-link" href="logout.php">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 17l5-5-5-5M20 12H9M12 3H5v18h7"/></svg>
      Log out
    </a>
  </div>
</aside>

<div class="admin-main">
  <header class="admin-topbar">
    <button class="btn btn-ghost btn-sm menu-btn" type="button" id="menu-btn" aria-label="Toggle menu">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
    <h1><?= e($pageTitle ?? 'Admin') ?></h1>
    <div class="topbar-right">
      <button class="btn btn-ghost btn-sm" type="button" id="theme-btn"
              aria-label="Switch between light and dark theme" title="Light / dark theme">◐ Theme</button>
      <span class="topbar-user">Signed in as <strong><?= e($admin['username'] ?? '') ?></strong></span>
    </div>
  </header>

  <div class="admin-content">
    <?php foreach ($flashes as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
