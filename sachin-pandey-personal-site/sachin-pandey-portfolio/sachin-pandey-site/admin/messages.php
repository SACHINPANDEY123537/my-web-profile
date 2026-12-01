<?php
/**
 * Admin — contact form messages.
 */

require_once dirname(__DIR__) . '/includes/auth.php';
require_login();

$pageTitle = 'Messages';
$active    = 'messages';

if (is_post()) {
    csrf_verify();
    $action = (string) post('action');
    $id     = post_int('id');

    if ($action === 'delete' && $id > 0) {
        db()->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]);
        flash('ok', 'Message deleted.');
        redirect('admin/messages.php');
    }

    if ($action === 'toggle_read' && $id > 0) {
        db()->prepare('UPDATE messages SET is_read = 1 - is_read WHERE id = ?')->execute([$id]);
        redirect('admin/messages.php');
    }

    if ($action === 'mark_all_read') {
        db()->exec('UPDATE messages SET is_read = 1 WHERE is_read = 0');
        flash('ok', 'All messages marked as read.');
        redirect('admin/messages.php');
    }
}

$view = null;
if (($vid = (int) query('view')) > 0) {
    $stmt = db()->prepare('SELECT * FROM messages WHERE id = ?');
    $stmt->execute([$vid]);
    $view = $stmt->fetch() ?: null;

    if ($view && !$view['is_read']) {
        db()->prepare('UPDATE messages SET is_read = 1 WHERE id = ?')->execute([$vid]);
        $view['is_read'] = 1;
    }
}

$filter = query('filter') === 'unread' ? 'unread' : 'all';

$sql = 'SELECT * FROM messages';
if ($filter === 'unread') {
    $sql .= ' WHERE is_read = 0';
}
$sql .= ' ORDER BY created_at DESC';

$messages = db()->query($sql)->fetchAll();
$unread   = (int) db()->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();

require __DIR__ . '/partials/head.php';
?>

<?php if ($view): ?>
<div class="card">
  <div class="card-head">
    <h2><?= e($view['subject'] ?: 'Message from ' . $view['name']) ?></h2>
    <span class="spacer"></span>
    <a class="btn btn-ghost btn-sm" href="messages.php">← All messages</a>
  </div>
  <div class="card-body">
    <div style="display:flex;flex-wrap:wrap;gap:10px 24px;font-size:.84rem;color:var(--text-dim);margin-bottom:18px;">
      <span><strong style="color:var(--text);"><?= e($view['name']) ?></strong></span>
      <span><a href="mailto:<?= e($view['email']) ?>" style="color:#93c5fd;"><?= e($view['email']) ?></a></span>
      <span><?= e(format_date($view['created_at'])) ?></span>
      <span class="num">IP <?= e($view['ip_address']) ?></span>
    </div>

    <div style="background:var(--bg-2);border:1px solid var(--border);border-radius:12px;padding:18px;font-size:.92rem;line-height:1.7;white-space:pre-wrap;"><?= e($view['message']) ?></div>

    <div class="form-actions" style="margin-top:18px;">
      <a class="btn btn-primary" href="mailto:<?= e($view['email']) ?>?subject=<?= rawurlencode('Re: ' . ($view['subject'] ?: 'Your message')) ?>">Reply by email</a>
      <form method="post" style="display:inline;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete" />
        <input type="hidden" name="id" value="<?= (int) $view['id'] ?>" />
        <button class="btn btn-danger" type="submit" data-confirm="Delete this message permanently?">Delete</button>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-head">
    <h2><?= $filter === 'unread' ? 'Unread messages' : 'All messages' ?></h2>
    <span class="spacer"></span>
    <a class="btn btn-ghost btn-sm" href="messages.php?filter=<?= $filter === 'unread' ? 'all' : 'unread' ?>">
      <?= $filter === 'unread' ? 'Show all' : 'Show unread (' . $unread . ')' ?>
    </a>
    <?php if ($unread > 0): ?>
    <form method="post" style="display:inline;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="mark_all_read" />
      <button class="btn btn-ghost btn-sm" type="submit">Mark all read</button>
    </form>
    <?php endif; ?>
  </div>
  <div class="card-body tight">
    <?php if (!$messages): ?>
    <div class="empty">
      <?= $filter === 'unread' ? 'No unread messages.' : 'No messages yet. Submissions from the contact form appear here.' ?>
    </div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>From</th><th>Subject</th><th>Received</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($messages as $msg): ?>
          <tr>
            <td>
              <strong><?= e($msg['name']) ?></strong>
              <div style="font-size:.76rem;color:var(--text-faint);"><?= e($msg['email']) ?></div>
            </td>
            <td style="max-width:280px;">
              <a href="messages.php?view=<?= (int) $msg['id'] ?>" style="color:var(--text);">
                <?= e($msg['subject'] ?: excerpt($msg['message'], 48)) ?>
              </a>
            </td>
            <td class="num" style="white-space:nowrap;"><?= e(format_date($msg['created_at'], 'd M Y, H:i')) ?></td>
            <td><span class="pill <?= $msg['is_read'] ? '' : 'pill-amber' ?>"><?= $msg['is_read'] ? 'Read' : 'New' ?></span></td>
            <td>
              <div class="actions">
                <a class="btn btn-ghost btn-sm" href="messages.php?view=<?= (int) $msg['id'] ?>">Open</a>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>" />
                  <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this message permanently?">Delete</button>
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

<?php require __DIR__ . '/partials/foot.php'; ?>
