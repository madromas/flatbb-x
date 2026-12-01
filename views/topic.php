<?php /* flatbb-view: topic@8ce976f1d815 (copied from app/views/topic.php; php flatbb theme:check twitter tells when the core template changes) */ ?>
<?php

/**
 * Topic page (Twitter theme). Variables: topic, posts, page, pagination, can_reply, new_from.
 * Regions: topic.header, topic.actions, topic.replies_after, composer.extra — all kept, only placed as on X: the opening post's page gets a
 * back row (chevron + title) above the poster line, the numbers bar is not shown, the Bookmark button moves into that
 * post's action row and the Manage dropdown to the right of its poster line (they travel to post.php inside `head`).
 * Later pages keep one bar with the same buttons above the replies.
 * The opening post stays a row of the stream, as it always was: its own article with the head, closed by its action row,
 * and the page's comments listed flat below it. Only a comment that answers another comment nests — twitter_reply_tree()
 * hangs that answer under the comment it answers and twitter_replies_html() renders each level under the one above
 * (plugin.php, assets/theme.css draws the rail and the lane). The opening post never holds comments.
 * Two composers, as on X: the page's own reply box ($composer_html) sits right under the opening post and answers the
 * topic, and a post's Reply button opens the one hidden inline composer ($inline_reply_html) under the row it answers
 * (assets/theme.js), so a member also answers a comment in place. A page that cannot be answered prints a single line in
 * place of the box instead (sign in, locked, reply denied, a hold).
 */
$me = me();
$manage = can_manage_topic($topic);
$first = $posts[0] ?? null;
$merge = $first !== null && (int)$first['floor'] === 0;
$back = !empty($topic['category']) && is_array($topic['category']) ? category_url($topic['category']) : url('/'); // the chevron's address when there is no page to return to: the topic's category (assets/theme.js goes back otherwise)
$actions = [];
// .act: the theme shows it in the opening post's action row, as an icon alone — the label is the tooltip, and the hidden
// span is what app.js rewrites on the AJAX reply (it sets the title from the span's text, so the button must keep one)
if ($me) $actions['bookmark'] = ['html' => action_form(url('/t/' . $topic['id'] . '/bookmark'), '<button type="submit" class="act' . ($topic['bookmarked'] ? ' active' : '') . '" data-bookmark title="' . h($topic['bookmarked'] ? t('Bookmarked') : t('Bookmark')) . '" aria-label="' . h($topic['bookmarked'] ? t('Bookmarked') : t('Bookmark')) . '">' . icon('bookmark') . '<span class="hidden">' . h($topic['bookmarked'] ? t('Bookmarked') : t('Bookmark')) . '</span></button>', [], 'inline')];
// Edit is not repeated here: the opening post carries its own Edit, which opens the topic editor
$actions = region_list('topic.actions', $actions, ['topic' => $topic]);
ob_start(); ?>
<h1 class="topic-title" dir="auto">
    <?php if ((int)$topic['is_pinned']): ?><span class="row-icon row-icon-pin" title="<?= t('Pinned') ?>"><?= icon('pin') ?></span><?php endif; ?>
    <?php if ((int)$topic['is_locked']): ?><span class="row-icon" title="<?= t('Locked') ?>"><?= icon('lock') ?></span><?php endif; ?>
    <?= raw(hook('topic.title', h($topic['title']), ['topic' => $topic, 'where' => 'page'])) ?>
</h1>
<?php $title_html = (string)ob_get_clean();
ob_start(); ?>
<?= category_badge($topic['category']) ?>
<span class="stat" title="<?= t('Replies') ?>"><?= icon('reply') ?><?= (int)$topic['reply_count'] ?></span>
<span class="stat" title="<?= t('Views') ?>"><?= icon('eye') ?><?= (int)$topic['view_count'] ?></span>
<?php if ((int)$topic['is_deleted'] === 1): ?><span class="flag flag-danger"><?= t('Deleted') ?></span><?php elseif ((int)$topic['is_deleted'] === REVIEW_PENDING): ?><span class="flag flag-pending"><?= icon('clock') ?><?= t('Awaiting approval') ?></span><?php endif; ?>
<?php $stats_html = (string)ob_get_clean();
ob_start(); ?>
<?php if (is_mod() || $manage): ?>
    <div class="dropdown" data-dropdown>
        <button type="button" class="btn btn-sm dropdown-toggle" title="<?= t('Manage') ?>" aria-label="<?= t('Manage') ?>"><?= icon('more') ?></button>
        <div class="dropdown-menu">
            <?php if (is_mod()): ?>
                <?= action_form(url('/t/' . $topic['id'] . '/action'), '<button type="submit">' . icon('pin') . ((int)$topic['is_pinned'] ? t('Unpin') : t('Pin')) . '</button>', ['action' => (int)$topic['is_pinned'] ? 'unpin' : 'pin']) ?>
                <?php if ((int)$topic['is_pinned']): ?><?= action_form(url('/t/' . $topic['id'] . '/action'), '<button type="submit">' . icon('arrow-up') . t('Move to top') . '</button>', ['action' => 'pin']) ?><?php endif; ?>
                <?= action_form(url('/t/' . $topic['id'] . '/action'), '<button type="submit">' . icon('lock') . ((int)$topic['is_locked'] ? t('Unlock') : t('Lock')) . '</button>', ['action' => (int)$topic['is_locked'] ? 'unlock' : 'lock']) ?>
                <form method="post" action="<?= h(url('/t/' . $topic['id'] . '/action')) ?>" class="dropdown-form"><?= csrf_field() ?><input type="hidden" name="action" value="move"><select name="category_id" data-twitter-move>
                        <option value=""><?= t('Move to…') ?></option><?php foreach (categories() as $c): if ((int)$c['id'] === (int)$topic['category_id']) continue; ?><option value="<?= (int)$c['id'] ?>"><?= h($c['name']) ?></option><?php endforeach; ?>
                    </select></form>
            <?php endif; ?>
            <?php if ((int)$topic['is_deleted'] === REVIEW_PENDING && is_mod()): ?>
                <a href="<?= h(url('/review')) ?>"><?= icon('shield') ?><?= t('Review queue') ?></a>
            <?php elseif ((int)$topic['is_deleted'] === 1 && is_mod()): ?>
                <?= action_form(url('/t/' . $topic['id'] . '/action'), '<button type="submit">' . icon('refresh') . t('Restore') . '</button>', ['action' => 'restore']) ?>
            <?php elseif ((int)$topic['is_deleted'] !== 1): ?>
                <?= action_form(url('/t/' . $topic['id'] . '/action'), '<button type="submit" class="danger">' . icon('trash') . t('Delete topic') . '</button>', ['action' => 'delete'], '', t('Delete this topic?')) ?>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php $manage_html = trim((string)ob_get_clean()); // the Manage dropdown: on the opening post it sits at the right of the poster line (head['manage'])
$header_region = region('topic.header', ['topic' => $topic]);
$bar_items = $merge ? array_filter($actions, static fn(string $k): bool => $k !== 'bookmark', ARRAY_FILTER_USE_KEY) : $actions; // the opening post's page carries the Bookmark in its action row instead
$actions_html = implode('', array_map(static fn($a): string => (string)($a['html'] ?? ''), $bar_items));
$tools_html = '<div class="topic-tools" data-slot="topic.actions">' . $actions_html . ($merge ? '' : $manage_html) . '</div>';
$bar_html = $merge ? $tools_html : '<div class="topic-bar"><div class="topic-meta">' . $stats_html . '</div>' . $tools_html . '</div>'; // merged: no numbers bar (the theme hides topic-meta), only the slot with any extra plugin actions 
// The page's reply box — or the line that stands in for it: sign in, locked, reply denied, a hold notice — is assembled
// here and printed under the opening post on the topic's first page (as on X, where you answer the tweet before reading
// the comments); later pages have no opening post, so it keeps to the foot of the stream there. It is the page's
// [data-composer] form, the one the core's reply-target and quote machinery fills, and it answers the topic (reply_to
// empty). Its Reply pill is not in this template: the composer.toolbar filter in plugin.php puts it at the end of the
// editor toolbar, and assets/theme.js folds the box into x.com's one-line state until it is clicked.
ob_start();
if ($can_reply): ?>
    <section class="composer twitter-reply" id="reply" data-slot="composer">
        <form method="post" action="<?= h(url('/t/' . $topic['id'] . '/reply')) ?>" data-ajax="1" data-composer>
            <?= csrf_field() ?>
            <input type="hidden" name="reply_to" value="" data-reply-to>
            <div class="reply-target hidden" data-reply-target><?= icon('reply') ?><span></span><button type="button" class="link" data-clear-reply><?= t('cancel') ?></button></div>
            <div class="twitter-reply-row">
                <div class="twitter-reply-avatar"><?= $me !== null ? avatar($me, 40) : '' ?></div>
                <div class="twitter-reply-main">
                    <?php $reply_vals = (array)hook('composer.values', ['body' => ''], ['mode' => 'reply', 'topic' => $topic]); ?>
                    <?= editor('body', (string)($reply_vals['body'] ?? ''), t('Write your reply…'), ['scope' => 'reply-' . (int)$topic['id'], 'ctx' => ['topic' => $topic]]) ?>
                    <?= region('composer.extra', ['topic' => $topic]) ?>
                </div>
            </div>
        </form>
    </section>
<?php elseif (($reply_denied ?? '') !== ''): ?>
    <div class="empty reply-denied"><?= icon('lock') ?><p><?= h((string)$reply_denied) ?></p>
    </div>
<?php elseif (($hold ?? []) !== []): ?>
    <?= raw(post_hold_notice($hold)) ?>
<?php elseif ($me === null): ?>
    <div class="composer-locked"><?= icon('user') ?><span><?= t('Sign in to reply.') ?></span><a class="btn btn-primary btn-sm" href="<?= h(url('/login', ['back' => current_path()])) ?>"><?= t('Sign in') ?></a></div>
<?php elseif ((int)$topic['is_locked']): ?>
    <div class="composer-locked"><?= icon('lock') ?><span><?= t('This topic is locked.') ?></span></div>
<?php endif;
$composer_html = (string)ob_get_clean();
// The second composer: a post's Reply button (views/post.php marks every one of them data-twitter-reply) opens it under
// that post. One box for the whole page, kept hidden until a click, so no editor is printed once per reply.
// assets/theme.js moves it under the row it answers, fills reply_to, writes the "Reply to @name" placeholder into the text
// area and moves the Cancel button below into the editor toolbar (emoji, image … Cancel, Reply). It is not a
// [data-composer] form on purpose: the core's reply-target and quote buttons look for the page box above, and the theme's
// own handlers own this one.
ob_start();
if ($can_reply): ?>
    <section class="composer twitter-inline-reply" data-twitter-inline-reply data-twitter-reply-label="<?= t('Reply to @%s') ?>" hidden aria-label="<?= t('Reply') ?>">
        <form method="post" action="<?= h(url('/t/' . $topic['id'] . '/reply')) ?>" data-ajax="1">
            <?= csrf_field() ?>
            <input type="hidden" name="reply_to" value="" data-reply-to>
            <?= editor('body', '', t('Write your reply…'), ['scope' => 'reply-inline-' . (int)$topic['id'], 'ctx' => ['topic' => $topic]]) ?>
            <button type="button" class="twitter-inline-cancel" data-twitter-inline-cancel><?= t('cancel') ?></button>
        </form>
    </section>
<?php endif;
$inline_reply_html = (string)ob_get_clean();
?>
<article class="topic-page<?= $merge ? ' topic-merged' : '' ?>" data-topic-id="<?= (int)$topic['id'] ?>">
    <?php /* The head belongs to the page, never to the opening post: a sticky box is confined to its own containing block, so
             inside the article it could only stay pinned while that one post was on screen. Here it is the page's own child
             and stays pinned down the whole thread (assets/theme.css, body.page-topic .topic-head). The first page's title
             is not repeated in it — it leads the post's own text column (views/post.php) — so the row carries the back
             chevron, the label and the topic's extra tools; later pages, which have no opening post, add the title. */ ?>
    <header class="topic-head" data-slot="topic.header">
        <div class="twitter-topic-top"><a class="twitter-back" href="<?= h($merge ? url('/') : $back) ?>" data-twitter-back title="<?= t('Back') ?>"><?= icon('chevron-left') ?></a><h2 class="twitter-head-label"><?= t('Posts') ?></h2><?php if (!$merge): ?><?= raw($title_html) ?><?php endif; ?></div>
        <?= raw($bar_html) ?>
    </header>
    <?= raw($header_region) ?>
    <div class="post-stream" data-slot="topic.posts">
        <?php
        /* The opening post is printed on its own, with no replies column: twitter_reply_tree() (plugin.php) keeps it out
           of the threading, so it closes with its action row and the composer, and the comments follow it flat. Only a
           comment that answers another comment nests, and twitter_replies_html() renders each level under the one above. */
        $tree = twitter_reply_tree($posts);
        $opening = null;
        if ($merge) {
            foreach ($tree as $k => $node) {
                if ((int)$node['floor'] !== 0) continue;
                $opening = $node;
                unset($tree[$k]);
                break;
            }
            $tree = array_values($tree);
        }
        ?>
        <?php if ($opening !== null): ?>
            <?= view('post', ['post' => $opening, 'topic' => $topic, 'head' => ['title' => $title_html, 'bookmark' => (string)($actions['bookmark']['html'] ?? ''), 'manage' => $manage_html], 'replies' => '']) ?>
            <?= raw($composer_html) ?>
        <?php endif; ?>
        <?= raw(twitter_replies_html($tree, $topic, (int)($new_from ?? 0))) ?>
        <?= raw($inline_reply_html) ?>
    </div>
    <?= raw($pagination) ?>
    <?= region('topic.replies_after', ['topic' => $topic]) ?>
    <?php if (!$merge): ?><?= raw($composer_html) ?><?php endif; ?>
</article>