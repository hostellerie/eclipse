<?php
/** Administration CSS regression checks. Run: php quality/admin-css-test.php */
error_reporting(E_ALL);
$css = file_get_contents(dirname(__DIR__) . '/eclipse/css/admin/admin.css');
function adminCssAssert($condition, $message) {
    if (!$condition) { fwrite(STDERR, 'FAIL admin CSS: ' . $message . PHP_EOL); exit(1); }
}
adminCssAssert(is_string($css), 'missing CSS');
adminCssAssert(strpos($css, '\\nbody.') === false, 'escaped newline corrupts a selector');
foreach (array(
    'body.eclipse-admin-page .eclipse-admin-list-search-label{',
    'body.eclipse-admin-page .eclipse-admin-list-filter-primary label,body.eclipse-admin-page .eclipse-admin-list-filter-limit{',
    '.eclipse-admin-list-search-field input[type=search]',
    '@media(max-width:47.99rem)',
) as $fragment) {
    adminCssAssert(strpos($css, $fragment) !== false, 'missing selector: ' . $fragment);
}
adminCssAssert(substr_count($css, '{') === substr_count($css, '}'), 'unbalanced block delimiters');
// Exercise the production access and sidebar policy without a live Geeklog database.
$source = file_get_contents(dirname(__DIR__) . '/eclipse/functions.php');
foreach (array(
    array('function eclipse_is_admin_request()', 'function eclipse_is_story_editor()'),
    array('function eclipse_admin_studio_source()', 'function eclipse_theme_version()'),
    array('function eclipse_sidebar_classes(', 'function eclipse_theme_classes()')
) as $range) {
    $start = strpos($source, $range[0]);
    $end = strpos($source, $range[1], $start);
    adminCssAssert($start !== false && $end !== false && $end > $start, 'missing production helper');
    eval(substr($source, $start, $end - $start));
}
function SEC_inGroup($group) { return $group === 'Root' && !empty($GLOBALS['test_root']); }
function eclipse_lang($key) { return $key === 'theme_studio' ? 'Studio du thème' : $key; }
$_CONF = array('site_admin_url' => 'https://example.test/admin');
foreach (array(false, true) as $left) {
    foreach (array(false, true) as $right) {
        $options = array('show_left_sidebar' => $left, 'show_right_sidebar' => $right);
        adminCssAssert(eclipse_sidebar_classes($options, true) === array('show-left-sidebar', 'show-right-sidebar'), 'admin navigation cannot depend on public sidebars');
        adminCssAssert(eclipse_sidebar_classes($options, false) === array($left ? 'show-left-sidebar' : 'hide-left-sidebar', $right ? 'show-right-sidebar' : 'hide-right-sidebar'), 'public sidebar choices must remain intact');
    }
}
foreach (array('/admin/', '/admin/index.php', '/admin/story.php', '/index.php') as $path) {
    $_SERVER['PHP_SELF'] = $path;
    $GLOBALS['test_root'] = false;
    adminCssAssert(eclipse_admin_studio_source() === '', 'non-Root must not see Studio shortcut');
    $GLOBALS['test_root'] = true;
    $shortcut = eclipse_admin_studio_source();
    adminCssAssert(strpos($shortcut, 'https://example.test/admin/index.php#eclipse-theme-studio') !== false, 'Root shortcut must work on every page');
    adminCssAssert(strpos($shortcut, 'Studio du thème') !== false, 'shortcut must use active language');
}
$_SERVER['PHP_SELF'] = '/admin/';
adminCssAssert(eclipse_admin_page() === 'index', 'directory dashboard must load Studio assets');
$header = file_get_contents(dirname(__DIR__) . '/eclipse/header.thtml');
adminCssAssert(strpos($header, '<details id="eclipse-admin-native-source"') !== false, 'native menu must be available without JavaScript');
adminCssAssert(strpos($header, 'id="eclipse-admin-native-source" hidden') === false, 'native menu must not be unconditionally hidden');
adminCssAssert(strpos($css, 'admin-ui-mode-modern.eclipse-admin-enhanced .eclipse-admin-native-fallback{display:none!important}') !== false, 'only successful modern enhancement hides native fallback');
$responsive = file_get_contents(dirname(__DIR__) . '/eclipse/css/responsive.css');
$studioCss = file_get_contents(dirname(__DIR__) . '/eclipse/css/studio.css');
$studioJs = file_get_contents(dirname(__DIR__) . '/eclipse/js/studio.js');
adminCssAssert(strpos($responsive, 'left-center-right.show-left-sidebar.show-right-sidebar:not(.eclipse-admin-enhanced) :is(#wrapper, #header-content, #footer-content)') !== false, 'three-column width must be shared by public pages and native administration');
adminCssAssert(strpos($studioCss, '#wrapper>.eclipse-studio-full-row{grid-column:1/-1') !== false, 'classic Studio must span all columns');
adminCssAssert(strpos($studioCss, '@container eclipse-studio (max-width:48rem)') !== false, 'Studio must adapt to container width');
adminCssAssert(strpos($studioJs, 'function placeClassicStudio()') !== false && strpos($studioJs, 'wrapper.appendChild(studio)') !== false, 'missing full-width Studio relocation');
echo "Eclipse administration CSS and recovery access regression tests passed\n";

// Exercise the actual resource registry and request-context helpers.
foreach (array('eclipse_request_path', 'eclipse_is_admin_request', 'eclipse_admin_page',
    'eclipse_is_configuration_page', 'eclipse_is_story_editor', 'eclipse_is_staticpages_admin',
    'eclipse_is_forum_request', 'theme_css_eclipse', 'theme_js_libs_eclipse', 'theme_js_files_eclipse') as $helper) {
    if (function_exists($helper)) continue;
    $start = strpos($source, 'function ' . $helper . '(');
    $end = strpos($source, "\nfunction ", $start + 1);
    adminCssAssert($start !== false && $end !== false, 'missing registry helper ' . $helper);
    eval(substr($source, $start, $end - $start));
}
function eclipse_asset_cache_version($type) { return 'test-version'; }
function eclipse_menu_plugin_active() { return false; }
$_CONF = array('site_url' => 'https://example.test/blog', 'theme' => 'eclipse', 'theme_default' => 'denim');
$LANG_DIRECTION = 'ltr';
foreach (array('/index.php', '/article.php', '/usersettings.php', '/admin/', '/admin/story.php',
    '/admin/plugins/staticpages/index.php', '/admin/configuration.php', '/blog/admin/configuration.php') as $path) {
    $_SERVER['PHP_SELF'] = $path;
    $registry = theme_css_eclipse();
    $matches = array_values(array_filter($registry, function ($entry) {
        return $entry['name'] === 'eclipse-configuration';
    }));
    $expected = substr($path, -24) === '/admin/configuration.php';
    adminCssAssert(count($matches) === ($expected ? 1 : 0), 'configuration CSS scope: ' . $path);
    if ($expected) {
        adminCssAssert($matches[0]['priority'] === 308, 'configuration cascade priority preserved');
        adminCssAssert($matches[0]['file'] === 'https://example.test/blog/layout/eclipse/css/configuration.css?v=test-version', 'configuration asset version and subdirectory preserved');
    }
}
$forms = file_get_contents(dirname(__DIR__) . '/eclipse/css/forms.css');
adminCssAssert(!preg_match('/@import[^;]*configuration\\.css/i', $forms), 'configuration must not be imported globally');
echo "PASS: conditional configuration CSS registry" . PHP_EOL;

// Main registry owns Forum styles; the plugin bridge retains only UIkit.
require dirname(__DIR__) . '/eclipse/forum/functions.php';
foreach (array('/blog/index.php' => false, '/blog/article.php' => false,
    '/blog/forum/index.php' => true, '/blog/forum' => true,
    '/blog/admin/plugins/forum/index.php' => true,
    '/blog/admin/story.php' => false, '/blog/forumish/index.php' => false) as $path => $full) {
    $_SERVER['PHP_SELF'] = $path;
    $_SERVER['REQUEST_URI'] = $path . '?page=1';
    $registry = theme_css_eclipse();
    $names = array_column($registry, 'name');
    adminCssAssert(count(array_keys($names, 'eclipse-forum-blocks', true)) === 1, 'shared Forum blocks exactly once');
    foreach (array('eclipse-forum', 'eclipse-forum-semantic', 'eclipse-forum-editor', 'eclipse-forum-reports', 'eclipse-forum-footer') as $name) {
        adminCssAssert(count(array_keys($names, $name, true)) === ($full ? 1 : 0), 'Forum scope ' . $path . ' ' . $name);
    }
    $expectedLibraries = $full ? array(array('library' => 'jquery', 'footer' => false)) : array();
    adminCssAssert(theme_js_libs_eclipse() === $expectedLibraries, 'reserve header jQuery before Forum UIkit only on Forum routes: ' . $path);
    adminCssAssert(array_column(forum_css_eclipse(), 'name') === ($full ? array('uikit') : array()), 'Forum bridge must not duplicate theme CSS');
}
$plugins = file_get_contents(dirname(__DIR__) . '/eclipse/css/plugins.css');
$forum = file_get_contents(dirname(__DIR__) . '/eclipse/forum/forum.css');
$blocks = file_get_contents(dirname(__DIR__) . '/eclipse/forum/blocks.css');
adminCssAssert(strpos($plugins, '@import') === false && strpos($forum, '@import') === false, 'no nested Forum imports');
adminCssAssert(strpos($blocks, '#gl-blockForumNewPosts') !== false && strpos($blocks, '.quotemain') !== false, 'legacy shared block/content styles preserved');
echo "PASS: conditional Forum CSS and bridge ownership" . PHP_EOL;

// The extracted legacy administration layer must stay out of public pages
// and retain its position between v3 and the main administration stylesheet.
foreach (array('/blog/index.php'=>false, '/blog/article.php'=>false,
    '/blog/admin/index.php'=>true, '/blog/admin/story.php'=>true,
    '/blog/admin/plugins/forum/index.php'=>true) as $path=>$expected) {
    $_SERVER['PHP_SELF'] = $path;
    $_SERVER['REQUEST_URI'] = $path;
    $registry = array();
    foreach (theme_css_eclipse() as $entry) $registry[$entry['name']] = $entry;
    adminCssAssert(isset($registry['eclipse-admin-legacy']) === $expected, 'admin legacy CSS scope: '.$path);
    if ($expected) {
        adminCssAssert($registry['eclipse-v3']['priority'] < $registry['eclipse-admin-legacy']['priority']
            && $registry['eclipse-admin-legacy']['priority'] < $registry['eclipse-admin']['priority'], 'admin legacy layer order');
    }
}
$v3 = file_get_contents(dirname(__DIR__).'/eclipse/css/v3.css');
$legacy = file_get_contents(dirname(__DIR__).'/eclipse/css/admin/legacy-compat.css');
adminCssAssert(strpos($v3, '/* Central Geeklog admin blocks and their titles */') === false, 'admin layer removed from public v3');
adminCssAssert(strpos($legacy, '/* Central Geeklog admin blocks and their titles */') !== false, 'admin block styles preserved');
adminCssAssert(strpos($legacy, '/* Sort/order/action images') !== false, 'admin icon styles preserved');
adminCssAssert(strpos($v3, 'background:none!important;background-image:none!important') === false, 'redundant background reset');
echo "PASS: conditional legacy admin CSS layer" . PHP_EOL;

// Preserve the compatibility geometry, but do not make every property important.
$v3 = file_get_contents(dirname(__DIR__).'/eclipse/css/v3.css');
adminCssAssert(strpos($v3, 'li.adminoption_off.sideoption_off{display:block;position:static;float:none;clear:both;width:100%;height:auto;max-height:none;min-height:2.8rem!important') !== false, 'active admin item geometry and minimum height');
adminCssAssert(strpos($v3, 'nav.block-list-content{display:block;height:auto;max-height:none;min-height:0;padding:.35rem 0!important;overflow:visible}') !== false, 'native menu content remains expanded');
adminCssAssert(strpos($v3, 'nav.block-list-content>ul{display:block;height:auto;max-height:none;min-height:0;margin:0;padding:0!important;overflow:visible}') !== false, 'native list remains expanded');
echo "PASS: sidebar compatibility geometry" . PHP_EOL;

// Studio editor CSS must not be sent to public or other admin routes.
foreach (array('/blog/index.php'=>false, '/blog/article.php'=>false,
    '/blog/admin/index.php'=>true, '/blog/admin/'=>true,
    '/blog/admin/story.php'=>false, '/blog/admin/configuration.php'=>false) as $path=>$expected) {
    $_SERVER['PHP_SELF'] = $path;
    $_SERVER['REQUEST_URI'] = $path;
    $registry = array();
    foreach (theme_css_eclipse() as $entry) $registry[$entry['name']] = $entry;
    adminCssAssert(isset($registry['eclipse-footer-links']), 'public footer CSS retained');
    adminCssAssert(isset($registry['eclipse-footer-studio']) === $expected, 'footer editor CSS scope: '.$path);
    if ($expected) adminCssAssert($registry['eclipse-footer-studio']['priority'] === 306, 'footer editor cascade preserved');
}
$footer = file_get_contents(dirname(__DIR__).'/eclipse/css/footer-links.css');
$footerStudio = file_get_contents(dirname(__DIR__).'/eclipse/css/footer-studio.css');
adminCssAssert(strpos($footer, '.eclipse-footer-link-row') === false && strpos($footerStudio, '.eclipse-footer-link-row') !== false, 'footer editor styles isolated');
adminCssAssert(strpos($footer, '#footer .eclipse-footer-native-grid') !== false, 'native footer retained');
adminCssAssert(strpos($v3, 'position:static;display:block!important;float:none;width:auto;height:auto;min-height:0;margin:0 0 .75rem!important') !== false, 'mobile heading geometry and protected layout');
echo "PASS: conditional footer Studio CSS and mobile heading compatibility" . PHP_EOL;

// Administrative compatibility: retain critical visual/visibility guards while
// allowing ordinary geometry and typography to follow the normal cascade.
$config = file_get_contents(dirname(__DIR__).'/eclipse/css/configuration.css');
$legacy = file_get_contents(dirname(__DIR__).'/eclipse/css/admin/legacy-compat.css');
adminCssAssert(strpos($config, 'display:inline-flex!important;width:auto;height:auto;min-height:2.2rem!important') !== false, 'configuration menu sizing and display');
adminCssAssert(strpos($config, 'color:var(--eclipse-primary)!important;background:color-mix(in srgb,var(--eclipse-primary) 12%,var(--eclipse-surface))!important') !== false, 'active configuration option contrast');
adminCssAssert(strpos($legacy, 'display:flex!important;align-items:center;min-height:4.25rem;') !== false, 'admin title geometry');
adminCssAssert(strpos($legacy, 'admin-ui-mode-modern #main-content .admin-commandcontrol li a>img{display:none!important') !== false, 'modern icon visibility guard');
echo "PASS: administrative compatibility consolidation" . PHP_EOL;

// Studio JavaScript uses the same dashboard scope as Studio CSS.
foreach (array('/blog/index.php'=>false, '/blog/article.php'=>false,
    '/blog/admin/index.php'=>true, '/blog/admin/'=>true,
    '/blog/admin/story.php'=>false, '/blog/admin/configuration.php'=>false,
    '/blog/admin/plugins/staticpages/index.php'=>false, '/blog/admin/plugins/forum/index.php'=>false) as $path=>$expected) {
    $_SERVER['PHP_SELF'] = $path;
    $_SERVER['REQUEST_URI'] = $path;
    $scripts = theme_js_files_eclipse();
    $names = array_column(theme_css_eclipse(), 'name');
    adminCssAssert(in_array('eclipse-studio', $names, true) === $expected, 'Studio CSS route '.$path);
    adminCssAssert(in_array('eclipse-footer-studio', $names, true) === $expected, 'Studio footer CSS route '.$path);
    $studio = array_values(array_filter($scripts, function ($entry) {
        return strpos($entry['file'], '/js/studio.js?') !== false;
    }));
    adminCssAssert(count($studio) === ($expected ? 1 : 0), 'Studio JS route '.$path);
    if ($expected) {
        adminCssAssert($studio[0]['file'] === 'https://example.test/blog/layout/eclipse/js/studio.js?v=test-version', 'Studio asset version');
        adminCssAssert($studio[0]['footer'] && $studio[0]['priority'] === 105, 'Studio initialization order');
    }
}
adminCssAssert(strpos(file_get_contents(dirname(__DIR__).'/eclipse/js/theme.js'), 'function setupStudioTabs') === false, 'Studio excluded from common JS');
echo "PASS: conditional Studio JavaScript" . PHP_EOL;
