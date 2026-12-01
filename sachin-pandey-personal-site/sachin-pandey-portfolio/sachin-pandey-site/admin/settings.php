<?php
/**
 * Admin — site settings (SEO, footer, languages, statistics).
 */

require_once dirname(__DIR__) . '/includes/auth.php';
require_login();

$pageTitle = 'Site Settings';
$active    = 'settings';

$fields = [
    'site_title'       => ['label' => 'Browser tab title', 'type' => 'text', 'hint' => 'Shown in the browser tab and search results.'],
    'meta_description' => ['label' => 'Meta description (SEO)', 'type' => 'textarea', 'hint' => '150–160 characters is ideal.'],
    'site_url'         => ['label' => 'Site URL', 'type' => 'text', 'hint' => 'No trailing slash. Used for canonical links and social previews.'],
    'footer_title'     => ['label' => 'Footer title', 'type' => 'text', 'hint' => ''],
    'footer_tagline'   => ['label' => 'Footer tagline', 'type' => 'text', 'hint' => ''],
    'contact_intro'    => ['label' => 'Contact section intro', 'type' => 'textarea', 'hint' => ''],
    'languages'        => ['label' => 'Languages', 'type' => 'text', 'hint' => 'Format: Name|Level, Name|Level — e.g. Nepali|Native, English|Fluent'],
];

if (is_post()) {
    csrf_verify();
    $action = (string) post('action');

    if ($action === 'save') {
        foreach ($fields as $key => $meta) {
            if (isset($_POST[$key])) {
                setting_save($key, trim((string) $_POST[$key]));
            }
        }
        setting_save('stats_enabled', post_int('stats_enabled') ? '1' : '0');
        flash('ok', 'Settings saved.');
        redirect('admin/settings.php');
    }

    if ($action === 'clear_stats') {
        db()->exec('TRUNCATE TABLE visits');
        flash('ok', 'Visitor statistics cleared.');
        redirect('admin/settings.php');
    }
}

$values = settings_all();
$totalVisits = (int) db()->query('SELECT COUNT(*) FROM visits')->fetchColumn();

require __DIR__ . '/partials/head.php';
?>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save" />
  <div class="card-head"><h2>Site content &amp; SEO</h2></div>
  <div class="card-body">
    <div class="form-grid">
      <?php foreach ($fields as $key => $meta): ?>
      <div class="field">
        <label for="<?= e($key) ?>"><?= e($meta['label']) ?></label>
        <?php if ($meta['type'] === 'textarea'): ?>
        <textarea class="textarea" id="<?= e($key) ?>" name="<?= e($key) ?>" rows="3"><?= e($values[$key] ?? '') ?></textarea>
        <?php else: ?>
        <input class="input" id="<?= e($key) ?>" name="<?= e($key) ?>" type="text" value="<?= e($values[$key] ?? '') ?>" />
        <?php endif; ?>
        <?php if ($meta['hint']): ?><span class="hint"><?= e($meta['hint']) ?></span><?php endif; ?>
      </div>
      <?php endforeach; ?>

      <div class="field">
        <label for="stats_enabled">Visitor statistics</label>
        <select class="select" id="stats_enabled" name="stats_enabled">
          <option value="1" <?= (($values['stats_enabled'] ?? '1') === '1') ? 'selected' : '' ?>>Enabled — record page views</option>
          <option value="0" <?= (($values['stats_enabled'] ?? '1') === '0') ? 'selected' : '' ?>>Disabled — record nothing</option>
        </select>
        <span class="hint">IP addresses are hashed, never stored in plain text. Bots are ignored.</span>
      </div>

      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Save settings</button>
      </div>
    </div>
  </div>
</form>

<div class="card">
  <div class="card-head"><h2>Visitor statistics</h2></div>
  <div class="card-body">
    <p style="font-size:.88rem;color:var(--text-dim);">
      <strong style="color:var(--text);"><?= number_format($totalVisits) ?></strong> page views recorded in total.
    </p>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="clear_stats" />
      <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete all recorded visitor statistics? This cannot be undone.">Clear statistics</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-head"><h2>System information</h2></div>
  <div class="card-body tight">
    <div class="table-wrap">
      <table class="table">
        <tbody>
          <tr><td>PHP version</td><td class="num"><?= e(PHP_VERSION) ?></td></tr>
          <tr><td>Database</td><td class="num"><?= e(DB_NAME) ?> @ <?= e(DB_HOST) ?></td></tr>
          <tr><td>Upload directory</td><td class="num"><?= is_writable(UPLOAD_DIR) ? 'writable ✓' : 'NOT WRITABLE ✗' ?></td></tr>
          <tr><td>Max upload size</td><td class="num"><?= e(ini_get('upload_max_filesize')) ?></td></tr>
          <tr><td>Admins</td><td class="num"><?= admin_count() ?></td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/partials/foot.php'; ?>
