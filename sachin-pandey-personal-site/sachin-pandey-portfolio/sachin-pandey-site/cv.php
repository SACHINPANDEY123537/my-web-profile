<?php
/**
 * Printable CV — generated from the database.
 * Same layout as the original cv.html; content now comes from MySQL.
 */

require_once __DIR__ . '/includes/functions.php';

$profile = profile();

$education  = db()->query('SELECT * FROM education WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$technical  = db()->query("SELECT * FROM skills WHERE category = 'technical' AND is_active = 1 ORDER BY sort_order, id")->fetchAll();
$projects   = db()->query('SELECT * FROM projects WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$experience = db()->query('SELECT * FROM experience WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$interests  = db()->query('SELECT * FROM interests WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();

$languages = [];
foreach (split_list(setting('languages')) as $pair) {
    $bits = array_map('trim', explode('|', $pair));
    if ($bits[0] !== '') {
        $languages[] = ['name' => $bits[0], 'level' => $bits[1] ?? ''];
    }
}

// If a PDF CV has been uploaded, offer it directly.
if (!empty($profile['cv_file']) && isset($_GET['download'])) {
    $relative = preg_replace('#^uploads/#', '', $profile['cv_file']);
    $file = rtrim(UPLOAD_DIR, '/') . '/' . ltrim($relative, '/');
    if (is_file($file)) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . basename($file) . '"');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }
}

$half = (int) ceil(count($technical) / 2);
$techLeft  = array_slice($technical, 0, $half);
$techRight = array_slice($technical, $half);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?= e($profile['full_name']) ?> — Curriculum Vitae</title>
<meta name="description" content="Curriculum Vitae of <?= e($profile['full_name']) ?> — BCSIT student, aspiring developer and creative thinker based in <?= e($profile['location']) ?>." />
<meta name="robots" content="index, follow" />
<link rel="icon" href="favicon.svg" type="image/svg+xml" />
<style>
  :root {
    --ink: #0d1620; --ink-2: #3d4f63; --ink-3: #6b7d92; --line: #dbe3ee;
    --accent: #2563eb; --accent-2: #7c3aed; --paper: #fff; --bg: #eef2f8;
    --font: "Inter", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
  }
  * { box-sizing: border-box; }
  body { margin: 0; padding: 32px 16px 64px; background: var(--bg); font-family: var(--font); color: var(--ink); line-height: 1.55; -webkit-font-smoothing: antialiased; }
  .toolbar { max-width: 820px; margin: 0 auto 18px; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; }
  .toolbar p { margin: 0; font-size: .82rem; color: var(--ink-3); }
  .toolbar-actions { display: flex; gap: 8px; flex-wrap: wrap; }
  .btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 10px; border: 1px solid transparent; font-size: .88rem; font-weight: 600; font-family: inherit; cursor: pointer; text-decoration: none; transition: transform .18s ease, box-shadow .18s ease, background .18s ease; }
  .btn:active { transform: translateY(1px); }
  .btn-primary { color: #fff; background: linear-gradient(135deg, var(--accent), var(--accent-2)); box-shadow: 0 10px 24px -12px rgba(37,99,235,.9); }
  .btn-ghost { color: var(--ink-2); background: #fff; border-color: var(--line); }
  .btn-ghost:hover { background: #f6f8fc; }
  .btn svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
  .sheet { max-width: 820px; margin: 0 auto; background: var(--paper); border-radius: 14px; box-shadow: 0 24px 60px -30px rgba(13,22,32,.45); overflow: hidden; }
  .cv-head { padding: 38px 44px 30px; background: linear-gradient(135deg,#0b1222 0%,#131a33 55%,#1c1440 100%); color: #fff; position: relative; overflow: hidden; }
  .cv-head::after { content: ""; position: absolute; width: 320px; height: 320px; right: -110px; top: -140px; border-radius: 50%; background: radial-gradient(circle, rgba(124,58,237,.55), transparent 68%); }
  .cv-head::before { content: ""; position: absolute; width: 260px; height: 260px; left: -90px; bottom: -160px; border-radius: 50%; background: radial-gradient(circle, rgba(37,99,235,.5), transparent 68%); }
  .cv-head > * { position: relative; z-index: 1; }
  .cv-name { margin: 0 0 4px; font-size: 2rem; font-weight: 700; letter-spacing: -.03em; line-height: 1.1; }
  .cv-role { margin: 0 0 16px; font-size: .95rem; font-weight: 500; color: #a9bde0; }
  .cv-tagline { margin: 0 0 20px; font-size: .86rem; color: #8fa6c9; font-style: italic; }
  .cv-contact { display: flex; flex-wrap: wrap; gap: 8px 20px; list-style: none; margin: 0; padding: 0; font-size: .82rem; color: #c3d3ea; }
  .cv-contact li { display: inline-flex; align-items: center; gap: 6px; }
  .cv-contact svg { width: 13px; height: 13px; fill: none; stroke: #7fa4e8; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; flex: none; }
  .cv-contact a { color: #c3d3ea; text-decoration: none; }
  .cv-contact a:hover { color: #fff; text-decoration: underline; }
  .cv-body { padding: 32px 44px 40px; }
  .cv-section { margin-bottom: 26px; }
  .cv-section:last-child { margin-bottom: 0; }
  .cv-h { margin: 0 0 12px; padding-bottom: 7px; border-bottom: 1.5px solid var(--line); font-size: .74rem; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; color: var(--accent); }
  .cv-section p { margin: 0 0 8px; font-size: .9rem; color: var(--ink-2); }
  .cv-section p:last-child { margin-bottom: 0; }
  .entry { margin-bottom: 16px; }
  .entry:last-child { margin-bottom: 0; }
  .entry-top { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 4px 12px; }
  .entry-title { margin: 0; font-size: .95rem; font-weight: 650; color: var(--ink); }
  .entry-when { font-size: .78rem; color: var(--ink-3); white-space: nowrap; }
  .entry-org { margin: 1px 0 5px; font-size: .85rem; font-weight: 550; color: var(--accent); }
  .entry-desc { margin: 0; font-size: .86rem; color: var(--ink-2); }
  .cv-list { margin: 0; padding-left: 18px; font-size: .88rem; color: var(--ink-2); }
  .cv-list li { margin-bottom: 4px; }
  .cv-list li:last-child { margin-bottom: 0; }
  .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 0 32px; }
  .skill-row { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; padding: 5px 0; border-bottom: 1px dotted var(--line); font-size: .87rem; }
  .skill-row:last-child { border-bottom: 0; }
  .skill-row span:first-child { color: var(--ink); font-weight: 500; }
  .skill-row span:last-child { color: var(--ink-3); font-size: .78rem; white-space: nowrap; }
  .tag-row { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 2px; }
  .tag { padding: 3px 9px; border-radius: 6px; background: #eef3fb; border: 1px solid #dde7f6; font-size: .76rem; color: #33507a; }
  .cv-foot { padding: 16px 44px 22px; border-top: 1px solid var(--line); font-size: .74rem; color: var(--ink-3); display: flex; flex-wrap: wrap; gap: 6px 16px; justify-content: space-between; }
  .note { max-width: 820px; margin: 16px auto 0; font-size: .78rem; color: var(--ink-3); text-align: center; }
  @page { size: A4; margin: 12mm; }
  @media print {
    body { background: #fff; padding: 0; }
    .toolbar, .note { display: none !important; }
    .sheet { max-width: none; box-shadow: none; border-radius: 0; }
    .cv-head { padding: 22px 0 18px; background: #0b1222 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .cv-body { padding: 18px 0 0; }
    .cv-foot { padding: 12px 0 0; }
    .cv-section { margin-bottom: 16px; page-break-inside: avoid; }
    .entry { page-break-inside: avoid; }
    a { color: inherit; text-decoration: none; }
  }
  @media (max-width: 640px) {
    body { padding: 16px 10px 40px; }
    .cv-head { padding: 26px 22px 22px; }
    .cv-body { padding: 24px 22px 30px; }
    .cv-foot { padding: 14px 22px 18px; }
    .cv-name { font-size: 1.6rem; }
    .two-col { grid-template-columns: 1fr; gap: 0; }
  }
</style>
</head>
<body>

<div class="toolbar">
  <p>Curriculum Vitae · <?= e($profile['full_name']) ?></p>
  <div class="toolbar-actions">
    <a class="btn btn-ghost" href="index.php">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
      Back to site
    </a>
    <?php if (!empty($profile['cv_file'])): ?>
    <a class="btn btn-ghost" href="cv.php?download=1">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12M7 11l5 5 5-5M4 20h16"/></svg>
      Download PDF file
    </a>
    <?php endif; ?>
    <button class="btn btn-primary" type="button" id="print-btn">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12M7 11l5 5 5-5M4 20h16"/></svg>
      Download as PDF
    </button>
  </div>
</div>

<main class="sheet">

  <header class="cv-head">
    <h1 class="cv-name"><?= e($profile['full_name']) ?></h1>
    <p class="cv-role">IT Student · Aspiring Developer · Creative Thinker</p>
    <p class="cv-tagline">“<?= e($profile['tagline']) ?>”</p>

    <ul class="cv-contact">
      <li>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.6"/></svg>
        <?= e($profile['location']) ?>
      </li>
      <li>
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3.5 7l8.5 6 8.5-6"/></svg>
        <a href="mailto:<?= e($profile['email']) ?>"><?= e($profile['email']) ?></a>
      </li>
      <li>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.5 3.5h3l1.5 4-2 1.5a12 12 0 0 0 6 6l1.5-2 4 1.5v3a2 2 0 0 1-2.2 2A17 17 0 0 1 4.5 5.7 2 2 0 0 1 6.5 3.5z"/></svg>
        <?= e($profile['phone']) ?>
      </li>
    </ul>
  </header>

  <div class="cv-body">

    <section class="cv-section">
      <h2 class="cv-h">Profile</h2>
      <p><?= e($profile['short_intro']) ?></p>
    </section>

    <section class="cv-section">
      <h2 class="cv-h">Education</h2>
      <?php foreach ($education as $edu): ?>
      <div class="entry">
        <div class="entry-top">
          <h3 class="entry-title"><?= e($edu['degree']) ?></h3>
          <span class="entry-when"><?= e($edu['status']) ?></span>
        </div>
        <p class="entry-org"><?= e($edu['institution']) ?></p>
        <?php if ($edu['affiliation']): ?><p class="entry-desc"><?= e($edu['affiliation']) ?></p><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </section>

    <section class="cv-section">
      <h2 class="cv-h">Technical Skills</h2>
      <div class="two-col">
        <div>
          <?php foreach ($techLeft as $skill): ?>
          <div class="skill-row"><span><?= e($skill['name']) ?></span><span><?= e($skill['level_label']) ?></span></div>
          <?php endforeach; ?>
        </div>
        <div>
          <?php foreach ($techRight as $skill): ?>
          <div class="skill-row"><span><?= e($skill['name']) ?></span><span><?= e($skill['level_label']) ?></span></div>
          <?php endforeach; ?>
        </div>
      </div>
      <p style="margin-top:10px;font-size:.8rem;color:#6b7d92;">
        Levels reflect current, honest self-assessment — these are developing abilities, not expert claims.
      </p>
    </section>

    <section class="cv-section">
      <h2 class="cv-h">Projects</h2>
      <?php foreach ($projects as $project): ?>
      <div class="entry">
        <div class="entry-top">
          <h3 class="entry-title"><?= e($project['title']) ?></h3>
          <span class="entry-when"><?= e($project['status_label']) ?></span>
        </div>
        <p class="entry-desc"><?= e($project['description']) ?></p>
        <?php if (split_list($project['tech_stack'])): ?>
        <div class="tag-row">
          <?php foreach (split_list($project['tech_stack']) as $tech): ?>
          <span class="tag"><?= e($tech) ?></span>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </section>

    <section class="cv-section">
      <h2 class="cv-h">Experience &amp; Teamwork</h2>
      <p style="font-size:.84rem;color:#6b7d92;margin-bottom:10px;">
        Fresher — no formal professional employment to date. The following is project and
        academic experience.
      </p>
      <ul class="cv-list">
        <?php foreach ($experience as $exp): ?>
        <li><?= e($exp['title']) ?><?= $exp['description'] ? ' — ' . e($exp['description']) : '' ?></li>
        <?php endforeach; ?>
      </ul>
    </section>

    <section class="cv-section">
      <h2 class="cv-h">Areas of Interest</h2>
      <div class="two-col">
        <?php
        $chunks = array_chunk($interests, (int) ceil(count($interests) / 2) ?: 1);
        foreach ($chunks as $chunk):
        ?>
        <ul class="cv-list">
          <?php foreach ($chunk as $interest): ?>
          <li><?= e($interest['name']) ?></li>
          <?php endforeach; ?>
        </ul>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="cv-section">
      <h2 class="cv-h">Languages</h2>
      <div class="two-col">
        <?php foreach ($languages as $lang): ?>
        <div class="skill-row"><span><?= e($lang['name']) ?></span><span><?= e($lang['level']) ?></span></div>
        <?php endforeach; ?>
      </div>
    </section>

  </div>

  <footer class="cv-foot">
    <span><?= e($profile['full_name']) ?> · <?= e($profile['location']) ?></span>
    <span><?= e(setting('footer_tagline')) ?></span>
  </footer>

</main>

<p class="note">
  This CV is generated from the live database — edit it in the admin panel.
  No invented certificates, grades, achievements or employment.
</p>

<script>
  document.getElementById("print-btn").addEventListener("click", function () {
    window.print();
  });
</script>
</body>
</html>
