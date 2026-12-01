<?php /* flatbb-view: post@903b5ba96424 (copied from app/views/post.php; php flatbb theme:check twitter tells when the core template changes) */ ?>
<?php
/**
 * One post in the stream (Twitter theme). Variables: post, topic, head (the opening post on its page: from the theme's
 * topic.php — the title, printed at the top of the post's own body in its text column, plus the topic Bookmark button
 * (shown in this post's action row) and the Manage dropdown (shown at the right of the poster line), X-style). The page's
 * own head — back chevron, label, tools — is not printed here: topic.php writes it outside the article, where it can stay
 * pinned down the whole thread (assets/theme.css).
 * depth (0 for a reply in the stream, 1–3 inside a thread: twitter_reply_tree() in plugin.php), fold (true when this
 * answer waits in the group's capped tail, behind the "Show N more replies" button: twitter_replies_html() in plugin.php)
 * and replies (the html of the answers to this post, rendered by twitter_replies_html() and printed here inside the
 * .tw-replies column that assets/theme.css draws the rail into). A nested answer carries no floor number and no
 * "replying to" chip: the rail and the block above it already say what it answers.
 * A reply's action row keeps Reply and Like alone, in that order and each with its number (data-twitter-reply opens the
 * inline box that views/topic.php holds, assets/theme.js moves it under the row); Quote, Edit, Delete, Restore, Ban, Link
 * and plugin additions fold into the "…" dropdown beside them. The opening post keeps the whole row — Reply, Like,
 * Bookmark, Quote, Edit, Link — as icons only, each name in its tooltip: the numbers are the only words it writes. Its
 * Reply opens that same box: the page's own reply box under the opening post answers the topic, this inline one answers a
 * single comment.
 * In-loop slots (no DB in hooks): post.before, post.name, post.meta, post.content_after, post.actions (list), post.after
 */
$head = $head ?? null;
$depth = (int)($depth ?? 0);
$replies = (string)($replies ?? '');
$fold = !empty($fold); // this answer waits in the group's capped tail (plugin.php, twitter_replies_html)
$child_depth = $depth < 3 ? $depth + 1 : 3;
$lane = (string)($post['twitter_lane'] ?? ''); // the writer's reply-thread colour (plugin.php, twitter_posts_lanes); '' keeps the depth's own
$u = $post['user'];
$deleted = (int)$post['is_deleted'] === 1;
$pending = (int)$post['is_deleted'] === REVIEW_PENDING; // waiting for review: its author and the moderators see it, marked
$ctx = ['post' => $post, 'topic' => $topic];
$actions = [];
$is_first = $head !== null; // the page's opening post: its row carries the whole set, a comment folds the rest into "…"
$reply_total = $is_first ? (int)($topic['reply_count'] ?? 0) : (int)($post['reply_count'] ?? 0); // a comment's own answers, counted by twitter_posts_lanes (one query for the page)
$can_reply = can('reply') && ((int)$topic['is_locked'] === 0 || is_mod());
// The opening post writes no word beside its icons — the row is icons and numbers, every name in the button's tooltip, as
// x.com's row is. A comment keeps its labels: its row shows only Reply and Like, and the buttons that fold into the "…"
// menu need a word to be readable there. $words() is that one switch.
$words = static fn(string $text): string => $is_first ? '' : '<span>' . $text . '</span>';
$replies_html = $is_first || $reply_total > 0 ? '<span class="act-count">' . $reply_total . '</span>' : '';
if (uid() > 0 && !$deleted && !$pending) {
    if ($can_reply) {
        // Every post opens the box under its own row (views/topic.php's shared inline composer, assets/theme.js moves it):
        // the page's own reply box answers the topic, this one answers the comment whose Reply was pressed.
        $actions['reply'] = ['html' => '<button type="button" class="act" title="' . t('Reply') . '" aria-label="' . t('Reply') . '" data-twitter-reply="' . (int)$post['id'] . '" data-username="' . h($u['username'] ?? '') . '">' . icon('message') . $replies_html . '</button>', 'weight' => -60];
    }
    $actions['like'] = ['html' => action_form(url('/post/' . $post['id'] . '/like'), '<button type="submit" class="act' . ($post['liked'] ? ' active' : '') . '" data-like title="' . ($post['liked'] ? t('Unlike') : t('Like')) . '">' . icon('heart') . '<span data-count>' . ((int)$post['like_count'] ?: '') . '</span></button>', [], 'inline'), 'weight' => -50];
    if ($can_reply) {
        $actions['quote'] = ['html' => '<button type="button" class="act" title="' . t('Quote') . '" data-quote-post="' . (int)$post['id'] . '">' . icon('quote') . $words(t('Quote')) . '</button>', 'weight' => -30];
    }
    if (can_edit_post($post)) {
        $actions['edit'] = ['html' => '<a class="act" title="' . t('Edit') . '" href="' . h((int)$post['floor'] === 0 ? url('/t/' . $topic['id'] . '/edit') : url('/post/' . $post['id'] . '/edit')) . '">' . icon('edit') . $words(t('Edit')) . '</a>', 'weight' => -20];
        if ((int)$post['floor'] > 0) $actions['delete'] = ['html' => action_form(url('/post/' . $post['id'] . '/delete'), '<button type="submit" class="act danger">' . icon('trash') . '<span>' . t('Delete') . '</span></button>', [], 'inline', t('Delete this reply?'))];
    }
} elseif ((int)$post['like_count'] > 0) {
    $actions['like'] = ['html' => '<span class="act" title="' . t('Like') . '">' . icon('heart') . '<span data-count>' . (int)$post['like_count'] . '</span></span>', 'weight' => -50]; // data-count: the theme keeps only the count visible on the opening post
}
if (!isset($actions['reply']) && $is_first && !$deleted && !$pending) { // no one to answer with (a guest, a locked topic): the opening post still carries the topic's total
    $actions['reply'] = ['html' => '<span class="act act-static" title="' . t('Replies') . '">' . icon('message') . $replies_html . '</span>', 'weight' => -60];
}
if ($pending && can_edit_post($post)) { // while it waits its author may still fix or withdraw it
    $actions['edit'] = ['html' => '<a class="act" title="' . t('Edit') . '" href="' . h((int)$post['floor'] === 0 ? url('/t/' . $topic['id'] . '/edit') : url('/post/' . $post['id'] . '/edit')) . '">' . icon('edit') . '<span>' . t('Edit') . '</span></a>'];
    if ((int)$post['floor'] > 0) $actions['delete'] = ['html' => action_form(url('/post/' . $post['id'] . '/delete'), '<button type="submit" class="act danger">' . icon('trash') . '<span>' . t('Delete') . '</span></button>', [], 'inline', t('Delete this reply?'))];
}
if ($deleted && is_mod()) $actions['restore'] = ['html' => action_form(url('/post/' . $post['id'] . '/delete'), '<button type="submit" class="act">' . icon('refresh') . '<span>' . t('Restore') . '</span></button>', ['action' => 'restore'], 'inline')];
$author_group = $u !== null ? group_by_id((int)($u['group_id'] ?? 0)) : null; // cached: no query in the loop
if (is_mod() && $u !== null && (int)$u['id'] !== uid() && !(int)($author_group['is_admin'] ?? 0) && !(int)($author_group['is_mod'] ?? 0)) {
    $actions['moderate'] = ['html' => '<a class="act" href="' . h(url('/u/' . rawurlencode((string)$u['username']) . '/moderate')) . '" title="' . t('Ban or delete this member') . '">' . icon('lock') . '<span>' . t('Ban') . '</span></a>', 'weight' => 90];
}
$actions['link'] = ['html' => '<a class="act" href="' . h(url('/post/' . $post['id'])) . '" data-copy="' . h(absolute_url('/post/' . $post['id'])) . '" title="' . t('Copy link to this post') . '">' . icon('link') . $words(t('Link')) . '</a>', 'weight' => -10];
if ($head !== null && (string)($head['bookmark'] ?? '') !== '') $actions['bookmark'] = ['html' => (string)$head['bookmark'], 'weight' => -40]; // the topic's Bookmark joins the opening post's action row, like X's bookmark under a tweet
$actions = region_list('post.actions', $actions, $ctx);
// The opening post keeps its full row, in that weight order: Reply, Like, Bookmark, Quote, Edit, Link (then whatever else a
// plugin or the staff adds). A comment's row keeps Reply and Like — first the answers, then the likes — and everything else
// (Quote, Edit, Delete, Restore, Ban, Link and whatever a plugin adds) folds into the "…" menu beside them, as x.com does.
$primary = [];
$more = [];
if ($is_first) {
    $primary = $actions;
} else {
    foreach (['reply', 'like'] as $key) if (isset($actions[$key])) $primary[$key] = $actions[$key];
    foreach ($actions as $key => $a) if (!isset($primary[$key])) $more[$key] = $a;
}
?>
<?= slot('post.before', $ctx) ?>
<article class="post<?= $deleted ? ' deleted' : '' ?><?= $pending ? ' post-pending' : '' ?><?= (int)$post['floor'] === 0 ? ' first' : '' ?><?= $depth > 0 ? ' tw-reply' : '' ?><?= $replies !== '' ? ' tw-has-replies' : '' ?>" id="post-<?= (int)$post['id'] ?>" data-post-id="<?= (int)$post['id'] ?>" data-floor="<?= (int)$post['floor'] ?>" data-depth="<?= (int)$depth ?>"<?= $fold ? ' data-twitter-fold="1"' : '' ?> data-slot="post"<?= $lane !== '' ? ' style="--tw-lane:' . h($lane) . '"' : '' ?>>
    <?php /* tw-row: the head and the body of this post only — the answers to it live outside, so a reply row can be
             hovered (assets/theme.css) without lighting up the thread below it, as the reference thread does
             (.post-row is the core's post list row, hence the theme's own name here) */ ?>
    <div class="tw-row">
    <header class="post-head">
        <div class="post-avatar"><?= avatar($u, (int)$post['floor'] === 0 ? 40 : 28) /* the opening post leads the page; every reply wears the thread's smaller avatar (assets/theme.css rings it in its lane) */ ?></div>
        <div class="post-who">
            <div class="post-name">
                <?= user_link($u, 'user-link plain') /* one name colour here, as on x.com: the core's group colour is a list affordance, not a byline one */ ?>
                <?php if ($head !== null && $u !== null && (string)($u['username'] ?? '') !== ''): /* the opening post prints the @handle on a line of its own under the name, as x.com does — always, so a member without a display name still reads as @name */ ?><span class="twitter-post-handle muted">@<?= h((string)$u['username']) ?></span><?php endif; ?>
                <?php if ($pending): ?><span class="flag flag-pending"><?= icon('clock') ?><?= t('Awaiting approval') ?></span><?php endif; ?>
                <?= slot('post.name', $ctx) /* growth's level pill and any other byline plugin: assets/theme.css keeps them off the byline */ ?>
            </div>
            <?php if ($head === null): /* the opening post's time lives under its words (twitter_stamp below), so this separator has nothing to join there */ ?><span class="muted" aria-hidden="true">·</span><?php endif; ?>
            <div class="post-meta">
                <?php if ($head === null): ?><a class="post-time" href="<?= h(url('/post/' . $post['id'])) ?>"><?= time_tag((int)$post['created_at']) ?></a><?php endif; ?>
                <?php if ((int)$post['edit_count'] > 0): ?><span class="post-edited" title="<?= t('Edited %s', human_time((int)$post['edited_at'])) ?>"><?= icon('edit') ?> <?= t('edited') ?></span><?php endif; ?>
                <?= slot('post.meta', $ctx) ?>
            </div>
        </div>
        <span class="post-floor">#<?= (int)$post['floor'] + 1 ?></span>
        <?php if ($head !== null && (string)($head['manage'] ?? '') !== ''): // the topic Manage dropdown, at the right of the poster line like X's per-tweet menu ?><div class="twitter-post-manage"><?= raw((string)$head['manage']) ?></div><?php endif; ?>
    </header>
    <div class="post-body">
        <?php if ($head !== null && (string)($head['title'] ?? '') !== ''): /* the topic's title leads the post's own text column, as a tweet's words do; the page's top row keeps the back chevron alone */ ?>
            <?= raw((string)$head['title']) ?>
        <?php endif; ?>
        <?php if ($post['reply_to'] && $depth === 0): /* a nested answer already sits inside the post it answers */ ?>
            <a class="reply-quote" href="#post-<?= (int)$post['reply_to']['id'] ?>"><?= icon('reply') ?><b><?= h(isset($post['reply_to']['user']) ? user_name($post['reply_to']['user']) : t('deleted')) ?></b><span><?= h($post['reply_to']['excerpt']) ?></span></a>
        <?php endif; ?>
        <?php if ($deleted): ?>
            <div class="post-content muted"><em><?= t('This reply was deleted.') ?></em></div>
            <?php if (is_mod()): /* the staff can read what was deleted, folded away: pictures of a deleted post stay out of the page */ ?>
                <details class="post-deleted">
                    <summary><?= t('Show what was deleted') ?></summary>
                    <div class="post-content" dir="auto"><?= raw($post['body_html']) ?></div>
                </details>
            <?php endif; ?>
        <?php else: ?>
            <div class="post-content" dir="auto"><?= raw($post['body_html']) ?></div>
        <?php endif; ?>
        <?php if ($head !== null): /* x.com's stamp under the words: the moment it was written, then the topic's views */ ?>
            <div class="post-stamp">
                <?= raw(twitter_stamp((int)$post['created_at'])) ?>
                <span class="post-views" title="<?= t('Views') ?>"> · <?= human_number((int)($topic['view_count'] ?? 0)) ?></span> <?= t('View') ?>
            </div>
        <?php endif; ?>
        <?php if ((int)$post['floor'] === 0 && !empty($topic['tags'])): ?><div class="post-tags"><?php foreach ($topic['tags'] as $tg): ?><?= tag_badge($tg) ?><?php endforeach; ?></div><?php endif; ?>
        <?= slot('post.content_after', $ctx) ?>
        <footer class="post-actions" data-slot="post.actions">
            <?php foreach ($primary as $a): ?><?= raw($a['html'] ?? '') ?><?php endforeach; ?>
            <?php if ($more !== []): ?>
                <div class="dropdown tw-post-more" data-dropdown>
                    <button type="button" class="btn btn-sm dropdown-toggle" title="<?= t('More') ?>" aria-label="<?= t('More') ?>" aria-haspopup="true"><?= icon('more') ?></button>
                    <div class="dropdown-menu tw-post-more-menu">
                        <?php foreach ($more as $a): ?><?= raw($a['html'] ?? '') ?><?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </footer>
    </div>
    </div>
    <?php if ($replies !== ''): /* the answers to this post, one column per level: assets/theme.css draws its rail and elbow */ ?><div class="tw-replies" data-depth="<?= (int)$child_depth ?>"><?= raw($replies) ?></div><?php endif; ?>
</article>
<?= slot('post.after', $ctx) ?>