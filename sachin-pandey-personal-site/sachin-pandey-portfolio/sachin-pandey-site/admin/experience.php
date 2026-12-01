<?php
/**
 * Admin — experience & teamwork entries.
 * Presented honestly: this section is for project collaboration, teamwork and
 * practical learning, not invented employment.
 */

require_once dirname(__DIR__) . '/includes/auth.php';
require_login();

$pageTitle = 'Experience';
$active    = 'experience';

$icons = ['i-check','i-users','i-code','i-megaphone','i-rocket','i-heart','i-cap','i-chart','i-briefcase','i-sparkles','i-pen','i-cpu'];

if (is_post()) {
    csrf_verify();
    $action = (string) post('action');
    $id     = post_int('id');

    if ($action === 'save') {
        $title = trim((string) post('title'));
        $org   = trim((string) post('organisation'));
        $period = trim((string) post('period'));
        $desc  = trim((string) post('description'));
        $icon  = trim((string) post('icon'));
        $sort  = post_int('sort_order');
        $isActive = post_int('is_active') ? 1 : 0;

        if ($title === '' || mb_strlen($title) > 190) {
            flash('err', 'A title is required (max 190 characters).');
            redirect('admin/experience.php' . ($id ? '?edit=' . $id : ''));
        }

        if ($id > 0) {
            $stmt = db()->prepare(
                'UPDATE experience SET title=?, organisation=?, period=?, description=?, icon=?, sort_order=?, is_active=? WHERE id=?'
            );
            $stmt->execute([$title, $org ?: null, $period ?: null, $desc, $icon ?: 'i-check', $sort, $isActive, $id]);
            flash('ok', 'Experience entry updated.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO experience (title, organisation, period, description, icon, sort_order, is_active) VALUES (?,?,?,?,?,?,?)'
            );
            $stmt->execute([$title, $org ?: null, $period ?: null, $desc, $icon ?: 'i-check', $sort, $isActive]);
            flash('ok', 'Experience entry added.');
        }
        redirect('admin/experience.php');
    }

    if ($action === 'delete' && $id > 0) {
        db()->prepare('DELETE FROM experience WHERE id = ?')->execute([$id]);
        flash('ok', 'Experience entry deleted.');
        redirect('admin/experience.php');
    }

    if ($action === 'toggle' && $id > 0) {
        db()->prepare('UPDATE experience SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        flash('ok', 'Visibility changed.');
        redirect('admin/experience.php');
    }
}

$edit = null;
if (($eid = (int) query('edit')) > 0) {
    $stmt = db()->prepare('SELECT * FROM experience WHERE id = ?');
    $stmt->execute([$eid]);
    $edit = $stmt->fetch() ?: null;
}

$items = db()->query('SELECT * FROM experience ORDER BY sort_order, id')->fetchAll();

require __DIR__ . '/partials/head.php';
?>

<div class="card">
  <div class="card-head">
    <h2>Experience &amp; teamwork</h2>
    <span class="spacer"></span>
    <span class="pill"><?= count($items) ?> entries</span>
  </div>
  <div class="card-body tight">
    <?php if (!$items): ?>
    <div class="empty">No entries yet.</div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Title</th><th>Period</th><th>Order</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($items as $item): ?>
          <tr>
            <td>
              <strong><?= e($item['title']) ?></strong>
              <div style="font-size:.78rem;color:var(--text-faint);"><?= e(excerpt($item['description'], 70)) ?></div>
            </td>
            <td style="font-size:.82rem;color:var(--text-dim);"><?= e($item['period'] ?: '—') ?></td>
            <td class="num"><?= (int) $item['sort_order'] ?></td>
            <td><span class="pill <?= $item['is_active'] ? 'pill-green' : '' ?>"><?= $item['is_active'] ? 'Visible' : 'Hidden' ?></span></td>
            <td>
              <div class="actions">
                <a class="btn btn-ghost btn-sm" href="experience.php?edit=<?= (int) $item['id'] ?>#exp-form">Edit</a>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle" />
                  <input type="hidden" name="id" value="<?= (int) $item['id'] ?>" />
                  <button class="btn btn-ghost btn-sm" type="submit"><?= $item['is_active'] ? 'Hide' : 'Show' ?></button>
                </form>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="id" value="<?= (int) $item['id'] ?>" />
                  <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this entry?">Delete</button>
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

<form method="post" class="card" id="exp-form">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save" />
  <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>" />
  <div class="card-head">
    <h2><?= $edit ? 'Edit entry' : 'Add entry' ?></h2>
    <?php if ($edit): ?><span class="spacer"></span><a class="btn btn-ghost btn-sm" href="experience.php">Cancel</a><?php endif; ?>
  </div>
  <div class="card-body">
    <div class="form-grid">
      <div class="grid-2">
        <div class="field">
          <label for="title">Title</label>
          <input class="input" id="title" name="title" type="text" required maxlength="190"
                 value="<?= e($edit['title'] ?? '') ?>" placeholder="College project teamwork" />
        </div>
        <div class="field">
          <label for="period">Period (optional)</label>
          <input class="input" id="period" name="period" type="text" maxlength="60"
                 value="<?= e($edit['period'] ?? '') ?>" placeholder="2025 — present" />
        </div>
      </div>

      <div class="field">
        <label for="organisation">Organisation (optional)</label>
        <input class="input" id="organisation" name="organisation" type="text" maxlength="190"
               value="<?= e($edit['organisation'] ?? '') ?>" placeholder="Shubhashree College of Management" />
      </div>

      <div class="field">
        <label for="description">Description</label>
        <textarea class="textarea" id="description" name="description" rows="4"><?= e($edit['description'] ?? '') ?></textarea>
      </div>

      <div class="grid-3">
        <div class="field">
          <label for="icon">Icon</label>
          <select class="select" id="icon" name="icon">
            <?php foreach ($icons as $icon): ?>
            <option value="<?= e($icon) ?>" <?= (($edit['icon'] ?? 'i-check') === $icon) ? 'selected' : '' ?>><?= e($icon) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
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
        <button class="btn btn-primary" type="submit"><?= $edit ? 'Save changes' : 'Add entry' ?></button>
      </div>
    </div>
  </div>
</form>

<?php require __DIR__ . '/partials/foot.php'; ?>
