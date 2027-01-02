<?php
require __DIR__ . '/includes/init.php';

const PER_PAGE = 12;
$text = input('q', 100, $_GET);
$genre = input('genre', 30, $_GET);
$genre = in_array($genre, GENRES, true) ? $genre : '';
$page = max(1, min(10000, get_id('page')));

$where = "w.status = 'published'";
$params = [];
// Every word must be in the title, the summary or the writer's name.
foreach (array_slice(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $word) {
    $like = '%' . addcslashes($word, '%_\\') . '%';
    $where .= ' AND (w.title LIKE ? OR w.summary LIKE ? OR u.pen_name LIKE ? OR u.username LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}
if ($genre) {
    $where .= ' AND w.genre = ?';
    $params[] = $genre;
}
$from = "FROM works w JOIN users u ON u.id = w.author_id WHERE $where";
$total = (int) q("SELECT COUNT(*) $from", $params)->fetchColumn();
$pages = max(1, (int) ceil($total / PER_PAGE));
$page = min($page, $pages);
$works = q("SELECT w.*, u.pen_name $from ORDER BY w.id DESC LIMIT " . PER_PAGE . ' OFFSET ' . (($page - 1) * PER_PAGE), $params)->fetchAll();
$link = fn(int $n) => 'search.php?' . http_build_query(array_filter(['q' => $text, 'genre' => $genre]) + ['page' => $n]);

page_start('Search', 'wide');
?>
<h1>Search</h1>
<form method="get" action="search.php" class="actions" role="search">
  <input class="field half" type="search" name="q" maxlength="100" value="<?= e($text) ?>" aria-label="Story name or author" placeholder="Story name or author">
  <select class="field pick" name="genre" aria-label="Category">
    <option value="">All categories</option>
    <?php foreach (GENRES as $g): ?><option<?= $genre === $g ? ' selected' : '' ?>><?= $g ?></option><?php endforeach; ?>
  </select>
  <button class="btn primary">Search</button>
</form>
<p class="muted"><?= $total ?> <?= $total === 1 ? 'result' : 'results' ?></p>
<?php foreach ($works as $w): ?>
  <div class="card listrow">
    <div aria-hidden="true" class="thumb <?= cover_class($w) ?>"><?= cover_img($w) ?></div>
    <div class="info"><strong><?= e($w['title']) ?></strong><span><?= e(ucfirst($w['type'])) ?> · <?= e($w['genre']) ?> · Author: <?= e($w['pen_name']) ?></span></div>
    <a class="pill primary" href="<?= e(work_url($w)) ?>">Read</a>
  </div>
<?php endforeach; ?>
<?php if ($pages > 1): ?>
  <nav class="actions" aria-label="Pages">
    <?php if ($page > 1): ?><a class="pill" href="<?= e($link($page - 1)) ?>">Previous page</a><?php endif; ?>
    <span class="muted">Page <?= $page ?> of <?= $pages ?></span>
    <?php if ($page < $pages): ?><a class="pill" href="<?= e($link($page + 1)) ?>">Next page</a><?php endif; ?>
  </nav>
<?php endif;
page_end();
