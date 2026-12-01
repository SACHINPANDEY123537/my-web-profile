<?php
/**
 * Admin dashboard — overview + visitor statistics.
 */

require_once dirname(__DIR__) . '/includes/auth.php';
require_login();

$pageTitle = 'Dashboard';
$active    = 'dashboard';

/* ---- Statistics ---------------------------------------------------------- */
$totalVisits = (int) db()->query('SELECT COUNT(*) FROM visits')->fetchColumn();
$todayVisits = (int) db()->query('SELECT COUNT(*) FROM visits WHERE visit_date = CURDATE()')->fetchColumn();
$uniqueVisitors = (int) db()->query('SELECT COUNT(DISTINCT ip_hash) FROM visits')->fetchColumn();

$totalMessages  = (int) db()->query('SELECT COUNT(*) FROM messages')->fetchColumn();
$unreadMessages = (int) db()->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();

$projectCount = (int) db()->query('SELECT COUNT(*) FROM projects WHERE is_active = 1')->fetchColumn();
$skillCount   = (int) db()->query("SELECT COUNT(*) FROM skills WHERE is_active = 1")->fetchColumn();

/* ---- Last 7 days chart --------------------------------------------------- */
$rows = db()->query(
    "SELECT visit_date, COUNT(*) AS hits
     FROM visits
     WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY visit_date"
)->fetchAll();

$byDate = [];
foreach ($rows as $r) {
    $byDate[$r['visit_date']] = (int) $r['hits'];
}

$chart = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $chart[] = [
        'label' => date('D', strtotime($day)),
        'date'  => $day,
        'hits'  => $byDate[$day] ?? 0,
    ];
}
$maxHits = max(1, max(array_column($chart, 'hits')));

/* ---- Recent messages ----------------------------------------------------- */
$recent = db()->query(
    'SELECT id, name, email, subject, message, is_read, created_at
     FROM messages ORDER BY created_at DESC LIMIT 5'
)->fetchAll();

/* ---- Top pages ----------------------------------------------------------- */
$topPages = db()->query(
    'SELECT path, COUNT(*) AS hits FROM visits GROUP BY path ORDER BY hits DESC LIMIT 5'
)->fetchAll();

require __DIR__ . '/partials/head.php';
?>

<div class="stat-grid">
  <div class="stat">
    <div class="stat-label">Total visits</div>
    <div class="stat-value"><?= number_format($totalVisits) ?></div>
    <div class="stat-sub"><?= number_format($uniqueVisitors) ?> unique visitors</div>
  </div>
  <div class="stat">
    <div class="stat-label">Today</div>
    <div class="stat-value"><?= number_format($todayVisits) ?></div>
    <div class="stat-sub"><?= date('d M Y') ?></div>
  </div>
  <div class="stat">
    <div class="stat-label">Messages</div>
    <div class="stat-value"><?= number_format($totalMessages) ?></div>
    <div class="stat-sub"><?= $unreadMessages ?> unread</div>
  </div>
  <div class="stat">
    <div class="stat-label">Content</div>
    <div class="stat-value"><?= $projectCount + $skillCount ?></div>
    <div class="stat-sub"><?= $projectCount ?> projects · <?= $skillCount ?> skills</div>
  </div>
</div>

<div class="card">
  <div class="card-head">
    <h2>Visits — last 7 days</h2>
    <span class="spacer"></span>
    <span class="pill pill-blue"><?= number_format(array_sum(array_column($chart, 'hits'))) ?> total</span>
  </div>
  <div class="card-body">
    <div class="chart">
      <?php foreach ($chart as $day): ?>
      <div class="chart-bar">
        <span class="bar" style="height:<?= max(3, (int) round(($day['hits'] / $maxHits) * 100)) ?>%"
              title="<?= e($day['date']) ?>: <?= (int) $day['hits'] ?> visits"></span>
        <small><?= e($day['label']) ?></small>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-head">
      <h2>Recent messages</h2>
      <span class="spacer"></span>
      <a class="btn btn-ghost btn-sm" href="messages.php">View all</a>
    </div>
    <div class="card-body tight">
      <?php if (!$recent): ?>
      <div class="empty">No messages yet. They will appear here when someone uses the contact form.</div>
      <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <tbody>
            <?php foreach ($recent as $msg): ?>
            <tr>
              <td>
                <strong><?= e($msg['name']) ?></strong>
                <?php if (!$msg['is_read']): ?><span class="pill pill-amber">New</span><?php endif; ?>
                <div style="font-size:.78rem;color:var(--text-faint);"><?= e(excerpt($msg['subject'] ?: $msg['message'], 60)) ?></div>
              </td>
              <td class="num" style="text-align:right;white-space:nowrap;"><?= e(format_date($msg['created_at'], 'd M')) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h2>Top pages</h2></div>
    <div class="card-body tight">
      <?php if (!$topPages): ?>
      <div class="empty">No visit data recorded yet.</div>
      <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <tbody>
            <?php foreach ($topPages as $page): ?>
            <tr>
              <td><code style="font-family:var(--mono);font-size:.82rem;"><?= e($page['path']) ?></code></td>
              <td class="num" style="text-align:right;"><?= number_format((int) $page['hits']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-head"><h2>Quick actions</h2></div>
  <div class="card-body">
    <div class="form-actions">
      <a class="btn btn-primary" href="profile.php">Edit profile</a>
      <a class="btn btn-ghost" href="projects.php">Manage projects</a>
      <a class="btn btn-ghost" href="skills.php">Manage skills</a>
      <a class="btn btn-ghost" href="messages.php">Read messages<?= $unreadMessages ? ' (' . $unreadMessages . ')' : '' ?></a>
      <a class="btn btn-ghost" href="settings.php">Site settings</a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/partials/foot.php'; ?>
