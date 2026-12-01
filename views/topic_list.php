<?php /* flatbb-view: topic_list@a05ce258c8e5 (copied from app/views/topic_list.php; php flatbb theme:check twitter tells when the core template changes) */ ?>
<?php
/**
 * List page body (Twitter theme): a sticky head with the page title and the tabs, a composer row, then the feed.
 * Variables: title, tabs (html), sub_tabs, topics, pagination, heading, empty, new (Latest lists: since, cats)
 * Kept from app/views/topic_list.php: $heading, $tabs (main.tabs + main.toolbar), $sub_tabs, the list-new box,
 * region topic_list.before/after, view topic_rows, list_more_html() and $pagination.
 */
$me = me();
$has_heading = trim((string)($heading ?? '')) !== '';
?>
<?= raw($heading) ?>
<header class="twitter-feed-head">
    <?= raw($tabs) ?>
    <?= raw($sub_tabs ?? '') ?>
</header>
<div class="list-card twitter-list">
    <?php $new = $new ?? null;
    if (is_array($new)): ?>
        <div class="list-new" data-new-topics="<?= h(url('/api/new_topics', ['since' => (int)$new['since']] + ($new['cats'] !== [] ? ['c' => implode(',', $new['cats'])] : []))) ?>" data-one="<?= t('See 1 new or updated topic') ?>" data-many="<?= t('See %d new or updated topics') ?>" hidden><button type="button" class="list-new-btn"></button></div>
    <?php endif; ?>
    <?= region('topic_list.before', ['topics' => $topics]) ?>
    <?= view('topic_rows', ['topics' => $topics, 'empty' => $empty]) ?>
</div>
<?= region('topic_list.after', ['topics' => $topics]) ?>
<?= raw(list_more_html($pagination)) ?>
<?= raw($pagination) ?>
<?php if ($me !== null && can('post')): ?><a class="twitter-fab" href="<?= h(new_topic_url()) ?>" aria-label="<?= t('New Topic') ?>" title="<?= t('New Topic') ?>"><?= icon('plus') ?></a><?php endif; ?>