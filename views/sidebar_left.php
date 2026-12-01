<?php /* flatbb-view: sidebar_left@277b60b8760d (copied from app/views/sidebar_left.php; php flatbb theme:check twitter tells when the core template changes) */ ?>
<?php
/**
 * Left column (Twitter theme): the x.com-style pill navigation — Home, Categories, Notifications, Follow, Chat, Bookmarks, Profile —
 * then a Post button and the member chip at the rail's foot (the user_menu dropdown, its own template override).
 * The rail's second row is the category index (/categories): it replaced the old Explore/search row (the search field lives in
 * the right rail, header.right and the phone tab bar), so the categories of the site are one click from every page.
 * Follow and Chat only appear while their plugins are on, so the rail never links to a page that 404s.
 * The notification row stays the page's single [data-unread] element — app.js keeps its badge fresh — and it now sorts inside the
 * nav list (its prebuilt html passes through the item renderer); the layout drops it from header.right when a left rail exists.
 * Regions kept: sidebar.left.top/nav/bottom; region_list('sidebar.left.nav') and request_cache('left_nav_urls')
 * stay as in app/views/sidebar_left.php — the layout builds the phone drawer from that list.
 * sidebar.left.nav items may carry group: none (the main links), "community", "tools", or an id of their own with group_label.
 * Past setting nav_visible links (8; 0 = no limit) the rest fold under More, where the active link is never hidden.
 */
$me = me();
$own = $me !== null ? '/u/' . rawurlencode((string)$me['username']) : '';
$nav = [
  'latest' => ['label' => t('Home'), 'url' => url('/'), 'icon' => 'home', 'active' => in_array(current_path(), ['/', '/latest'], true), 'weight' => -70],
  // a section page (/c/<slug>) keeps Categories lit: the section is one entry of that list, and the breadcrumb line that used to say so is gone there
  'categories' => ['label' => t('Categories'), 'url' => url('/categories'), 'icon' => 'folder', 'active' => is_active_path('/categories') || is_active_path('/c'), 'weight' => -60],
];
if ($me !== null) {
  $unread = (int)notifications_unread();
  $nav['notifications'] = ['label' => t('Notifications'), 'url' => url('/notifications'), 'icon' => 'bell', 'active' => is_active_path('/notifications'), 'weight' => -50, // its own row markup: the unread badge is the page's single [data-unread]
    'html' => '<a class="side-link notif-btn' . (is_active_path('/notifications') ? ' active' : '') . '" href="' . h(url('/notifications')) . '">' . icon('bell')
      . '<span>' . t('Notifications') . '</span><b class="badge' . ($unread > 0 ? '' : ' hidden') . '" data-unread>' . $unread . '</b></a>'];
  if (plugin_enabled('follow')) $nav['following'] = ['label' => t('Following'), 'url' => url('/following'), 'icon' => 'users', 'active' => is_active_path('/following'), 'weight' => -40];
  if (plugin_enabled('messages')) $nav['messages'] = ['label' => t('Messages'), 'url' => url('/messages'), 'icon' => 'message', 'active' => is_active_path('/messages'), 'weight' => -30];
  $nav['profile'] = ['label' => t('Profile'), 'url' => user_url($me), 'icon' => 'user', 'active' => is_active_path($own), 'weight' => -10];
}

$nav = region_list('sidebar.left.nav', $nav, []);
unset($nav['growth'], $nav['leaderboard'], $nav['badges']); // the X rail keeps to a feed's own places: Growth, Leaderboard and the badge wall stay off this nav (their pages remain reachable by URL, from Growth's tabs and from profiles)
$heads = ['community' => t('Community'), 'tools' => t('Tools')];
$groups = [];
foreach ($nav as $item) {
  if (!is_array($item)) continue;
  $g = (string)($item['group'] ?? '');
  if ($g !== '' && !isset($heads[$g])) $heads[$g] = (string)($item['group_label'] ?? ucfirst($g));
  $groups[$g][] = $item;
}
request_cache('left_nav_urls', static fn(): array => array_values(array_filter(array_map(static fn($it): string => is_array($it) ? (string)($it['url'] ?? '') : '', $nav))));
$limit = max(0, (int)setting('nav_visible', '8'));
$seen = 0;
$shown = $more = '';
foreach (array_unique(array_merge([''], array_keys($heads))) as $g) { // the main links, Community, Tools, then groups of plugins' own
  $in = $out = '';
  foreach ($groups[$g] ?? [] as $item) {
    $a = (string)($item['html'] ?? '') !== '' ? (string)$item['html'] // a row that brings its own markup (the notification badge stays the single [data-unread])
      : '<a class="side-link' . (!empty($item['active']) ? ' active' : '') . '" href="' . h((string)$item['url']) . '">' . (!empty($item['icon']) ? icon_any((string)$item['icon']) : '')
      . '<span>' . h((string)$item['label']) . '</span>' . (!empty($item['badge']) ? '<b class="badge">' . h((string)$item['badge']) . '</b>' : '') . '</a>';
    if ($limit > 0 && ++$seen > $limit && empty($item['active'])) $out .= $a;
    else $in .= $a;
  }
  $head = $g !== '' ? '<h4 class="side-group">' . h($heads[$g]) . '</h4>' : '';
  if ($in !== '') $shown .= $head . $in;
  if ($out !== '') $more .= $head . $out;
}
?>
<?= region('sidebar.left.top') ?>
<nav class="side-nav twitter-nav" data-slot="sidebar.left.nav">
  <?= raw($shown) ?>
  <?php if ($more !== ''): ?><details class="side-more">
      <summary class="side-link"><?= icon('more') ?><span><?= t('More') ?></span></summary><?= raw($more) ?>
    </details><?php endif; ?>
</nav>
<?php if ($me !== null && can('post')): ?>
  <a class="btn btn-primary btn-block twitter-post-btn" href="<?= h(new_topic_url()) ?>"><span><?= t('New Topic') ?></span></a>
<?php endif; ?>
<?php if ($me !== null): ?>
  <?= raw(view('user_menu', ['me' => $me, 'items' => user_menu_items($me)])) ?>
<?php endif; ?>
<?= region('sidebar.left.bottom') ?>