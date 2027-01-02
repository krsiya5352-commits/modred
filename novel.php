<?php
require __DIR__ . '/includes/init.php';

$w = q("SELECT w.*, u.pen_name FROM works w JOIN users u ON u.id = w.author_id WHERE w.id = ? AND w.type = 'novel' AND w.status <> 'removed'", [get_id('id')])->fetch();
$uid = user()['id'] ?? 0;
$mine = $w && $uid === (int) $w['author_id'];
if (!$w || (!$mine && $w['status'] !== 'published')) {
    fail(404, 'This novel was not found.');
}
$chapters = q("SELECT * FROM chapters WHERE work_id = ? AND (status = 'published' OR (status = 'draft' AND ?)) ORDER BY number", [$w['id'], (int) $mine])->fetchAll();
$following = (bool) q('SELECT 1 FROM follows WHERE follower_id = ? AND writer_id = ?', [$uid, $w['author_id']])->fetch();

page_start($w['title'], 'medium');
?>
<div class="stack14">
  <?php if ($w['cover']): ?><img class="novelcover" src="uploads/covers/<?= e($w['cover']) ?>" alt=""><?php endif; ?>
  <h1><?= e($w['title']) ?></h1>
  <p class="muted">by <a href="writer.php?id=<?= (int) $w['author_id'] ?>"><?= e($w['pen_name']) ?></a> · Ongoing</p>
  <?php if ($w['summary'] !== ''): ?><p><?= e($w['summary']) ?></p><?php endif; ?>
  <div class="actions">
    <?php if ($chapters): ?><a class="btn primary" href="read.php?chapter=<?= (int) $chapters[0]['id'] ?>">Read chapter <?= (int) $chapters[0]['number'] ?></a><?php endif; ?>
    <?php if ($mine): ?><a class="btn" href="write.php?work=<?= (int) $w['id'] ?>">+ Add next chapter</a><?php endif; ?>
    <?php if (!$mine): ?>
      <form method="post" action="action.php"><?= csrf_field() ?><input type="hidden" name="do" value="follow"><input type="hidden" name="writer" value="<?= (int) $w['author_id'] ?>"><input type="hidden" name="back" value="novel.php?id=<?= (int) $w['id'] ?>">
        <button class="btn"><?= $following ? 'Following' : 'Follow novel' ?></button></form>
    <?php endif; ?>
  </div>
</div>
<h2>Chapters</h2>
<div class="stack10">
  <?php foreach ($chapters as $c): ?>
    <div class="card chapter">
      <a href="read.php?chapter=<?= (int) $c['id'] ?>">Chapter <?= (int) $c['number'] ?>: <?= e($c['title']) ?></a>
      <?php if ($mine): ?><a href="write.php?chapter=<?= (int) $c['id'] ?>">Edit</a><?php endif; ?>
      <span class="muted"><?= $c['status'] === 'draft' ? 'Draft' : 'Read' ?></span>
    </div>
  <?php endforeach; ?>
</div>
<?php page_end();
