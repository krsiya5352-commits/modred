<?php
require __DIR__ . '/includes/init.php';

$genre = input('genre', 30, $_GET);
$genre = in_array($genre, GENRES, true) ? $genre : '';
$uid = user()['id'] ?? 0;

$base = "SELECT w.*, u.pen_name,
           EXISTS(SELECT 1 FROM reading_list r WHERE r.work_id = w.id AND r.user_id = ?) AS saved
         FROM works w JOIN users u ON u.id = w.author_id
         WHERE w.status = 'published'" . ($genre ? ' AND w.genre = ?' : '');
$params = $genre ? [$uid, $genre] : [$uid];

// Trending: most votes. Picked for you: followed writers first, then newest.
$trending = q("$base ORDER BY (SELECT COUNT(*) FROM votes v JOIN chapters c ON c.id = v.chapter_id WHERE c.work_id = w.id) DESC, w.id DESC LIMIT 12", $params)->fetchAll();
$picked = q("$base ORDER BY EXISTS(SELECT 1 FROM follows f WHERE f.writer_id = w.author_id AND f.follower_id = ?) DESC, w.id DESC LIMIT 12", [...$params, $uid])->fetchAll();

function cover_row(string $heading, array $works, string $back): void
{
    echo '<section class="stack16"><h2>' . e($heading) . '</h2><div class="row">';
    foreach ($works as $w) { ?>
      <div class="tile">
        <a href="<?= e(work_url($w)) ?>" class="cover <?= cover_class($w) ?>"><?= cover_img($w) ?><span><?= e($w['title']) ?></span></a>
        <a class="author" href="writer.php?id=<?= (int) $w['author_id'] ?>"><?= icon('author', 14) ?>Author: <?= e($w['pen_name']) ?></a>
        <div class="tile-foot">
          <span class="tag"><?= e($w['genre']) ?></span>
          <form method="post" action="action.php"><?= csrf_field() ?>
            <input type="hidden" name="do" value="save"><input type="hidden" name="work" value="<?= (int) $w['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="iconbtn" aria-pressed="<?= $w['saved'] ? 'true' : 'false' ?>" aria-label="<?= $w['saved'] ? 'In reading list' : 'Add to reading list' ?>"><?= icon('bookmark', 18, (bool) $w['saved']) ?></button>
          </form>
        </div>
      </div>
    <?php }
    echo '</div></section>';
}

$back = 'index.php' . ($genre ? '?genre=' . $genre : '');
page_start('Home', 'home');
?>
<section class="hero">
  <div>
    <h1>Read stories. Write your own.</h1>
    <p>Publish stories, articles and novels, and talk about them in the comments.</p>
    <div class="actions">
      <a href="write.php" class="btn primary">Start writing</a>
      <a href="<?= $trending ? e(work_url($trending[0])) : '#stories' ?>" class="btn plain">Start reading</a>
    </div>
  </div>
</section>
<nav aria-label="Genres" class="genres" id="stories">
  <?php foreach (GENRES as $g): if ($g === 'Other') continue; ?>
    <a class="chip<?= $genre === $g ? ' on' : '' ?>" href="<?= $genre === $g ? 'index.php' : 'index.php?genre=' . e($g) ?>"<?= $genre === $g ? ' aria-current="true"' : '' ?>><?= e($g) ?></a>
  <?php endforeach; ?>
</nav>
<?php
if ($trending) {
    cover_row('Trending stories', $trending, $back);
    cover_row('Picked for you', $picked, $back);
    echo '<p><a href="search.php' . ($genre ? '?genre=' . e($genre) : '') . '">See all stories</a></p>';
} else {
    echo '<p>No stories here yet. <a href="write.php">Write the first one</a></p>';
}
page_end();
