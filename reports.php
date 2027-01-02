<?php
// For the site owner only: see reports and act on them.
require __DIR__ . '/includes/init.php';

$u = require_login();
if ($u['role'] !== 'admin') {
    fail(404, 'This page was not found.');
}
if (is_post()) {
    check_csrf();
    $r = q("SELECT * FROM reports WHERE id = ? AND status = 'open'", [(int) input('report', 10)])->fetch();
    if ($r) {
        $act = input('act', 10);
        if ($act === 'remove') {
            if ($r['target_type'] === 'comment') {
                q('UPDATE comments SET hidden = 1 WHERE id = ?', [$r['target_id']]);
            } elseif ($work = q('SELECT work_id FROM chapters WHERE id = ?', [$r['target_id']])->fetchColumn()) {
                q("UPDATE chapters SET status = 'removed' WHERE id = ?", [$r['target_id']]);
                refresh_work_status((int) $work);
            }
            q("UPDATE reports SET status = 'closed' WHERE target_type = ? AND target_id = ?", [$r['target_type'], $r['target_id']]);
            flash('Removed.');
        } elseif ($act === 'keep') {
            q("UPDATE reports SET status = 'closed' WHERE id = ?", [$r['id']]);
            flash('Report closed.');
        }
    }
    redirect('reports.php');
}
$reports = q("SELECT r.*, u.pen_name, m.text AS comment_text, m.chapter_id AS comment_chapter, c.title AS chapter_title
              FROM reports r JOIN users u ON u.id = r.reporter_id
              LEFT JOIN comments m ON r.target_type = 'comment' AND m.id = r.target_id
              LEFT JOIN chapters c ON c.id = IF(r.target_type = 'chapter', r.target_id, m.chapter_id)
              WHERE r.status = 'open' ORDER BY r.id")->fetchAll();

page_start('Reports', 'medium');
?>
<h1>Reports</h1>
<?php foreach ($reports as $r): $cid = (int) ($r['target_type'] === 'chapter' ? $r['target_id'] : $r['comment_chapter']); ?>
  <div class="card stack10">
    <span class="label"><?= e(strtoupper($r['target_type'])) ?> · reported by <?= e($r['pen_name']) ?></span>
    <strong><?= e($r['chapter_title'] ?? 'Already deleted') ?></strong>
    <?php if ($r['comment_text'] !== null): ?><p><?= nl2br(e($r['comment_text'])) ?></p><?php endif; ?>
    <p class="muted">Reason: <?= e($r['reason']) ?></p>
    <div class="actions">
      <a href="read.php?chapter=<?= $cid ?><?= $r['target_type'] === 'comment' ? '&amp;show=' . (int) $r['target_id'] : '' ?>">Open</a>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="report" value="<?= (int) $r['id'] ?>"><button class="btn primary" name="act" value="remove">Remove <?= e($r['target_type']) ?></button> <button class="btn" name="act" value="keep">Keep it</button></form>
    </div>
  </div>
<?php endforeach; ?>
<?php if (!$reports): ?><p class="muted">No open reports.</p><?php endif;
page_end();
