<?php /* flatbb-view: topic_rows@5479646c54a6 (copied from app/views/topic_rows.php; php flatbb theme:check twitter tells when the core template changes) */ ?>
<?php /* flatbb-view: topic_rows@5479646c54a6 (copied from app/views/topic_rows.php; php flatbb theme:check twitter tells when the core template changes) */ ?>
<?php
/**
 * Topic rows (Twitter theme): avatar, a name/time header, the title, the opening post's first lines with their line breaks
 * kept (and a "Show more" link on its own line that assets/theme.js turns into the full post, loaded over AJAX from
 * /api/twitter_excerpt), then the action meta line.
 * Variables: topics (twitter_images: up to 3 pictures the first post still carries, each ['full' => url, 'thumb' => the small _thumb copy], twitter_excerpt / twitter_excerpt_more: the first lines of that post and whether a "Show more" is worth it — all added by the topic_list.rows filter in plugin.php), empty, hide_author (a member's own list on their profile: no avatar and name repeated on every row).
 * In-loop slots and filters (no DB queries allowed in their hooks): topic.title, topic_list.item.title_suffix, topic_list.item.meta, topic_list.item.after
 * The whole row is clickable (assets/theme.js, like x.com): the address sits in data-twitter-topic; clicks on links, buttons and text selection inside the row are not affected.
 * Row pictures open in the Image Gallery plugin's lightbox when that plugin is enabled (data-imgallery / data-imgallery-item plus one shared lightbox at the end). The full-size URL stays in src for the lightbox; srcset lets the grid use the thumb at 1x and the full picture at 2x. Without the plugin they are plain links to the topic.
 * Same slots, same places as app/views/topic_rows.php: only the markup around them changes.
 */
?>
<div class="topic-rows twitter-rows" data-slot="topic_list">
    <?php $gal = plugin_enabled('image_gallery'); /* emit the shared lightbox even when this page has no pictures: infinite scroll may append some later */ ?>
    <?php if ($topics === []): ?>
        <div class="empty"><?= icon('message') ?><p><?= h($empty) ?></p>
        </div>
    <?php endif; ?>
    <?php foreach ($topics as $t): $ctx = ['topic' => $t];
        $author = $t['user'] ?? null; ?>
        <article class="topic-row twitter-post<?= uid() > 0 ? ($t['unread'] ? ' unread' : ' read') : '' ?><?= (int)$t['is_pinned'] ? ' pinned' : '' ?>" data-topic-id="<?= (int)$t['id'] ?>" data-twitter-topic="<?= h(!empty($t['unread']) && (int)($t['read_post_id'] ?? 0) > 0 ? topic_unread_url($t) : topic_url($t)) ?>" data-slot="topic_list.item">
            <?php if (empty($hide_author)): ?><div class="row-avatar twitter-post-avatar"><?= avatar($author, 36) ?></div><?php endif; ?>
            <div class="row-main twitter-post-main">
                <div class="twitter-post-head">
                    <?php if (empty($hide_author)): ?>
                        <?= user_link($author, 'user-link plain') /* as in the thread: one name colour, no group colour on a byline */ ?>
                        <span class="muted" aria-hidden="true">·</span>
                    <?php endif; ?>
                    <a class="muted" href="<?= h(topic_url($t)) ?>"><?= time_tag((int)$t['created_at']) ?></a>
                    <?php if ((int)$t['is_pinned']): ?><span class="row-icon row-icon-pin" title="<?= t('Pinned') ?>"><?= icon('pin') ?></span><?php endif; ?>
                    <?php if ((int)$t['is_locked']): ?><span class="row-icon" title="<?= t('Locked') ?>"><?= icon('lock') ?></span><?php endif; ?>
                </div>
                <h3 class="row-title" dir="auto">
                    <a href="<?= h(!empty($t['unread']) && (int)($t['read_post_id'] ?? 0) > 0 ? topic_unread_url($t) : topic_url($t)) ?>"><?= raw(hook('topic.title', h($t['title']), ['topic' => $t, 'where' => 'list'])) ?></a>
                    <?= slot('topic_list.item.title_suffix', $ctx) ?>
                </h3>
                <?php if (!empty($t['twitter_excerpt'])): ?>
                    <div class="row-excerpt" dir="auto"><div class="row-excerpt-text"><?= raw(twitter_excerpt_html($t['twitter_excerpt'])) ?></div><?php if (!empty($t['twitter_excerpt_more'])): ?><button type="button" class="row-more" data-read-more="<?= h(url('/api/twitter_excerpt', ['id' => (int)$t['id']])) ?>" data-more="<?= t('Show more') ?>" data-less="<?= t('Show less') ?>" data-loading="<?= t('Loading…') ?>" aria-expanded="false"><?= t('Show more') ?></button><?php endif; ?></div>
                <?php endif; ?>
                <?php $imgs = $t['twitter_images'] ?? []; if ($imgs !== []): ?>
                    <div class="twitter-media twitter-media-n<?= count($imgs) ?>"<?= h($gal ? ' data-imgallery' : '') ?> dir="auto">
                        <?php foreach ($imgs as $img): $full = (string)($img['full'] ?? $img['thumb'] ?? ''); $thumb = (string)($img['thumb'] ?? $full); ?><a class="twitter-media-cell" href="<?= h(topic_url($t)) ?>"><img src="<?= h($full) ?>"<?php if ($thumb !== $full): ?> srcset="<?= h($thumb . ' 1x, ' . $full . ' 2x') ?>"<?php endif; ?> alt="" loading="lazy"<?= h($gal ? ' data-imgallery-item' : '') ?>></a><?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="row-meta">
                    <span class="meta" title="<?= t('Replies') ?>"><?= icon('message') ?><?= human_number((int)$t['reply_count']) ?></span>
                    <span class="meta" title="<?= t('Views') ?>"><?= icon('eye') ?><?= human_number((int)$t['view_count']) ?></span>
                    <?php if ((int)$t['reply_count'] > 0 && $t['last_user']): ?><span class="meta" title="<?= t('Last reply') ?>"><?= icon('reply') ?><?= user_link($t['last_user'], 'user-link plain') ?></span><?php endif; ?>
                    <a class="meta row-time" href="<?= h(url('/post/' . (int)$t['last_post_id'])) ?>" title="<?= t('Last reply') ?>"><?= time_tag((int)$t['last_post_at']) ?></a>
                    <?php foreach ($t['tags'] as $tg): ?><a class="meta row-tag" href="<?= h(tag_url($tg)) ?>">#<?= h($tg['name']) ?></a><?php endforeach; ?>
                    <?= slot('topic_list.item.meta', $ctx) ?>
                </div>
            </div>
            <?= slot('topic_list.item.after', $ctx) ?>
        </article>
    <?php endforeach; ?>
</div>
<?php if ($gal): ?><?= raw(twitter_gallery_lightbox()) ?><?php endif; ?>