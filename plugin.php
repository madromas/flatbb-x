<?php
/**
 * Twitter — a FlatBB theme.
 * tokens change colours, shapes and type; assets/theme.css restyles components; views/ holds the core templates this theme
 * changes (copy one with: php flatbb theme:override twitter <template>). Every variable and rule: docs/THEME.md
 */
if (!defined('FLATBB')) exit;

/**
 * The core opens a member profile, the settings pages, the Messages plugin pages and the Growth plugin pages with
 * 'left'/'right' => false (no rails, a single reading column). x.com shows everything inside the same three columns as the feed, so on those
 * pages this filter hands the standard columns back: setting them to null lets page() build them (sidebar_left, sidebar_cards_default)
 * exactly like the feed, no other page option touched. Themes never edit core files — this is the page.options filter doing its job.
 * A topic page keeps its right rail here: the stylesheet drops it on phones (assets/theme.css, max-width: 992px), as every page
 * drops it on a tablet, while a desktop keeps the cards.
 * The category index is the other way round: it is a directory of wide rows rather than a feed, so it drops the right rail on
 * every width and the stylesheet widens the middle column in its place.
 * Messages is a conversation view, not a feed: it keeps the left rail but not the right one, and the stylesheet gives the
 * middle column the right rail's width instead (assets/theme.css, body.page-messages), so the chat fits the window.
 */
function twitter_page_options(array $opts, array $ctx): array
{
    $class = (string)($opts['class'] ?? '');
    if (str_contains($class, 'page-categories')) $opts['right'] = false;
    if (str_contains($class, 'page-messages')) { // keep the rail, drop the cards: the chat takes the rest of the row
        $opts['right'] = false;
        if (($opts['left'] ?? null) === false) $opts['left'] = null;
        return $opts;
    }
    $three = str_contains($class, 'page-profile') || str_contains($class, 'page-growth') || str_contains($class, 'page-settings');
    if ($three) {
        if (($opts['right'] ?? null) === false) $opts['right'] = null;
        if (($opts['left'] ?? null) === false) $opts['left'] = null;
    }
    return $opts;
}

/**
 * The way back on a section page (/c/<slug>, and its /top/… and /unread tabs): the stylesheet takes the breadcrumb line away
 * there (body.page-category), so this row takes its place above the section heading — the same round chevron a topic page
 * opens with (assets/theme.css dresses it, assets/theme.js walks history back where a page came before). The link is the
 * parent section when the section has one, otherwise the Categories index: the crumb it replaced said the same. The row goes
 * to the top of region main.before, above whatever else a plugin puts there.
 */
function twitter_category_back(string $html): string
{
    if (!preg_match('#^/c/([^/]+)#', current_path(), $m)) return $html;
    $c = category_by_slug(rawurldecode($m[1]));
    if ($c === null || !category_can_view($c)) return $html; // a 404 (no such section, or one this member may not read) keeps the plain error page
    $parent = (int)$c['parent_id'] > 0 ? category_by_id((int)$c['parent_id']) : null;
    if ($parent !== null && !category_can_view($parent)) $parent = null;
    return '<div class="twitter-back-row"><a class="twitter-back" href="' . h($parent !== null ? category_url($parent) : url('/categories'))
        . '" data-twitter-back title="' . t('Back') . '" aria-label="' . t('Back') . '">' . icon('chevron-left') . '</a></div>' . $html;
}

/**
 * The reply boxes on a topic page keep three buttons, as a reply on x.com does: emoji, image and link, in that order.
 * Everything else (bold, headings, lists, code, table, …) is dropped from the toolbar list, and only for a reply
 * composer: the composer's scope tells the forms apart — 'reply-<topic id>' (the page's own box under the opening post)
 * and 'reply-inline-<topic id>' (the box a comment's Reply button opens) versus 'topic-new' / 'topic-<id>' (the
 * new-topic and edit forms) and 'post-<id>' (editing a comment), which keep the full toolbar.
 * The emoji button normally sits in the toolbar's right group, so it is added to the list here and the original copy
 * in that group is hidden by assets/theme.css (the panel itself still comes from the core template).
 * The row closes with the Reply pill: the submit button of the reply form, built here instead of in views/topic.php so it can
 * share the toolbar line — assets/theme.css orders it after Cancel at the row's end, and keeps it pale while the box is empty
 * (assets/theme.js disables it until something is typed). `tb-reply-submit` marks it for both.
 * The compose dialog ("Post" in the left rail, scope "topic-new-modal") keeps the rest of the toolbar but loses italic and
 * strikethrough: the two marks a quick post rarely needs, on a row that is already the tightest in the theme. "More options"
 * in its head opens /new-topic, whose own editor keeps every button.
 */
function twitter_composer_toolbar(array $buttons, array $ctx): array
{
    $scope = (string)($ctx['config']['scope'] ?? '');
    if ($scope === 'topic-new-modal') {
        unset($buttons['italic'], $buttons['strike']);
        return $buttons;
    }
    if (!str_starts_with($scope, 'reply-')) return $buttons;
    $out = ['emoji' => ['icon' => 'smile', 'title' => t('Emoji'), 'cmd' => 'emoji']];
    foreach (['image', 'link'] as $keep) if (isset($buttons[$keep])) $out[$keep] = $buttons[$keep];
    $out['reply'] = ['html' => '<button type="submit" class="btn btn-primary twitter-reply-btn tb-reply-submit">' . t('Reply') . '</button>'];
    return $out;
}

/**
 * The reply boxes are shaped like x.com's composers — the page's own one-line box (assets/theme.css: .twitter-reply) and
 * the small card that opens under a comment (.twitter-inline-reply) — so the two parts of the editor that would break
 * those shapes are off for the reply scopes alone: the Write/Preview tab row (with `preview` false only one mode is left,
 * and the template draws no rows for a single mode, which also takes the fullscreen icon away with it) and the fullscreen
 * button (it would move to the end of the toolbar once the tabs are gone). Other composers keep both.
 * The compose dialog's editor (scope "topic-new-modal", see twitter_compose_modal()) is a dialog rather than a page: its
 * own footer carries the Post pill, so the tab row, the fullscreen button and the formatting-help table would only crowd
 * it — "More options" in its head opens the full editor, which keeps all three.
 */
function twitter_editor_options(array $cfg, array $ctx): array
{
    $scope = (string)($cfg['scope'] ?? '');
    if ($scope === 'topic-new-modal') {
        $cfg['preview'] = false;
        $cfg['fullscreen'] = false;
        $cfg['help'] = false;
        return $cfg;
    }
    if (!str_starts_with($scope, 'reply-')) return $cfg;
    $cfg['preview'] = false;
    $cfg['fullscreen'] = false;
    return $cfg;
}

/**
 * region.body.end: x.com's compose dialog, on every page that can start a topic. The Post button in the left rail (and the
 * phone FAB, the header's plus, a card's "New Topic") is a plain link to /new-topic; assets/theme.js turns a click on any
 * link to that address into opening this dialog instead, and without JavaScript the link keeps working as the full page.
 * The dialog holds the same fields the page does (title, body editor, category, tags), so /new-topic needs no change on the
 * server: it is the same POST, sent by the core's own data-ajax form handler, which then follows the redirect to the new topic.
 * The editor uses its own scope ("topic-new-modal") so its draft never collides with a reply box's, and it comes from
 * editor() — the one place a composer is built — so every hook a plugin hangs on the editor still fires here.
 * Only members who may post get it, and never on a page that already is a composer (/new-topic, the two edit forms): there the
 * heading would be a second copy of the same form. The category preselects the site default, or the section whose feed the
 * dialog was opened from, so a post from /c/<slug> lands where the member is reading.
 */
function twitter_compose_modal(string $html): string
{
    $me = me();
    if ($me === null || !can('post')) return $html;
    $path = current_path();
    if ($path === '/new-topic' || preg_match('#^/(?:t|post)/\d+/edit$#', $path)) return $html;
    $cats = array_filter(categories(), 'category_can_post');
    if ($cats === []) return $html;
    $pre = (int)setting('default_category', '0');
    if (preg_match('#^/c/([^/]+)#', $path, $m)) { // opened from a section feed: answer there
        $c = category_by_slug(rawurldecode($m[1]));
        if ($c !== null && category_can_post($c)) $pre = (int)$c['id'];
    }
    $optional = topic_category_optional();
    $default = category_by_id((int)setting('default_category', '0'));
    $options = '<option value="">' . (! $optional ? t('Choose a category') // the same wording as app/views/topic_form.php
        : (topic_category_auto() ? t('Choose a category, or let it be picked for you') : t('No category (goes to %s)', h((string)($default['name'] ?? t('the default category')))))) . '</option>';
    foreach ($cats as $c) {
        $options .= '<option value="' . (int)$c['id'] . '"' . ((int)$c['id'] === $pre ? ' selected' : '') . '>'
            . ((int)$c['parent_id'] > 0 ? '— ' : '') . h((string)$c['name']) . '</option>';
    }
    $action = url('/new-topic');
    return $html . '<div class="twitter-post-modal" data-twitter-post-modal data-twitter-post-url="' . h($action) . '" hidden>'
        . '<div class="twitter-post-modal-backdrop" data-twitter-post-close></div>'
        . '<div class="twitter-post-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="twitter-post-modal-heading">'
        . '<form method="post" action="' . h($action) . '" data-ajax="1">' . csrf_field()
        . '<header class="twitter-post-modal-head">'
        . '<button type="button" class="twitter-post-modal-close" data-twitter-post-close aria-label="' . t('Close') . '">' . icon('x') . '</button>'
        . '<h2 class="twitter-post-modal-heading" id="twitter-post-modal-heading">' . t('New Topic') . '</h2>'
        . '<a class="twitter-post-modal-more" href="' . h($action) . '">' . t('More options') . '</a>'
        . '</header>'
        . '<div class="twitter-post-modal-body">'
        . '<div class="twitter-post-modal-avatar">' . avatar($me, 40) . '</div>'
        . '<div class="twitter-post-modal-main">'
        . '<input class="twitter-post-modal-name" type="text" name="title" dir="auto" placeholder="' . t('Title') . '" maxlength="200" required>'
        . editor('body', '', t('Write your post…'), ['scope' => 'topic-new-modal'])
        . '</div></div>'
        . '<footer class="twitter-post-modal-foot">'
        . '<select class="twitter-post-modal-cat" name="category_id" aria-label="' . t('Category') . '"' . ($optional ? '' : ' required') . '>' . $options . '</select>'
        . '<input class="twitter-post-modal-tags" type="text" name="tags" dir="auto" placeholder="' . t('Tags') . '" aria-label="' . t('Tags') . '">'
        . '<button type="submit" class="btn btn-primary twitter-post-modal-submit" disabled>' . t('Create Topic') . '</button>'
        . '</footer></form></div></div>';
}

/**
 * The opening post's first lines as safe HTML for a feed row: its line breaks kept (twitter_excerpt_html() turns them
 * into the paragraphs md() renders), and its links kept too — [label](url) becomes a real <a> through
 * md_link()/md_safe_url(), so the preview stays clickable — while every other markdown mark is dropped, as md_excerpt()
 * drops them. The markdown.excerpt hook runs first, so plugins can still strip what not every reader may see. Links are
 * swapped for placeholders before the text is cut and escaped, then swapped back, so the truncation can never leave half
 * a tag behind.
 */
function twitter_excerpt_text(string $text, int $max = 160): string
{
    $text = (string)hook('markdown.excerpt', $text, ['max' => $max]);
    $t = preg_replace('/```.*?```/s', '', $text) ?? $text;
    $t = preg_replace('/!\[[^\]]*\]\([^)]*\)/', '', $t) ?? $t; // pictures are the row grid's job
    $links = [];
    $t = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)(?:\s+"[^"]*")?\)/', static function (array $m) use (&$links): string {
        $u = md_safe_url(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'));
        if ($u === '') return $m[1];
        $links[] = md_link($u, h($m[1]));
        return "\x01" . (count($links) - 1) . "\x01";
    }, $t) ?? $t;
    $t = preg_replace('/[#>*_`~|-]+/', '', $t) ?? $t;
    $t = preg_replace('/[ \t]+/', ' ', $t) ?? $t; // collapse spaces, never the newlines
    $t = preg_replace('/\n{3,}/', "\n\n", $t) ?? $t; // at most one blank line
    $t = h(cut(trim($t), $max)); // cut the plain text first (a placeholder cut in half is cleaned below), then escape
    $t = preg_replace_callback('/\x01(\d+)\x01/', static fn(array $m): string => $links[(int)$m[1]] ?? '', $t) ?? $t;
    return preg_replace('/\x01\d*/', '', $t) ?? $t; // a placeholder cut in half just disappears
}

/**
 * The excerpt as the paragraphs its blank lines mark, the way md() renders the post below it: a blank line starts a new
 * <p>, and a single line break inside one is a <br> — exactly what md_blocks() does (implode('<br>', ...)) — so the feed
 * row keeps the author's line breaks and does not reflow when "Show more" swaps in the full post. The theme gives these
 * <p>s the 1em gap .post-content has and drops the last one's margin.
 */
function twitter_excerpt_html(string $text): string
{
    $html = '';
    foreach (preg_split('/\n{2,}/', trim($text)) ?: [] as $para) {
        $para = trim((string)preg_replace('/[ \t]*\n[ \t]*/', '<br>', $para));
        if ($para !== '') $html .= '<p>' . $para . '</p>';
    }
    return $html;
}

/**
 * Feed pictures and the opening post's first lines (topic_rows view): the image attachments of each topic's first
 * post, up to 3 per topic, shown as a Weibo-style grid, plus a preview of that post's text with a "Show more" link.
 * Two batched IN queries for the whole page in the topic_list.rows filter — never a query per row: the attachments,
 * and the bodies of those first posts. The core only ever adds attachment links (an edit that takes a picture out of
 * the body leaves the row on the post), so only the pictures whose url the body still carries are kept: a grid shows
 * what the post says today, never a removed one. Each picture carries a thumb (the small _thumb copy the grid loads,
 * for speed) and the full url (the lightbox). The excerpt goes through twitter_excerpt_text(), so plugins can strip what
 * not every reader may see (its markdown.excerpt hook), and a topic the visitor may not read gets no preview at all.
 */
function twitter_topic_list_rows(array $rows): array
{
    $ids = [];
    foreach ($rows as $r) if ((int)$r['first_post_id'] > 0) $ids[(int)$r['first_post_id']] = true;
    if ($ids === []) return $rows;
    $ids = array_keys($ids);
    $body = $gone = [];
    foreach (all('SELECT id, body, is_deleted FROM fb_posts WHERE id IN (' . sql_marks(count($ids)) . ')', $ids) as $p) {
        $body[(int)$p['id']] = (string)$p['body'];
        $gone[(int)$p['id']] = (int)$p['is_deleted'] !== 0;
    }
    $by_post = [];
    foreach (all('SELECT post_id, path FROM fb_attachments WHERE is_image=1 AND post_id IN (' . sql_marks(count($ids)) . ') ORDER BY id', $ids) as $a) {
        $path = (string)$a['path'];
        if (!str_contains($body[(int)$a['post_id']] ?? '', $path)) continue; // an edit took this picture out of the post
        $by_post[(int)$a['post_id']][] = ['full' => upload_url($path), 'thumb' => twitter_thumb_url($path)];
    }
    foreach ($rows as &$t) {
        $t['twitter_images'] = array_slice($by_post[(int)$t['first_post_id']] ?? [], 0, 3);
        $text = !($gone[(int)$t['first_post_id']] ?? true) ? trim($body[(int)$t['first_post_id']] ?? '') : '';
        $max = 160; // the cut length and the "Show more" test are the same number: a body cut at 160 always offers the rest
        $t['twitter_excerpt'] = $text !== '' && topic_access_denied($t) === '' ? twitter_excerpt_text($text, $max) : '';
        $t['twitter_excerpt_more'] = $t['twitter_excerpt'] !== '' && mb_strlen($text) > $max;
    }
    unset($t);
    return $rows;
}

/**
 * /api/twitter_excerpt?id=N — a feed row's "Show more": just the rest of the opening post's text, never the replies,
 * never the title, author or action row (those already sit on the row). body_html is the sanitised render, so it goes
 * straight back as HTML. The same access rules as the topic page apply (deleted, hidden category, topic.access).
 */
function twitter_excerpt_api(mixed $value, array $ctx): array
{
    $topic = topic_by_id(get_int('id', 0, 0));
    $cat = $topic !== null ? category_by_id((int)$topic['category_id']) : null;
    if ($topic === null || (int)$topic['is_deleted'] !== 0 || $cat === null || !category_can_view($cat)) json_error(t('The page you requested does not exist.'), 404);
    $why = topic_access_denied($topic);
    if ($why !== '') json_error($why, 403);
    $post = post_by_id((int)$topic['first_post_id']);
    if ($post === null || (int)$post['is_deleted'] !== 0) json_error(t('The page you requested does not exist.'), 404);
    return ['html' => '<div class="post-content twitter-excerpt-full" dir="auto">' . (string)$post['body_html'] . '</div>'];
}

/** The thumbnail beside an uploaded image: 2026/10/x.jpg → 2026/10/x_thumb.jpg ('' when $path is not an image, or already a thumbnail). */
function twitter_thumb_path(string $path): string
{
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if ($ext === '' || !in_array($ext, upload_image_exts(), true)) return '';
    if (str_ends_with(strtolower(basename($path)), '_thumb.' . $ext)) return ''; // itself a thumbnail
    return substr($path, 0, -strlen($ext) - 1) . '_thumb.' . $ext;
}

/** The thumbnail's address, or the full image when no _thumb file exists yet (an older upload, GD missing, or it was pruned as an orphan). */
function twitter_thumb_url(string $path): string
{
    $thumb = twitter_thumb_path($path);
    if ($thumb === '' || !is_file(UPLOAD_DIR . '/' . $thumb)) return upload_url($path);
    return upload_url($thumb);
}

/**
 * upload.after_save: right after an image attachment lands in uploads/, write a small _thumb copy next to it so the feed
 * grid loads that instead of the full picture, then — at most once a day — sweep up orphan copies. A plain event (returns
 * null). Both halves are proportional to the pictures involved, never to the size of uploads/: the copy is one image,
 * and the sweep (twitter_sweep_orphan_thumbs) globs the folders that can hold a _thumb file instead of walking every file
 * of the tree. Only file work lives here; a theme changes the look, but generating the grid's thumbnails is part of how
 * it looks.
 */
function twitter_upload_thumb(mixed $null, array $ctx): mixed
{
    if (($ctx['kind'] ?? '') !== 'attachment' || empty($ctx['is_image'])) return null;
    twitter_write_thumb((string)($ctx['file'] ?? ''));
    twitter_sweep_orphan_thumbs();
    return null;
}

/** Write the small _thumb copy beside an uploaded image. Silent when it is not a resizable image (a GIF, GD missing, or already small). */
function twitter_write_thumb(string $file): void
{
    if ($file === '' || !is_file($file)) return;
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if ($ext === 'gif' || !function_exists('imagecreatefromstring')) return;
    $info = @getimagesize($file);
    if ($info === false) return;
    $max = 640;
    if ((int)$info[0] <= $max && (int)$info[1] <= $max) return; // already small: the grid loads the original
    $ratio = $max / max((int)$info[0], (int)$info[1]);
    $w = max(1, (int)($info[0] * $ratio)); $h = max(1, (int)($info[1] * $ratio));
    $src = @imagecreatefromstring((string)file_get_contents($file));
    if ($src === false) return;
    $dst = imagecreatetruecolor($w, $h);
    if ($ext === 'png' || $ext === 'webp') { imagealphablending($dst, false); imagesavealpha($dst, true); }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, (int)$info[0], (int)$info[1]);
    $to = substr($file, 0, -strlen($ext) - 1) . '_thumb.' . $ext;
    match ($ext) {
        'png' => imagepng($dst, $to, 6),
        'webp' => imagewebp($dst, $to, 82),
        default => imagejpeg($dst, $to, 82),
    };
    imagedestroy($dst);
    imagedestroy($src);
}

/**
 * Sweep up orphan _thumb copies, at most once a day: every file named *_thumb.<image-ext> whose original image is gone
 * (an attachment or a member was deleted, which no hook reports here, so the copy would otherwise linger).
 * Attachments are stored under random token names, so a *_thumb.* file is always one we wrote — a real upload never has
 * that name — and only the copy is unlinked, never an original.
 *
 * Cost: this is the pass that used to walk every file of uploads/ with RecursiveDirectoryIterator (one stat() per upload
 * and per generation), which is what made the first upload of a day slow on a large forum. Now it only looks where a
 * _thumb file can be: a thumb is always written beside its original (twitter_write_thumb), and originals live at
 * YYYY/MM/<token>.<ext> for attachments, avatars/<uid>.jpg and site/<key>.<ext> — never deeper. So a glob() per folder
 * lists just the names it needs, three levels deep at most, with no stat() for the files it does not care about and no
 * database query at all. The work is proportional to the number of pictures, not to every file under uploads/.
 */
function twitter_sweep_orphan_thumbs(): void
{
    if ((int)setting('twitter_thumb_swept', 0) >= strtotime('today')) return;
    save_settings(['twitter_thumb_swept' => now()]);
    $root = rtrim(UPLOAD_DIR, '/\\');
    if (!is_dir($root)) return;
    $dirs = [$root];
    foreach (glob($root . '/*', GLOB_ONLYDIR) ?: [] as $one) { // avatars/, site/, YYYY/
        $dirs[] = $one;
        foreach (glob($one . '/*', GLOB_ONLYDIR) ?: [] as $two) $dirs[] = $two; // YYYY/MM/
    }
    $exts = upload_image_exts();
    foreach ($dirs as $dir) {
        foreach ($exts as $ext) {
            foreach (glob($dir . '/*_thumb.' . $ext) ?: [] as $thumb) {
                $source = substr($thumb, 0, -strlen('_thumb.' . $ext)) . '.' . $ext; // …/x_thumb.jpg → …/x.jpg
                if (!is_file($source)) @unlink($thumb); // the original is gone: only the copy goes
            }
        }
    }
}

/**
 * The Image Gallery plugin's lightbox, offered to every feed page while the plugin is enabled, including a first page
 * without row pictures whose infinite-scroll pages may contain some. Its own injection skips the page when a
 * [data-imgallery-lightbox] already exists, so exactly one is on the page. The plugin's bundled CSS/JS do the styling
 * and opening; with the plugin off, or JS off, the pictures stay plain links to the topic.
 */
function twitter_gallery_lightbox(): string
{
    return '<div class="imgallery-lightbox" data-imgallery-lightbox hidden aria-hidden="true" role="dialog" aria-modal="true" aria-label="' . t('Image gallery') . '">'
        . '<button type="button" class="imgallery-close" data-imgallery-close aria-label="' . t('Close') . '">' . icon('x') . '</button>'
        . '<button type="button" class="imgallery-nav imgallery-prev" data-imgallery-prev aria-label="' . t('Previous') . '">' . icon('chevron-left') . '</button>'
        . '<button type="button" class="imgallery-nav imgallery-next" data-imgallery-next aria-label="' . t('Next') . '">' . icon('chevron-right') . '</button>'
        . '<figure class="imgallery-stage"><img alt="" data-imgallery-image></figure>'
        . '<div class="imgallery-caption" data-imgallery-caption></div>'
        . '<div class="imgallery-counter" data-imgallery-counter></div>'
        . '</div>';
}

/**
 * Comments as threads (views/topic.php, views/post.php): a comment that answers another comment sits under it, as x.com
 * folds an answer under the post it answers — that is the only nesting the page has.
 * The opening post is a row of the stream like any other, never a container: a comment on the topic (the core stores
 * reply_to 0 for it), and a comment on the opening post itself, lines up beside the other comments instead of hanging
 * inside it, so the opening post keeps the flat list of comments it always had.
 * The answers to one comment hang under it in the order the page holds them (floor order, i.e. oldest first); the depth
 * stops at the third level — a deeper answer keeps that lane rather than running out of width. A reply whose parent sits
 * on another page (pagination splits a thread) stays in the stream as a thread of its own.
 * No query: the posts are already in memory and reply_to_id is the link the core attached.
 * Returns the nodes, each with 'twitter_depth' and 'twitter_children' (the same arrays, one level down).
 */
function twitter_reply_tree(array $posts): array
{
    $pos = [];
    foreach ($posts as $i => $p) $pos[(int)$p['id']] = $i;
    // The page's opening post takes no answers: it is found only so that a comment replying to it stays a row of the
    // stream, the same as a comment on the topic.
    $root = 0;
    foreach ($posts as $p) if ((int)($p['floor'] ?? 0) === 0) { $root = (int)$p['id']; break; }
    $children = [];
    $roots = [];
    foreach ($posts as $i => $p) {
        $id = (int)$p['id'];
        $parent = (int)($p['reply_to_id'] ?? 0);
        if ($parent > 0 && $parent !== $id && $parent !== $root && isset($pos[$parent])) {
            $children[$parent][] = $i;   // an answer to another comment of this page
        } else {
            $roots[] = $i;               // a comment on the topic: it lines up in the stream beside the next one
        }
    }
    $seen = [];
    $build = static function (int $i, int $depth) use (&$build, &$seen, $posts, $children): array {
        $node = $posts[$i];
        $seen[(int)$node['id']] = true;
        $node['twitter_depth'] = $depth;
        $node['twitter_children'] = [];
        foreach ($children[(int)$node['id']] ?? [] as $child) {
            if (isset($seen[(int)$posts[$child]['id']])) continue; // a hand-edited reply chain could point in a circle
            $node['twitter_children'][] = $build($child, $depth < 3 ? $depth + 1 : 3);
        }
        return $node;
    };
    $tree = [];
    foreach ($roots as $i) $tree[] = $build($i, 0);
    // A chain that loops (a hand-edited row) has no root: it would otherwise vanish from the page, so the left-out
    // posts close the stream as threads of their own.
    foreach ($posts as $i => $p) if (!isset($seen[(int)$p['id']])) $tree[] = $build($i, 0);
    return $tree;
}

/**
 * Whether $id sits anywhere in these nodes: the "New replies" line must never be folded out of sight, so a group holding
 * it keeps every answer open (twitter_replies_html below).
 */
function twitter_tree_has_id(array $nodes, int $id): bool
{
    if ($id <= 0) return false;
    foreach ($nodes as $n) {
        if ((int)($n['id'] ?? 0) === $id) return true;
        if (!empty($n['twitter_children']) && twitter_tree_has_id((array)$n['twitter_children'], $id)) return true;
    }
    return false;
}

/**
 * A thread tree (twitter_reply_tree) as the stream's html. Each level is rendered by views/post.php and handed back as
 * 'replies', which that template prints inside its own .tw-replies column; assets/theme.css draws the rail and the lane of
 * each depth. The "New replies" line goes above the first unread post wherever the threading placed it.
 *
 * A comment with more than three answers prints the first three; the rest follow it marked data-twitter-fold, with a
 * "Show N more replies" button after them (hidden in this markup, so a browser without JavaScript reads them all).
 * assets/theme.js hides that tail and reveals it on the click — no request, the answers are already on the page.
 * $max is the index from which this call marks its nodes foldable (0: never), so only the answers to a comment are
 * capped: the topic's own comments stay the paged list they always were. The group holding the "New replies" line is
 * never folded.
 */
function twitter_replies_html(array $nodes, array $topic, int $new_from = 0, int $max = 0): string
{
    $html = '';
    foreach ($nodes as $i => $node) {
        $children = $node['twitter_children'] ?? [];
        if ((int)$node['id'] === $new_from) $html .= '<div class="posts-new-line" id="new"><span>' . t('New replies') . '</span></div>';
        $children_html = '';
        if ($children !== []) {
            $limit = 3;
            $more = count($children) - $limit;
            $fold = $more > 0 && !twitter_tree_has_id(array_slice($children, $limit), $new_from); // the unread line stays reachable
            $children_html = twitter_replies_html($children, $topic, $new_from, $fold ? $limit : 0);
            if ($fold) $children_html .= '<button type="button" class="tw-more-replies" data-twitter-more-replies hidden>'
                . t('Show %d more replies', $more) . '</button>';
        }
        $html .= view('post', [
            'post' => $node,
            'topic' => $topic,
            'head' => null,
            'depth' => (int)($node['twitter_depth'] ?? 0),
            'fold' => $max > 0 && $i >= $max,
            'replies' => $children_html,
        ]);
    }
    return $html;
}

/**
 * The clock and the day of a post's moment, in the shape the interface reads in: a Chinese page gets "下午7:38 · 2026年11月18日",
 * an English one "7:38 PM · Nov 18, 2026". The server cannot borrow intl (not every host has it), so the Chinese branch is
 * spelled out here; every other language keeps the English shape, which the visitor's browser then localises for real
 * (assets/theme.js, Intl).
 */
function twitter_stamp_text(int $ts): string
{
    if (str_starts_with(strtolower(lang_code()), 'zh')) {
        $h = (int)date('G', $ts);
        return ($h < 12 ? '上午' : '下午') . ($h % 12 ?: 12) . ':' . date('i', $ts)
            . ' · ' . date('Y', $ts) . '年' . (int)date('n', $ts) . '月' . (int)date('j', $ts) . '日';
    }
    return date('g:i A', $ts) . ' · ' . date('M j, Y', $ts);
}

/**
 * The moment the opening post was written, as x.com prints it under the tweet: the clock, then the day (twitter_stamp_text
 * above, in the site time zone, so a page without JavaScript still reads right).
 * assets/theme.js rewrites it in the visitor's own zone and language once the page runs ("下午7:38 · 2026年11月18日",
 * "7:38 PM · Nov 18, 2026"), the way the core relocalises every time[data-fmt]; this element carries no data-fmt, so the
 * core leaves it to the theme.
 */
function twitter_stamp(int $ts): string
{
    return '<time class="post-time" datetime="' . h(date('c', $ts)) . '" title="' . h(date('Y-m-d H:i', $ts)) . '" data-twitter-stamp>'
        . h(twitter_stamp_text($ts)) . '</time>';
}

/**
 * The reply-thread colour is a member's own: Settings → Preferences → "Reply thread colour" (twitter_settings_field below),
 * kept in fb_users.prefs under 'twitter_lane'. It is a property of the member, not of the reader: the lines a post hangs
 * from are that post's writer's, so a member who picks green is green for everyone who reads the topic. A guest, a member
 * who never picked and a deleted account get the theme's own default (the --twitter-lane-* tokens: #9C36B5).
 *
 * A stored value is only ever read back through twitter_lane_hex(), so a hand-edited row cannot reach the stylesheet.
 */
function twitter_lane_hex(string $hex): string
{
    return preg_match('/^#[0-9a-f]{6}$/i', $hex) ? strtolower($hex) : '';
}

/**
 * The six colours offered as swatches: hex => the name under it. One list, markup only — the picker takes anything else.
 * The first one is the default a guest and a member who never picked get, and it is what the theme's --twitter-lane-* tokens
 * carry; changing it means changing the tokens above too.
 */
function twitter_lane_presets(): array
{
    return [
        '#9C36B5' => t('Violet'),
        '#D9480F' => t('Orange'),
        '#2F9E44' => t('Green'),
        '#0C8599' => t('Teal'),
        '#C2255C' => t('Rose'),
        '#B7791F' => t('Ochre'),
    ];
}

/**
 * user.settings_tab: the field on Settings → Preferences, inside the core's own form (app/views/settings.php prints $extra
 * there), so it is saved with the rest of the preferences by one POST. Three things side by side: the presets as swatches,
 * a wheel that opens the browser's colour picker, and the colour input itself — the field that posts, and the only control a
 * browser without JavaScript shows (the swatch row carries `hidden` until assets/theme.js wires it up).
 *
 * The value is read from $ctx['user'], the row the controller re-read just before rendering, not from user_pref(): me() is
 * memoised at need_login() and could still hold the prefs of the request before the save.
 */
function twitter_settings_field(string $html, array $ctx): string
{
    if (($ctx['tab'] ?? '') !== 'preferences') return $html;
    $prefs = json_decode_array((string)($ctx['user']['prefs'] ?? ''));
    $presets = twitter_lane_presets();
    $current = twitter_lane_hex((string)($prefs['twitter_lane'] ?? '')) ?: (string)array_key_first($presets); // never picked: the default
    $swatches = '';
    foreach ($presets as $hex => $name) {
        $swatches .= '<button type="button" class="twitter-lane-swatch" data-twitter-lane="' . h($hex) . '" style="--lane:' . h($hex) . '">'
            . '<span class="twitter-lane-dot"></span><span class="twitter-lane-name">' . h($name) . '</span></button>';
    }
    $swatches .= '<button type="button" class="twitter-lane-swatch twitter-lane-custom" data-twitter-lane-open title="' . t('Custom') . '">'
        . '<span class="twitter-lane-dot"></span><span class="twitter-lane-name">' . t('Custom') . '</span></button>';
    return $html
        . '<div class="form-row">'
        . '<label>' . t('Reply thread colour') . '</label>'
        . '<div class="twitter-lane-row">'
        . '<div class="twitter-lane-picker" data-twitter-lane-picker hidden>' . $swatches . '</div>'
        . '<input type="color" name="twitter_lane" value="' . h($current) . '" aria-label="' . t('Reply thread colour') . '">'
        . '</div>'
        . '<div class="form-help">' . t('Colours the lines under your own replies — the rail they hang from, the ring around your avatar and the elbow that joins them. Everyone reads your replies in this colour.') . '</div>'
        . '</div>';
}

/** user.prefs_save: keep the colour the form posted. Anything that is not a #rrggbb leaves the saved one alone. */
function twitter_prefs_save(array $prefs, array $ctx): array
{
    $hex = twitter_lane_hex(post_str('twitter_lane', 7));
    if ($hex !== '') $prefs['twitter_lane'] = $hex;
    return $prefs;
}

/**
 * topic.posts: hand every post the reply-thread colour of its own writer, in one query for the whole page (never one per
 * post). The lines a post hangs from — the ring around its avatar, the elbow into it, the rail it passes on, the spine down
 * to its answers — are drawn from the post's own --tw-lane (views/post.php), so the colour follows the writer and not the
 * reader: a member who picks green is green in everyone's browser. '' leaves the fallback to the stylesheet, which keeps the
 * depth's own colour for a member who never picked, a deleted account, or a post the core dropped its user row for.
 *
 * The same pass hands every post the number of answers it has of its own (twitter_posts_reply_counts), which its Reply
 * button prints beside the icon: a comment shows the count even when its answers fall on another page of the topic.
 */
function twitter_posts_lanes(array $posts, array $ctx): array
{
    if ($posts === []) return $posts;
    $counts = twitter_posts_reply_counts((int)($ctx['topic']['id'] ?? 0));
    foreach ($posts as &$p) $p['reply_count'] = (int)($counts[(int)($p['id'] ?? 0)] ?? 0);
    unset($p);
    $ids = array_values(array_unique(array_filter(array_map(static fn(array $p): int => (int)($p['user_id'] ?? 0), $posts), static fn(int $id): bool => $id > 0)));
    if ($ids === []) return $posts;
    $prefs = [];
    foreach (all('SELECT id, prefs FROM fb_users WHERE id IN (' . sql_marks(count($ids)) . ')', $ids) as $row) {
        $prefs[(int)$row['id']] = json_decode_array((string)$row['prefs']);
    }
    foreach ($posts as &$p) $p['twitter_lane'] = twitter_lane_hex((string)($prefs[(int)($p['user_id'] ?? 0)]['twitter_lane'] ?? ''));
    unset($p);
    return $posts;
}

/**
 * The answers each post of one topic has of its own, as post id => count, in a single query for the whole page (never one
 * per post): views/post.php prints it beside a comment's Reply icon. Only the answers a visitor sees count, so a reply
 * waiting in the review queue does not raise the number before it is approved.
 */
function twitter_posts_reply_counts(int $topic_id): array
{
    if ($topic_id <= 0) return [];
    $counts = [];
    foreach (all('SELECT reply_to_id, COUNT(*) AS n FROM fb_posts WHERE topic_id=? AND reply_to_id>0 AND is_deleted=0 GROUP BY reply_to_id', [$topic_id]) as $row) {
        $counts[(int)$row['reply_to_id']] = (int)$row['n'];
    }
    return $counts;
}

return [
    'id' => 'twitter',
    'type' => 'theme',
    'name' => 'Twitter',
    'version' => '1.1.91',
    'description' => 'X.com-inspired three-column theme with a compose dialog, threaded replies that fold long answer lists, an inline reply box, growing composers, feed images, a lightbox and a language switch.',
    'author' => 'guaiwu.net',
    'requires' => ['flatbb' => '0.2.4'],
    'tokens' => [
        // Shapes, type and component defaults: pills, flat cards, a comfortable 15px body.
        'all' => [
            '--radius' => '16px',
            '--radius-sm' => '12px',
            '--radius-pill' => '9999px',
            '--font-size-md' => '15px',
            '--line-height' => '1.5',
            '--heading-weight' => '700',
            '--card-shadow' => 'none',
            '--btn-radius' => 'var(--radius-pill)',
            '--btn-weight' => '700',
            '--btn-pad' => '8px 16px',
            '--side-link-radius' => 'var(--radius-pill)',
            '--side-link-active-bg' => 'var(--panel-2)',
            '--side-link-active-text' => 'var(--text)',
            '--avatar-radius' => '50%',
            '--row-pad' => '12px 16px',
            // Grid widths and small type, shared by every page (this used to be a :root block in the stylesheet; tokens are its home).
            '--container' => '1255px',
            '--left-w' => '275px',
            '--right-w' => '350px',
            '--font-size-xs' => '13px',
            '--font-size-sm' => '14px',
            // Thread lanes: the rail, the ring and the elbow a nested reply hangs from (assets/theme.css). This is the default
            // colour, for a member's post whose writer never picked one in Settings → Preferences (a writer who did carries
            // their own into views/post.php, twitter_posts_lanes).
            '--twitter-lane-1' => '#9C36B5',
            '--twitter-lane-2' => '#9C36B5',
            '--twitter-lane-3' => '#9C36B5',
        ],
        // Light mode: white feed, very light hairlines. The accent (--brand) comes from the 'accent' setting below.
        'light' => [
            '--bg' => '#ffffff',
            '--panel' => '#ffffff',
            '--panel-2' => '#f7f9f9',
            '--line' => '#eff3f4',
            '--line-soft' => '#eff3f4',
            '--text' => '#0f1419',
            '--text-muted' => '#536471',
            '--text-subtle' => '#8899a6',
        ],
        // Dark mode: black feed, cards a shade up, the X divider grey.
        'dark' => [
            '--bg' => '#000000',
            '--panel' => '#16181c',
            '--panel-2' => '#1d1f23',
            '--line' => '#2f3336',
            '--line-soft' => '#2f3336',
            '--text' => '#e7e9ea',
            '--text-muted' => '#71767b',
            '--text-subtle' => '#536471',
        ],
    ],
    'settings' => [
        'accent' => ['type' => 'color', 'label' => 'Accent colour', 'default' => '#0f1419', 'token' => '--brand'],
        'feed_width' => ['type' => 'number', 'label' => 'Feed max width (px)', 'default' => 600, 'min' => 480, 'max' => 760, 'unit' => 'px', 'token' => '--twitter-feed'],
        'flat' => ['type' => 'checkbox', 'label' => 'Flat cards (no border)', 'default' => 0, 'token' => '--card-line', 'values' => ['1' => 'transparent', '0' => 'var(--line)']],
    ],
    'assets' => ['css' => ['assets/theme.css'], 'js' => ['assets/theme.js']],
    'hooks' => [
        'page.options' => 'twitter_page_options',
        'region.main.before' => 'twitter_category_back',
        'region.body.end' => 'twitter_compose_modal',
        'topic_list.rows' => 'twitter_topic_list_rows',
        'api.twitter_excerpt' => 'twitter_excerpt_api', // a feed row's "Show more": the full post and the first page of replies
        'upload.after_save' => 'twitter_upload_thumb',
        'region.composer.toolbar' => 'twitter_composer_toolbar',
        'editor.options' => 'twitter_editor_options',
        'user.settings_tab' => 'twitter_settings_field', // Settings → Preferences: a member's reply-thread colour
        'user.prefs_save' => 'twitter_prefs_save', // and what that form saves
        'topic.posts' => 'twitter_posts_lanes', // each post carries its writer's colour into views/post.php
    ],
];
