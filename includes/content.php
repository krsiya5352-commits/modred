<?php
/** Split writing into paragraphs at empty lines. */
function split_paragraphs(string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\n[ \t]*\n/', $text)), 'strlen'));
}

/** Escape first, then apply the four simple formats of the toolbar. */
function format_paragraph(string $text): array
{
    $class = 'line';
    if (str_starts_with($text, '# ')) {
        $class .= ' heading';
        $text = substr($text, 2);
    } elseif (str_starts_with($text, '> ')) {
        $class .= ' quote';
        $text = preg_replace('/^> ?/m', '', $text);
    }
    $html = e($text);
    $html = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $html);
    $html = preg_replace('/(?<!\*)\*(?!\s)([^*\n]+?)\*(?!\*)/', '<em>$1</em>', $html);
    return [$class, nl2br($html)];
}

/** The selected words, only if they really are part of this paragraph. */
function valid_quote(string $quote, string $paragraphText): ?string
{
    $flat = fn(string $s) => trim(preg_replace('/\s+/u', ' ', $s));
    $visible = html_entity_decode(strip_tags(format_paragraph($paragraphText)[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $quote = $flat($quote);
    return $quote !== '' && str_contains($flat($visible), $quote) ? $quote : null;
}

/**
 * Save the text of a chapter, keeping the id of each paragraph that is still there
 * (unchanged or lightly edited) so its line comments stay on it.
 */
function save_paragraphs(int $chapterId, array $new): void
{
    $old = q('SELECT id, text FROM paragraphs WHERE chapter_id = ? ORDER BY position', [$chapterId])->fetchAll();
    $match = [];
    $used = [];
    foreach ($new as $i => $text) {
        foreach ($old as $o) {
            if (!isset($used[$o['id']]) && $o['text'] === $text) {
                $match[$i] = $o['id'];
                $used[$o['id']] = true;
                break;
            }
        }
    }
    foreach ($new as $i => $text) {
        if (isset($match[$i])) {
            continue;
        }
        $best = null;
        $bestScore = 60.0; // at least 60% the same text
        foreach ($old as $o) {
            if (isset($used[$o['id']])) {
                continue;
            }
            similar_text(substr($o['text'], 0, 1500), substr($text, 0, 1500), $pct);
            if ($pct > $bestScore) {
                $best = $o['id'];
                $bestScore = $pct;
            }
        }
        if ($best) {
            $match[$i] = $best;
            $used[$best] = true;
        }
    }
    foreach ($old as $o) {
        if (!isset($used[$o['id']])) {
            // Its comments become chapter comments (ON DELETE SET NULL).
            q('DELETE FROM paragraphs WHERE id = ?', [$o['id']]);
        }
    }
    foreach ($new as $i => $text) {
        if (isset($match[$i])) {
            q('UPDATE paragraphs SET position = ?, text = ? WHERE id = ?', [$i + 1, $text, $match[$i]]);
        } else {
            q('INSERT INTO paragraphs (chapter_id, position, text) VALUES (?, ?, ?)', [$chapterId, $i + 1, $text]);
        }
    }
}

/** A work is published when at least one of its chapters is. */
function refresh_work_status(int $workId): void
{
    q("UPDATE works SET status = IF(EXISTS(SELECT 1 FROM chapters WHERE work_id = ? AND status = 'published'), 'published', 'draft')
       WHERE id = ? AND status <> 'removed'", [$workId, $workId]);
}

/** A chapter with its work, only if this visitor may see it. */
function visible_chapter(int $chapterId): ?array
{
    $c = q('SELECT c.*, w.author_id, w.type, w.title AS work_title, w.genre, w.cover, w.status AS work_status, u.pen_name
            FROM chapters c JOIN works w ON w.id = c.work_id JOIN users u ON u.id = w.author_id WHERE c.id = ?', [$chapterId])->fetch();
    if (!$c || $c['status'] === 'removed' || $c['work_status'] === 'removed') {
        return null;
    }
    $mine = user() && (int) user()['id'] === (int) $c['author_id'];
    return ($mine || $c['status'] === 'published') ? $c : null;
}
