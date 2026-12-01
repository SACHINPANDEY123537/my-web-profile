<?php
/**
 * Admin — profile, biography, contact details, photo, CV, password.
 */

require_once dirname(__DIR__) . '/includes/auth.php';
require_login();

$pageTitle = 'Profile';
$active    = 'profile';

$admin = current_admin();

if (is_post()) {
    csrf_verify();
    $action = (string) post('action');

    /* ---------------- Save text fields ---------------- */
    if ($action === 'save') {
        $fullName    = trim((string) post('full_name'));
        $tagline     = trim((string) post('tagline'));
        $shortIntro  = trim((string) post('short_intro'));
        $about       = trim((string) post('about_text'));
        $location    = trim((string) post('location'));
        $email       = trim((string) post('email'));
        $phone       = trim((string) post('phone'));
        $whatsapp    = trim((string) post('whatsapp'));
        $availability = trim((string) post('availability'));

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName) > 120) {
            $errors[] = 'Full name is required (max 120 characters).';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if ($errors) {
            flash('err', implode(' ', $errors));
        } else {
            $stmt = db()->prepare(
                'UPDATE profile SET full_name = ?, tagline = ?, short_intro = ?, about_text = ?,
                        location = ?, email = ?, phone = ?, whatsapp = ?, availability = ?
                 WHERE id = 1'
            );
            $stmt->execute([$fullName, $tagline, $shortIntro, $about, $location, $email, $phone, $whatsapp, $availability]);
            flash('ok', 'Profile updated.');
        }
        redirect('admin/profile.php');
    }

    /* ---------------- Upload profile photo ---------------- */
    if ($action === 'photo') {
        [$ok, $result] = upload_image($_FILES['photo'] ?? [], 'profile');

        if (!$ok) {
            flash('err', $result);
        } else {
            $old = profile()['profile_image'];
            $stmt = db()->prepare('UPDATE profile SET profile_image = ? WHERE id = 1');
            $stmt->execute(['uploads/' . $result]);

            if ($old && strpos($old, 'uploads/') === 0) {
                delete_upload($old);
            }
            flash('ok', 'Profile photo updated.');
        }
        redirect('admin/profile.php');
    }

    /* ---------------- Upload CV PDF ---------------- */
    if ($action === 'cv') {
        [$ok, $result] = upload_pdf($_FILES['cv'] ?? [], 'cv');

        if (!$ok) {
            flash('err', $result);
        } else {
            $old = profile()['cv_file'];
            $stmt = db()->prepare('UPDATE profile SET cv_file = ? WHERE id = 1');
            $stmt->execute(['uploads/' . $result]);

            if ($old) {
                delete_upload($old);
            }
            flash('ok', 'CV PDF uploaded. The Download CV button now serves this file.');
        }
        redirect('admin/profile.php');
    }

    /* ---------------- Remove CV ---------------- */
    if ($action === 'cv_remove') {
        $old = profile()['cv_file'];
        db()->prepare('UPDATE profile SET cv_file = NULL WHERE id = 1')->execute();
        if ($old) {
            delete_upload($old);
        }
        flash('ok', 'CV file removed. The site now links to the generated CV page.');
        redirect('admin/profile.php');
    }

    /* ---------------- Change password ---------------- */
    if ($action === 'password') {
        $current = (string) post('current_password');
        $new     = (string) post('new_password');
        $confirm = (string) post('confirm_password');

        $stmt = db()->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->execute([$admin['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($current, $row['password_hash'])) {
            flash('err', 'Your current password is incorrect.');
        } elseif (strlen($new) < 10) {
            flash('err', 'The new password must be at least 10 characters.');
        } elseif (!preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
            flash('err', 'The new password must contain at least one letter and one number.');
        } elseif ($new !== $confirm) {
            flash('err', 'The new passwords do not match.');
        } else {
            $upd = db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
            $upd->execute([password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
            flash('ok', 'Password changed successfully.');
        }
        redirect('admin/profile.php');
    }
}

$p = profile();

require __DIR__ . '/partials/head.php';
?>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save" />
  <div class="card-head"><h2>Personal information</h2></div>
  <div class="card-body">
    <div class="form-grid">
      <div class="grid-2">
        <div class="field">
          <label for="full_name">Full name</label>
          <input class="input" id="full_name" name="full_name" type="text" value="<?= e($p['full_name']) ?>" required maxlength="120" />
        </div>
        <div class="field">
          <label for="availability">Availability badge</label>
          <input class="input" id="availability" name="availability" type="text" value="<?= e($p['availability']) ?>" maxlength="120" />
          <span class="hint">Shown in the hero: "Bhaktapur, Nepal · Open to opportunities"</span>
        </div>
      </div>

      <div class="field">
        <label for="tagline">Tagline</label>
        <input class="input" id="tagline" name="tagline" type="text" value="<?= e($p['tagline']) ?>" maxlength="255" />
      </div>

      <div class="field">
        <label for="short_intro">Short introduction (hero paragraph)</label>
        <textarea class="textarea" id="short_intro" name="short_intro" rows="4"><?= e($p['short_intro']) ?></textarea>
      </div>

      <div class="field">
        <label for="about_text">About Me (biography)</label>
        <textarea class="textarea" id="about_text" name="about_text" rows="10"><?= e($p['about_text']) ?></textarea>
        <span class="hint">Leave a blank line between paragraphs — each becomes its own &lt;p&gt;.</span>
      </div>

      <div class="grid-2">
        <div class="field">
          <label for="location">Location</label>
          <input class="input" id="location" name="location" type="text" value="<?= e($p['location']) ?>" maxlength="120" />
        </div>
        <div class="field">
          <label for="email">Email</label>
          <input class="input" id="email" name="email" type="email" value="<?= e($p['email']) ?>" maxlength="190" />
        </div>
      </div>

      <div class="grid-2">
        <div class="field">
          <label for="phone">Phone (displayed)</label>
          <input class="input" id="phone" name="phone" type="text" value="<?= e($p['phone']) ?>" maxlength="40" />
        </div>
        <div class="field">
          <label for="whatsapp">WhatsApp number</label>
          <input class="input" id="whatsapp" name="whatsapp" type="text" value="<?= e($p['whatsapp']) ?>" maxlength="40" />
          <span class="hint">Digits only, with country code — e.g. 9779800000000</span>
        </div>
      </div>

      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Save changes</button>
        <a class="btn btn-ghost" href="../index.php" target="_blank" rel="noopener">Preview site</a>
      </div>
    </div>
  </div>
</form>

<div class="grid-2">
  <!-- Profile photo -->
  <form method="post" enctype="multipart/form-data" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="photo" />
    <div class="card-head"><h2>Profile photo</h2></div>
    <div class="card-body">
      <div style="display:flex;gap:16px;align-items:center;margin-bottom:16px;">
        <img id="photo-preview" src="<?= e(media_url($p['profile_image'])) ?>" alt="Current profile photo"
             style="width:88px;height:88px;border-radius:50%;object-fit:cover;border:1px solid var(--border-strong);" />
        <div style="font-size:.82rem;color:var(--text-faint);">
          Square images look best.<br />JPG, PNG, WebP, GIF or SVG · max 3 MB.
        </div>
      </div>
      <div class="field">
        <label for="photo">Choose a new photo</label>
        <input class="input" id="photo" name="photo" type="file" accept="image/*" data-preview="#photo-preview" required />
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Upload photo</button>
      </div>
    </div>
  </form>

  <!-- CV -->
  <form method="post" enctype="multipart/form-data" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="cv" />
    <div class="card-head"><h2>CV / résumé</h2></div>
    <div class="card-body">
      <?php if ($p['cv_file']): ?>
      <div class="alert alert-ok" style="margin-bottom:14px;">
        A CV PDF is uploaded. The site's Download CV button serves it directly.
      </div>
      <p style="font-size:.84rem;color:var(--text-dim);">
        <a href="<?= e(media_url($p['cv_file'])) ?>" target="_blank" rel="noopener" style="color:#93c5fd;">Open current CV →</a>
      </p>
      <?php else: ?>
      <div class="alert alert-info" style="margin-bottom:14px;">
        No PDF uploaded. The site links to the auto-generated <code>cv.php</code> page,
        which visitors can print or save as PDF.
      </div>
      <?php endif; ?>

      <div class="field">
        <label for="cv">Upload a PDF CV</label>
        <input class="input" id="cv" name="cv" type="file" accept="application/pdf,.pdf" required />
        <span class="hint">PDF only · max 5 MB.</span>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Upload CV</button>
      </div>
    </div>
  </form>
</div>

<?php if ($p['cv_file']): ?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="cv_remove" />
  <div class="card-body" style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
    <span style="font-size:.86rem;color:var(--text-dim);">Remove the uploaded CV and go back to the generated CV page.</span>
    <button class="btn btn-danger btn-sm" type="submit" data-confirm="Remove the uploaded CV file?">Remove CV file</button>
  </div>
</form>
<?php endif; ?>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="password" />
  <div class="card-head"><h2>Change password</h2></div>
  <div class="card-body">
    <div class="form-grid">
      <div class="field">
        <label for="current_password">Current password</label>
        <input class="input" id="current_password" name="current_password" type="password" required autocomplete="current-password" />
      </div>
      <div class="grid-2">
        <div class="field">
          <label for="new_password">New password</label>
          <input class="input" id="new_password" name="new_password" type="password" required minlength="10" autocomplete="new-password" />
          <span class="hint">At least 10 characters, with a letter and a number.</span>
        </div>
        <div class="field">
          <label for="confirm_password">Confirm new password</label>
          <input class="input" id="confirm_password" name="confirm_password" type="password" required minlength="10" autocomplete="new-password" />
        </div>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Update password</button>
      </div>
    </div>
  </div>
</form>

<?php require __DIR__ . '/partials/foot.php'; ?>
