<?php /* flatbb-view: layout@e3b75b429bb2 (copied from app/views/layout.php; php flatbb theme:check twitter tells when the core template changes) */ ?>
<?php
/**
 * Page shell (Twitter theme): x.com's three columns with no desktop top bar and no footer bar.
 * Everything the core shell put in those two bars is kept, moved into the rails, so no reservation point is lost:
 *   left rail   — header (site logo), header.left, header.nav (list)
 *   right rail  — the card stack, then the footer regions at its foot: footer.left, footer.links, footer.right
 *   hidden      — header.right (search, new topic, language, theme) still builds (its before_search / after_search / header.right
 *                 hooks fire once) but the twitter-utils bar is hidden whenever a left rail is present; no-left pages show it under main
 * The notification bell is not in header.right here: with a left rail it renders in the nav (sidebar_left); the account chip renders
 * at the foot of the rail (the user_menu override); pages with no left rail keep both under main.
 * Pages with no right column keep header.right and the footer regions under main instead; main.before/main.after, head and body.end stay as in app/views/layout.php.
 * Pages with no left rail (sign in, register, forgot/reset) have no rail to carry the logo, so the site logo leads header.right there.
 * On phones the rail becomes a drawer. A small top bar shows the member avatar (opening the rail's existing account dropdown),
 * the centred site logo and Messages when that plugin is enabled; signed-in members also get a x.com bottom tab bar.
 * Both bars are shown by CSS only on small screens; the tab count is rendered here — the drawer's bell row stays the single [data-unread].
 * Variables: title, main, left, right, class, description, canonical, robots, breadcrumbs, head.
 */
$me = me();
$site = setting('site_name');
$theme = user_pref('theme', setting('theme', 'auto'));
$has_left = $left !== false;
$has_right = $right !== false;
$flash = flash_take();
$nav = region_list('header.nav', [], []);
$user_menu = $me ? user_menu_items($me) : []; // Points is in the numbers strip of the menu (user_menu.php)
$footer_links = region_list('footer.links', [
    'categories' => ['label' => t('Categories'), 'url' => url('/categories')],
    'tags' => ['label' => t('Tags'), 'url' => url('/tags')],
    'rss' => ['label' => 'RSS', 'url' => url('/rss')],
], []);
$brand = preg_match('/^#[0-9a-f]{6}$/i', setting('brand_color', '#e7672e')) ? setting('brand_color') : '#e7672e';
$unread = notifications_unread();
// The shell has no footer bar of its own: the footer's regions live at the foot of the right rail (or under main when there is none),
// assembled once here so their hooks fire exactly once.
$footer_html = '<footer class="footer twitter-foot" data-slot="footer">'
    . region('footer.left', [], '<span>&copy; ' . date('Y') . ' ' . h($site) . '</span>' . (setting('footer_text') !== '' ? '<span>' . h(setting('footer_text')) . '</span>' : ''))
    . '<nav class="footer-links" data-slot="footer.links">' . implode('', array_map(static fn($l): string => '<a href="' . h((string)($l['url'] ?? '#')) . '">' . h((string)($l['label'] ?? '')) . '</a>', $footer_links)) . '</nav>'
    . region('footer.right', [], '<span class="powered">Powered by <a href="https://www.flatbb.com" rel="noopener">FlatBB</a></span>')
    . '</footer>';
// header.right (search, new topic, language, theme) has no top bar either; on a page with a left rail it is hidden by the theme
// (the rail already carries the feed actions, the right rail the search), but it still assembles here so its
// before_search / after_search / header.right hooks fire exactly once. A page without a left rail (settings, the auth screens)
// falls back to showing it under main, so language, theme and the account menu are never lost.
// When a left rail renders, its nav carries the notification bell (sidebar_left) and its foot carries the account chip
// (the user_menu override), so drop those two from header.right to keep exactly one of each and avoid double-firing their regions.
$util_html = '';
$header_right = header_right_items($me, (int)$unread, $user_menu);
// A page with no left rail has no logo there, so header.right carries it at its start (the logo is its own link home);
// the other controls stay at the row's end. With a rail present the row is hidden anyway, so nothing is added.
if (!$has_left) $header_right = ['twitter-home' => ['label' => t('Home'), 'weight' => -30, 'html' => site_logo_html()]] + $header_right;
if ($has_left) unset($header_right['notifications'], $header_right['user']);
if ($me !== null) unset($header_right['theme']); // a member toggles the theme from the account menu (the user_menu override carries it), so drop the floating button to avoid a duplicate; a visitor keeps it
if ($header_right !== []) {
    $util_items = '';
    foreach ($header_right as $hr_item) $util_items .= is_array($hr_item) ? (string)($hr_item['html'] ?? '') : (string)$hr_item;
    $util_html = '<div class="topbar-right twitter-utils" data-slot="header.right">' . $util_items . '</div>';
}
// x.com's bottom tab bar for phones (CSS shows it only on small screens): the four places the rail lists. Members only —
// guests have no notifications or profile. The badge is the server-side count, never a second [data-unread] (app.js updates only the first).
$tabbar_html = '';
if ($me !== null && $has_left) {
    $own_profile = '/u/' . rawurlencode((string)$me['username']);
    $tabs = [
        ['url' => '/latest', 'icon' => 'home', 'label' => t('Home'), 'active' => in_array(current_path(), ['/', '/latest'], true), 'count' => 0],
        ['url' => '/search', 'icon' => 'search', 'label' => t('Search'), 'active' => is_active_path('/search'), 'count' => 0],
        ['url' => '/notifications', 'icon' => 'bell', 'label' => t('Notifications'), 'active' => is_active_path('/notifications'), 'count' => (int)$unread],
        ['url' => $own_profile, 'icon' => 'user', 'label' => t('Profile'), 'active' => is_active_path($own_profile), 'count' => 0],
    ];
    $tabbar_html = '<nav class="twitter-tabbar" aria-label="' . t('Navigation') . '">' . implode('', array_map(
        static fn(array $tb): string => '<a' . ($tb['active'] ? ' class="active"' : '') . ' href="' . h(url($tb['url'])) . '" aria-label="' . h($tb['label']) . '">' . icon($tb['icon'])
            . ($tb['count'] > 0 ? '<span class="badge">' . $tb['count'] . '</span>' : '') . '</a>',
        $tabs
    )) . '</nav>';
}
?>
<!doctype html>
<html lang="<?= h(lang_code()) ?>" dir="<?= h(lang_direction()) ?>" data-theme="<?= h($theme) ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title_full !== '' ? $title_full : (current_path() !== '/' ? $title . ' - ' . $site : $site . ' - ' . setting('site_tagline'))) ?></title>
    <?php $description = $description !== '' ? $description : setting('site_description');
    if ($description !== ''): ?>
        <meta name="description" content="<?= h(cut($description, 200)) ?>"><?php endif; ?>
    <?php if (setting('seo_keywords') !== ''): ?>
        <meta name="keywords" content="<?= h(setting('seo_keywords')) ?>"><?php endif; ?>
    <?php if ($canonical !== ''): ?>
        <link rel="canonical" href="<?= h($canonical) ?>"><?php endif; ?>
    <?php if ($robots !== ''): ?>
        <meta name="robots" content="<?= h($robots) ?>"><?php endif; ?>
    <meta name="theme-color" content="<?= h($brand) ?>">
    <meta name="application-name" content="<?= h($site) ?>">
    <meta name="apple-mobile-web-app-title" content="<?= h($site) ?>">
    <link rel="manifest" href="<?= h(url('/manifest.webmanifest')) ?>">
    <link rel="alternate" type="application/rss+xml" title="<?= h($site) ?>" href="<?= h(url('/rss')) ?>">
    <?php $fav = setting('site_favicon');
    $fav_url = $fav !== '' ? upload_url($fav) : base_path() . '/assets/favicon.svg';
    $fav_type = str_contains($fav_url, '.svg') ? 'image/svg+xml' : (str_contains($fav_url, '.ico') ? 'image/x-icon' : 'image/png'); ?>
    <link rel="icon" href="<?= h($fav_url) ?>" type="<?= h($fav_type) ?>">
    <?php if ($fav !== '' && $fav_type === 'image/png'): ?>
        <link rel="apple-touch-icon" href="<?= h($fav_url) ?>"><?php endif; ?>
    <link rel="stylesheet" href="<?= h(asset_url('app.css')) ?>">
    <?= raw(theme_head()) ?>
    <?php if (uid() <= 0): /* a visitor's choice lives in their browser: read it here, before anything is painted, or the page flashes the other theme */ ?>
        <?= raw(script_tag("try{var t=localStorage.getItem('fb_theme');if(t&&t!==document.documentElement.getAttribute('data-theme'))document.documentElement.setAttribute('data-theme',t);}catch(e){}")) ?>
    <?php endif; ?>
    <?php if (strtolower($brand) !== '#e7672e'): [$br, $bg, $bb] = sscanf($brand, '#%02x%02x%02x');
        $hover = sprintf('#%02x%02x%02x', (int)($br * .88), (int)($bg * .88), (int)($bb * .88)); ?>
        <style>
            :root {
                --brand: <?= h($brand) ?>;
                --brand-hover: <?= h($hover) ?>;
                --brand-soft: rgba(<?= (int)$br ?>, <?= (int)$bg ?>, <?= (int)$bb ?>, .12)
            }

            [data-theme="dark"] {
                --brand-soft: rgba(<?= (int)$br ?>, <?= (int)$bg ?>, <?= (int)$bb ?>, .16)
            }

            @media (prefers-color-scheme:dark) {
                [data-theme="auto"] {
                    --brand-soft: rgba(<?= (int)$br ?>, <?= (int)$bg ?>, <?= (int)$bb ?>, .16)
                }
            }
        </style>
    <?php endif; ?>
    <?= plugin_assets_tag('css') ?>
    <?= raw(theme_assets_tag()) ?>
    <?= region('head', ['title' => $title], '', false) ?>
    <?= raw(str_replace('{nonce}', csp_nonce(), setting('head_code'))) ?>
    <?= raw($head) ?>
</head>

<body class="twitter-shell <?= h($class) ?><?= $has_left ? '' : ' no-left' ?><?= $has_right ? (setting('right_follow', '1') === '1' ? ' right-follow' : '') : ' no-right' ?>" <?= (int)setting('post_image_max', '0') > 0 ? ' style="--post-img-max:' . (int)setting('post_image_max') . 'px"' : '' ?>>
    <?php if ($has_left): ?>
        <header class="twitter-mobile-head">
            <div class="twitter-mobile-side">
                <?php if ($me !== null): ?>
                    <button class="twitter-mobile-account-toggle" type="button" aria-label="<?= t('Account menu') ?>" aria-haspopup="true" data-twitter-account-toggle><?= avatar($me, 32, false) ?></button>
                <?php else: ?>
                    <button class="icon-btn drawer-toggle twitter-menu-fab" type="button" aria-label="<?= t('Menu') ?>" data-toggle="drawer"><?= icon('menu') ?></button>
                <?php endif; ?>
            </div>
            <div class="twitter-mobile-logo"><?= raw(site_logo_html()) ?></div>
            <div class="twitter-mobile-side twitter-mobile-side-end">
                <?php if ($me !== null && plugin_enabled('messages')): $message_unread = (int)($user_menu['messages']['count'] ?? 0); ?>
                    <a class="icon-btn twitter-mobile-messages" href="<?= h(url('/messages')) ?>" aria-label="<?= t('Messages') ?>" title="<?= t('Messages') ?>"><?= icon('message') ?><?php if ($message_unread > 0): ?><span class="badge"><?= h((string)$message_unread) ?></span><?php endif; ?></a>
                <?php endif; ?>
            </div>
        </header>
    <?php endif; ?>
    <div class="container page-grid">
        <?php if ($has_left): ?><aside class="col-left" data-slot="sidebar.left">
                <?php if (me() === null): [$qp, $qp_langs] = quick_prefs_html(); // a visitor's theme and language on phones: the first row of the drawer 
                ?>
                    <div class="drawer-quick"><?= raw(site_icon_html(26)) ?><?= raw($qp) ?></div><?= raw($qp_langs) ?>
                <?php endif; ?>
                <div class="twitter-brand" data-slot="header"><?= raw(site_logo_html()) ?><?= region('header.left') ?></div>
                <?php $drawer_nav = array_filter($nav, static fn($it): bool => is_array($it) && !in_array((string)($it['url'] ?? ''), request_cache('left_nav_urls') ?? [], true)); // the site nav (header.nav) links the rail below does not already list 
                ?>
                <?php if ($drawer_nav !== []): ?><nav class="side-nav drawer-nav twitter-topnav" aria-label="<?= t('Site') ?>" data-slot="header.nav"><?php foreach ($drawer_nav as $item): ?><a class="side-link<?= !empty($item['active']) ? ' active' : '' ?>" href="<?= h((string)($item['url'] ?? '#')) ?>" <?= !empty($item['new_tab']) ? ' target="_blank" rel="noopener"' : '' ?>><?= icon_any((string)($item['icon'] ?? 'external')) ?><span><?= h((string)($item['label'] ?? '')) ?></span></a><?php endforeach; ?></nav><?php endif; ?>
                <?= raw($left) ?>
            </aside><?php endif; ?>
        <main class="col-main" data-slot="main">
            <?php if ($flash): ?><div class="flash flash-<?= h($flash['type']) ?>" data-flash><?= h($flash['message']) ?></div><?php endif; ?>
            <?php if (!$has_right): ?><?= raw($util_html) ?><?php endif; ?>
            <?= raw($top) ?>
            <?php if ($breadcrumbs !== [] && !str_contains((string)$class, 'page-topic')): // the topic page swaps the breadcrumb line for the X back row above the opening post 
            ?><nav class="breadcrumbs"><a href="<?= h(url('/')) ?>"><?= t('Home') ?></a><?php foreach ($breadcrumbs as $b): ?><span>/</span><?= $b[1] !== '' ? '<a href="' . h($b[1]) . '">' . h($b[0]) . '</a>' : '<span>' . h($b[0]) . '</span>' ?><?php endforeach; ?></nav><?php endif; ?>
            <?= region('main.before', ['title' => $title]) ?>
            <?= raw($main) ?>
            <?= region('main.after', ['title' => $title]) ?>
            <?php if (!$has_right): ?><?= raw($footer_html) ?><?php endif; ?>
        </main>
        <?php if ($has_right): ?><div></div>
            <aside class="col-right" data-slot="sidebar.right"><?= raw($util_html) ?><?= raw($right) ?><?= raw($footer_html) ?></aside><?php endif; ?>
    </div>
    <?= raw($tabbar_html) ?>
    <div class="drawer-backdrop" data-toggle="drawer"></div>
    <script nonce="<?= h(csp_nonce()) ?>">
        window.FB = <?= json_encode_value(['base' => base_path(), 'csrf' => csrf_token(), 'uid' => uid(), 'rewrite' => rewrite_enabled(), 'api' => url('/api/preview'), 'upload' => url('/upload'), 'users' => url('/api/users'), 'i18n' => ['confirm' => t('Are you sure?'), 'uploading' => t('Uploading…'), 'failed' => t('Request failed.'), 'copied' => t('Link copied'), 'nothing' => t('Nothing to preview.'), 'undo' => t('Undo')]]) ?>
    </script>
    <script src="<?= h(asset_url('app.js')) ?>" defer></script>
    <?= plugin_assets_tag('js') ?>
    <?= region('body.end', [], '', false) ?>
    <?= raw(str_replace('{nonce}', csp_nonce(), setting('foot_code'))) ?>
</body>

</html>