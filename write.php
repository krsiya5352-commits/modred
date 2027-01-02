<?php
require __DIR__ . '/includes/init.php';

$u = require_login();
$uid = (int) $u['id'];
$TYPES = ['story' => 'Story', 'article' => 'Article', 'novel' => 'Novel chapter'];

// Editing: the chapter must belong to this writer.
$chapter = null;
if ($cid = get_id('chapter')) {
    $chapter = q('SELECT c.*, w.type, w.title AS work_title, w.summary, w.genre, w.cover, w.status AS work_status, w.author_id
                  FROM chapters c JOIN works w ON w.id = c.work_id WHERE c.id = ?', [$cid])->fetch();
    if (!$chapter || (int) $chapter['author_id'] !== $uid) {
        fail(404, 'This writing was not found.');
    }
    if ($chapter['status'] === 'removed' || $chapter['work_status'] === 'removed') {
        fail(403, 'This writing was removed and cannot be changed.');
    }
}
// Continuing: a new part for a story or novel of this writer.
$adding = null;
if (!$chapter && ($wid = get_id('work'))) {
    $adding = q("SELECT w.*, (SELECT COALESCE(MAX(number), 0) + 1 FROM chapters WHERE work_id = w.id) AS next_part
                 FROM works w WHERE w.id = ? AND w.author_id = ? AND w.type <> 'article' AND w.status <> 'removed'", [$wid, $uid])->fetch()
        ?: fail(404, 'This writing was not found.');
}
$parts = $chapter ? (int) q('SELECT COUNT(*) FROM chapters WHERE work_id = ?', [$chapter['work_id']])->fetchColumn() : 0;
// A story with several parts has its own name, apart from the part titles.
$named = $chapter && $chapter['type'] === 'story' && $parts > 1;
$novels = q("SELECT id, title FROM works WHERE author_id = ? AND type = 'novel' AND status <> 'removed' ORDER BY title", [$uid])->fetchAll();

$form = [
    'type' => $chapter['type'] ?? 'story',
    'title' => $chapter['title'] ?? '',
    'genre' => $chapter['genre'] ?? 'Romance',
    'novel' => $chapter ? (int) $chapter['work_id'] : 0,
    'novel_title' => '',
    'summary' => $chapter['summary'] ?? '',
    'body' => $chapter ? implode("\n\n", q('SELECT text FROM paragraphs WHERE chapter_id = ? ORDER BY position', [$chapter['id']])->fetchAll(PDO::FETCH_COLUMN)) : '',
    'story_title' => $chapter['work_title'] ?? '',
    'own' => false,
];
if ($adding) {
    $form = ['type' => $adding['type'], 'genre' => $adding['genre'], 'summary' => $adding['summary']] + $form;
}
$error = null;

if (is_post()) {
    check_csrf();
    $publish = input('action', 10) === 'publish';
    if (!$chapter && !$adding) {
        $type = input('type', 10);
        $form['type'] = isset($TYPES[$type]) ? $type : 'story';
        $form['novel'] = (int) input('novel', 10);
        $form['novel_title'] = input('novel_title', 150);
    }
    $form['title'] = input('title', 150);
    $form['genre'] = in_array(input('genre', 30), GENRES, true) ? input('genre', 30) : 'Other';
    $form['summary'] = input('summary', 500);
    $form['body'] = input('body', 200001);
    $form['story_title'] = input('story_title', 150);
    $form['own'] = input('own', 3) === 'yes';

    $isNovel = $form['type'] === 'novel';
    $existingNovel = $adding ? (int) $adding['id'] : null;
    if (!$chapter && !$adding && $isNovel && $form['novel']) {
        foreach ($novels as $n) {
            if ((int) $n['id'] === $form['novel']) {
                $existingNovel = $form['novel'];
            }
        }
    }
    $paras = split_paragraphs($form['body']);
    if ($form['title'] === '') {
        $error = 'Please give your work a title.';
    } elseif ($named && $form['story_title'] === '') {
        $error = 'Please give your story a name.';
    } elseif (!$chapter && $isNovel && !$existingNovel && $form['novel_title'] === '') {
        $error = 'Please give your new novel a name.';
    } elseif (mb_strlen($form['body']) > 200000) {
        $error = 'This text is too long. Please split it into parts.';
    } elseif (array_filter($paras, fn($p) => strlen($p) > 60000)) {
        $error = 'One paragraph is too long. Add empty lines to split it.';
    } elseif ($publish && !verified($u)) {
        $error = 'Please verify your email before you publish. You can save a draft now.';
    } elseif ($publish && !$paras) {
        $error = 'Write something before you publish.';
    } elseif ($publish && !$form['own']) {
        $error = 'Please confirm that this is your own work.';
    } elseif ($publish && (!$chapter || $chapter['status'] !== 'published') && too_many("publish:$uid", 10, 3600)) {
        $error = 'You published a lot just now. Please try again later.';
    }
    $cover = $error ? null : save_image('cover', 'covers', $error);

    if (!$error) {
        db()->beginTransaction();
        $status = $publish ? 'published' : 'draft';
        $oldCover = null;
        if ($chapter) {
            $workId = (int) $chapter['work_id'];
            $chapterId = (int) $chapter['id'];
        } elseif ($existingNovel) {
            $workId = $existingNovel;
        } else {
            q('INSERT INTO works (author_id, type, title, summary, genre) VALUES (?, ?, ?, ?, ?)',
                [$uid, $form['type'], $isNovel ? $form['novel_title'] : $form['title'], $form['summary'], $form['genre']]);
            $workId = (int) db()->lastInsertId();
        }
        // A new chapter of an existing novel does not change the novel's details.
        if (!$existingNovel) {
            $oldCover = $cover ? q('SELECT cover FROM works WHERE id = ?', [$workId])->fetchColumn() : null;
            q('UPDATE works SET genre = ?, summary = ?, cover = COALESCE(?, cover) WHERE id = ?', [$form['genre'], $form['summary'], $cover, $workId]);
            if (!$isNovel) {
                q('UPDATE works SET title = ? WHERE id = ?', [$named ? $form['story_title'] : $form['title'], $workId]);
            }
        } elseif ($cover) {
            delete_image($cover, 'covers');
        }
        if (!$chapter) {
            // Lock the work so two tabs cannot take the same chapter number.
            q('SELECT id FROM works WHERE id = ? FOR UPDATE', [$workId]);
            $number = (int) q('SELECT COALESCE(MAX(number), 0) + 1 FROM chapters WHERE work_id = ?', [$workId])->fetchColumn();
            q('INSERT INTO chapters (work_id, number, title) VALUES (?, ?, ?)', [$workId, $number, $form['title']]);
            $chapterId = (int) db()->lastInsertId();
        }
        q("UPDATE chapters SET title = ?, status = ?, published_at = IF(? = 'published', COALESCE(published_at, NOW()), published_at) WHERE id = ?",
            [$form['title'], $status, $status, $chapterId]);
        save_paragraphs($chapterId, $paras);
        refresh_work_status($workId);
        db()->commit();
        delete_image($oldCover ?: null, 'covers');

        if ($publish) {
            if (!$chapter || $chapter['status'] !== 'published') {
                hit("publish:$uid");
            }
            flash('Published.');
            redirect('read.php?chapter=' . $chapterId);
        }
        flash('Draft saved. Only you can see it.');
        redirect('write.php?chapter=' . $chapterId);
    }
}

page_start('Write', 'write');
?>
<h1><?= $adding ? 'Add next chapter' : 'Write' ?></h1>
<?php if ($adding): ?><p class="muted"><?= e($adding['title']) ?> · Part <?= (int) $adding['next_part'] ?></p><?php endif; ?>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="stack28">
  <?= csrf_field() ?>
  <?php if ($named): ?><div class="stack6"><label for="sn">Story name</label><input class="field" id="sn" name="story_title" maxlength="150" required value="<?= e($form['story_title']) ?>"></div><?php endif; ?>
  <div class="stack6"><label for="t"><?= $adding || $named ? 'Chapter title' : 'Title' ?></label><input class="field" id="t" name="title" maxlength="150" required placeholder="Give your work a title" value="<?= e($form['title']) ?>"></div>
  <div class="actions">
    <div class="stack6 half"><label for="ty">Type</label>
      <select class="field" id="ty" name="type"<?= $chapter || $adding ? ' disabled' : '' ?>>
        <?php foreach ($TYPES as $k => $label): ?><option value="<?= $k ?>"<?= $form['type'] === $k ? ' selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
      </select></div>
    <div class="stack6 half"><label for="ca">Category</label>
      <select class="field" id="ca" name="genre">
        <?php foreach (GENRES as $g): ?><option<?= $form['genre'] === $g ? ' selected' : '' ?>><?= $g ?></option><?php endforeach; ?>
      </select></div>
  </div>
  <?php if (!$chapter && !$adding): ?>
  <div class="actions" data-novel-only>
    <div class="stack6 half"><label for="nv">Novel</label>
      <select class="field" id="nv" name="novel">
        <option value="0">New novel</option>
        <?php foreach ($novels as $n): ?><option value="<?= (int) $n['id'] ?>"<?= $form['novel'] === (int) $n['id'] ? ' selected' : '' ?>><?= e($n['title']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="stack6 half"><label for="nt">New novel name</label><input class="field" id="nt" name="novel_title" maxlength="150" value="<?= e($form['novel_title']) ?>"></div>
  </div>
  <?php endif; ?>
  <div class="stack8"><label for="b">Your writing</label>
    <div class="actions">
      <button type="button" class="btn" data-format="bold">Bold</button>
      <button type="button" class="btn" data-format="italic">Italic</button>
      <button type="button" class="btn" data-format="heading">Heading</button>
      <button type="button" class="btn" data-format="quote">Quote</button>
    </div>
    <textarea class="field" id="b" name="body" rows="12" placeholder="Start writing here"><?= e($form['body']) ?></textarea>
    <span class="muted small">Leave an empty line between paragraphs. <span data-wordcount></span></span>
  </div>
  <?php if (!$adding): ?>
  <details class="report"><summary class="btn">Cover and summary (optional)</summary>
    <div class="stack10">
      <label for="sm">Short summary</label><textarea class="field" id="sm" name="summary" rows="2" maxlength="500"><?= e($form['summary']) ?></textarea>
      <label for="cv">Cover image (JPG, PNG or WebP, up to 2 MB)</label><input id="cv" type="file" name="cover" accept="image/jpeg,image/png,image/webp">
    </div>
  </details>
  <?php endif; ?>
  <div class="check"><input id="own" type="checkbox" name="own" value="yes"<?= $form['own'] ? ' checked' : '' ?>><label for="own">This is my own work and I have the right to publish it.</label></div>
  <?php if ($chapter && $chapter['status'] === 'published'): ?><p class="muted small">This is published. "Save draft" hides it from readers until you publish again.</p><?php endif; ?>
  <div class="actions">
    <button class="btn" name="action" value="draft">Save draft</button>
    <button class="btn primary" name="action" value="publish">Publish</button>
  </div>
</form>
<?php page_end();
