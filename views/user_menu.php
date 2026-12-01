<?php /* flatbb-view: user_menu@064df1b207a0 (copied from app/views/user_menu.php; php flatbb theme:check twitter tells when the core template changes) */ ?>
<?php
/**
 * The account dropdown (Twitter theme): its toggle is the twitter-account chip at the foot of the left rail (avatar, name, handle),
 * clicking it opens the menu upward. Who is signed in (avatar, name, labels), a strip of their numbers, the menu in groups, Sign out.
 * The Prefs group also carries the menu's own language switch: one line with the current pack that opens a folded list of
 * POST /language entries, so the packs never stretch the menu sideways. Phones already have the quick-prefs language row at
 * the top of the menu (quick_prefs_html), so assets/theme.css drops this one there.
 * Variables: me, items (the header.user_menu list: label, url, icon, count, group "you" or "site", weight).
 * Regions: header.user_menu.labels (short labels under the name), header.user_menu.stats (list: label, value, url); then the
 * shared member.labels, member.stats and member.actions with place "menu" (the same regions the sidebar card and the profile run;
 * the actions sit under the numbers, full width: a daily check-in, say) — every region and data-slot kept as in app/views/user_menu.php.
 */
$ctx = ['user' => $me];
$mctx = ['user' => $me, 'self' => true, 'place' => 'menu'];
$g = group_by_id((int)$me['group_id']);
$stats = region_list('member.stats', region_list('header.user_menu.stats', [
    'points' => ['label' => t('Points'), 'value' => human_number((int)$me['points']), 'url' => url('/points')],
    'topics' => ['label' => t('Topics'), 'value' => human_number((int)$me['topic_count']), 'url' => user_url($me)],
    'replies' => ['label' => t('Replies'), 'value' => human_number((int)$me['post_count']), 'url' => user_url($me) . '/replies'],
], $ctx), $mctx);
$actions = region_list('member.actions', [], $mctx);
[$qp, $qp_langs] = quick_prefs_html(); // theme and language, shown here on phones only (assets/app.css)
$langs = lang_available(); // the menu's own language switch: the only one above 640px, where the quick-prefs row above is hidden
$groups = [];
foreach ($items as $id => $it) $groups[(string)($it['group'] ?? 'you')][$id] = $it; // groups follow the order of their first item
?>
<div class="dropdown user-menu twitter-account" data-dropdown>
  <button class="dropdown-toggle twitter-account-toggle" type="button" aria-haspopup="true" aria-label="<?= t('Account menu') ?>">
    <?= avatar($me, 40, false) ?>
    <span class="twitter-account-meta"><b><?= h(user_name($me)) ?></b><small>@<?= h((string)$me['username']) ?></small></span>
    <span class="twitter-account-chev"><?= icon('chevron-down') ?></span>
  </button>
  <div class="dropdown-menu" data-slot="header.user_menu">
    <div class="um-top"><a class="um-head" href="<?= h(user_url($me)) ?>"><?= avatar($me, 40, false) ?><span class="um-id"><b><?= h((string)$me['username']) ?></b><span class="um-labels"><?php if ($g && ((int)$g['is_admin'] || (int)$g['is_mod'])): ?><span class="flag" style="<?= !empty($g['color']) ? 'color:' . h($g['color']) : '' ?>"><?= h($g['name']) ?></span><?php endif; ?><?= region('header.user_menu.labels', $ctx, '', false) ?><?= region('member.labels', $mctx, '', false) ?></span></span></a><?= raw($qp) ?></div>
    <?= raw($qp_langs) ?>
    <?php if ($stats !== []): ?><div class="um-stats"><?php foreach ($stats as $st): ?><a href="<?= h((string)($st['url'] ?? user_url($me))) ?>"><b><?= h((string)$st['value']) ?></b><span><?= h((string)$st['label']) ?></span></a><?php endforeach; ?></div><?php endif; ?>
    <?php if ($actions !== []): ?><div class="um-actions" data-slot="member.actions"><?php foreach ($actions as $id => $a): if (is_array($a)): ?><?= raw(member_action_html((string)$id, $a, 'um-action')) ?><?php endif; endforeach; ?></div><?php endif; ?>
    <?php foreach ($groups as $name => $list): ?><div class="um-group" data-group="<?= h($name) ?>"><?php foreach ($list as $it): ?><a href="<?= h((string)$it['url']) ?>"><?= !empty($it['icon']) ? icon_any((string)$it['icon']) : '' ?><span><?= h((string)$it['label']) ?></span><?php if (!empty($it['count'])): ?><b class="um-count"><?= h((string)$it['count']) ?></b><?php endif; ?></a><?php endforeach; ?></div><?php endforeach; ?>
    <div class="um-group" data-group="prefs"><button type="button" class="theme-toggle" data-toggle="theme" aria-label="<?= t('Toggle theme') ?>"><?= icon('sun', 'theme-sun') ?><?= icon('moon', 'theme-moon') ?><span><?= t('Toggle theme') ?></span></button><?php if (count($langs) > 1): /* the menu's language switch: one line (the current pack) that opens the POST /language list, so the packs stay folded away instead of stretching the menu; phones use the quick-prefs row above (CSS) */ ?><details class="um-lang-dd"><summary class="um-lang-toggle"><?= icon('globe') ?><span><?= h((string)($langs[lang_code()] ?? t('Language'))) ?></span><?= icon('chevron-down', 'um-lang-chev') ?></summary><form class="um-lang-list" method="post" action="<?= h(url('/language')) ?>"><?= csrf_field() ?><input type="hidden" name="back" value="<?= h(current_path()) ?>"><?php foreach ($langs as $code => $name): ?><button type="submit" name="code" value="<?= h((string)$code) ?>"<?= $code === lang_code() ? ' class="active"' : '' ?>><?= h((string)$name) ?></button><?php endforeach; ?></form></details><?php endif; ?></div>
    <form class="um-group" method="post" action="<?= h(url('/logout')) ?>"><?= csrf_field() ?><button type="submit"><?= icon('logout') ?><?= t('Sign out') ?></button></form>
  </div>
</div>
