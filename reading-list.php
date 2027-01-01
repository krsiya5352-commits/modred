<?php
require __DIR__ . '/includes/init.php';

$u = require_login();
$works = q("SELECT w.*, u.pen_name FROM reading_list r JOIN works w ON w.id = r.work_id JOIN users u ON u.id = w.author_id
            WHERE r.user_id = ? AND (w.status = 'published' OR (w.author_id = r.user_id AND w.status = 'draft')) ORDER BY r.added_at DESC, w.id DESC", [$u['id']])->fetchAll();

page_start('Reading list', 'wide');
?>
<h1>Reading list</h1>
<p class="muted">Stories you saved to read later.</p>
<?php foreach ($works as $w): ?>
  <div class="card listrow">
    <div aria-hidden="true" class="thumb <?= cover_class($w) ?>"><?= cover_img($w) ?></div>
    <div class="info"><strong><?= e($w['title']) ?></strong><span><?= e(ucfirst($w['type'])) ?> · Author: <?= e($w['pen_name']) ?></span></div>
    <a class="pill primary" href="<?= e(work_url($w)) ?>">Read</a>
    <form method="post" action="action.php"><?= csrf_field() ?><input type="hidden" name="do" value="save"><input type="hidden" name="work" value="<?= (int) $w['id'] ?>"><input type="hidden" name="back" value="reading-list.php">
      <button class="pill">Remove</button></form>
  </div>
<?php endforeach; ?>
<?php if (!$works): ?><p>Your reading list is empty. <a href="index.php">Find a story</a></p><?php endif;
page_end();
