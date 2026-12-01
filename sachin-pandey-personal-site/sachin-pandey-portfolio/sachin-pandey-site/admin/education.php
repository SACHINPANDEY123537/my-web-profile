<?php
/**
 * Admin — education and experience.
 */

require_once dirname(__DIR__) . '/includes/auth.php';
require_login();

$pageTitle = 'Education & Experience';
$active    = 'education';

if (is_post()) {
    csrf_verify();
    $action = (string) post('action');
    $id     = post_int('id');

    /* ---------------- Education ---------------- */
    if ($action === 'edu_save') {
        $degree      = trim((string) post('degree'));
        $institution = trim((string) post('institution'));
        $affiliation = trim((string) post('affiliation'));
        $status      = trim((string) post('status'));
        $description = trim((string) post('description'));
        $sort        = post_int('sort_order');
        $isActive    = post_int('is_active') ? 1 : 0;

        if ($degree === '' || $institution === '') {
            flash('err', 'Degree and institution are required.');
        } elseif ($id > 0) {
            $stmt = db()->prepare(
                'UPDATE education SET degree=?, institution=?, affiliation=?, status=?, description=?, sort_order=?, is_active=? WHERE id=?'
            );
            $stmt->execute([$degree, $institution, $affiliation, $status, $description, $sort, $isActive, $id]);
            flash('ok', 'Education entry updated.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO education (degree, institution, affiliation, status, description, sort_order, is_active) VALUES (?,?,?,?,?,?,?)'
            );
            $stmt->execute([$degree, $institution, $affiliation, $status, $description, $sort, $isActive]);
            flash('ok', 'Education entry added.');
        }
        redirect('admin/education.php');
    }

    if ($action === 'edu_delete' && $id > 0) {
        db()->prepare('DELETE FROM education WHERE id = ?')->execute([$id]);
        flash('ok', 'Education entry deleted.');
        redirect('admin/education.php');
    }

    /* ---------------- Experience ---------------- */
    if ($action === 'exp_save') {
        $title    = trim((string) post('title'));
        $org      = trim((string) post('organisation'));
        $period   = trim((string) post('period'));
        $desc     = trim((string) post('description'));
        $icon     = trim((string) post('icon'));
        $sort     = post_int('sort_order');
        $isActive = post_int('is_active') ? 1 : 0;

        if ($title === '') {
            flash('err', 'A title is required for each experience entry.');
        } elseif ($id > 0) {
            $stmt = db()->prepare(
                'UPDATE experience SET title=?, organisation=?, period=?, description=?, icon=?, sort_order=?, is_active=? WHERE id=?'
            );
            $stmt->execute([$title, $org, $period, $desc, $icon, $sort, $isActive, $id]);
            flash('ok', 'Experience entry updated.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO experience (title, organisation, period, description, icon, sort_order, is_active) VALUES (?,?,?,?,?,?,?)'
            );
            $stmt->execute([$title, $org, $period, $desc, $icon, $sort, $isActive]);
            flash('ok', 'Experience entry added.');
        }
        redirect('admin/education.php');
    }

    if ($action === 'exp_delete' && $id > 0) {
        db()->prepare('DELETE FROM experience WHERE id = ?')->execute([$id]);
        flash('ok', 'Experience entry deleted.');
        redirect('admin/education.php');
    }
}

/* ---- Load an entry for editing ---- */
$editEdu = null;
$editExp = null;

if (($editId = (int) query('edit_edu')) > 0) {
    $stmt = db()->prepare('SELECT * FROM education WHERE id = ?');
    $stmt->execute([$editId]);
    $editEdu = $stmt->fetch() ?: null;
}
if (($editId = (int) query('edit_exp')) > 0) {
    $stmt = db()->prepare('SELECT * FROM experience WHERE id = ?');
    $stmt->execute([$editId]);
    $editExp = $stmt->fetch() ?: null;
}

$education  = db()->query('SELECT * FROM education ORDER BY sort_order, id')->fetchAll();
$experience = db()->query('SELECT * FROM experience ORDER BY sort_order, id')->fetchAll();

$icons = ['i-cap','i-check','i-users','i-code','i-megaphone','i-rocket','i-heart','i-briefcase','i-chart','i-sparkles','i-book','i-globe','i-pen','i-cpu','i-camera','i-cube','i-palette','i-film'];

require __DIR__ . '/partials/head.php';
?>

<!-- ================= EDUCATION ================= -->
<div class="card">
  <div class="card-head">
    <h2>Education</h2>
    <span class="spacer"></span>
    <span class="pill"><?= count($education) ?> entries</span>
  </div>
  <div class="card-body tight">
    <?php if (!$education): ?>
    <div class="empty">No education entries yet.</div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Degree</th><th>Institution</th><th>Status</th><th>Order</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($education as $edu): ?>
          <tr>
            <td><strong><?= e($edu['degree']) ?></strong></td>
            <td><?= e($edu['institution']) ?></td>
            <td><span class="pill <?= $edu['is_active'] ? 'pill-green' : '' ?>"><?= $edu['is_active'] ? e($edu['status'] ?: 'Active') : 'Hidden' ?></span></td>
            <td class="num"><?= (int) $edu['sort_order'] ?></td>
            <td>
              <div class="actions">
                <a class="btn btn-ghost btn-sm" href="education.php?edit_edu=<?= (int) $edu['id'] ?>#edu-form">Edit</a>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="edu_delete" />
                  <input type="hidden" name="id" value="<?= (int) $edu['id'] ?>" />
                  <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this education entry?">Delete</button>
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

<form method="post" class="card" id="edu-form">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="edu_save" />
  <input type="hidden" name="id" value="<?= (int) ($editEdu['id'] ?? 0) ?>" />
  <div class="card-head">
    <h2><?= $editEdu ? 'Edit education entry' : 'Add education entry' ?></h2>
    <?php if ($editEdu): ?><span class="spacer"></span><a class="btn btn-ghost btn-sm" href="education.php">Cancel</a><?php endif; ?>
  </div>
  <div class="card-body">
    <div class="form-grid">
      <div class="field">
        <label for="degree">Degree / qualification</label>
        <input class="input" id="degree" name="degree" type="text" required maxlength="190"
               value="<?= e($editEdu['degree'] ?? '') ?>" placeholder="BCSIT — Bachelor in Computer System and Information Technology" />
      </div>
      <div class="grid-2">
        <div class="field">
          <label for="institution">Institution</label>
          <input class="input" id="institution" name="institution" type="text" required maxlength="190"
                 value="<?= e($editEdu['institution'] ?? '') ?>" placeholder="Shubhashree College of Management" />
        </div>
        <div class="field">
          <label for="affiliation">Affiliation</label>
          <input class="input" id="affiliation" name="affiliation" type="text" maxlength="190"
                 value="<?= e($editEdu['affiliation'] ?? '') ?>" placeholder="Affiliated with Pokhara University · Nepal" />
        </div>
      </div>
      <div class="grid-3">
        <div class="field">
          <label for="status">Status badge</label>
          <input class="input" id="status" name="status" type="text" maxlength="60"
                 value="<?= e($editEdu['status'] ?? '') ?>" placeholder="Currently studying" />
        </div>
        <div class="field">
          <label for="sort_order">Sort order</label>
          <input class="input" id="sort_order" name="sort_order" type="number" value="<?= (int) ($editEdu['sort_order'] ?? 1) ?>" />
        </div>
        <div class="field">
          <label for="is_active">Visibility</label>
          <select class="select" id="is_active" name="is_active">
            <option value="1" <?= (!$editEdu || $editEdu['is_active']) ? 'selected' : '' ?>>Visible on site</option>
            <option value="0" <?= ($editEdu && !$editEdu['is_active']) ? 'selected' : '' ?>>Hidden</option>
          </select>
        </div>
      </div>
      <div class="field">
        <label for="description">Description</label>
        <textarea class="textarea" id="description" name="description" rows="3"><?= e($editEdu['description'] ?? '') ?></textarea>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $editEdu ? 'Save changes' : 'Add entry' ?></button>
      </div>
    </div>
  </div>
</form>

<!-- ================= EXPERIENCE ================= -->
<div class="card">
  <div class="card-head">
    <h2>Experience &amp; teamwork</h2>
    <span class="spacer"></span>
    <span class="pill"><?= count($experience) ?> entries</span>
  </div>
  <div class="card-body tight">
    <?php if (!$experience): ?>
    <div class="empty">No experience entries yet.</div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Title</th><th>Period</th><th>Order</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($experience as $exp): ?>
          <tr>
            <td><strong><?= e($exp['title']) ?></strong></td>
            <td><?= e($exp['period'] ?: '—') ?></td>
            <td class="num"><?= (int) $exp['sort_order'] ?></td>
            <td><span class="pill <?= $exp['is_active'] ? 'pill-green' : '' ?>"><?= $exp['is_active'] ? 'Visible' : 'Hidden' ?></span></td>
            <td>
              <div class="actions">
                <a class="btn btn-ghost btn-sm" href="education.php?edit_exp=<?= (int) $exp['id'] ?>#exp-form">Edit</a>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="exp_delete" />
                  <input type="hidden" name="id" value="<?= (int) $exp['id'] ?>" />
                  <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this experience entry?">Delete</button>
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
  <input type="hidden" name="action" value="exp_save" />
  <input type="hidden" name="id" value="<?= (int) ($editExp['id'] ?? 0) ?>" />
  <div class="card-head">
    <h2><?= $editExp ? 'Edit experience entry' : 'Add experience entry' ?></h2>
    <?php if ($editExp): ?><span class="spacer"></span><a class="btn btn-ghost btn-sm" href="education.php">Cancel</a><?php endif; ?>
  </div>
  <div class="card-body">
    <div class="form-grid">
      <div class="grid-2">
        <div class="field">
          <label for="title">Title</label>
          <input class="input" id="title" name="title" type="text" required maxlength="190"
                 value="<?= e($editExp['title'] ?? '') ?>" placeholder="College project teamwork" />
        </div>
        <div class="field">
          <label for="period">Period <span class="hint">(optional)</span></label>
          <input class="input" id="period" name="period" type="text" maxlength="60"
                 value="<?= e($editExp['period'] ?? '') ?>" placeholder="2024 — Present" />
        </div>
      </div>
      <div class="field">
        <label for="organisation">Organisation <span class="hint">(optional)</span></label>
        <input class="input" id="organisation" name="organisation" type="text" maxlength="190"
               value="<?= e($editExp['organisation'] ?? '') ?>" />
      </div>
      <div class="field">
        <label for="description">Description</label>
        <textarea class="textarea" id="description" name="description" rows="3"><?= e($editExp['description'] ?? '') ?></textarea>
      </div>
      <div class="grid-3">
        <div class="field">
          <label for="icon">Icon</label>
          <select class="select" id="icon" name="icon">
            <?php foreach ($icons as $icon): ?>
            <option value="<?= e($icon) ?>" <?= (($editExp['icon'] ?? 'i-check') === $icon) ? 'selected' : '' ?>><?= e($icon) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="sort_order">Sort order</label>
          <input class="input" id="sort_order" name="sort_order" type="number" value="<?= (int) ($editExp['sort_order'] ?? 1) ?>" />
        </div>
        <div class="field">
          <label for="is_active">Visibility</label>
          <select class="select" id="is_active" name="is_active">
            <option value="1" <?= (!$editExp || $editExp['is_active']) ? 'selected' : '' ?>>Visible on site</option>
            <option value="0" <?= ($editExp && !$editExp['is_active']) ? 'selected' : '' ?>>Hidden</option>
          </select>
        </div>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $editExp ? 'Save changes' : 'Add entry' ?></button>
      </div>
    </div>
  </div>
</form>

<?php require __DIR__ . '/partials/foot.php'; ?>
