<?php
/**
 * Admin — technical skills, creative skills, business areas and interests.
 */

require_once dirname(__DIR__) . '/includes/auth.php';
require_login();

$pageTitle = 'Skills & Interests';
$active    = 'skills';

if (is_post()) {
    csrf_verify();
    $action = (string) post('action');
    $id     = post_int('id');

    /* ---------------- Skills ---------------- */
    if ($action === 'skill_save') {
        $name     = trim((string) post('name'));
        $category = (string) post('category');
        $label    = trim((string) post('level_label'));
        $percent  = max(0, min(100, post_int('level_percent')));
        $desc     = trim((string) post('description'));
        $icon     = trim((string) post('icon'));
        $sort     = post_int('sort_order');
        $isActive = post_int('is_active') ? 1 : 0;

        if (!in_array($category, ['technical', 'creative', 'business'], true)) {
            $category = 'technical';
        }

        if ($name === '') {
            flash('err', 'A skill name is required.');
        } elseif ($id > 0) {
            $stmt = db()->prepare(
                'UPDATE skills SET name=?, category=?, level_label=?, level_percent=?, description=?, icon=?, sort_order=?, is_active=? WHERE id=?'
            );
            $stmt->execute([$name, $category, $label ?: null, $percent, $desc, $icon ?: null, $sort, $isActive, $id]);
            flash('ok', 'Skill updated.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO skills (name, category, level_label, level_percent, description, icon, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([$name, $category, $label ?: null, $percent, $desc, $icon ?: null, $sort, $isActive]);
            flash('ok', 'Skill added.');
        }
        redirect('admin/skills.php');
    }

    if ($action === 'skill_delete' && $id > 0) {
        db()->prepare('DELETE FROM skills WHERE id = ?')->execute([$id]);
        flash('ok', 'Skill deleted.');
        redirect('admin/skills.php');
    }

    /* ---------------- Interests ---------------- */
    if ($action === 'interest_save') {
        $name     = trim((string) post('name'));
        $icon     = trim((string) post('icon'));
        $sort     = post_int('sort_order');
        $isActive = post_int('is_active') ? 1 : 0;

        if ($name === '') {
            flash('err', 'An interest name is required.');
        } elseif ($id > 0) {
            $stmt = db()->prepare('UPDATE interests SET name=?, icon=?, sort_order=?, is_active=? WHERE id=?');
            $stmt->execute([$name, $icon ?: 'i-sparkles', $sort, $isActive, $id]);
            flash('ok', 'Interest updated.');
        } else {
            $stmt = db()->prepare('INSERT INTO interests (name, icon, sort_order, is_active) VALUES (?,?,?,?)');
            $stmt->execute([$name, $icon ?: 'i-sparkles', $sort, $isActive]);
            flash('ok', 'Interest added.');
        }
        redirect('admin/skills.php');
    }

    if ($action === 'interest_delete' && $id > 0) {
        db()->prepare('DELETE FROM interests WHERE id = ?')->execute([$id]);
        flash('ok', 'Interest deleted.');
        redirect('admin/skills.php');
    }
}

$editSkill = null;
$editInterest = null;

if (($eid = (int) query('edit_skill')) > 0) {
    $stmt = db()->prepare('SELECT * FROM skills WHERE id = ?');
    $stmt->execute([$eid]);
    $editSkill = $stmt->fetch() ?: null;
}
if (($eid = (int) query('edit_interest')) > 0) {
    $stmt = db()->prepare('SELECT * FROM interests WHERE id = ?');
    $stmt->execute([$eid]);
    $editInterest = $stmt->fetch() ?: null;
}

$skills    = db()->query('SELECT * FROM skills ORDER BY category, sort_order, id')->fetchAll();
$interests = db()->query('SELECT * FROM interests ORDER BY sort_order, id')->fetchAll();

$icons = ['i-code','i-palette','i-briefcase','i-film','i-sparkles','i-book','i-globe','i-users','i-cap','i-check','i-chart','i-megaphone','i-rocket','i-heart','i-ball','i-pen','i-cpu','i-camera','i-cube'];

$grouped = ['technical' => [], 'creative' => [], 'business' => []];
foreach ($skills as $s) {
    $grouped[$s['category']][] = $s;
}
$catLabels = ['technical' => 'Technical skills', 'creative' => 'Creative world', 'business' => 'Business & entrepreneurship'];

require __DIR__ . '/partials/head.php';
?>

<?php foreach ($catLabels as $cat => $label): ?>
<div class="card">
  <div class="card-head">
    <h2><?= e($label) ?></h2>
    <span class="spacer"></span>
    <span class="pill"><?= count($grouped[$cat]) ?> items</span>
  </div>
  <div class="card-body tight">
    <?php if (!$grouped[$cat]): ?>
    <div class="empty">Nothing here yet — add one below.</div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Name</th>
            <?php if ($cat === 'technical'): ?><th>Level</th><th style="width:120px;">Progress</th><?php endif; ?>
            <th>Order</th><th>Status</th><th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($grouped[$cat] as $skill): ?>
          <tr>
            <td><strong><?= e($skill['name']) ?></strong></td>
            <?php if ($cat === 'technical'): ?>
            <td><span class="pill pill-blue"><?= e($skill['level_label'] ?: '—') ?></span></td>
            <td>
              <div style="height:6px;border-radius:999px;background:rgba(255,255,255,.1);overflow:hidden;">
                <div style="height:100%;width:<?= (int) $skill['level_percent'] ?>%;background:linear-gradient(90deg,#3b82f6,#8b5cf6);"></div>
              </div>
              <span class="num"><?= (int) $skill['level_percent'] ?>%</span>
            </td>
            <?php endif; ?>
            <td class="num"><?= (int) $skill['sort_order'] ?></td>
            <td><span class="pill <?= $skill['is_active'] ? 'pill-green' : '' ?>"><?= $skill['is_active'] ? 'Visible' : 'Hidden' ?></span></td>
            <td>
              <div class="actions">
                <a class="btn btn-ghost btn-sm" href="skills.php?edit_skill=<?= (int) $skill['id'] ?>#skill-form">Edit</a>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="skill_delete" />
                  <input type="hidden" name="id" value="<?= (int) $skill['id'] ?>" />
                  <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this skill?">Delete</button>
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
<?php endforeach; ?>

<form method="post" class="card" id="skill-form">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="skill_save" />
  <input type="hidden" name="id" value="<?= (int) ($editSkill['id'] ?? 0) ?>" />
  <div class="card-head">
    <h2><?= $editSkill ? 'Edit skill' : 'Add skill' ?></h2>
    <?php if ($editSkill): ?><span class="spacer"></span><a class="btn btn-ghost btn-sm" href="skills.php">Cancel</a><?php endif; ?>
  </div>
  <div class="card-body">
    <div class="form-grid">
      <div class="grid-2">
        <div class="field">
          <label for="name">Name</label>
          <input class="input" id="name" name="name" type="text" required maxlength="120"
                 value="<?= e($editSkill['name'] ?? '') ?>" placeholder="HTML" />
        </div>
        <div class="field">
          <label for="category">Section</label>
          <select class="select" id="category" name="category">
            <?php foreach ($catLabels as $cat => $label): ?>
            <option value="<?= e($cat) ?>" <?= (($editSkill['category'] ?? 'technical') === $cat) ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="grid-3">
        <div class="field">
          <label for="level_label">Level label</label>
          <input class="input" id="level_label" name="level_label" type="text" maxlength="40"
                 value="<?= e($editSkill['level_label'] ?? '') ?>" placeholder="Comfortable" />
          <span class="hint">Technical skills only. e.g. Comfortable / Developing / Learning</span>
        </div>
        <div class="field">
          <label for="level_percent">Progress %</label>
          <input class="input" id="level_percent" name="level_percent" type="number" min="0" max="100"
                 value="<?= (int) ($editSkill['level_percent'] ?? 50) ?>" />
        </div>
        <div class="field">
          <label for="icon">Icon</label>
          <select class="select" id="icon" name="icon">
            <option value="">— none —</option>
            <?php foreach ($icons as $icon): ?>
            <option value="<?= e($icon) ?>" <?= (($editSkill['icon'] ?? '') === $icon) ? 'selected' : '' ?>><?= e($icon) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="field">
        <label for="description">Description</label>
        <textarea class="textarea" id="description" name="description" rows="3"><?= e($editSkill['description'] ?? '') ?></textarea>
      </div>

      <div class="grid-3">
        <div class="field">
          <label for="sort_order">Sort order</label>
          <input class="input" id="sort_order" name="sort_order" type="number" value="<?= (int) ($editSkill['sort_order'] ?? 1) ?>" />
        </div>
        <div class="field">
          <label for="is_active">Visibility</label>
          <select class="select" id="is_active" name="is_active">
            <option value="1" <?= (!$editSkill || $editSkill['is_active']) ? 'selected' : '' ?>>Visible on site</option>
            <option value="0" <?= ($editSkill && !$editSkill['is_active']) ? 'selected' : '' ?>>Hidden</option>
          </select>
        </div>
      </div>

      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $editSkill ? 'Save changes' : 'Add skill' ?></button>
      </div>
    </div>
  </div>
</form>

<!-- ================= INTERESTS ================= -->
<div class="card">
  <div class="card-head">
    <h2>Personal interests</h2>
    <span class="spacer"></span>
    <span class="pill"><?= count($interests) ?> items</span>
  </div>
  <div class="card-body tight">
    <?php if (!$interests): ?>
    <div class="empty">No interests yet.</div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Name</th><th>Icon</th><th>Order</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($interests as $interest): ?>
          <tr>
            <td><strong><?= e($interest['name']) ?></strong></td>
            <td class="num"><?= e($interest['icon']) ?></td>
            <td class="num"><?= (int) $interest['sort_order'] ?></td>
            <td><span class="pill <?= $interest['is_active'] ? 'pill-green' : '' ?>"><?= $interest['is_active'] ? 'Visible' : 'Hidden' ?></span></td>
            <td>
              <div class="actions">
                <a class="btn btn-ghost btn-sm" href="skills.php?edit_interest=<?= (int) $interest['id'] ?>#interest-form">Edit</a>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="interest_delete" />
                  <input type="hidden" name="id" value="<?= (int) $interest['id'] ?>" />
                  <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this interest?">Delete</button>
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

<form method="post" class="card" id="interest-form">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="interest_save" />
  <input type="hidden" name="id" value="<?= (int) ($editInterest['id'] ?? 0) ?>" />
  <div class="card-head">
    <h2><?= $editInterest ? 'Edit interest' : 'Add interest' ?></h2>
    <?php if ($editInterest): ?><span class="spacer"></span><a class="btn btn-ghost btn-sm" href="skills.php">Cancel</a><?php endif; ?>
  </div>
  <div class="card-body">
    <div class="form-grid">
      <div class="grid-3">
        <div class="field">
          <label for="interest_name">Name</label>
          <input class="input" id="interest_name" name="name" type="text" required maxlength="120"
                 value="<?= e($editInterest['name'] ?? '') ?>" placeholder="Reading literature" />
        </div>
        <div class="field">
          <label for="interest_icon">Icon</label>
          <select class="select" id="interest_icon" name="icon">
            <?php foreach ($icons as $icon): ?>
            <option value="<?= e($icon) ?>" <?= (($editInterest['icon'] ?? 'i-sparkles') === $icon) ? 'selected' : '' ?>><?= e($icon) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="interest_sort">Sort order</label>
          <input class="input" id="interest_sort" name="sort_order" type="number" value="<?= (int) ($editInterest['sort_order'] ?? 1) ?>" />
        </div>
      </div>
      <div class="field">
        <label for="interest_active">Visibility</label>
        <select class="select" id="interest_active" name="is_active">
          <option value="1" <?= (!$editInterest || $editInterest['is_active']) ? 'selected' : '' ?>>Visible on site</option>
          <option value="0" <?= ($editInterest && !$editInterest['is_active']) ? 'selected' : '' ?>>Hidden</option>
        </select>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $editInterest ? 'Save changes' : 'Add interest' ?></button>
      </div>
    </div>
  </div>
</form>

<?php require __DIR__ . '/partials/foot.php'; ?>
