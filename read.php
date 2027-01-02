<?php
require __DIR__ . '/includes/init.php';

$id = get_id('chapter');
if (!$id && ($workId = get_id('work'))) {
    $uid = user()['id'] ?? 0;
    $id = (int) q("SELECT c.id FROM chapters c JOIN works w ON w.id = c.work_id WHERE c.work_id = ? AND (c.status = 'published' OR w.author_id = ?) ORDER BY c.number LIMIT 1", [$workId, $uid])->fetchColumn();
}
$c = visible_chapter($id) ?? fail(404, 'This story was not found.');
$u = user();
$uid = $u['id'] ?? 0;
$mine = $uid === (int) $c['author_id'];
$live = $c['status'] === 'published';
$back = 'read.php?chapter=' . $id;
$show = get_id('show');

$parts = q("SELECT id, number, title FROM chapters WHERE work_id = ? AND (status = 'published' OR (status = 'draft' AND ?)) ORDER BY number", [$c['work_id'], (int) $mine])->fetchAll();
$next = null;
foreach ($parts as $p) {
    if ($p['number'] > $c['number']) {
        $next = $p;
        break;
    }
}
$paras = q('SELECT id, text FROM paragraphs WHERE chapter_id = ? ORDER BY position', [$id])->fetchAll();
$lineComments = [];
$inline = [];
$gapComments = [];
$threads = [];
$replies = [];
$texts = array_column($paras, 'text', 'id');
foreach (q('SELECT m.*, u.pen_name, u.photo FROM comments m JOIN users u ON u.id = m.user_id WHERE m.chapter_id = ? AND m.hidden = 0 ORDER BY m.id', [$id]) as $m) {
    $pid = $m['paragraph_id'];
    if ($m['parent_id']) {
        $replies[$m['parent_id']][] = $m;
    } elseif ($pid && $m['is_gap']) {
        $gapComments[$pid][] = $m;
    } elseif ($pid && $m['quote'] !== null && isset($texts[$pid]) && valid_quote($m['quote'], $texts[$pid]) !== null) {
        $inline[$pid][$m['quote_nth'] . ':' . $m['quote']][] = $m;
    } elseif ($pid) {
        $lineComments[$pid][] = $m;
    } else {
        $threads[] = $m;
    }
}
$voted = (bool) q('SELECT 1 FROM votes WHERE user_id = ? AND chapter_id = ?', [$uid, $id])->fetch();
$votes = (int) q('SELECT COUNT(*) FROM votes WHERE chapter_id = ?', [$id])->fetchColumn();
$saved = (bool) q('SELECT 1 FROM reading_list WHERE user_id = ? AND work_id = ?', [$uid, $c['work_id']])->fetch();

function hidden_fields(string $do, array $fields): string
{
    $h = csrf_field() . '<input type="hidden" name="do" value="' . e($do) . '">';
    foreach ($fields as $k => $v) {
        $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    return $h;
}

function report_form(string $type, int $target, string $back): string
{
    return '<details class="report"><summary class="btn">Report</summary><form method="post" action="action.php">'
        . hidden_fields('report', ['type' => $type, 'target' => $target, 'back' => $back])
        . '<input class="field" name="reason" maxlength="500" required aria-label="What is wrong?" placeholder="What is wrong?"><button class="btn primary">Send report</button></form></details>';
}

/** Reply and report, under one comment. */
function comment_actions(int $mid, array $ctx): void
{
    if (!$ctx['user'] || !$ctx['live']) {
        return;
    } ?>
      <div class="actions tools">
        <?php if ($ctx['verified']): ?><details class="report"><summary>Reply</summary>
          <form method="post" action="action.php"><?= hidden_fields('comment', ['chapter' => $ctx['chapter'], 'parent' => $mid]) ?>
            <input class="field" name="text" maxlength="1000" required aria-label="Your reply" placeholder="Your reply"><button class="btn primary">Post reply</button>
          </form>
        </details><?php endif; ?>
        <?= report_form('comment', $mid, $ctx['back'] . '&show=' . $mid) ?>
      </div>
<?php }

/** True if the comment to show (or a reply to it) is in this list. */
function holds(array $list, array $replies, int $show): bool
{
    foreach ($list as $m) {
        if ((int) $m['id'] === $show || in_array($show, array_map('intval', array_column($replies[$m['id']] ?? [], 'id')), true)) {
            return true;
        }
    }
    return false;
}

function count_all(array $list, array $replies): int
{
    $n = count($list);
    foreach ($list as $m) {
        $n += count($replies[$m['id']] ?? []);
    }
    return $n;
}

/** A small box with comments. $fields is null when it only shows comments and replies. */
function comment_box(string $boxId, bool $open, array $list, array $ctx, ?array $fields, string $label = '', string $extra = '', string $class = ''): void
{ ?>
      <div class="linebox<?= $class ? ' ' . $class : '' ?>" id="<?= e($boxId) ?>"<?= $extra ?><?= $open ? '' : ' hidden' ?>>
        <?php foreach ($list as $m): $mid = (int) $m['id']; ?>
          <div id="m-<?= $mid ?>"><strong class="who"><?= avatar($m['pen_name'], $m['photo']) ?><?= e($m['pen_name']) ?></strong><?php if ($m['is_gap'] && $m['quote'] !== null): ?><em class="quoted"><?= e($m['quote']) ?></em><?php endif; ?><span><?= nl2br(e($m['text'])) ?></span>
            <?php comment_actions($mid, $ctx); ?></div>
          <?php foreach ($ctx['replies'][$mid] ?? [] as $r): ?>
            <div class="reply" id="m-<?= (int) $r['id'] ?>"><strong class="who"><?= avatar($r['pen_name'], $r['photo']) ?><?= e($r['pen_name']) ?></strong><span><?= nl2br(e($r['text'])) ?></span>
              <?php if ($ctx['user'] && $ctx['live']): ?><div class="actions tools"><?= report_form('comment', (int) $r['id'], $ctx['back'] . '&show=' . (int) $r['id']) ?></div><?php endif; ?></div>
          <?php endforeach; ?>
        <?php endforeach; ?>
        <?php if (!$ctx['live']): ?><span class="muted">Comments open after publishing.</span>
        <?php elseif (!$ctx['user']): ?><a href="login.php">Log in to <?= $fields ? 'comment' : 'reply' ?></a>
        <?php elseif (!$ctx['verified']): ?><a href="verify.php">Verify your email to comment</a>
        <?php elseif ($fields): ?>
          <form method="post" action="action.php" class="stack10 newcomment"><?= hidden_fields('comment', $fields) ?>
            <input type="hidden" name="quote"><input type="hidden" name="nth">
            <div class="picked" hidden><em class="quoted"></em><button type="button" class="btn" data-unpick>Remove selection</button></div>
            <input class="field" name="text" maxlength="1000" required aria-label="<?= e($label) ?>" placeholder="<?= e($label) ?>">
            <button class="btn primary">Post</button>
          </form>
        <?php endif; ?>
      </div>
<?php }

$canWrite = $u && verified($u);
$ctx = ['verified' => $canWrite, 'user' => (bool) $u, 'live' => $live, 'chapter' => $id, 'back' => $back, 'replies' => $replies];

page_start($c['title'], 'reading');
?>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@400&family=Lora:wght@400;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
<div class="storybar">
  <div aria-hidden="true" class="mini <?= cover_class(['id' => $c['work_id']]) ?>"><?= cover_img($c) ?></div>
  <div class="storyname"><strong><?= e($c['work_title']) ?></strong><span>by <a href="writer.php?id=<?= (int) $c['author_id'] ?>"><?= e($c['pen_name']) ?></a></span></div>
  <form method="get" action="read.php" class="parts">
    <label for="part">Part</label>
    <select id="part" name="chapter" data-autosubmit>
      <?php foreach ($parts as $p): ?>
        <option value="<?= (int) $p['id'] ?>"<?= (int) $p['id'] === $id ? ' selected' : '' ?>><?= (int) $p['number'] ?>. <?= e($p['title']) ?></option>
      <?php endforeach; ?>
    </select>
    <noscript><button class="btn">Go</button></noscript>
  </form>
  <?php if ($live): ?>
  <form method="post" action="action.php"><?= hidden_fields('vote', ['chapter' => $id, 'back' => $back]) ?>
    <button class="pill primary" aria-pressed="<?= $voted ? 'true' : 'false' ?>"><?= icon('star', 18, $voted) ?><span><?= $voted ? 'Voted' : 'Vote' ?><?= $votes ? ' · ' . $votes : '' ?></span></button>
  </form>
  <?php endif; ?>
</div>

<details class="report settings">
  <summary class="btn">Aa · Reading settings</summary>
  <div class="card settingsgrid">
    <label>Font style<select class="field" data-setting="font">
      <option value="fraunces">Fraunces</option><option value="lora">Lora</option><option value="merri">Merriweather</option>
      <option value="georgia">Georgia</option><option value="inter">Inter (plain)</option><option value="verdana">Verdana (easy to read)</option><option value="mono">Typewriter</option></select></label>
    <label>Text size<input type="range" min="15" max="30" step="1" data-setting="size"></label>
    <label>Line space<select class="field" data-setting="line"><option value="1.4">Small</option><option value="1.7">Normal</option><option value="2.1">Large</option></select></label>
    <label>Page width<select class="field" data-setting="width"><option value="620px">Narrow</option><option value="760px">Normal</option><option value="980px">Wide</option></select></label>
    <label>Background<select class="field" data-setting="theme"><option value="light">Light</option><option value="sepia">Sepia</option><option value="dark">Dark</option></select></label>
    <label>Text position<select class="field" data-setting="align"><option value="left">Left</option><option value="justify">Justified</option><option value="center">Center</option></select></label>
    <button type="button" class="btn" data-reset>Reset</button>
  </div>
</details>

<div class="chaptertitle">
  <h1><?= e($c['title']) ?></h1>
  <span>Part <?= (int) $c['number'] ?> · <?= e($c['genre']) ?><?= $live ? '' : ' · Draft (only you can see it)' ?></span>
</div>

<div class="stack18">
  <p class="hint">Select words to comment on them. You can also press “+ comment here” between paragraphs, or the small bubble after a paragraph.</p>
  <?php foreach ($paras as $index => $p):
      $pid = (int) $p['id'];
      $list = $lineComments[$pid] ?? [];
      $count = count_all($list, $replies);
      [$class, $html] = format_paragraph($p['text']);
      $isOpen = $show && holds($list, $replies, $show);
      $between = $gapComments[$pid] ?? [];
      $gapCount = count_all($between, $replies);
      $gapOpen = $show && holds($between, $replies, $show); ?>
    <div class="para<?= $isOpen ? ' open' : '' ?>" id="p-<?= $pid ?>">
      <?php ob_start(); ?><button type="button" class="bubble" data-toggle="box-<?= $pid ?>" aria-expanded="<?= $isOpen ? 'true' : 'false' ?>" aria-label="<?= $count === 1 ? '1 comment' : $count . ' comments' ?> on this paragraph"><?= icon('bubble', 14) ?><span><?= $count ?></span></button><?php
        // Keep the bubble on the same line as the last word.
        $bubble = ob_get_clean();
        $joined = preg_replace_callback('/[^\s<>]{1,30}$/u', fn($m) => '<span class="tail">' . $m[0] . $bubble . '</span>', $html, 1, $found); ?>
      <p class="<?= $class ?>"><?= $found ? $joined : $html . $bubble ?></p>
      <?php comment_box("box-$pid", $isOpen, $list, $ctx, ['chapter' => $id, 'paragraph' => $pid], 'Comment on this paragraph');
      $n = 0;
      foreach ($inline[$pid] ?? [] as $group) {
          comment_box('q-' . $pid . '-' . $n++, (bool) ($show && holds($group, $replies, $show)), $group, $ctx, null, '',
              ' data-quote="' . e($group[0]['quote']) . '" data-nth="' . (int) $group[0]['quote_nth'] . '" data-count="' . count_all($group, $replies) . '"', 'inline');
      }
      if ($live) {
          comment_box("new-$pid", false, [], $ctx, ['chapter' => $id, 'paragraph' => $pid], 'Comment on these words', ' data-new', 'inline');
      } ?>
    </div>
    <?php if ($live && ($index < count($paras) - 1 || $between)): ?>
    <div class="gap<?= $gapOpen ? ' open' : '' ?><?= $gapCount ? ' used' : '' ?>" id="g-<?= $pid ?>">
      <button type="button" class="gapbtn" data-toggle="gbox-<?= $pid ?>" aria-expanded="<?= $gapOpen ? 'true' : 'false' ?>" aria-label="Comment between these paragraphs, <?= $gapCount ?> so far"><span aria-hidden="true"><?= $gapCount ? icon('bubble', 14) . ' ' . $gapCount : '+ comment here' ?></span></button>
      <?php comment_box("gbox-$pid", $gapOpen, $between, $ctx, ['chapter' => $id, 'paragraph' => $pid, 'gap' => 1], 'Comment between the paragraphs'); ?>
    </div>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
<?php if ($live): ?><template id="markicon"><?= icon('bubble', 14) ?></template><?php endif; ?>

<?php if ($live): ?><button type="button" class="selectbtn" data-select-comment<?= $u ? '' : ' data-login' ?> hidden><?= $u ? 'Comment on selected words' : 'Log in to comment' ?></button><?php endif; ?>

<div class="storyactions">
  <form method="post" action="action.php"><?= hidden_fields('save', ['work' => $c['work_id'], 'back' => $back]) ?>
    <button class="pill" aria-pressed="<?= $saved ? 'true' : 'false' ?>"><?= icon('bookmark', 18, $saved) ?><?= $saved ? 'In reading list' : 'Add to reading list' ?></button>
  </form>
  <button type="button" class="pill" data-share><?= icon('share') ?><span>Share</span></button>
  <?php if ($live && !$mine) echo report_form('chapter', $id, $back); ?>
  <?php if ($mine): ?><a class="pill" href="write.php?chapter=<?= $id ?>">Edit</a><?php endif; ?>
  <?php if ($mine && $c['type'] !== 'article'): ?><a class="pill primary" href="write.php?work=<?= (int) $c['work_id'] ?>">+ Add next chapter</a><?php endif; ?>
</div>

<?php if ($next): ?><a class="next" href="read.php?chapter=<?= (int) $next['id'] ?>">Continue to next part</a><?php endif; ?>

<?php if ($live): ?>
<h2 id="comments">Comments</h2>
<?php if ($canWrite): ?>
  <form method="post" action="action.php" class="stack8"><?= hidden_fields('comment', ['chapter' => $id]) ?>
    <label for="c">Write a comment</label>
    <textarea id="c" name="text" class="field" rows="3" maxlength="1000" required placeholder="What did you think?"></textarea>
    <div><button class="btn primary">Post comment</button></div>
  </form>
<?php elseif ($u): ?><p><a href="verify.php">Verify your email</a> to write a comment.</p>
<?php else: ?><p><a href="login.php">Log in</a> to write a comment.</p><?php endif; ?>

<?php foreach (array_reverse($threads) as $m): $mid = (int) $m['id']; ?>
  <div class="card comment" id="m-<?= $mid ?>">
    <strong class="who"><?= avatar($m['pen_name'], $m['photo']) ?><?= e($m['pen_name']) ?></strong>
    <p><?= nl2br(e($m['text'])) ?></p>
    <?php foreach ($replies[$mid] ?? [] as $r): ?>
      <div class="reply"><strong class="who"><?= avatar($r['pen_name'], $r['photo']) ?><?= e($r['pen_name']) ?></strong><p><?= nl2br(e($r['text'])) ?></p></div>
    <?php endforeach; ?>
    <?php if ($u): ?>
      <div class="actions">
        <?php if ($canWrite): ?><details class="report"><summary class="btn">Reply</summary>
          <form method="post" action="action.php"><?= hidden_fields('comment', ['chapter' => $id, 'parent' => $mid]) ?>
            <input class="field" name="text" maxlength="1000" required aria-label="Your reply" placeholder="Your reply"><button class="btn primary">Post reply</button>
          </form>
        </details><?php endif; ?>
        <?= report_form('comment', $mid, $back) ?>
      </div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php endif;
page_end();
