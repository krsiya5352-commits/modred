<?php
require __DIR__ . '/includes/init.php';

$id = get_id('id') ?: (int) require_login()['id'];
$writer = q('SELECT id, username, pen_name, bio, photo FROM users WHERE id = ?', [$id])->fetch() ?: fail(404, 'This writer was not found.');
$uid = user()['id'] ?? 0;
$mine = $uid === (int) $writer['id'];
$error = null;

if (is_post()) {
    check_csrf();
    if (!$mine) {
        fail(403, 'You can only change your own profile.');
    }
    $name = input('pen_name', 60);
    $bio = input('bio', 500);
    $photo = $name !== '' ? save_image('photo', 'profiles', $error) : null;
    if ($name === '') {
        $error = 'Please enter a name.';
    }
    if (!$error) {
        q('UPDATE users SET pen_name = ?, bio = ?, photo = COALESCE(?, photo) WHERE id = ?', [$name, $bio, $photo, $uid]);
        if ($photo) {
            delete_image($writer['photo'], 'profiles');
        }
        flash('Profile saved.');
        redirect('writer.php');
    }
}

$published = q("SELECT * FROM works WHERE author_id = ? AND status = 'published' ORDER BY id DESC", [$id])->fetchAll();
$drafts = $mine ? q("SELECT c.id, c.title, c.number, w.title AS work_title, w.type FROM chapters c JOIN works w ON w.id = c.work_id
                     WHERE w.author_id = ? AND c.status = 'draft' AND w.status <> 'removed' ORDER BY c.id DESC", [$id])->fetchAll() : [];
$following = (bool) q('SELECT 1 FROM follows WHERE follower_id = ? AND writer_id = ?', [$uid, $id])->fetch();
$followers = (int) q('SELECT COUNT(*) FROM follows WHERE writer_id = ?', [$id])->fetchColumn();

page_start($writer['pen_name'], 'wide');
?>
<div class="card stack14">
  <?= avatar($writer['pen_name'], $writer['photo'], 'large') ?>
  <?php if ($mine): ?>
    <form method="post" enctype="multipart/form-data" class="stack8"><?= csrf_field() ?>
      <input type="hidden" name="pen_name" value="<?= e($writer['pen_name']) ?>"><input type="hidden" name="bio" value="<?= e($writer['bio']) ?>">
      <label class="btn photobtn"><?= $writer['photo'] ? 'Change photo' : 'Add photo' ?><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-send-on-pick></label>
      <noscript><button class="btn">Save photo</button></noscript>
    </form>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <?php endif; ?>
  <h1><?= e($writer['pen_name']) ?></h1>
  <?php if ($writer['username'] !== null): ?><p class="muted small">@<?= e($writer['username']) ?></p><?php endif; ?>
  <?php if ($mine && !verified(user())): ?><p class="flash">Your email is not verified. <a href="verify.php">Verify now</a></p><?php endif; ?>
  <p class="muted"><?= nl2br(e($writer['bio'])) ?></p>
  <p class="muted small"><?= $followers ?> <?= $followers === 1 ? 'follower' : 'followers' ?></p>
  <div class="actions">
    <?php if ($mine): ?>
      <a class="btn" href="write.php">Write new</a>
      <details class="report"<?= $error ? ' open' : '' ?>><summary class="btn">Edit profile</summary>
        <form method="post" enctype="multipart/form-data" class="stack10"><?= csrf_field() ?>
          <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
          <label for="pn">Name</label><input class="field" id="pn" name="pen_name" maxlength="60" required value="<?= e($writer['pen_name']) ?>">
          <label for="bio">About you</label><textarea class="field" id="bio" name="bio" rows="3" maxlength="500"><?= e($writer['bio']) ?></textarea>
          <label for="photo">Photo (JPG, PNG or WebP, up to 2 MB)</label><input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
          <button class="btn primary">Save profile</button>
        </form>
      </details>
    <?php else: ?>
      <form method="post" action="action.php"><?= csrf_field() ?><input type="hidden" name="do" value="follow"><input type="hidden" name="writer" value="<?= $id ?>"><input type="hidden" name="back" value="writer.php?id=<?= $id ?>">
        <button class="btn primary"><?= $following ? 'Following' : 'Follow' ?></button></form>
    <?php endif; ?>
  </div>
</div>
<h2>Published work</h2>
<div class="grid">
  <?php foreach ($published as $w): ?>
    <div class="card work">
      <span class="label"><?= e(strtoupper($w['type'])) ?></span>
      <a class="worktitle" href="<?= e(work_url($w)) ?>"><?= e($w['title']) ?></a>
      <p class="muted small">by <?= e($writer['pen_name']) ?></p>
      <?php if ($mine):
          $own = q("SELECT id, number FROM chapters WHERE work_id = ? AND status <> 'removed' ORDER BY number", [$w['id']])->fetchAll(); ?>
        <div class="partlist">
          <?php foreach ($own as $part): ?><a href="write.php?chapter=<?= (int) $part['id'] ?>">Edit<?= count($own) > 1 ? ' part ' . (int) $part['number'] : '' ?></a><?php endforeach; ?>
        </div>
        <?php if ($w['type'] !== 'article'): ?><a class="btn" href="write.php?work=<?= (int) $w['id'] ?>">+ Add next chapter</a><?php endif; ?>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$published): ?><p class="muted">Nothing published yet.</p><?php endif; ?>
</div>
<?php if ($mine): ?>
<h2>Drafts (only you see these)</h2>
<div class="grid">
  <?php foreach ($drafts as $d): ?>
    <div class="card work">
      <span class="label">DRAFT</span>
      <a class="worktitle" href="write.php?chapter=<?= (int) $d['id'] ?>"><?= e($d['title']) ?></a>
      <p class="muted small"><?= $d['type'] === 'novel' || $d['number'] > 1 ? e($d['work_title']) . ', part ' . (int) $d['number'] : e(ucfirst($d['type'])) ?></p>
    </div>
  <?php endforeach; ?>
  <?php if (!$drafts): ?><p class="muted">No drafts.</p><?php endif; ?>
</div>
<?php endif;
page_end();
