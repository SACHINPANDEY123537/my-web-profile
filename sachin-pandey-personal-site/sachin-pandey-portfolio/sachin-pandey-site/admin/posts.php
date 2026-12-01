<?php
/**
 * Admin — writing / blog posts.
 */

require_once dirname(__DIR__) . '/includes/auth.php';
require_login();

$pageTitle = 'Writing';
$active    = 'posts';

/** Make a unique slug. */
function unique_slug(string $title, int $ignoreId = 0): string
{
    $base = slugify($title);
    $slug = $base;
    $i = 2;

    while (true) {
        $stmt = db()->prepare('SELECT id FROM posts WHERE slug = ? AND id <> ? LIMIT 1');
        $stmt->execute([$slug, $ignoreId]);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
        if ($i > 200) {
            return $base . '-' . bin2hex(random_bytes(3));
        }
    }
}

if (is_post()) {
    csrf_verify();
    $action = (string) post('action');
    $id     = post_int('id');

    if ($action === 'save') {
        $title   = trim((string) post('title'));
        $slugIn  = trim((string) post('slug'));
        $excerpt = trim((string) post('excerpt'));
        $content = trim((string) post('content'));
        $category = trim((string) post('category'));
        $status  = post('status') === 'published' ? 'published' : 'draft';

        $errors = [];
        if ($title === '' || mb_strlen($title) > 190) {
            $errors[] = 'A title is required (max 190 characters).';
        }
        if ($content === '') {
            $errors[] = 'The post content cannot be empty.';
        }

        if ($errors) {
            flash('err', implode(' ', $errors));
            redirect('admin/posts.php' . ($id ? '?edit=' . $id : ''));
        }

        $slug = $slugIn !== '' ? slugify($slugIn) : unique_slug($title, $id);
        $slug = unique_slug($slug, $id);

        // Cover image
        $cover = null;
        if ($id > 0) {
            $stmt = db()->prepare('SELECT cover_image, published_at FROM posts WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            $cover = $row['cover_image'] ?? null;
            $publishedAt = $row['published_at'] ?? null;
        } else {
            $publishedAt = null;
        }

        if (!empty($_FILES['cover']['name'])) {
            [$ok, $result] = upload_image($_FILES['cover'], 'posts');
            if (!$ok) {
                flash('err', $result);
                redirect('admin/posts.php' . ($id ? '?edit=' . $id : ''));
            }
            if ($cover && strpos($cover, 'uploads/') === 0) {
                delete_upload($cover);
            }
            $cover = 'uploads/' . $result;
        }

        if (post_int('remove_cover') === 1) {
            if ($cover && strpos($cover, 'uploads/') === 0) {
                delete_upload($cover);
            }
            $cover = null;
        }

        // Stamp the publish date the first time it goes live
        if ($status === 'published' && !$publishedAt) {
            $publishedAt = date('Y-m-d H:i:s');
        }

        if ($id > 0) {
            $stmt = db()->prepare(
                'UPDATE posts SET title=?, slug=?, excerpt=?, content=?, cover_image=?, category=?, status=?, published_at=? WHERE id=?'
            );
            $stmt->execute([$title, $slug, $excerpt, $content, $cover, $category, $status, $publishedAt, $id]);
            flash('ok', 'Post updated.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO posts (title, slug, excerpt, content, cover_image, category, status, published_at) VALUES (?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([$title, $slug, $excerpt, $content, $cover, $category, $status, $publishedAt]);
            flash('ok', 'Post created.');
        }
        redirect('admin/posts.php');
    }

    if ($action === 'delete' && $id > 0) {
        $stmt = db()->prepare('SELECT cover_image FROM posts WHERE id = ?');
        $stmt->execute([$id]);
        $cover = $stmt->fetchColumn();

        db()->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);

        if ($cover && strpos($cover, 'uploads/') === 0) {
            delete_upload($cover);
        }
        flash('ok', 'Post deleted.');
        redirect('admin/posts.php');
    }

    if ($action === 'toggle' && $id > 0) {
        $stmt = db()->prepare('SELECT status, published_at FROM posts WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row) {
            if ($row['status'] === 'published') {
                db()->prepare("UPDATE posts SET status='draft' WHERE id=?")->execute([$id]);
            } else {
                $when = $row['published_at'] ?: date('Y-m-d H:i:s');
                db()->prepare("UPDATE posts SET status='published', published_at=? WHERE id=?")->execute([$when, $id]);
            }
        }
        flash('ok', 'Post status changed.');
        redirect('admin/posts.php');
    }
}

$edit = null;
if (($eid = (int) query('edit')) > 0) {
    $stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$eid]);
    $edit = $stmt->fetch() ?: null;
}

$posts = db()->query('SELECT * FROM posts ORDER BY COALESCE(published_at, created_at) DESC')->fetchAll();

require __DIR__ . '/partials/head.php';
?>

<div class="card">
  <div class="card-head">
    <h2>All posts</h2>
    <span class="spacer"></span>
    <span class="pill"><?= count($posts) ?> total</span>
    <a class="btn btn-ghost btn-sm" href="posts.php#post-form">New post</a>
  </div>
  <div class="card-body tight">
    <?php if (!$posts): ?>
    <div class="empty">No posts yet — write your first one below.</div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Cover</th><th>Title</th><th>Category</th><th>Date</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($posts as $p): ?>
          <tr>
            <td>
              <?php if ($p['cover_image']): ?>
              <img class="thumb" src="<?= e(media_url($p['cover_image'])) ?>" alt="" />
              <?php else: ?>
              <span class="num">—</span>
              <?php endif; ?>
            </td>
            <td>
              <strong><?= e($p['title']) ?></strong>
              <div style="font-size:.75rem;color:var(--text-faint);">/post.php?slug=<?= e($p['slug']) ?></div>
            </td>
            <td style="font-size:.82rem;color:var(--text-faint);"><?= e($p['category']) ?></td>
            <td class="num" style="white-space:nowrap;"><?= e(format_date($p['published_at'] ?: $p['created_at'], 'd M Y')) ?></td>
            <td><span class="pill <?= $p['status'] === 'published' ? 'pill-green' : 'pill-amber' ?>"><?= e(ucfirst($p['status'])) ?></span></td>
            <td>
              <div class="actions">
                <?php if ($p['status'] === 'published'): ?>
                <a class="btn btn-ghost btn-sm" href="../post.php?slug=<?= e(urlencode($p['slug'])) ?>" target="_blank" rel="noopener">View</a>
                <?php endif; ?>
                <a class="btn btn-ghost btn-sm" href="posts.php?edit=<?= (int) $p['id'] ?>#post-form">Edit</a>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle" />
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>" />
                  <button class="btn btn-ghost btn-sm" type="submit"><?= $p['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button>
                </form>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>" />
                  <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this post permanently?">Delete</button>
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

<form method="post" enctype="multipart/form-data" class="card" id="post-form">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save" />
  <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>" />
  <div class="card-head">
    <h2><?= $edit ? 'Edit post' : 'New post' ?></h2>
    <?php if ($edit): ?><span class="spacer"></span><a class="btn btn-ghost btn-sm" href="posts.php">Cancel</a><?php endif; ?>
  </div>
  <div class="card-body">
    <div class="form-grid">
      <div class="grid-2">
        <div class="field">
          <label for="title">Title</label>
          <input class="input" id="title" name="title" type="text" required maxlength="190"
                 value="<?= e($edit['title'] ?? '') ?>" placeholder="A poem about the monsoon" />
        </div>
        <div class="field">
          <label for="category">Category</label>
          <input class="input" id="category" name="category" type="text" maxlength="60"
                 value="<?= e($edit['category'] ?? 'Writing') ?>" placeholder="Poem / Story / Article" />
        </div>
      </div>

      <div class="field">
        <label for="slug">URL slug <span class="hint">(optional — generated from the title)</span></label>
        <input class="input" id="slug" name="slug" type="text" maxlength="190"
               value="<?= e($edit['slug'] ?? '') ?>" placeholder="a-poem-about-the-monsoon" />
      </div>

      <div class="field">
        <label for="excerpt">Excerpt <span class="hint">(shown on the Writing page)</span></label>
        <textarea class="textarea" id="excerpt" name="excerpt" rows="2" maxlength="300"><?= e($edit['excerpt'] ?? '') ?></textarea>
      </div>

      <div class="field">
        <label for="content">Content</label>
        <textarea class="textarea" id="content" name="content" rows="14" required
                  placeholder="Write your poem, story or article here.&#10;&#10;Leave a blank line between paragraphs."><?= e($edit['content'] ?? '') ?></textarea>
        <span class="hint">Plain text. A blank line starts a new paragraph.</span>
      </div>

      <div class="field">
        <label for="cover">Cover image <span class="hint">(optional)</span></label>
        <?php if (!empty($edit['cover_image'])): ?>
        <div style="display:flex;gap:14px;align-items:center;margin-bottom:8px;">
          <img id="cover-preview" src="<?= e(media_url($edit['cover_image'])) ?>" alt=""
               style="width:160px;height:90px;object-fit:cover;border-radius:8px;border:1px solid var(--border);" />
          <label style="display:flex;gap:8px;align-items:center;font-size:.82rem;color:var(--text-dim);">
            <input type="checkbox" name="remove_cover" value="1" /> Remove cover
          </label>
        </div>
        <?php else: ?>
        <img id="cover-preview" alt="" style="display:none;width:160px;height:90px;object-fit:cover;border-radius:8px;border:1px solid var(--border);margin-bottom:8px;" />
        <?php endif; ?>
        <input class="input" id="cover" name="cover" type="file" accept="image/*" data-preview="#cover-preview" />
      </div>

      <div class="field">
        <label for="status">Status</label>
        <select class="select" id="status" name="status">
          <option value="draft" <?= (($edit['status'] ?? 'draft') === 'draft') ? 'selected' : '' ?>>Draft — hidden from the site</option>
          <option value="published" <?= (($edit['status'] ?? '') === 'published') ? 'selected' : '' ?>>Published — visible on the Writing page</option>
        </select>
      </div>

      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $edit ? 'Save changes' : 'Create post' ?></button>
      </div>
    </div>
  </div>
</form>

<?php require __DIR__ . '/partials/foot.php'; ?>
