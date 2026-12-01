<?php
/**
 * Admin — social media links.
 */

require_once dirname(__DIR__) . '/includes/auth.php';
require_login();

$pageTitle = 'Social Links';
$active    = 'social';

if (is_post()) {
    csrf_verify();
    $action = (string) post('action');
    $id     = post_int('id');

    if ($action === 'save') {
        $platform = trim((string) post('platform'));
        $url      = trim((string) post('url'));
        $icon     = trim((string) post('icon'));
        $sort     = post_int('sort_order');
        $isActive = post_int('is_active') ? 1 : 0;

        $errors = [];
        if ($platform === '' || mb_strlen($platform) > 60) {
            $errors[] = 'A platform name is required (max 60 characters).';
        }
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            $errors[] = 'Please enter a valid URL including https:// (e.g. https://facebook.com/yourname).';
        }

        if ($errors) {
            flash('err', implode(' ', $errors));
        } elseif ($id > 0) {
            $stmt = db()->prepare('UPDATE social_links SET platform=?, url=?, icon=?, sort_order=?, is_active=? WHERE id=?');
            $stmt->execute([$platform, $url, $icon ?: 'i-globe', $sort, $isActive, $id]);
            flash('ok', 'Social link updated.');
        } else {
            $stmt = db()->prepare('INSERT INTO social_links (platform, url, icon, sort_order, is_active) VALUES (?,?,?,?,?)');
            $stmt->execute([$platform, $url, $icon ?: 'i-globe', $sort, $isActive]);
            flash('ok', 'Social link added.');
        }
        redirect('admin/social.php');
    }

    if ($action === 'delete' && $id > 0) {
        db()->prepare('DELETE FROM social_links WHERE id = ?')->execute([$id]);
        flash('ok', 'Social link deleted.');
        redirect('admin/social.php');
    }

    if ($action === 'toggle' && $id > 0) {
        db()->prepare('UPDATE social_links SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        redirect('admin/social.php');
    }
}

$edit = null;
if (($eid = (int) query('edit')) > 0) {
    $stmt = db()->prepare('SELECT * FROM social_links WHERE id = ?');
    $stmt->execute([$eid]);
    $edit = $stmt->fetch() ?: null;
}

$links = db()->query('SELECT * FROM social_links ORDER BY sort_order, id')->fetchAll();

$icons = ['i-facebook','i-instagram','i-linkedin','i-github','i-youtube','i-tiktok','i-whatsapp','i-mail','i-globe','i-phone'];

require __DIR__ . '/partials/head.php';
?>

<div class="card">
  <div class="card-head">
    <h2>Social media links</h2>
    <span class="spacer"></span>
    <span class="pill"><?= count($links) ?> links</span>
  </div>
  <div class="card-body tight">
    <?php if (!$links): ?>
    <div class="empty">No social links yet.</div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Platform</th><th>URL</th><th>Icon</th><th>Order</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($links as $link): ?>
          <tr>
            <td><strong><?= e($link['platform']) ?></strong></td>
            <td style="max-width:320px;">
              <a href="<?= e($link['url']) ?>" target="_blank" rel="noopener noreferrer"
                 style="color:#93c5fd;font-size:.82rem;word-break:break-all;"><?= e($link['url']) ?></a>
            </td>
            <td class="num"><?= e($link['icon']) ?></td>
            <td class="num"><?= (int) $link['sort_order'] ?></td>
            <td><span class="pill <?= $link['is_active'] ? 'pill-green' : '' ?>"><?= $link['is_active'] ? 'Visible' : 'Hidden' ?></span></td>
            <td>
              <div class="actions">
                <a class="btn btn-ghost btn-sm" href="social.php?edit=<?= (int) $link['id'] ?>#social-form">Edit</a>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle" />
                  <input type="hidden" name="id" value="<?= (int) $link['id'] ?>" />
                  <button class="btn btn-ghost btn-sm" type="submit"><?= $link['is_active'] ? 'Hide' : 'Show' ?></button>
                </form>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="id" value="<?= (int) $link['id'] ?>" />
                  <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this social link?">Delete</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<form method="post" class="card" id="social-form">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save" />
  <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>" />
  <div class="card-head">
    <h2><?= $edit ? 'Edit social link' : 'Add social link' ?></h2>
    <?php if ($edit): ?><span class="spacer"></span><a class="btn btn-ghost btn-sm" href="social.php">Cancel</a><?php endif; ?>
  </div>
  <div class="card-body">
    <div class="form-grid">
      <div class="grid-2">
        <div class="field">
          <label for="platform">Platform name</label>
          <input class="input" id="platform" name="platform" type="text" required maxlength="60"
                 value="<?= e($edit['platform'] ?? '') ?>" placeholder="Facebook" />
        </div>
        <div class="field">
          <label for="icon">Icon</label>
          <select class="select" id="icon" name="icon">
            <?php foreach ($icons as $icon): ?>
            <option value="<?= e($icon) ?>" <?= (($edit['icon'] ?? 'i-globe') === $icon) ? 'selected' : '' ?>><?= e($icon) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="field">
        <label for="url">Profile URL</label>
        <input class="input" id="url" name="url" type="url" required maxlength="255"
               value="<?= e($edit['url'] ?? '') ?>" placeholder="https://facebook.com/yourname" />
        <span class="hint">Must start with https:// — this is what visitors click.</span>
      </div>

      <div class="grid-2">
        <div class="field">
          <label for="sort_order">Sort order</label>
          <input class="input" id="sort_order" name="sort_order" type="number" value="<?= (int) ($edit['sort_order'] ?? 1) ?>" />
        </div>
        <div class="field">
          <label for="is_active">Visibility</label>
          <select class="select" id="is_active" name="is_active">
            <option value="1" <?= (!$edit || $edit['is_active']) ? 'selected' : '' ?>>Visible on site</option>
            <option value="0" <?= ($edit && !$edit['is_active']) ? 'selected' : '' ?>>Hidden</option>
          </select>
        </div>
      </div>

      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $edit ? 'Save changes' : 'Add link' ?></button>
      </div>
    </div>
  </div>
</form>

<?php require __DIR__ . '/partials/foot.php'; ?>
