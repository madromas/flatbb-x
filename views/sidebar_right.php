<?php /* flatbb-view: sidebar_right@b1b22fd237ae (copied from app/views/sidebar_right.php; php flatbb theme:check twitter tells when the core template changes) */ ?>
<?php
/**
 * Right column (Twitter theme): the search field, then the stack of cards.
 * Variables: cards (array of html keyed by id), show_search (false when embedded in the profile aside, which already has the outer right rail's search). Regions kept: sidebar.right.top/cards/bottom; each card keeps its data-card key.
 * The category block was dropped (the left rail already links /categories); it carried no region() call, only a data-slot marker.
 */
?>
<?php if ($show_search ?? true): ?>
<form class="search-form twitter-search" action="<?= h(url('/search')) ?>" method="get" role="search">
  <?= icon('search') ?>
  <input type="search" name="q" placeholder="<?= t('Search') ?>" value="<?= h(get_str('q', 200)) ?>" aria-label="<?= t('Search') ?>" autocomplete="off">
</form>
<?php endif; ?>
<?= region('sidebar.right.top') ?>
<div class="card-stack" data-slot="sidebar.right.cards">
<?php foreach ($cards as $key => $html): ?>
  <div class="card-slot" data-card="<?= h((string)$key) ?>"><?= is_array($html) ? ($html['html'] ?? '') : $html ?></div>
<?php endforeach; ?>
</div>
<?= region('sidebar.right.bottom') ?>
