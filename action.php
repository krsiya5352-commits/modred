<?php
// Small actions: log out, save, vote, follow, comment, report.
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('index.php');
}
check_csrf();
$do = input('do', 20);
$back = safe_back(input('back', 200));

if ($do === 'logout') {
    $_SESSION = [];
    session_regenerate_id(true);
    redirect('index.php');
}

$u = require_login();
$uid = (int) $u['id'];

/** Add the row if it is missing, otherwise remove it. */
function toggle(string $table, array $key): void
{
    $cols = array_keys($key);
    $where = implode(' AND ', array_map(fn($c) => "$c = ?", $cols));
    if (!q("DELETE FROM $table WHERE $where", array_values($key))->rowCount()) {
        q("INSERT IGNORE INTO $table (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($key));
    }
}

switch ($do) {
    case 'save':
        $work = (int) input('work', 10);
        $ok = q("SELECT 1 FROM works WHERE id = ? AND (status = 'published' OR (author_id = ? AND status = 'draft'))", [$work, $uid])->fetch();
        if (!$ok) {
            // Removing an item that is no longer published must still work.
            q('DELETE FROM reading_list WHERE user_id = ? AND work_id = ?', [$uid, $work]);
            break;
        }
        toggle('reading_list', ['user_id' => $uid, 'work_id' => $work]);
        break;

    case 'vote':
        $c = visible_chapter((int) input('chapter', 10));
        if (!$c || $c['status'] !== 'published') {
            fail(404, 'This story was not found.');
        }
        toggle('votes', ['user_id' => $uid, 'chapter_id' => $c['id']]);
        break;

    case 'follow':
        $writer = (int) input('writer', 10);
        if ($writer !== $uid && q('SELECT 1 FROM users WHERE id = ?', [$writer])->fetch()) {
            toggle('follows', ['follower_id' => $uid, 'writer_id' => $writer]);
        }
        break;

    case 'comment':
        if (!verified($u)) {
            flash('Please verify your email first.');
            redirect('verify.php');
        }
        $c = visible_chapter((int) input('chapter', 10));
        if (!$c || $c['status'] !== 'published') {
            fail(404, 'This story was not found.');
        }
        $back = 'read.php?chapter=' . (int) $c['id'];
        $text = input('text', 1000);
        if ($text === '') {
            break;
        }
        if (too_many("comment:$uid", 5, 60)) {
            flash('You are posting too fast. Please wait a minute.');
            break;
        }
        $paragraph = null;
        $quote = null;
        $gap = 0;
        $parent = null;
        $nth = 0;
        $anchor = '';
        if ($pid = (int) input('paragraph', 10)) {
            $row = q('SELECT id, text FROM paragraphs WHERE id = ? AND chapter_id = ?', [$pid, $c['id']])->fetch() ?: fail(404, 'That line has changed. Reload the page.');
            $paragraph = $row['id'];
            $gap = input('gap', 1) === '1' ? 1 : 0;
            $quote = valid_quote(input('quote', 300), $row['text']);
            $nth = $quote === null ? 0 : min(999, max(0, (int) input('nth', 3)));
            $anchor = ($gap ? '#g-' : '#p-') . $paragraph;
            if ($gap && $quote === null) {
                // Between two paragraphs, the words may come from the one below.
                $below = q('SELECT text FROM paragraphs WHERE chapter_id = ? AND position > (SELECT position FROM paragraphs WHERE id = ?) ORDER BY position LIMIT 1', [$c['id'], $paragraph])->fetchColumn();
                $quote = $below === false ? null : valid_quote(input('quote', 300), $below);
            }
        }
        if ($mid = (int) input('parent', 10)) {
            $top = q('SELECT id, paragraph_id, is_gap FROM comments WHERE id = ? AND chapter_id = ? AND parent_id IS NULL AND hidden = 0', [$mid, $c['id']])->fetch() ?: fail(404, 'That comment was not found.');
            $parent = $top['id'];
            $paragraph = null;
            $quote = null;
            $gap = 0;
            $nth = 0;
            $anchor = $top['paragraph_id'] ? ($top['is_gap'] ? '#g-' : '#p-') . $top['paragraph_id'] : '#m-' . $top['id'];
        }
        q('INSERT INTO comments (chapter_id, paragraph_id, user_id, parent_id, text, quote, is_gap, quote_nth) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$c['id'], $paragraph, $uid, $parent, $text, $quote, $gap, $nth]);
        $new = db()->lastInsertId(); // read before anything else is inserted
        hit("comment:$uid");
        $back .= "&show=$new" . ($anchor ?: "#m-$new");
        break;

    case 'report':
        $type = input('type', 10);
        $target = (int) input('target', 10);
        $reason = input('reason', 500);
        $chapterId = $type === 'comment'
            ? (int) q('SELECT chapter_id FROM comments WHERE id = ? AND hidden = 0', [$target])->fetchColumn()
            : $target;
        if (!in_array($type, ['chapter', 'comment'], true) || $reason === '' || !visible_chapter($chapterId)) {
            break;
        }
        if (too_many("report:$uid", 10, 3600)) {
            flash('You have sent many reports. Please try again later.');
            break;
        }
        q('INSERT INTO reports (reporter_id, target_type, target_id, reason) VALUES (?, ?, ?, ?)', [$uid, $type, $target, $reason]);
        hit("report:$uid");
        flash('Thank you. Your report was sent.');
        break;
}
redirect($back);
