<?php
/**
 * Admin — creative gallery (images and video).
 * Uploads are validated by real MIME type, renamed randomly and stored in
 * /uploads/gallery. Videos may also be linked externally (YouTube etc.).
 */

require_once dirname(__DIR__) . '/includes/auth.php';
require_login();

$pageTitle = 'Gallery';
$active    = 'gallery';

$categories = [
    'animation' => 'Animation',
    'video'     => 'Video editing',
    'graphic'   => 'Graphic design',
    'image'     => 'Creative images',
    'content'   => 'Digital content',
];

$maxVideoBytes = 50 * 1024 * 1024;   // 50 MB

if (is_post()) {
    csrf_verify();
    $action = (string) post('action');
    $id     = post_int('id');

    /* ------------------------------- SAVE ------------------------------- */
    if ($action === 'save') {
        $title    = trim((string) post('title'));
        $desc     = trim((string) post('description'));
        $type     = post('media_type') === 'video' ? 'video' : 'image';
        $cat      = (string) post('category');
        $external = trim((string) post('external_url'));
        $sort     = post_int('sort_order');
        $isActive = post_int('is_active') ? 1 : 0;

        if (!isset($categories[$cat])) {
            $cat = 'animation';
        }

        $errors = [];
        if ($title === '' || mb_strlen($title) > 190) {
            $errors[] = 'A title is required (max 190 characters).';
        }
        if ($external !== '' && !filter_var($external, FILTER_VALIDATE_URL)) {
            $errors[] = 'The external link must be a full URL including https://.';
        }

        // Keep existing files unless replaced or removed
        $filePath = null;
        $thumb    = null;
        if ($id > 0) {
            $stmt = db()->prepare('SELECT file_path, thumbnail FROM gallery WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row) {
                $filePath = $row['file_path'] ?: null;
                $thumb    = $row['thumbnail'] ?: null;
            }
        }

        if (!empty($_FILES['file']['name'])) {
            if ($type === 'video') {
                [$ok, $res] = upload_file($_FILES['file'], 'gallery', [
                    'video/mp4'       => 'mp4',
                    'video/webm'      => 'webm',
                    'video/quicktime' => 'mov',
                ], $maxVideoBytes);
            } else {
                [$ok, $res] = upload_image($_FILES['file'], 'gallery');
            }

            if (!$ok) {
                $errors[] = $res;
            } else {
                if ($filePath && strpos($filePath, 'uploads/') === 0) {
                    delete_upload($filePath);
                }
                $filePath = 'uploads/' . $res;
            }
        }

        if (!empty($_FILES['thumbnail']['name'])) {
            [$ok, $res] = upload_image($_FILES['thumbnail'], 'gallery');
            if (!$ok) {
                $errors[] = 'Thumbnail: ' . $res;
            } else {
                if ($thumb && strpos($thumb, 'uploads/') === 0) {
                    delete_upload($thumb);
                }
                $thumb = 'uploads/' . $res;
            }
        }

        if (post_int('remove_file') === 1) {
            if ($filePath && strpos($filePath, 'uploads/') === 0) {
                delete_upload($filePath);
            }
            $filePath = null;
        }

        if (!$errors && !$filePath && $external === '') {
            $errors[] = 'Upload a file or paste an external link — the item needs something to show.';
        }

        if ($errors) {
            flash('err', implode(' ', $errors));
            redirect('admin/gallery.php' . ($id ? '?edit=' . $id : ''));
        }

        if ($id > 0) {
            $stmt = db()->prepare(
                'UPDATE gallery SET title=?, description=?, media_type=?, file_path=?, thumbnail=?,
                        external_url=?, category=?, sort_order=?, is_active=? WHERE id=?'
            );
            $stmt->execute([$title, $desc, $type, $filePath, $thumb, $external ?: null, $cat, $sort, $isActive, $id]);
            flash('ok', 'Gallery item updated.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO gallery (title, description, media_type, file_path, thumbnail, external_url, category, sort_order, is_active)
                 VALUES (?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([$title, $desc, $type, $filePath, $thumb, $external ?: null, $cat, $sort, $isActive]);
            flash('ok', 'Gallery item added.');
        }
        redirect('admin/gallery.php');
    }

    /* ------------------------------ DELETE ------------------------------ */
    if ($action === 'delete' && $id > 0) {
        $stmt = db()->prepare('SELECT file_path, thumbnail FROM gallery WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        db()->prepare('DELETE FROM gallery WHERE id = ?')->execute([$id]);

        if ($row) {
            if ($row['file_path'] && strpos($row['file_path'], 'uploads/') === 0) {
                delete_upload($row['file_path']);
            }
            if ($row['thumbnail'] && strpos($row['thumbnail'], 'uploads/') === 0) {
                delete_upload($row['thumbnail']);
            }
        }
        flash('ok', 'Gallery item deleted.');
        redirect('admin/gallery.php');
    }

    /* ------------------------------ TOGGLE ------------------------------ */
    if ($action === 'toggle' && $id > 0) {
        db()->prepare('UPDATE gallery SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        flash('ok', 'Visibility changed.');
        redirect('admin/gallery.php');
    }
}

/* ------------------------------ EDIT LOAD ------------------------------ */
$edit = null;
if (($eid = (int) query('edit')) > 0) {
    $stmt = db()->prepare('SELECT * FROM gallery WHERE id = ?');
    $stmt->execute([$eid]);
    $edit = $stmt->fetch() ?: null;
}

/* ------------------------------ SEARCH / FILTER ------------------------ */
$q   = trim((string) query('q'));
$cat = (string) query('cat');

$sql    = 'SELECT * FROM gallery WHERE 1=1';
$params = [];

if ($q !== '') {
    $sql .= ' AND (title LIKE ? OR description LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if (isset($categories[$cat])) {
    $sql .= ' AND category = ?';
    $params[] = $cat;
}
$sql .= ' ORDER BY sort_order, id';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

require __DIR__ . '/partials/head.php';
?>

<div class="card">
  <div class="card-head">
    <h2>Gallery items</h2>
    <span class="spacer"></span>
    <span class="pill"><?= count($items) ?> shown</span>
  </div>

  <div class="card-body" style="padding-bottom:0;">
    <form method="get" class="form-grid" style="grid-template-columns:2fr 1fr auto;align-items:end;">
      <div class="field" style="margin:0;">
        <label for="q">Search</label>
        <input class="input" id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Title or description…" />
      </div>
      <div class="field" style="margin:0;">
        <label for="cat">Category</label>
        <select class="select" id="cat" name="cat">
          <option value="">All categories</option>
          <?php foreach ($categories as $key => $label): ?>
          <option value="<?= e($key) ?>" <?= $cat === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-actions" style="margin:0;">
        <button class="btn btn-primary" type="submit">Filter</button>
        <?php if ($q !== '' || $cat !== ''): ?>
        <a class="btn btn-ghost" href="gallery.php">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <div class="card-body tight">
    <?php if (!$items): ?>
    <div class="empty">
      <?= ($q !== '' || $cat !== '') ? 'No items match that filter.' : 'The gallery is empty — add your first piece of work below.' ?>
    </div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Preview</th><th>Title</th><th>Type</th><th>Category</th><th>Order</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item):
              $preview = $item['thumbnail'] ?: $item['file_path'];
          ?>
          <tr>
            <td>
              <?php if ($preview && $item['media_type'] === 'image'): ?>
              <img class="thumb" src="<?= e(media_url($preview)) ?>" alt="" />
              <?php elseif ($preview): ?>
              <span class="pill pill-blue">Video</span>
              <?php else: ?>
              <span class="pill">Link</span>
              <?php endif; ?>
            </td>
            <td>
              <strong><?= e($item['title']) ?></strong>
              <?php if ($item['external_url']): ?>
              <div style="font-size:.75rem;color:var(--text-faint);">External link</div>
              <?php endif; ?>
            </td>
            <td><span class="pill"><?= e($item['media_type']) ?></span></td>
            <td style="font-size:.82rem;color:var(--text-dim);"><?= e($categories[$item['category']] ?? $item['category']) ?></td>
            <td class="num"><?= (int) $item['sort_order'] ?></td>
            <td><span class="pill <?= $item['is_active'] ? 'pill-green' : '' ?>"><?= $item['is_active'] ? 'Visible' : 'Hidden' ?></span></td>
            <td>
              <div class="actions">
                <a class="btn btn-ghost btn-sm" href="gallery.php?edit=<?= (int) $item['id'] ?>#gallery-form">Edit</a>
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
                  <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this gallery item and its uploaded file?">Delete</button>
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

<form method="post" enctype="multipart/form-data" class="card" id="gallery-form">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save" />
  <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>" />
  <div class="card-head">
    <h2><?= $edit ? 'Edit gallery item' : 'Add gallery item' ?></h2>
    <?php if ($edit): ?><span class="spacer"></span><a class="btn btn-ghost btn-sm" href="gallery.php">Cancel</a><?php endif; ?>
  </div>
  <div class="card-body">
    <div class="form-grid">
      <div class="grid-2">
        <div class="field">
          <label for="title">Title</label>
          <input class="input" id="title" name="title" type="text" required maxlength="190"
                 value="<?= e($edit['title'] ?? '') ?>" placeholder="Motion graphics reel" />
        </div>
        <div class="field">
          <label for="category">Category</label>
          <select class="select" id="category" name="category">
            <?php foreach ($categories as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= (($edit['category'] ?? 'animation') === $key) ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="field">
        <label for="description">Description</label>
        <textarea class="textarea" id="description" name="description" rows="3"
                  placeholder="What is it, what tools did you use, what were you practising?"><?= e($edit['description'] ?? '') ?></textarea>
      </div>

      <div class="grid-2">
        <div class="field">
          <label for="media_type">Media type</label>
          <select class="select" id="media_type" name="media_type">
            <option value="image" <?= (($edit['media_type'] ?? 'image') === 'image') ? 'selected' : '' ?>>Image</option>
            <option value="video" <?= (($edit['media_type'] ?? '') === 'video') ? 'selected' : '' ?>>Video</option>
          </select>
          <span class="hint">Videos play inline with controls. Images open in a lightbox.</span>
        </div>
        <div class="field">
          <label for="external_url">External link (optional)</label>
          <input class="input" id="external_url" name="external_url" type="url" maxlength="255"
                 value="<?= e($edit['external_url'] ?? '') ?>" placeholder="https://youtube.com/watch?v=…" />
          <span class="hint">Use this instead of an upload for YouTube/Vimeo-hosted work.</span>
        </div>
      </div>

      <div class="grid-2">
        <div class="field">
          <label for="file">File</label>
          <?php if (!empty($edit['file_path'])): ?>
          <div style="display:flex;gap:12px;align-items:center;margin-bottom:8px;">
            <?php if ($edit['media_type'] === 'image'): ?>
            <img src="<?= e(media_url($edit['file_path'])) ?>" alt="Current file"
                 style="width:120px;height:80px;object-fit:cover;border-radius:8px;border:1px solid var(--border);" />
            <?php else: ?>
            <span class="pill pill-blue">Video on file</span>
            <?php endif; ?>
            <label style="display:flex;gap:8px;align-items:center;font-size:.82rem;color:var(--text-dim);">
              <input type="checkbox" name="remove_file" value="1" /> Remove current file
            </label>
          </div>
          <?php endif; ?>
          <input class="input" id="file" name="file" type="file" accept="image/*,video/mp4,video/webm,video/quicktime" />
          <span class="hint">Images: JPG/PNG/WebP/GIF/SVG · max 3 MB. Video: MP4/WebM/MOV · max 50 MB.</span>
        </div>
        <div class="field">
          <label for="thumbnail">Thumbnail (optional)</label>
          <input class="input" id="thumbnail" name="thumbnail" type="file" accept="image/*" />
          <span class="hint">Used as the video poster image. Images don't need one.</span>
        </div>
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
        <button class="btn btn-primary" type="submit"><?= $edit ? 'Save changes' : 'Add to gallery' ?></button>
      </div>
    </div>
  </div>
</form>

<?php require __DIR__ . '/partials/foot.php'; ?>
