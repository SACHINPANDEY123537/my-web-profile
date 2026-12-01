<?php
/**
 * Admin — projects CRUD with image upload, category, featured flag and search.
 *
 * The category / is_featured columns are optional at runtime: if the upgrade
 * patch (database-update-gallery.sql) has not been applied yet, the page keeps
 * working with the original columns and shows a reminder banner.
 */

require_once dirname(__DIR__) . '/includes/auth.php';
require_login();

$pageTitle = 'Projects';
$active    = 'projects';

/* ---- Which optional columns exist? -------------------------------------- */
$columns = [];
try {
    $columns = db()->query('SHOW COLUMNS FROM projects')->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) {
    $columns = [];
}
$hasCategory = in_array('category', $columns, true);
$hasFeatured = in_array('is_featured', $columns, true);

$categories = [
    'web'        => 'Web development',
    'concept'    => 'Concept / design',
    'coursework' => 'Coursework',
    'creative'   => 'Creative / media',
    'other'      => 'Other',
];

if (is_post()) {
    csrf_verify();
    $action = (string) post('action');
    $id     = post_int('id');

    /* ------------------------------- SAVE ------------------------------- */
    if ($action === 'save') {
        $title    = trim((string) post('title'));
        $desc     = trim((string) post('description'));
        $tech     = trim((string) post('tech_stack'));
        $github   = trim((string) post('github_url'));
        $demo     = trim((string) post('demo_url'));
        $status   = trim((string) post('status_label'));
        $sort     = post_int('sort_order');
        $activeF  = post_int('is_active') ? 1 : 0;
        $category = (string) post('category');
        $featured = post_int('is_featured') ? 1 : 0;

        if (!isset($categories[$category])) {
            $category = 'web';
        }

        $errors = [];
        if ($title === '' || mb_strlen($title) > 190) {
            $errors[] = 'A project title is required (max 190 characters).';
        }
        foreach (['github_url' => $github, 'demo_url' => $demo] as $field => $url) {
            if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
                $errors[] = 'The ' . str_replace('_', ' ', $field) . ' must be a valid URL (including https://).';
            }
        }

        if ($errors) {
            flash('err', implode(' ', $errors));
            redirect('admin/projects.php' . ($id ? '?edit=' . $id : ''));
        }

        // Existing image (kept unless replaced or removed)
        $image = null;
        if ($id > 0) {
            $stmt = db()->prepare('SELECT image FROM projects WHERE id = ?');
            $stmt->execute([$id]);
            $image = $stmt->fetchColumn() ?: null;
        }

        // New upload?
        if (!empty($_FILES['image']['name'])) {
            [$ok, $result] = upload_image($_FILES['image'], 'projects');
            if (!$ok) {
                flash('err', $result);
                redirect('admin/projects.php' . ($id ? '?edit=' . $id : ''));
            }
            if ($image && strpos($image, 'uploads/') === 0) {
                delete_upload($image);
            }
            $image = 'uploads/' . $result;
        }

        // Explicit removal?
        if (post_int('remove_image') === 1) {
            if ($image && strpos($image, 'uploads/') === 0) {
                delete_upload($image);
            }
            $image = null;
        }

        if ($id > 0) {
            $sql    = 'UPDATE projects SET title=?, description=?, tech_stack=?, image=?, github_url=?, demo_url=?, status_label=?, sort_order=?, is_active=?';
            $params = [$title, $desc, $tech, $image, $github ?: null, $demo ?: null, $status, $sort, $activeF];

            if ($hasCategory) {
                $sql .= ', category=?';
                $params[] = $category;
            }
            if ($hasFeatured) {
                $sql .= ', is_featured=?';
                $params[] = $featured;
            }
            $sql .= ' WHERE id=?';
            $params[] = $id;

            db()->prepare($sql)->execute($params);
            flash('ok', 'Project updated.');
        } else {
            $cols   = ['title', 'description', 'tech_stack', 'image', 'github_url', 'demo_url', 'status_label', 'sort_order', 'is_active'];
            $params = [$title, $desc, $tech, $image, $github ?: null, $demo ?: null, $status, $sort, $activeF];

            if ($hasCategory) {
                $cols[]   = 'category';
                $params[] = $category;
            }
            if ($hasFeatured) {
                $cols[]   = 'is_featured';
                $params[] = $featured;
            }

            $placeholders = implode(',', array_fill(0, count($cols), '?'));
            $sql = 'INSERT INTO projects (' . implode(',', $cols) . ') VALUES (' . $placeholders . ')';

            db()->prepare($sql)->execute($params);
            flash('ok', 'Project added.');
        }
        redirect('admin/projects.php');
    }

    /* ------------------------------ DELETE ------------------------------ */
    if ($action === 'delete' && $id > 0) {
        $stmt = db()->prepare('SELECT image FROM projects WHERE id = ?');
        $stmt->execute([$id]);
        $image = $stmt->fetchColumn();

        db()->prepare('DELETE FROM projects WHERE id = ?')->execute([$id]);

        if ($image && strpos($image, 'uploads/') === 0) {
            delete_upload($image);
        }
        flash('ok', 'Project deleted.');
        redirect('admin/projects.php');
    }

    /* ------------------------------ TOGGLE ------------------------------ */
    if ($action === 'toggle' && $id > 0) {
        db()->prepare('UPDATE projects SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        flash('ok', 'Project visibility changed.');
        redirect('admin/projects.php');
    }

    /* --------------------------- TOGGLE FEATURED ------------------------ */
    if ($action === 'feature' && $id > 0 && $hasFeatured) {
        db()->prepare('UPDATE projects SET is_featured = 1 - is_featured WHERE id = ?')->execute([$id]);
        flash('ok', 'Featured status changed.');
        redirect('admin/projects.php');
    }
}

/* ------------------------------ EDIT LOAD ------------------------------ */
$edit = null;
if (($eid = (int) query('edit')) > 0) {
    $stmt = db()->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$eid]);
    $edit = $stmt->fetch() ?: null;
}

/* --------------------------- SEARCH / FILTERS -------------------------- */
$q        = trim((string) query('q'));
$cat      = (string) query('cat');
$onlyFeat = query('featured') === '1';

$sql    = 'SELECT * FROM projects WHERE 1=1';
$params = [];

if ($q !== '') {
    $sql .= ' AND (title LIKE ? OR description LIKE ? OR tech_stack LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($hasCategory && isset($categories[$cat])) {
    $sql .= ' AND category = ?';
    $params[] = $cat;
}
if ($hasFeatured && $onlyFeat) {
    $sql .= ' AND is_featured = 1';
}
$sql .= ' ORDER BY sort_order, id';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll();

require __DIR__ . '/partials/head.php';
?>

<?php if (!$hasCategory || !$hasFeatured): ?>
<div class="alert alert-info">
  <strong>One quick step:</strong> the <code>category</code> and <code>is_featured</code>
  columns are missing. Import <code>database-update-gallery.sql</code> in phpMyAdmin to
  enable project categories and the featured flag. Everything else already works.
</div>
<?php endif; ?>

<div class="card">
  <div class="card-head">
    <h2>All projects</h2>
    <span class="spacer"></span>
    <span class="pill"><?= count($projects) ?> shown</span>
  </div>

  <div class="card-body" style="padding-bottom:0;">
    <form method="get" class="form-grid" style="grid-template-columns:2fr 1fr auto;align-items:end;">
      <div class="field" style="margin:0;">
        <label for="q">Search</label>
        <input class="input" id="q" name="q" type="search" value="<?= e($q) ?>"
               placeholder="Title, description or technology…" />
      </div>
      <div class="field" style="margin:0;">
        <label for="cat">Category</label>
        <select class="select" id="cat" name="cat" <?= $hasCategory ? '' : 'disabled' ?>>
          <option value="">All categories</option>
          <?php foreach ($categories as $key => $label): ?>
          <option value="<?= e($key) ?>" <?= $cat === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-actions" style="margin:0;">
        <button class="btn btn-primary" type="submit">Filter</button>
        <?php if ($q !== '' || $cat !== '' || $onlyFeat): ?>
        <a class="btn btn-ghost" href="projects.php">Reset</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if ($hasFeatured): ?>
    <p style="margin:14px 0 0;font-size:.82rem;">
      <a class="btn btn-ghost btn-sm" href="projects.php?featured=1">
        <?= $onlyFeat ? '★ Showing featured only' : '☆ Show featured only' ?>
      </a>
    </p>
    <?php endif; ?>
  </div>

  <div class="card-body tight">
    <?php if (!$projects): ?>
    <div class="empty">
      <?= ($q !== '' || $cat !== '' || $onlyFeat) ? 'No projects match that filter.' : 'No projects yet — add your first one below.' ?>
    </div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Image</th><th>Title</th><th>Category</th><th>Tech</th><th>Order</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($projects as $project): ?>
          <tr>
            <td>
              <img class="thumb" src="<?= e(media_url($project['image'], 'assets/project-expense.svg')) ?>" alt="" />
            </td>
            <td>
              <strong><?= e($project['title']) ?></strong>
              <?php if (!empty($project['is_featured'])): ?>
              <span class="pill pill-amber">Featured</span>
              <?php endif; ?>
              <?php if ($project['github_url'] || $project['demo_url']): ?>
              <div style="font-size:.75rem;color:var(--text-faint);">
                <?= $project['github_url'] ? 'GitHub ✓' : '' ?>
                <?= $project['demo_url'] ? ' · Demo ✓' : '' ?>
              </div>
              <?php endif; ?>
            </td>
            <td style="font-size:.8rem;color:var(--text-dim);">
              <?= e($categories[$project['category'] ?? ''] ?? '—') ?>
            </td>
            <td style="font-size:.8rem;color:var(--text-faint);"><?= e(excerpt($project['tech_stack'], 40)) ?></td>
            <td class="num"><?= (int) $project['sort_order'] ?></td>
            <td><span class="pill <?= $project['is_active'] ? 'pill-green' : '' ?>"><?= $project['is_active'] ? 'Visible' : 'Hidden' ?></span></td>
            <td>
              <div class="actions">
                <a class="btn btn-ghost btn-sm" href="projects.php?edit=<?= (int) $project['id'] ?>#project-form">Edit</a>

                <?php if ($hasFeatured): ?>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="feature" />
                  <input type="hidden" name="id" value="<?= (int) $project['id'] ?>" />
                  <button class="btn btn-ghost btn-sm" type="submit"><?= $project['is_featured'] ? 'Unfeature' : 'Feature' ?></button>
                </form>
                <?php endif; ?>

                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle" />
                  <input type="hidden" name="id" value="<?= (int) $project['id'] ?>" />
                  <button class="btn btn-ghost btn-sm" type="submit"><?= $project['is_active'] ? 'Hide' : 'Show' ?></button>
                </form>

                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="id" value="<?= (int) $project['id'] ?>" />
                  <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this project and its image?">Delete</button>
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

<form method="post" enctype="multipart/form-data" class="card" id="project-form">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save" />
  <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>" />
  <div class="card-head">
    <h2><?= $edit ? 'Edit project' : 'Add project' ?></h2>
    <?php if ($edit): ?><span class="spacer"></span><a class="btn btn-ghost btn-sm" href="projects.php">Cancel</a><?php endif; ?>
  </div>
  <div class="card-body">
    <div class="form-grid">
      <div class="grid-2">
        <div class="field">
          <label for="title">Project title</label>
          <input class="input" id="title" name="title" type="text" required maxlength="190"
                 value="<?= e($edit['title'] ?? '') ?>" placeholder="Expense Tracker" />
        </div>
        <div class="field">
          <label for="status_label">Status badge</label>
          <input class="input" id="status_label" name="status_label" type="text" maxlength="60"
                 value="<?= e($edit['status_label'] ?? '') ?>" placeholder="In progress" />
        </div>
      </div>

      <div class="field">
        <label for="description">Description</label>
        <textarea class="textarea" id="description" name="description" rows="4"><?= e($edit['description'] ?? '') ?></textarea>
      </div>

      <div class="field">
        <label for="tech_stack">Technologies</label>
        <input class="input" id="tech_stack" name="tech_stack" type="text" maxlength="255"
               value="<?= e($edit['tech_stack'] ?? '') ?>" placeholder="HTML, CSS, JavaScript" />
        <span class="hint">Comma-separated — each becomes a chip on the site.</span>
      </div>

      <div class="grid-2">
        <div class="field">
          <label for="github_url">GitHub URL</label>
          <input class="input" id="github_url" name="github_url" type="url" maxlength="255"
                 value="<?= e($edit['github_url'] ?? '') ?>" placeholder="https://github.com/username/repo" />
          <span class="hint">Leave blank to show a placeholder link.</span>
        </div>
        <div class="field">
          <label for="demo_url">Live demo URL</label>
          <input class="input" id="demo_url" name="demo_url" type="url" maxlength="255"
                 value="<?= e($edit['demo_url'] ?? '') ?>" placeholder="https://example.com" />
          <span class="hint">Leave blank to show a placeholder link.</span>
        </div>
      </div>

      <div class="field">
        <label for="image">Project screenshot</label>
        <?php if (!empty($edit['image'])): ?>
        <div style="display:flex;gap:14px;align-items:center;margin-bottom:8px;">
          <img id="image-preview" src="<?= e(media_url($edit['image'])) ?>" alt="Current screenshot"
               style="width:160px;height:90px;object-fit:cover;border-radius:8px;border:1px solid var(--border);" />
          <label style="display:flex;gap:8px;align-items:center;font-size:.82rem;color:var(--text-dim);">
            <input type="checkbox" name="remove_image" value="1" /> Remove current image
          </label>
        </div>
        <?php else: ?>
        <img id="image-preview" alt="" style="display:none;width:160px;height:90px;object-fit:cover;border-radius:8px;border:1px solid var(--border);margin-bottom:8px;" />
        <?php endif; ?>
        <input class="input" id="image" name="image" type="file" accept="image/*" data-preview="#image-preview" />
        <span class="hint">JPG, PNG, WebP, GIF or SVG · max 3 MB · 16:9 looks best.</span>
      </div>

      <div class="grid-3">
        <div class="field">
          <label for="category">Category</label>
          <select class="select" id="category" name="category" <?= $hasCategory ? '' : 'disabled' ?>>
            <?php foreach ($categories as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= (($edit['category'] ?? 'web') === $key) ? 'selected' : '' ?>><?= e($label) ?></option>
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

      <div class="field">
        <label for="is_featured">Featured</label>
        <select class="select" id="is_featured" name="is_featured" <?= $hasFeatured ? '' : 'disabled' ?>>
          <option value="0" <?= empty($edit['is_featured']) ? 'selected' : '' ?>>Normal project</option>
          <option value="1" <?= !empty($edit['is_featured']) ? 'selected' : '' ?>>Featured — highlighted on the homepage</option>
        </select>
      </div>

      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $edit ? 'Save changes' : 'Add project' ?></button>
      </div>
    </div>
  </div>
</form>

<?php require __DIR__ . '/partials/foot.php'; ?>
