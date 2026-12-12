<?php

if (strpos(strtolower($_SERVER['PHP_SELF']), 'functions.php') !== false) {
    die('This file can not be used on its own!');
}

require_once __DIR__ . '/includes/admin-dashboard.php';
require_once __DIR__ . '/includes/custom-css.php';

function theme_config_eclipse()
{
    global $_CONF;
    $minimumThemeVersion = !empty($_CONF['min_theme_gl_version']) ? $_CONF['min_theme_gl_version'] : '2.2.2';
    if (version_compare($minimumThemeVersion, '2.2.2', '<')) {
        $minimumThemeVersion = '2.2.2';
    }
    return array(
        'theme_name'             => 'Eclipse',
        'theme_version'          => eclipse_theme_version(),
        'theme_gl_version'       => $minimumThemeVersion,
        'theme_description'      => 'Responsive Eclipse child theme with a dedicated administration presentation.',
        'theme_author'           => 'Eclipse theme contributors',
        'theme_homepage'         => 'https://github.com/hostellerie/eclipse',
        'theme_license'          => 'GPL-2.0+',
        'image_type'              => 'png',
        'doctype'                 => 'html5',
        'etag'                    => false,
        'supported_version_theme' => $minimumThemeVersion,
        'theme_default'           => 'denim',
    );
}

function eclipse_menu_plugin_active()
{
    global $_PLUGINS;

    /*
     * Prefer runtime capability detection. Theme rendering can occur in a
     * request phase where Menu's public API is already loaded while the
     * $_PLUGINS registry is not yet available in the expected global scope.
     */
    if (function_exists('MENU_getResolvedTree')
        || function_exists('MENU_getAvailableMenus')
        || function_exists('MENU_getMenu')) {
        return true;
    }

    return isset($_PLUGINS)
        && is_array($_PLUGINS)
        && in_array('menu', $_PLUGINS, true);
}

function eclipse_menu_navigation()
{
    if (!eclipse_menu_plugin_active() || !function_exists('MENU_getMenu')) {
        return '';
    }
    return MENU_getMenu('navigation', 'eclipse-menu', 'eclipse-menu-root',
        'eclipse-menu-item', 'eclipse-menu-parent', 'eclipse-menu-last',
        'eclipse-menu-current', 1);
}

function eclipse_is_admin_request()
{
    $path = eclipse_request_path();
    return preg_match('#(?:^|/)admin(?:/|$)#', $path) === 1;
}

function eclipse_request_path()
{
    $path = isset($_SERVER['PHP_SELF']) ? (string) $_SERVER['PHP_SELF'] : '';
    return str_replace('\\', '/', strtolower($path));
}

function eclipse_admin_page()
{
    if (!eclipse_is_admin_request()) return '';
    $path = rtrim(eclipse_request_path(), '/');
    $page = basename($path);
    if ($page === 'admin') return 'index';
    return preg_replace('/[^a-z0-9_-]/', '', preg_replace('/\.php$/', '', $page));
}

function eclipse_is_admin_dashboard()
{
    global $_CONF;
    $path = rtrim(eclipse_request_path(), '/');
    $adminPath = !empty($_CONF['site_admin_url']) ? parse_url($_CONF['site_admin_url'], PHP_URL_PATH) : '';
    if (is_string($adminPath) && $adminPath !== '') {
        $adminPath = strtolower(rtrim($adminPath, '/'));
        return $path === $adminPath || $path === $adminPath . '/index.php';
    }
    return preg_match('#(?:^|/)admin(?:/index\.php)?$#', $path) === 1;
}

function eclipse_is_story_editor()
{
    $page = eclipse_admin_page();
    return $page === 'story' || $page === 'article';
}

function eclipse_is_configuration_page()
{
    return eclipse_admin_page() === 'configuration';
}

function eclipse_is_staticpages_admin()
{
    if (!eclipse_is_admin_request()) return false;
    return preg_match('#(?:^|/)admin/plugins/staticpages/index\.php$#', eclipse_request_path()) === 1;
}

function eclipse_supports_admin_list()
{
    return true;
}

function eclipse_context_classes()
{
    global $_CONF;
    if (!eclipse_is_admin_request()) {
        $classes = 'eclipse-public-page';
        if (basename(eclipse_request_path()) === 'usersettings.php') {
            $classes .= ' eclipse-user-settings';
        }
        return $classes;
    }
    $page = eclipse_admin_page();
    $classes = 'eclipse-admin-page' . ($page !== '' ? ' eclipse-admin-' . $page : '');
    if (eclipse_is_staticpages_admin()) {
        $classes .= ' eclipse-staticpages-admin';
        if (!empty($_CONF['titletoid'])) $classes .= ' eclipse-titletoid-enabled';
    }
    return $classes;
}

function eclipse_welcome_message()
{
    global $_CONF, $_USER, $LANG01;

    // Match Geeklog's localized welcome text without naming anonymous visitors.
    $welcome = rtrim(isset($LANG01[67]) ? (string) $LANG01[67] : '') . ' '
        . (isset($_CONF['site_name']) ? (string) $_CONF['site_name'] : '');
    if (!COM_isAnonUser() && !empty($_USER['username'])) {
        $welcome .= ', ' . COM_getDisplayName(
            $_USER['uid'],
            $_USER['username'],
            isset($_USER['fullname']) ? $_USER['fullname'] : ''
        );
    }
    return htmlspecialchars(trim($welcome), ENT_QUOTES, 'UTF-8');
}

function eclipse_html_language()
{
    global $_CONF, $LANG_ISO639_1;
    $options = eclipse_theme_options();
    $configured = isset($options['html_lang']) ? trim((string) $options['html_lang']) : 'auto';
    // An explicit Eclipse override takes precedence over automatic detection.
    if ($configured !== 'auto' && preg_match('/^[a-zA-Z]{2,3}(?:-[a-zA-Z0-9]{2,8})*$/', $configured)) {
        return htmlspecialchars($configured, ENT_QUOTES, 'UTF-8');
    }

    // Geeklog stores its configured locale as POSIX syntax (e.g. es_ES,
    // de_DE.UTF-8). HTML requires a BCP 47 tag, such as es-ES or de-DE.
    // Only use the configured locale, not the server's runtime locale.
    $locale = isset($_CONF['locale']) ? trim((string) $_CONF['locale']) : '';
    if (preg_match('/^([a-zA-Z]{2,3})(?:[_-]([a-zA-Z]{2}))?(?:\\.[a-zA-Z0-9_-]+)?(?:@[a-zA-Z0-9_-]+)?$/', $locale, $parts)) {
        $tag = strtolower($parts[1]);
        if (!empty($parts[2])) $tag .= '-' . strtoupper($parts[2]);
        return $tag;
    }

    if (!empty($LANG_ISO639_1) && preg_match('/^[a-zA-Z]{2,3}$/', $LANG_ISO639_1)) {
        return strtolower($LANG_ISO639_1);
    }
    $language = isset($_CONF['language']) ? strtolower((string) $_CONF['language']) : '';
    $names = array('french' => 'fr', 'english' => 'en', 'german' => 'de', 'spanish' => 'es', 'italian' => 'it', 'dutch' => 'nl', 'portuguese' => 'pt');
    foreach ($names as $name => $code) if (strpos($language, $name) === 0) return $code;
    return 'en';
}

function eclipse_sitemap_header_link()
{
    global $_CONF;
    if (eclipse_is_admin_request() || empty($_CONF['site_url'])) return '';
    $options = eclipse_theme_options();
    $configured = isset($options['sitemap_path']) ? trim($options['sitemap_path']) : '';
    $file = $configured !== '' ? $configured : (isset($_CONF['sitemap_file']) ? $_CONF['sitemap_file'] : '');
    $file = trim(str_replace('\\', '/', (string) $file));
    if ($file === '' || strpos($file, '..') !== false || preg_match('/[\x00-\x1f]/', $file)) return '';
    $url = preg_match('#^https?://#i', $file) ? $file : rtrim($_CONF['site_url'], '/') . '/' . ltrim($file, '/');
    return '<link rel="sitemap" type="application/xml" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">' . "\n";
}

function eclipse_adsense_header_script()
{
    $options = eclipse_theme_options();
    $client = isset($options['adsense_client']) ? trim($options['adsense_client']) : '';
    if (eclipse_is_admin_request() || empty($options['adsense_enabled']) || !preg_match('/^ca-pub-[0-9]{10,20}$/', $client)) return '';
    return '<!-- Google AdSense -->' . "\n" . '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . rawurlencode($client) . '" crossorigin="anonymous"></script>' . "\n";
}

function eclipse_is_forum_request()
{
    global $_CONF;
    $base = !empty($_CONF['site_url']) ? parse_url($_CONF['site_url'], PHP_URL_PATH) : '';
    $base = is_string($base) ? rtrim($base, '/') : '';
    foreach (array('PHP_SELF', 'REQUEST_URI', 'SCRIPT_NAME') as $key) {
        if (empty($_SERVER[$key])) continue;
        $path = parse_url((string) $_SERVER[$key], PHP_URL_PATH);
        if (!is_string($path)) continue;
        $path = str_replace('\\', '/', $path);
        if ($base !== '' && strpos($path, $base . '/') === 0) {
            $path = substr($path, strlen($base));
        }
        if (preg_match('#^/(?:forum|admin/plugins/forum)(?:/|$)#i', $path)) return true;
    }
    return false;
}

function eclipse_asset_cache_version($type)
{
    static $versions = array();
    $type = ($type === 'js') ? 'js' : 'css';
    if (isset($versions[$type])) return $versions[$type];

    $stamp = 0;
    $files = glob(__DIR__ . '/' . $type . '/*.' . $type);
    // Include the administration stylesheet in the CSS cache key.
    if ($type === 'css' && is_array($files)) {
        $adminFiles = glob(__DIR__ . '/css/admin/*.css');
        if (is_array($adminFiles)) $files = array_merge($files, $adminFiles);
        $forumFiles = glob(__DIR__ . '/forum/*.css');
        if (is_array($forumFiles)) $files = array_merge($files, $forumFiles);
    }
    if (is_array($files)) {
        foreach ($files as $file) {
            $mtime = @filemtime($file);
            if ($mtime !== false && $mtime > $stamp) $stamp = $mtime;
        }
    }

    $versions[$type] = eclipse_theme_version() . ($stamp > 0 ? '-' . $stamp : '');
    return $versions[$type];
}

function theme_css_eclipse()
{
    global $_CONF, $LANG_DIRECTION;
    // Geeklog 2.2.x validates query strings as part of a local filesystem path.
    // A same-origin absolute URL follows its external-resource branch instead,
    // preserving a real browser cache key even when Resource cache is disabled.
    $resourceRoot = !empty($_CONF['site_url']) ? rtrim($_CONF['site_url'], '/') : '';
    $version = '?v=' . rawurlencode(eclipse_asset_cache_version('css'));
    $requestPath = eclipse_request_path();
    $isAdmin = eclipse_is_admin_request();
    $isAdminDashboard = eclipse_is_admin_dashboard();
    $isConfiguration = eclipse_is_configuration_page();
    $isStoryEditor = eclipse_is_story_editor();
    $isStaticpagesAdmin = eclipse_is_staticpages_admin();
    $isCommentPage = !$isAdmin && (substr($requestPath, -12) === '/article.php' || substr($requestPath, -12) === '/comment.php');

    $cssFiles = array(
        array('name' => 'denim-base', 'file' => $resourceRoot . '/layout/' . $_CONF['theme_default'] . '/css_' . $LANG_DIRECTION . '/style.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 100),
        array('name' => 'eclipse-variables', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/variables.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 200),
        array('name' => 'eclipse-base', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/base.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 210),
        array('name' => 'eclipse-layout', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/layout.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 220),
        array('name' => 'eclipse-components', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/components.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 230),
        array('name' => 'eclipse-forms', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/forms.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 240),
        array('name' => 'eclipse-plugins', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/plugins.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 250),
        array('name' => 'eclipse-responsive', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/responsive.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 260),
        array('name' => 'eclipse-modern', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/modern.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 270),
        array('name' => 'eclipse-ui-fixes', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/ui-fixes.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 290),
        array('name' => 'eclipse-v3', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/v3.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 300),
        array('name' => 'eclipse-footer-links', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/footer-links.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 305),
    );
    if ($isAdmin) {
        $cssFiles[] = array('name' => 'eclipse-admin-legacy', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/admin/legacy-compat.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 301);
        $cssFiles[] = array('name' => 'eclipse-admin', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/admin/admin.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 307);
    }
    if ($isConfiguration) {
        $cssFiles[] = array('name' => 'eclipse-configuration', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/configuration.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 308);
    }
    if ($isAdminDashboard) {
        $cssFiles[] = array('name' => 'eclipse-studio', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/studio.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 280);
        $cssFiles[] = array('name' => 'eclipse-footer-studio', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/footer-studio.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 306);
        $cssFiles[] = array('name' => 'eclipse-custom-css-studio', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/custom-css-studio.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 281);
    }
    if ($isStoryEditor) {
        $cssFiles[] = array('name' => 'eclipse-story-editor', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/story-editor.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 310);
    }
    if ($isStaticpagesAdmin) {
        $cssFiles[] = array('name' => 'eclipse-staticpages-editor', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/staticpages-editor.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 312);
    }
    if ($isCommentPage) {
        $cssFiles[] = array('name' => 'eclipse-comments', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/comments.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 310);
    }
    if (eclipse_menu_plugin_active()) {
        $cssFiles[] = array('name' => 'eclipse-menu', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/menu.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 315);
        $cssFiles[] = array('name' => 'eclipse-menu-refinements', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/menu-refinements.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 316);
    }
    // Keep shared Forum blocks/content available even when older plugin hooks
    // are not invoked on pages containing a block or an autotag.
    $forumRoot = $resourceRoot . '/layout/' . $_CONF['theme'] . '/forum/';
    $cssFiles[] = array('name' => 'eclipse-forum-blocks', 'file' => $forumRoot . 'blocks.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 249);
    if (eclipse_is_forum_request()) {
        foreach (array('forum' => 321, 'semantic' => 322, 'editor' => 323, 'reports' => 324, 'footer' => 325) as $module => $priority) {
            $name = $module === 'forum' ? 'eclipse-forum' : 'eclipse-forum-' . $module;
            $cssFiles[] = array('name' => $name, 'file' => $forumRoot . $module . '.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => $priority);
        }
    }
    // Header density must work with and without the optional Menu plugin,
    // including Geeklog administration pages. Load after menu overrides.
    $cssFiles[] = array('name' => 'eclipse-header-density', 'file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/css/header-density.css' . $version, 'attributes' => array('media' => 'all'), 'priority' => 320);
    return $cssFiles;
}

function theme_js_libs_eclipse()
{
    // Geeklog keeps the first jQuery registration. Reserve the header on
    // Forum routes before tooltips can register it in the footer and leave
    // the Forum's header UIkit without its dependency.
    if (eclipse_is_forum_request()) {
        return array(array('library' => 'jquery', 'footer' => false));
    }

    return array();
}

function theme_js_files_eclipse()
{
    global $_CONF;
    $resourceRoot = !empty($_CONF['site_url']) ? rtrim($_CONF['site_url'], '/') : '';
    $version = '?v=' . rawurlencode(eclipse_asset_cache_version('js'));
    $files = array(array('file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/js/theme.js' . $version, 'footer' => true, 'priority' => 100));
    if (eclipse_is_admin_request()) {
        $files[] = array('file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/js/admin.js' . $version, 'footer' => true, 'priority' => 110);
    }
    if (eclipse_is_admin_dashboard()) {
        $files[] = array('file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/js/studio.js' . $version, 'footer' => true, 'priority' => 105);
    }
    if (eclipse_is_staticpages_admin()) {
        $files[] = array('file' => $resourceRoot . '/layout/' . $_CONF['theme'] . '/js/staticpages-editor.js' . $version, 'footer' => true, 'priority' => 120);
    }
    return $files;
}

function theme_init_eclipse()
{
    global $_BLOCK_TEMPLATE, $_CONF, $TEMPLATE_OPTIONS;
    $_CONF['left_blocks_in_footer'] = 1;
    $_BLOCK_TEMPLATE['_msg_block'] = 'blockheader-message.thtml,blockfooter-message.thtml';
    $_BLOCK_TEMPLATE['configmanager_block'] = 'blockheader-config.thtml,blockfooter-config.thtml';
    $_BLOCK_TEMPLATE['configmanager_subblock'] = 'blockheader-config.thtml,blockfooter-config.thtml';
    $_BLOCK_TEMPLATE['whats_related_block'] = 'blockheader-related.thtml,blockfooter-related.thtml';
    $_BLOCK_TEMPLATE['story_options_block'] = 'blockheader-related.thtml,blockfooter-related.thtml';
    $_BLOCK_TEMPLATE['admin_block'] = 'blockheader-list.thtml,blockfooter-list.thtml';
    $_BLOCK_TEMPLATE['section_block'] = 'blockheader-list.thtml,blockfooter-list.thtml';
    $_BLOCK_TEMPLATE['_admin_list'] = 'blockheader-child.thtml,blockfooter.thtml';
    if (!COM_isAnonUser()) {
        $_BLOCK_TEMPLATE['user_block'] = 'blockheader-list.thtml,blockfooter-list.thtml';
    }
}

function eclipse_title_includes_site_name()
{
    if (eclipse_theme_options()['page_title_mode'] === 'title_and_site') return true;
    if (function_exists('COM_onFrontpage') && COM_onFrontpage()) return true;
    // Geeklog's native utility endpoints use the site name for context;
    // editorial pages retain their individually optimized titles.
    $script = isset($_SERVER['SCRIPT_NAME']) ? basename((string) $_SERVER['SCRIPT_NAME']) : '';
    return in_array($script, array('search.php', 'users.php', 'usersettings.php', 'profiles.php', 'preferences.php', 'directory.php', 'submit.php', 'stats.php'), true);
}

function eclipse_theme_options($refresh = false)
{
    static $options;
    if (!$refresh && isset($options)) {
        return $options;
    }
    $defaults = array(
        'color_primary' => '#3157d5', 'color_secondary' => '#6750a4', 'color_link' => '#2448bd',
        'color_background' => '#f4f6fb', 'color_surface' => '#ffffff', 'color_text' => '#202431',
        'site_max_width' => '1200px', 'reading_width' => '72ch', 'font_family' => 'humanist',
        'font_size' => '16px', 'content_link_style' => 'hover', 'spacing' => 'normal', 'radius' => 'medium',
        'show_left_sidebar' => true, 'show_right_sidebar' => true, 'button_style' => 'solid', 'menu_style' => 'floating',
        'block_style' => 'card', 'header_style' => 'gradient', 'header_density' => 'standard', 'footer_style' => 'dark',
        'color_scheme' => 'light', 'admin_ui_mode' => 'modern', 'admin_navigation_source' => 'both', 'mobile_menu' => true, 'menu_primary' => 'navigation', 'menu_secondary' => '', 'menu_footer' => '', 'editor_hide_sidebars' => true, 'share_facebook' => false, 'share_linkedin' => false, 'share_x' => false,
        'adsense_enabled' => false, 'adsense_client' => '', 'topic_h1_enabled' => false, 'html_lang' => 'auto', 'page_title_mode' => 'title_only', 'sitemap_path' => '', 'show_logo' => false, 'logo' => 'images/logo-mark.svg', 'header_image' => '',
    );
    $file = __DIR__ . '/themeconfig.php';
    $custom = is_file($file) ? include $file : array();
    $options = is_array($custom) ? array_merge($defaults, $custom) : $defaults;
    $saved = eclipse_data_json('eclipse-settings.json', array());
    if (is_array($saved)) $options = array_merge($options, eclipse_sanitize_options($saved));
    return $options;
}

function eclipse_sanitize_options($input)
{
    $clean = array();
    foreach (array('color_primary', 'color_secondary', 'color_link', 'color_background', 'color_surface', 'color_text') as $key) {
        if (isset($input[$key]) && preg_match('/^#[0-9a-fA-F]{6}$/', $input[$key])) $clean[$key] = strtolower($input[$key]);
    }
    $choices = array(
        'font_family' => array('system', 'serif', 'humanist'), 'spacing' => array('compact', 'normal', 'relaxed'),
        'radius' => array('none', 'small', 'medium', 'large'),
        'button_style' => array('solid', 'outline', 'soft'), 'menu_style' => array('floating', 'capsule', 'editorial', 'editorial-dark', 'contrast'), 'block_style' => array('card', 'bordered', 'flat'),
        'header_style' => array('gradient', 'solid', 'minimal'), 'header_density' => array('standard', 'compact'), 'footer_style' => array('dark', 'light', 'minimal'),
        'color_scheme' => array('light', 'dark', 'auto'), 'admin_ui_mode' => array('modern', 'classic'), 'admin_navigation_source' => array('left', 'right', 'both'),
        'content_link_style' => array('underline', 'hover', 'none'),
        'page_title_mode' => array('title_only', 'title_and_site'),
    );
    foreach ($choices as $key => $allowed) if (isset($input[$key]) && in_array($input[$key], $allowed, true)) $clean[$key] = $input[$key];
    foreach (array('site_max_width', 'reading_width') as $key) if (isset($input[$key]) && preg_match('/^(?:[1-9][0-9]{0,3}(?:px|rem)|[1-9][0-9]{0,2}ch)$/', $input[$key])) $clean[$key] = $input[$key];
    if (isset($input['font_size']) && is_scalar($input['font_size'])) {
        // Accept both a numeric Studio input (18) and legacy settings (18px).
        $fontSize = trim((string) $input['font_size']);
        if (preg_match('/^(1[4-9]|2[0-2])(?:px)?$/', $fontSize, $fontSizeMatch)) {
            $clean['font_size'] = $fontSizeMatch[1] . 'px';
        }
    }
    foreach (array('show_logo', 'show_left_sidebar', 'show_right_sidebar', 'mobile_menu', 'editor_hide_sidebars', 'share_facebook', 'share_linkedin', 'share_x', 'adsense_enabled', 'topic_h1_enabled') as $key) {
        if (array_key_exists($key, $input)) $clean[$key] = !empty($input[$key]);
    }
    foreach (array('logo', 'header_image') as $key) if (isset($input[$key]) && ($input[$key] === '' || preg_match('#^(?:images/)?[a-zA-Z0-9._/-]+$#', $input[$key]))) $clean[$key] = $input[$key];
    foreach (array('menu_primary', 'menu_secondary', 'menu_footer') as $key) {
        if (!isset($input[$key])) continue;
        $menuName = trim((string) $input[$key]);
        $menuLength = function_exists('mb_strlen')
            ? mb_strlen($menuName, 'UTF-8')
            : strlen($menuName);
        if ($menuName === ''
            || ($menuLength <= 64 && !preg_match('/[\\x00-\\x1F\\x7F]/u', $menuName))) {
            $clean[$key] = $menuName;
        }
    }
    if (isset($input['adsense_client'])) {
        $client = trim((string) $input['adsense_client']);
        if ($client === '' || preg_match('/^ca-pub-[0-9]{10,20}$/', $client)) $clean['adsense_client'] = $client;
    }
    if (isset($input['html_lang'])) {
        $language = trim((string) $input['html_lang']);
        if ($language === 'auto' || preg_match('/^[a-zA-Z]{2,3}(?:-[a-zA-Z0-9]{2,8})*$/', $language)) $clean['html_lang'] = $language;
    }
    if (isset($input['sitemap_path'])) {
        $sitemap = trim(str_replace('\\', '/', (string) $input['sitemap_path']));
        if ($sitemap === '' || (strpos($sitemap, '..') === false && !preg_match('/[\x00-\x20"<>]/', $sitemap) && preg_match('#^(?:https?://)?[a-zA-Z0-9_./:%?&=+~-]+$#', $sitemap))) $clean['sitemap_path'] = $sitemap;
    }
    return $clean;
}

function eclipse_menu_slot_choices()
{
    global $_CONF;

    $choices = array('' => '- None -');
    if (!function_exists('eclipse_menu_plugin_active') || !eclipse_menu_plugin_active()) {
        return $choices;
    }

    $include = rtrim((string) $_CONF['path_layout'], '/\\') . '/includes/menu-navigation.php';
    if (!function_exists('eclipse_menu_available_menus') && is_file($include)) {
        require_once $include;
    }

    if (!function_exists('eclipse_menu_available_menus')) {
        return $choices;
    }

    foreach (eclipse_menu_available_menus() as $menu) {
        if (!is_array($menu) || empty($menu['name'])) continue;
        $name = (string) $menu['name'];
        $choices[$name] = $name;
    }

    return $choices;
}

function eclipse_storage_root()
{
    global $_CONF;
    if (empty($_CONF['path_data'])) return '';
    $data = rtrim((string) $_CONF['path_data'], '/\\');
    if ($data === '' || !eclipse_is_absolute_path($data)) return '';
    $root = !empty($_CONF['eclipse_data_path']) ? rtrim((string) $_CONF['eclipse_data_path'], '/\\') : $data . '-eclipse';
    if (!eclipse_is_absolute_path($root) || strpos(str_replace('\\', '/', $root), '../') !== false) return '';
    $html = !empty($_CONF['path_html']) ? rtrim((string) $_CONF['path_html'], '/\\') : '';
    $normalizedRoot = strtolower(str_replace('\\', '/', $root)) . '/';
    $normalizedData = strtolower(str_replace('\\', '/', $data)) . '/';
    $normalizedHtml = strtolower(str_replace('\\', '/', $html)) . '/';
    if (strpos($normalizedRoot, $normalizedData) === 0) return '';
    if ($html !== '' && strpos($normalizedRoot, $normalizedHtml) === 0) return '';
    return $root;
}

function eclipse_is_absolute_path($path)
{
    return $path !== '' && ($path[0] === '/' || $path[0] === '\\' || preg_match('/^[A-Za-z]:[\\\\\/]/', $path));
}

function eclipse_storage_prepare()
{
    $root = eclipse_storage_root();
    if ($root === '') return false;
    if (!is_dir($root) && !@mkdir($root, 0750, true)) return false;
    @chmod($root, 0750);
    $guards = array('.htaccess' => "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n", 'index.html' => '');
    foreach ($guards as $name => $contents) {
        $path = $root . DIRECTORY_SEPARATOR . $name;
        if (!is_file($path)) {
            $handle = @fopen($path, 'xb');
            if ($handle) { fwrite($handle, $contents); fclose($handle); @chmod($path, 0640); }
        }
    }
    return is_writable($root);
}

// Return actionable guidance without disclosing server filesystem paths.
function eclipse_storage_diagnostic()
{
    $root = eclipse_storage_root();
    if ($root === '') {
        return eclipse_lang('storage_path_invalid');
    }
    if (!is_dir($root)) {
        return eclipse_lang('storage_directory_missing');
    }
    return eclipse_lang('storage_directory_not_writable');
}

function eclipse_storage_name($name)
{
    $allowed = array('eclipse-settings.json', 'eclipse-footer.json', 'eclipse-palettes.json', 'eclipse-history.json', 'storage-migration.json');
    return in_array($name, $allowed, true) ? $name : '';
}

function eclipse_sanitize_palettes($input)
{
    if (!is_array($input)) return array();
    $clean = array();
    foreach (array_slice($input, 0, 50, true) as $name => $palette) {
        $name = trim(strip_tags((string) $name));
        if ($name === '' || !is_array($palette)) continue;
        $name = function_exists('mb_substr') ? mb_substr($name, 0, 50, 'UTF-8') : substr($name, 0, 50);
        $colors = eclipse_sanitize_options($palette);
        $entry = array();
        foreach (array('color_primary', 'color_secondary', 'color_link', 'color_background', 'color_surface', 'color_text') as $key) {
            if (!isset($colors[$key])) { $entry = array(); break; }
            $entry[$key] = $colors[$key];
        }
        if ($entry) $clean[$name] = $entry;
    }
    ksort($clean);
    return $clean;
}

function eclipse_storage_normalize($name, $value)
{
    if (!is_array($value)) return false;
    if ($name === 'eclipse-settings.json') return eclipse_sanitize_options($value);
    if ($name === 'eclipse-footer.json') return eclipse_sanitize_footer_data($value);
    if ($name === 'eclipse-palettes.json') return eclipse_sanitize_palettes($value);
    if ($name === 'eclipse-history.json') {
        $history = array();
        foreach (array_slice($value, 0, 20) as $entry) {
            if (!is_array($entry) || empty($entry['id']) || empty($entry['date'])) continue;
            $state = isset($entry['state']) && is_array($entry['state']) ? $entry['state'] : array('settings' => isset($entry['settings']) ? $entry['settings'] : array());
            if (!isset($state['settings']) || !is_array($state['settings'])) continue;
            $normalized = array('settings' => eclipse_sanitize_options($state['settings']));
            if (isset($state['footer']) && is_array($state['footer'])) $normalized['footer'] = eclipse_sanitize_footer_data($state['footer']);
            if (isset($state['palettes']) && is_array($state['palettes'])) $normalized['palettes'] = eclipse_sanitize_palettes($state['palettes']);
            $history[] = array(
                'id' => preg_replace('/[^0-9A-Za-z._-]/', '', (string) $entry['id']),
                'date' => substr((string) $entry['date'], 0, 40),
                'label' => isset($entry['label']) ? eclipse_footer_plain_text($entry['label'], 80) : 'Settings',
                'state' => $normalized,
            );
        }
        return $history;
    }
    if ($name === 'storage-migration.json') return $value;
    return false;
}

function eclipse_storage_read_path($path, $name)
{
    if (!is_file($path) || !is_readable($path) || filesize($path) > 5242880) return false;
    $lock = @fopen($path . '.lock', 'c');
    if ($lock) @chmod($path . '.lock', 0640);
    if ($lock) @flock($lock, LOCK_SH);
    $json = @file_get_contents($path, false, null, 0, 5242881);
    if ($lock) { @flock($lock, LOCK_UN); fclose($lock); }
    if (!is_string($json) || strlen($json) > 5242880) return false;
    return eclipse_storage_normalize($name, json_decode($json, true));
}

function eclipse_storage_write_raw($name, $value)
{
    if (eclipse_storage_name($name) === '' || !eclipse_storage_prepare()) return false;
    $value = eclipse_storage_normalize($name, $value);
    if ($value === false) return false;
    $json = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    // Validate the complete on-disk payload, including its final newline.
    // A JSON string at the exact 5 MiB limit must not pass here only to fail
    // verification after it has been written.
    if ($json === false) return false;
    $payload = $json . "\n";
    if (strlen($payload) > 5242880) return false;
    $root = eclipse_storage_root(); $path = $root . DIRECTORY_SEPARATOR . $name;
    $lock = @fopen($path . '.lock', 'c');
    if ($lock) @chmod($path . '.lock', 0640);
    if (!$lock || !@flock($lock, LOCK_EX)) { if ($lock) fclose($lock); return false; }
    $temp = $root . DIRECTORY_SEPARATOR . '.' . $name . '.' . getmypid() . '.' . str_replace('.', '', uniqid('', true)) . '.tmp';
    $ok = @file_put_contents($temp, $payload, LOCK_EX) !== false;
    if ($ok) {
        @chmod($temp, 0640);
        $verify = @file_get_contents($temp, false, null, 0, 5242881);
        $ok = is_string($verify) && strlen($verify) === strlen($payload)
            && hash_equals($payload, $verify)
            && eclipse_storage_normalize($name, json_decode($verify, true)) !== false;
    }
    if ($ok && is_file($path)) {
        $currentJson = @file_get_contents($path, false, null, 0, 5242881);
        $currentValid = is_string($currentJson) && strlen($currentJson) <= 5242880
            && eclipse_storage_normalize($name, json_decode($currentJson, true)) !== false;
        if ($currentValid) {
            $ok = @copy($path, $path . '.bak');
            if ($ok) @chmod($path . '.bak', 0640);
        } else {
            @copy($path, $path . '.invalid-' . date('Ymd-His'));
        }
    }
    if ($ok) {
        // An unsuccessful atomic replacement must never delete the existing settings.
        $ok = @rename($temp, $path);
        if ($ok) {
            @chmod($path, 0640);
            // Verify the committed file, not just the temporary candidate.
            // Never report a successful save when the final readback differs.
            clearstatcache(true, $path);
            $stored = @file_get_contents($path, false, null, 0, 5242881);
            $ok = is_string($stored) && strlen($stored) === strlen($payload)
                && hash_equals($payload, $stored);
        }
    }
    if (is_file($temp)) @unlink($temp);
    @flock($lock, LOCK_UN); fclose($lock);
    return $ok;
}

function eclipse_read_legacy_vars($name)
{
    global $_TABLES;
    if (!isset($_TABLES['vars']) || !function_exists('DB_getItem')) return false;
    $key = 'ecl.' . substr(sha1($name), 0, 8);
    $safeKey = function_exists('DB_escapeString') ? DB_escapeString($key) : addslashes($key);
    $count = (int) DB_getItem($_TABLES['vars'], 'value', "name = '" . $safeKey . "'");
    if ($count < 1 || $count > 1000) return false;
    $stored = '';
    for ($i = 0; $i < $count; $i++) {
        $partKey = $key . '.' . $i;
        $safePart = function_exists('DB_escapeString') ? DB_escapeString($partKey) : addslashes($partKey);
        $stored .= (string) DB_getItem($_TABLES['vars'], 'value', "name = '" . $safePart . "'");
    }
    $decoded = base64_decode($stored, true);
    return $decoded === false ? false : eclipse_storage_normalize($name, json_decode($decoded, true));
}

function eclipse_migrate_storage_file($name)
{
    global $_CONF;
    if (!eclipse_storage_prepare()) return false;
    $root = eclipse_storage_root(); $destination = $root . DIRECTORY_SEPARATOR . $name;
    if (is_file($destination)) return true;
    $migrationLock = @fopen($root . DIRECTORY_SEPARATOR . '.migration.lock', 'c');
    if ($migrationLock) @chmod($root . DIRECTORY_SEPARATOR . '.migration.lock', 0640);
    if (!$migrationLock || !@flock($migrationLock, LOCK_EX)) { if ($migrationLock) fclose($migrationLock); return false; }
    $source = ''; $value = eclipse_read_legacy_vars($name);
    if ($value !== false) $source = 'geeklog-vars';
    if ($value === false && !empty($_CONF['path_data'])) {
        $legacy = rtrim($_CONF['path_data'], '/\\') . DIRECTORY_SEPARATOR . $name;
        $value = eclipse_storage_read_path($legacy, $name);
        if ($value !== false) $source = 'path_data';
    }
    $ok = $value !== false && eclipse_storage_write_raw($name, $value);
    if ($ok) {
        $reportPath = $root . DIRECTORY_SEPARATOR . 'storage-migration.json';
        $report = eclipse_storage_read_path($reportPath, 'storage-migration.json');
        if ($report === false) $report = array('schema' => 1, 'started_at' => date('c'), 'files' => array());
        $report['updated_at'] = date('c');
        $report['files'][$name] = array('source' => $source, 'status' => 'copied', 'date' => date('c'));
        eclipse_storage_write_raw('storage-migration.json', $report);
    }
    @flock($migrationLock, LOCK_UN); fclose($migrationLock);
    return $ok;
}

function eclipse_data_json($name, $fallback = array())
{
    if (eclipse_storage_name($name) === '') return $fallback;
    $root = eclipse_storage_root();
    if ($root === '') return $fallback;
    $path = $root . DIRECTORY_SEPARATOR . $name;
    if (!is_file($path)) eclipse_migrate_storage_file($name);
    $value = eclipse_storage_read_path($path, $name);
    if ($value === false) $value = eclipse_storage_read_path($path . '.bak', $name);
    return $value === false ? $fallback : $value;
}

function eclipse_write_data_json($name, $value)
{
    return eclipse_storage_write_raw($name, $value);
}

function eclipse_persistent_root()
{
    global $_CONF;
    if (empty($_CONF['path'])) return '';
    return rtrim($_CONF['path'], '/\\') . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . 'eclipse';
}

function eclipse_delete_data_json($name)
{
    if (eclipse_storage_name($name) === '') return false;
    $root = eclipse_storage_root(); if ($root === '') return false;
    $path = $root . DIRECTORY_SEPARATOR . $name;
    $lock = @fopen($path . '.lock', 'c');
    if (!$lock || !@flock($lock, LOCK_EX)) { if ($lock) fclose($lock); return false; }
    $ok = (!is_file($path) || @unlink($path)) && (!is_file($path . '.bak') || @unlink($path . '.bak'));
    @flock($lock, LOCK_UN); fclose($lock);
    return $ok;
}

function eclipse_clear_theme_cache()
{
    global $_CONF;

    if (!function_exists('CTL_clearCacheDirectories') || empty($_CONF['path_data'])) {
        return false;
    }

    $data = rtrim($_CONF['path_data'], '/\\') . DIRECTORY_SEPARATOR;

    /*
     * A theme update can change any core template. Depending on Geeklog's
     * template prefix configuration, a compiled cache filename is not
     * guaranteed to contain the literal theme name. Clear the disposable
     * template/CSS caches completely so stale header/footer templates cannot
     * survive an Eclipse update.
     */
    CTL_clearCacheDirectories($data . 'layout_cache');
    CTL_clearCacheDirectories($data . 'layout_css');

    return true;
}

function eclipse_footer_plain_text($value, $maximum)
{
    $value = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $value)));
    return function_exists('mb_substr') ? mb_substr($value, 0, $maximum, 'UTF-8') : substr($value, 0, $maximum);
}

function eclipse_sanitize_footer_data($input)
{
    $clean = array('groups' => array(), 'copyright' => '', 'legal_notice' => '');
    if (!is_array($input)) return $clean;
    $clean['copyright'] = isset($input['copyright']) ? eclipse_footer_plain_text($input['copyright'], 240) : '';
    $clean['legal_notice'] = isset($input['legal_notice']) ? eclipse_footer_plain_text($input['legal_notice'], 320) : '';
    $groups = isset($input['groups']) && is_array($input['groups']) ? array_slice($input['groups'], 0, 8) : array();
    $total = 0;
    foreach ($groups as $group) {
        $links = array();
        $sourceLinks = isset($group['links']) && is_array($group['links']) ? array_slice($group['links'], 0, 12) : array();
        foreach ($sourceLinks as $link) {
            if ($total >= 48 || !is_array($link)) break;
            $label = isset($link['label']) ? eclipse_footer_plain_text($link['label'], 80) : '';
            $url = isset($link['url']) ? trim((string) $link['url']) : '';
            $safeUrl = $url !== '' && strpos($url, '..') === false && !preg_match('/[\x00-\x20"<>]/', $url)
                && (preg_match('#^https?://[a-zA-Z0-9.-]+(?::[0-9]+)?(?:/[^\s"<>]*)?$#', $url)
                    || preg_match('#^/(?:[^\s"<>]*)$#', $url) || preg_match('/^mailto:[^\s@]+@[^\s@]+$/', $url));
            if ($label === '' || !$safeUrl) continue;
            $links[] = array('label' => $label, 'url' => $url, 'enabled' => !empty($link['enabled']),
                'emphasis' => !empty($link['emphasis']), 'new_window' => !empty($link['new_window']), 'nofollow' => !empty($link['nofollow']));
            $total++;
        }
        if ($links) $clean['groups'][] = array('links' => $links);
    }
    return $clean;
}

function eclipse_footer_data()
{
    return eclipse_sanitize_footer_data(eclipse_data_json('eclipse-footer.json', array()));
}

function eclipse_render_footer_links()
{
    global $_CONF;
    $data = eclipse_footer_data();
    if (!$data['groups'] && $data['copyright'] === '' && $data['legal_notice'] === '') return '';
    $html = '<section class="eclipse-footer-extras">';
    if ($data['groups']) {
        $html .= '<nav class="eclipse-footer-links" aria-label="Footer links">';
        foreach ($data['groups'] as $group) {
            $rowHtml = '';
            foreach ($group['links'] as $link) {
                if (empty($link['enabled'])) continue;
                $external = preg_match('#^https?://#i', $link['url']);
                $relations = array();
                if (!empty($link['new_window'])) { $relations[] = 'noopener'; $relations[] = 'noreferrer'; }
                if (!empty($link['nofollow'])) $relations[] = 'nofollow';
                $rowHtml .= '<li' . (!empty($link['emphasis']) ? ' class="is-emphasized"' : '') . '><a href="' . htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8') . '"'
                    . (!empty($link['new_window']) ? ' target="_blank"' : '') . ($relations ? ' rel="' . implode(' ', array_unique($relations)) . '"' : '')
                    . ($external ? ' class="is-external"' : '') . '>' . htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') . '</a></li>';
            }
            if ($rowHtml !== '') $html .= '<ul>' . $rowHtml . '</ul>';
        }
        $html .= '</nav>';
    }
    $replacements = array('{year}' => date('Y'), '{site_name}' => isset($_CONF['site_name']) ? $_CONF['site_name'] : '');
    if ($data['copyright'] !== '' || $data['legal_notice'] !== '') {
        $html .= '<div class="eclipse-footer-legal">';
        if ($data['copyright'] !== '') $html .= '<p>' . htmlspecialchars(strtr($data['copyright'], $replacements), ENT_QUOTES, 'UTF-8') . '</p>';
        if ($data['legal_notice'] !== '') $html .= '<p>' . htmlspecialchars(strtr($data['legal_notice'], $replacements), ENT_QUOTES, 'UTF-8') . '</p>';
        $html .= '</div>';
    }
    return $html . '</section>';
}

function eclipse_footer_editor_link($groupIndex, $linkIndex, $link)
{
    $h = function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
    $name = 'eclipse_footer[groups][' . $groupIndex . '][links][' . $linkIndex . ']';
    return '<div class="eclipse-footer-link-row"><label><span>Label</span><input name="' . $name . '[label]" value="' . $h(isset($link['label']) ? $link['label'] : '') . '" maxlength="80"></label><label><span>URL or path</span><input name="' . $name . '[url]" value="' . $h(isset($link['url']) ? $link['url'] : '') . '" placeholder="/contact" maxlength="500"></label><div class="eclipse-footer-link-options">'
        . '<label><input type="checkbox" name="' . $name . '[enabled]" value="1"' . (!isset($link['enabled']) || !empty($link['enabled']) ? ' checked' : '') . '> Enabled</label>'
        . '<label><input type="checkbox" name="' . $name . '[emphasis]" value="1"' . (!empty($link['emphasis']) ? ' checked' : '') . '> Emphasize</label>'
        . '<label><input type="checkbox" name="' . $name . '[new_window]" value="1"' . (!empty($link['new_window']) ? ' checked' : '') . '> New window</label>'
        . '<label><input type="checkbox" name="' . $name . '[nofollow]" value="1"' . (!empty($link['nofollow']) ? ' checked' : '') . '> Nofollow</label></div><button type="button" class="eclipse-footer-remove-link">Remove</button></div>';
}

function eclipse_footer_editor($data)
{
    $h = function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
    $groups = $data['groups'] ? $data['groups'] : array(array('links' => array(array('label' => '', 'url' => '', 'enabled' => true))));
    $html = '<fieldset data-studio-section="footer-links" class="eclipse-footer-editor"><legend>Footer links</legend><p class="eclipse-section-intro">Create up to eight link rows. Data is stored as protected JSON outside Geeklog\'s cache directory and survives theme updates and cache cleaning.</p><div class="eclipse-footer-groups">';
    foreach ($groups as $groupIndex => $group) {
        $html .= '<section class="eclipse-footer-group" data-group-index="' . $groupIndex . '"><header><h3>Link row</h3><button type="button" class="eclipse-footer-remove-group">Remove row</button></header><div class="eclipse-footer-group-links">';
        foreach ($group['links'] as $linkIndex => $link) $html .= eclipse_footer_editor_link($groupIndex, $linkIndex, $link);
        $html .= '</div><button type="button" class="eclipse-footer-add-link">Add link</button></section>';
    }
    $html .= '</div><button type="button" class="eclipse-footer-add-group">Add link row</button><div class="eclipse-field-grid eclipse-footer-legal-fields"><label><span>Copyright line</span><input name="eclipse_footer[copyright]" value="' . $h($data['copyright']) . '" placeholder="All rights reserved &copy; {year} {site_name}."></label><label><span>Legal notice</span><input name="eclipse_footer[legal_notice]" value="' . $h($data['legal_notice']) . '" placeholder="All trademarks belong to their respective owners."></label></div><template id="eclipse-footer-link-template">' . eclipse_footer_editor_link('__G__', '__L__', array('enabled' => true)) . '</template><template id="eclipse-footer-group-template"><section class="eclipse-footer-group" data-group-index="__G__"><header><h3>Link row</h3><button type="button" class="eclipse-footer-remove-group">Remove row</button></header><div class="eclipse-footer-group-links">' . eclipse_footer_editor_link('__G__', '__L__', array('enabled' => true)) . '</div><button type="button" class="eclipse-footer-add-link">Add link</button></section></template></fieldset>';
    return $html;
}

function eclipse_record_settings_history($label)
{
    $settings = eclipse_data_json('eclipse-settings.json', array());
    $footer = eclipse_data_json('eclipse-footer.json', array());
    $palettes = eclipse_data_json('eclipse-palettes.json', array());
    if (!$settings && !$footer && !$palettes) return true;
    $history = eclipse_data_json('eclipse-history.json', array());
    array_unshift($history, array(
        'id' => date('YmdHis') . '-' . substr(sha1(uniqid('', true)), 0, 6),
        'date' => date('c'), 'label' => $label,
        'state' => array('settings' => $settings, 'footer' => $footer, 'palettes' => $palettes),
    ));
    $history = array_slice($history, 0, 20);
    return eclipse_write_data_json('eclipse-history.json', $history);
}

function eclipse_write_complete_state($state)
{
    if (!is_array($state) || !isset($state['settings'], $state['footer'], $state['palettes'])
        || !is_array($state['settings']) || !is_array($state['footer']) || !is_array($state['palettes'])) return false;
    $documents = array(
        'eclipse-settings.json' => eclipse_sanitize_options($state['settings']),
        'eclipse-footer.json' => eclipse_sanitize_footer_data($state['footer']),
        'eclipse-palettes.json' => eclipse_sanitize_palettes($state['palettes']),
    );
    $before = array(); $written = array();
    foreach ($documents as $name => $value) $before[$name] = eclipse_data_json($name, null);
    foreach ($documents as $name => $value) {
        if (!eclipse_write_data_json($name, $value)) {
            foreach (array_reverse($written) as $writtenName) {
                if ($before[$writtenName] === null) eclipse_delete_data_json($writtenName);
                else eclipse_write_data_json($writtenName, $before[$writtenName]);
            }
            return false;
        }
        $written[] = $name;
    }
    return true;
}

// Store empty overrides rather than deleting files: a missing file triggers
// legacy migration and can resurrect settings the administrator just reset.
function eclipse_reset_theme_state()
{
    return eclipse_write_complete_state(array(
        'settings' => array(),
        'footer' => array(),
        'palettes' => eclipse_data_json('eclipse-palettes.json', array()),
    ));
}

// Server-side result of the CSRF-checked Studio action, independent of language.
function eclipse_studio_post_result($result = null)
{
    static $status = '';
    if ($result !== null) $status = $result;
    return $status;
}

function eclipse_render_customizer()
{
    global $_CONF, $_TABLES;
    if (!function_exists('SEC_inGroup') || !SEC_inGroup('Root')) return '';
    eclipse_studio_post_result('');
    $customCssActive = isset($_POST['eclipse_custom_css_save']) || isset($_POST['eclipse_custom_css_clear']);
    if ($customCssActive && function_exists('eclipse_custom_css_handle_request')) {
        eclipse_custom_css_handle_request();
    }
    $message = '';
    $eclipseArchiveNameError = eclipse_lang('archive_filename_error');
    $eclipseArchiveHelp = eclipse_lang('archive_filename_help');
    $tokenName = defined('CSRF_TOKEN') ? CSRF_TOKEN : 'token';
    if (isset($_POST['eclipse_update'])) {
        if (!function_exists('SEC_checkToken') || !SEC_checkToken()) {
            $message = '<p class="eclipse-notice eclipse-error">' . htmlspecialchars(eclipse_lang('token_update'), ENT_QUOTES, 'UTF-8') . '</p>';
        } else {
            $result = eclipse_install_uploaded_update(isset($_FILES['eclipse_archive']) ? $_FILES['eclipse_archive'] : array());
            $message = '<p class="eclipse-notice ' . ($result['success'] ? 'eclipse-success' : 'eclipse-error') . '">' . htmlspecialchars($result['message'], ENT_QUOTES, 'UTF-8') . '</p>';
        }
    } elseif (isset($_POST['eclipse_backup_restore'])) {
        if (!function_exists('SEC_checkToken') || !SEC_checkToken()) {
            $message = '<p class="eclipse-notice eclipse-error">' . htmlspecialchars(eclipse_lang('token_backup'), ENT_QUOTES, 'UTF-8') . '</p>';
        } else {
            $dataDir = !empty($_CONF['path_data']) ? rtrim($_CONF['path_data'], '/\\') : '';
            $backupRoot = eclipse_persistent_root();
            $backupName = isset($_POST['eclipse_backup_name']) ? basename((string) $_POST['eclipse_backup_name']) : '';
            $selectedBackup = $backupRoot . DIRECTORY_SEPARATOR . $backupName;
            $rootReal = realpath($backupRoot); $selectedReal = realpath($selectedBackup);
            $validName = preg_match('/^eclipse-[0-9A-Za-z._-]+$/', $backupName) && $rootReal !== false && $selectedReal !== false && strpos($selectedReal . DIRECTORY_SEPARATOR, $rootReal . DIRECTORY_SEPARATOR) === 0 && is_file($selectedReal . DIRECTORY_SEPARATOR . 'theme.ini');
            $safetyBackup = $backupRoot . DIRECTORY_SEPARATOR . 'eclipse-before-rollback-' . date('Ymd-His');
            if (!$validName) {
                $message = '<p class="eclipse-notice eclipse-error">' . htmlspecialchars(eclipse_lang('backup_select'), ENT_QUOTES, 'UTF-8') . '</p>';
            } elseif (!eclipse_copy_tree(__DIR__, $safetyBackup, 0750, 0640)) {
                $message = '<p class="eclipse-notice eclipse-error">' . htmlspecialchars(eclipse_lang('backup_pre_rollback'), ENT_QUOTES, 'UTF-8') . '</p>';
            } elseif (!eclipse_copy_tree($selectedBackup, __DIR__, 0755, 0644)) {
                $message = '<p class="eclipse-notice eclipse-error">' . htmlspecialchars(eclipse_lang('backup_restore_failed'), ENT_QUOTES, 'UTF-8') . '</p>';
            } else {
                $message = '<p class="eclipse-notice eclipse-success">' . htmlspecialchars(eclipse_lang('rollback_success'), ENT_QUOTES, 'UTF-8') . '</p>';
                eclipse_clear_theme_cache();
            }
        }
    } elseif (isset($_POST['eclipse_history_restore'])) {
        if (!function_exists('SEC_checkToken') || !SEC_checkToken()) {
            $message = '<p class="eclipse-notice eclipse-error">' . htmlspecialchars(eclipse_lang('token_history'), ENT_QUOTES, 'UTF-8') . '</p>';
        } else {
            $restoreId = isset($_POST['eclipse_history_id']) ? (string) $_POST['eclipse_history_id'] : '';
            $history = eclipse_data_json('eclipse-history.json', array());
            $restored = false;
            foreach ($history as $entry) {
                if (isset($entry['id']) && (string) $entry['id'] === $restoreId) {
                    $state = isset($entry['state']) && is_array($entry['state']) ? $entry['state'] : array('settings' => isset($entry['settings']) ? $entry['settings'] : array());
                    if (!isset($state['settings']) || !is_array($state['settings'])) break;
                    if (!eclipse_record_settings_history('Before history restore')) break;
                    $restored = eclipse_write_complete_state(array(
                        'settings' => $state['settings'],
                        'footer' => isset($state['footer']) ? $state['footer'] : eclipse_data_json('eclipse-footer.json', array()),
                        'palettes' => isset($state['palettes']) ? $state['palettes'] : eclipse_data_json('eclipse-palettes.json', array()),
                    ));
                    break;
                }
            }
            if ($restored) eclipse_clear_theme_cache();
            $message = $restored ? '<p class="eclipse-notice eclipse-success">' . htmlspecialchars(eclipse_lang('history_restored'), ENT_QUOTES, 'UTF-8') . '</p>' : '<p class="eclipse-notice eclipse-error">' . htmlspecialchars(eclipse_lang('history_restore_failed'), ENT_QUOTES, 'UTF-8') . '</p>';
        }
    } elseif (isset($_POST['eclipse_palette_save']) || isset($_POST['eclipse_palette_delete'])) {
        if (!function_exists('SEC_checkToken') || !SEC_checkToken()) {
            $message = '<p class="eclipse-notice eclipse-error">' . htmlspecialchars(eclipse_lang('token_palette'), ENT_QUOTES, 'UTF-8') . '</p>';
        } else {
            $name = isset($_POST['eclipse_palette_name']) ? trim(strip_tags((string) $_POST['eclipse_palette_name'])) : '';
            $name = function_exists('mb_substr') ? mb_substr($name, 0, 50, 'UTF-8') : substr($name, 0, 50);
            $palettes = eclipse_data_json('eclipse-palettes.json', array());
            if ($name === '') {
                $message = '<p class="eclipse-notice eclipse-error">' . htmlspecialchars(eclipse_lang('palette_name_required'), ENT_QUOTES, 'UTF-8') . '</p>';
            } elseif (isset($_POST['eclipse_palette_delete'])) {
                unset($palettes[$name]);
                $paletteSaved = eclipse_write_data_json('eclipse-palettes.json', eclipse_sanitize_palettes($palettes));
                if ($paletteSaved) eclipse_clear_theme_cache();
                $message = $paletteSaved ? '<p class="eclipse-notice eclipse-success">' . htmlspecialchars(eclipse_lang('palette_removed'), ENT_QUOTES, 'UTF-8') . '</p>' : '<p class="eclipse-notice eclipse-error">' . htmlspecialchars(eclipse_lang('palette_update_failed'), ENT_QUOTES, 'UTF-8') . '</p>';
            } else {
                $submitted = isset($_POST['eclipse']) && is_array($_POST['eclipse']) ? $_POST['eclipse'] : array();
                $colors = eclipse_sanitize_options($submitted);
                $palette = array();
                foreach (array('color_primary', 'color_secondary', 'color_link', 'color_background', 'color_surface', 'color_text') as $colorKey) if (isset($colors[$colorKey])) $palette[$colorKey] = $colors[$colorKey];
                if (count($palette) !== 6) {
                    $message = '<p class="eclipse-notice eclipse-error">' . htmlspecialchars(eclipse_lang('palette_invalid'), ENT_QUOTES, 'UTF-8') . '</p>';
                } else {
                    $palettes[$name] = $palette;
                    ksort($palettes);
                    $paletteSaved = eclipse_write_data_json('eclipse-palettes.json', eclipse_sanitize_palettes($palettes));
                    if ($paletteSaved) eclipse_clear_theme_cache();
                    $message = $paletteSaved ? '<p class="eclipse-notice eclipse-success">' . htmlspecialchars(eclipse_lang('palette_saved'), ENT_QUOTES, 'UTF-8') . '</p>' : '<p class="eclipse-notice eclipse-error">' . htmlspecialchars(eclipse_lang('palette_write_failed'), ENT_QUOTES, 'UTF-8') . '</p>';
                }
            }
        }
    } elseif (isset($_POST['eclipse_save']) || isset($_POST['eclipse_reset'])) {
        if (!function_exists('SEC_checkToken') || !SEC_checkToken()) {
            $message = '<p class="eclipse-notice eclipse-error">' . htmlspecialchars(eclipse_lang('token_settings'), ENT_QUOTES, 'UTF-8') . '</p>';
        } elseif (isset($_POST['eclipse_reset'])) {
            if (eclipse_record_settings_history('Before restoring defaults') && eclipse_reset_theme_state()) {
                eclipse_studio_post_result('reset');
                eclipse_clear_theme_cache();
                $message = '<p class="eclipse-notice eclipse-success">' . htmlspecialchars(eclipse_lang('defaults_restored'), ENT_QUOTES, 'UTF-8') . '</p>';
            } else {
                $message = '<p class="eclipse-notice eclipse-error">' . htmlspecialchars(eclipse_lang('defaults_failed'), ENT_QUOTES, 'UTF-8') . '</p>';
            }
        } else {
            $submitted = isset($_POST['eclipse']) && is_array($_POST['eclipse']) ? $_POST['eclipse'] : array();
            foreach (array('show_logo', 'show_left_sidebar', 'show_right_sidebar', 'mobile_menu', 'editor_hide_sidebars', 'share_facebook', 'share_linkedin', 'share_x', 'adsense_enabled', 'topic_h1_enabled') as $booleanKey) {
                if (!isset($submitted[$booleanKey])) $submitted[$booleanKey] = false;
            }
            $settings = eclipse_sanitize_options($submitted);
            $footerSubmitted = isset($_POST['eclipse_footer']) && is_array($_POST['eclipse_footer']) ? $_POST['eclipse_footer'] : array();
            $footerSettings = eclipse_sanitize_footer_data($footerSubmitted);
            $historySaved = eclipse_record_settings_history('Before saving settings');
            $portablePalettes = null;
            if (!empty($_POST['eclipse_portable_palettes']) && strlen((string) $_POST['eclipse_portable_palettes']) <= 5242880) {
                $decodedPalettes = json_decode((string) $_POST['eclipse_portable_palettes'], true);
                if (is_array($decodedPalettes)) $portablePalettes = eclipse_sanitize_palettes($decodedPalettes);
            }
            if ($portablePalettes === null) $portablePalettes = eclipse_data_json('eclipse-palettes.json', array());
            $stateSaved = eclipse_write_complete_state(array('settings' => $settings, 'footer' => $footerSettings, 'palettes' => $portablePalettes));
            if ($historySaved && $stateSaved) {
                eclipse_studio_post_result('save');
                eclipse_clear_theme_cache();
                $message = '<p class="eclipse-notice eclipse-success">' . htmlspecialchars(eclipse_lang('settings_saved'), ENT_QUOTES, 'UTF-8') . '</p>';
            } else {
                $message = '<p class="eclipse-notice eclipse-error">' . htmlspecialchars(eclipse_lang('settings_save_failed'), ENT_QUOTES, 'UTF-8') . '</p>';
            }
        }
    }
    // Header rendering may already have cached the pre-POST options.
    // Always show the persisted state, including after reset/save/history restore.
    $o = eclipse_theme_options(true);
    $footerData = eclipse_footer_data();
    $customPalettes = eclipse_data_json('eclipse-palettes.json', array());
    $settingsHistory = eclipse_data_json('eclipse-history.json', array());
    $themeBackups = array();
    $backupRoot = eclipse_persistent_root();
    if ($backupRoot !== '' && is_dir($backupRoot) && ($backupHandle = @opendir($backupRoot))) {
        while (($backupName = readdir($backupHandle)) !== false) if (preg_match('/^eclipse-[0-9A-Za-z._-]+$/', $backupName) && is_file($backupRoot . DIRECTORY_SEPARATOR . $backupName . DIRECTORY_SEPARATOR . 'theme.ini')) $themeBackups[] = $backupName;
        closedir($backupHandle); rsort($themeBackups);
    }
    $token = function_exists('SEC_createToken') ? SEC_createToken() : '';
    $h = function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
    $customCss = function_exists('eclipse_custom_css_read') ? eclipse_custom_css_read() : '';
    $customCssNotice = function_exists('eclipse_custom_css_notice') ? eclipse_custom_css_notice() : array();
    $customCssFr = strpos(strtolower((string) eclipse_html_language()), 'fr') === 0;
    $environmentGeeklog = defined('VERSION') ? VERSION : '2.2.2 minimum';
    $environmentDataWritable = eclipse_storage_prepare();
    if (!$environmentDataWritable) {
        $message .= '<p class="eclipse-notice eclipse-error" role="alert">' . $h(eclipse_storage_diagnostic()) . '</p>';
    }
    $environmentHtml = '<dl class="eclipse-environment"><div><dt>Geeklog</dt><dd>' . $h($environmentGeeklog) . '</dd></div><div><dt>PHP</dt><dd>' . $h(PHP_VERSION) . '</dd></div><div><dt>ZIP updates</dt><dd class="' . (class_exists('ZipArchive') ? 'is-ok' : 'is-warning') . '">' . (class_exists('ZipArchive') ? 'Available' : 'ZipArchive missing') . '</dd></div><div><dt>Persistent JSON</dt><dd class="' . ($environmentDataWritable ? 'is-ok' : 'is-warning') . '">' . ($environmentDataWritable ? 'Writable sibling storage' : 'Not writable') . '</dd></div></dl>';
    $select = function ($name, $values) use ($o, $h) {
        $html = '<select name="eclipse[' . $h($name) . ']">';
        foreach ($values as $value => $label) $html .= '<option value="' . $h($value) . '"' . ($o[$name] === $value ? ' selected' : '') . '>' . $h($label) . '</option>';
        return $html . '</select>';
    };
    $menuChoices = eclipse_menu_slot_choices();
    $html = '<section class="eclipse-customizer" id="eclipse-theme-studio" tabindex="-1"><header><div><span class="eclipse-eyebrow">Eclipse ' . htmlspecialchars(eclipse_theme_version(), ENT_QUOTES, 'UTF-8') . ' · ' . $h(eclipse_lang('build_label')) . ' ' . $h(eclipse_theme_build_label()) . '</span><h2>Theme studio</h2><p>Changes are stored as protected JSON outside Geeklog\'s cache directory.</p></div><div class="eclipse-studio-header-actions"><span class="eclipse-preview-mark" aria-hidden="true">&#9680;</span><a href="#eclipse-dashboard-start">Back to dashboard</a></div></header>' . $message;
    $html .= '<nav class="eclipse-studio-tabs" role="tablist" aria-label="Theme Studio sections"><button type="button" role="tab" id="eclipse-tab-design" aria-controls="eclipse-panel-design" aria-selected="' . ($customCssActive ? 'false' : 'true') . '"' . ($customCssActive ? ' tabindex="-1"' : '') . '>Design</button><button type="button" role="tab" id="eclipse-tab-css" aria-controls="eclipse-panel-css" aria-selected="' . ($customCssActive ? 'true' : 'false') . '"' . ($customCssActive ? '' : ' tabindex="-1"') . '>CSS</button><button type="button" role="tab" id="eclipse-tab-updates" aria-controls="eclipse-panel-updates" aria-selected="false" tabindex="-1">Updates</button><button type="button" role="tab" id="eclipse-tab-documentation" aria-controls="eclipse-panel-documentation" aria-selected="false" tabindex="-1">Documentation</button></nav>';
    $html .= '<form method="post" enctype="multipart/form-data" class="eclipse-settings-form" data-eclipse-version="' . $h(eclipse_theme_version()) . '"><input type="hidden" name="' . $h($tokenName) . '" value="' . $h($token) . '"><input type="hidden" id="eclipse-portable-palettes" name="eclipse_portable_palettes" value=""><div id="eclipse-panel-design" class="eclipse-studio-panel" role="tabpanel" aria-labelledby="eclipse-tab-design"' . ($customCssActive ? ' hidden' : '') . '>';
    $html .= '<fieldset data-studio-section="palette"><legend>Palette</legend><div class="eclipse-section-heading"><button type="button" class="eclipse-section-reset" data-reset-section="palette">Reset palette</button></div><div class="eclipse-palette-tools"><label><span>Preset palette</span><select id="eclipse-palette-preset"><option value="custom">Custom colors</option><option value="default">Eclipse default</option><option value="vivid-red">Vivid red</option><option value="ocean">Ocean blue</option><option value="forest">Forest green</option><option value="sunset">Warm sunset</option><option value="graphite">Graphite</option>';
    foreach ($customPalettes as $paletteName => $paletteColors) {
        $orderedColors = array(); foreach (array('color_primary', 'color_secondary', 'color_link', 'color_background', 'color_surface', 'color_text') as $colorKey) $orderedColors[] = isset($paletteColors[$colorKey]) ? $paletteColors[$colorKey] : '';
        $html .= '<option value="saved-' . $h(sha1($paletteName)) . '" data-palette-name="' . $h($paletteName) . '" data-colors="' . $h(implode(',', $orderedColors)) . '">' . $h($paletteName) . '</option>';
    }
    $html .= '</select></label><figure class="eclipse-palette-figure"><figcaption>Live preview</figcaption><div class="eclipse-palette-preview" aria-label="Palette preview"><span class="eclipse-preview-header"></span><span class="eclipse-preview-card"><i></i><b></b><em></em></span><span class="eclipse-preview-button"></span></div></figure></div><div id="eclipse-contrast-report" class="eclipse-contrast-report" aria-live="polite"></div><div class="eclipse-field-grid eclipse-color-fields">';
    foreach (array('color_primary' => 'Primary', 'color_secondary' => 'Secondary', 'color_link' => 'Links', 'color_background' => 'Page', 'color_surface' => 'Cards', 'color_text' => 'Text') as $key => $label) $html .= '<label><span>' . $label . '</span><input type="color" name="eclipse[' . $key . ']" value="' . $h($o[$key]) . '"></label>';
    $html .= '</div><div class="eclipse-palette-save"><label><span>Palette name</span><input name="eclipse_palette_name" maxlength="50"></label><button type="submit" name="eclipse_palette_save" value="1">Save named palette</button><button type="submit" name="eclipse_palette_delete" value="1">Delete named palette</button></div></fieldset><fieldset data-studio-section="layout"><legend>Layout and type</legend><div class="eclipse-section-heading"><button type="button" class="eclipse-section-reset" data-reset-section="layout">Reset section</button></div><div class="eclipse-field-grid"><label><span>Site width</span><input name="eclipse[site_max_width]" value="' . $h($o['site_max_width']) . '"></label><label><span>Reading width</span><input name="eclipse[reading_width]" value="' . $h($o['reading_width']) . '"></label><label><span>' . $h(eclipse_lang('base_size_px', 'Base size (px)')) . '</span><input type="number" min="14" max="22" step="1" name="eclipse[font_size]" value="' . $h((int) $o['font_size']) . '"></label>';
    $html .= '<label><span>Typography</span>' . $select('font_family', array('system' => 'Modern system', 'serif' => 'Editorial serif', 'humanist' => 'Humanist')) . '</label><label><span>Content links</span>' . $select('content_link_style', array('underline' => 'Always underline', 'hover' => 'Underline on hover', 'none' => 'No underline')) . '</label><label><span>Spacing</span>' . $select('spacing', array('compact' => 'Compact', 'normal' => 'Balanced', 'relaxed' => 'Airy')) . '</label><label><span>' . $h(eclipse_lang('header_height', 'Header height')) . '</span>' . $select('header_density', array('standard' => eclipse_lang('standard', 'Standard'), 'compact' => eclipse_lang('compact', 'Compact'))) . '</label><label><span>Corners</span>' . $select('radius', array('none' => 'Square', 'small' => 'Subtle', 'medium' => 'Rounded', 'large' => 'Very rounded')) . '</label></div></fieldset>';
    $html .= '<fieldset data-studio-section="appearance"><legend>Appearance</legend><div class="eclipse-section-heading"><button type="button" class="eclipse-section-reset" data-reset-section="appearance">Reset section</button></div><div class="eclipse-field-grid"><label><span>Color mode</span>' . $select('color_scheme', array('auto' => 'System', 'light' => 'Light', 'dark' => 'Dark')) . '</label><label><span>Administration interface</span>' . $select('admin_ui_mode', array('modern' => 'Modern workspace', 'classic' => 'Classic Eclipse')) . '</label><label><span>Admin navigation blocks</span>' . $select('admin_navigation_source', array('left' => 'Left blocks', 'right' => 'Right blocks', 'both' => 'Left and right blocks')) . '</label><label><span>Menu composition</span>' . $select('menu_style', array('floating' => 'Floating glass', 'capsule' => 'Gradient capsule', 'editorial' => 'Editorial line', 'editorial-dark' => eclipse_lang('editorial_line_dark', 'Editorial line - Dark'), 'contrast' => 'Contrast dock')) . '</label><label><span>Primary menu</span>' . $select('menu_primary', $menuChoices) . '</label><label><span>Secondary menu</span>' . $select('menu_secondary', $menuChoices) . '</label><label><span>Footer menu</span>' . $select('menu_footer', $menuChoices) . '</label><label><span>Cards</span>' . $select('block_style', array('card' => 'Elevated', 'bordered' => 'Outlined', 'flat' => 'Flat')) . '</label><label><span>Buttons</span>' . $select('button_style', array('solid' => 'Solid', 'outline' => 'Outline', 'soft' => 'Soft')) . '</label><label><span>Header</span>' . $select('header_style', array('gradient' => 'Aurora gradient', 'solid' => 'Solid', 'minimal' => 'Minimal')) . '</label><label><span>Footer</span>' . $select('footer_style', array('dark' => 'Dark', 'light' => 'Light', 'minimal' => 'Minimal')) . '</label></div><div class="eclipse-checks">';
    foreach (array('mobile_menu' => 'mobile_menu') as $key => $label) $html .= '<label><input type="checkbox" name="eclipse[' . $key . ']" value="1"' . (!empty($o[$key]) ? ' checked' : '') . '> ' . $h(eclipse_lang($label)) . '</label>';
    $html .= '</div><h3>' . $h(eclipse_lang('sidebars')) . '</h3><div class="eclipse-checks">';
    foreach (array('show_left_sidebar' => 'left_sidebar', 'show_right_sidebar' => 'right_sidebar', 'editor_hide_sidebars' => 'hide_sidebars_story_editor') as $key => $label) $html .= '<label><input type="checkbox" name="eclipse[' . $key . ']" value="1"' . (!empty($o[$key]) ? ' checked' : '') . '> ' . $h(eclipse_lang($label)) . '</label>';
    $html .= '</div></fieldset>';
    $html .= '<fieldset data-studio-section="brand"><legend>' . $h(eclipse_lang('brand_identity')) . '</legend><div class="eclipse-section-heading"><button type="button" class="eclipse-section-reset" data-reset-section="brand">Reset section</button></div><div class="eclipse-field-grid"><label><span>Logo path</span><input name="eclipse[logo]" value="' . $h($o['logo']) . '" placeholder="images/logo.svg"></label><label><span>Header image</span><input name="eclipse[header_image]" value="' . $h($o['header_image']) . '" placeholder="images/header.jpg"></label></div><div class="eclipse-checks">';
    foreach (array('show_logo' => 'show_logo') as $key => $label) $html .= '<label><input type="checkbox" name="eclipse[' . $key . ']" value="1"' . (!empty($o[$key]) ? ' checked' : '') . '> ' . $h(eclipse_lang($label)) . '</label>';
    $html .= '</div></fieldset><fieldset data-studio-section="social" class="eclipse-social-sharing"><legend>Social sharing</legend><div class="eclipse-section-heading"><button type="button" class="eclipse-section-reset" data-reset-section="social">Reset section</button></div><p class="eclipse-section-intro">Choose the share links displayed on full article pages. No third-party script or request is loaded before a visitor clicks a link.</p><div class="eclipse-checks">';
    foreach (array('share_facebook' => 'Facebook', 'share_linkedin' => 'LinkedIn', 'share_x' => 'X') as $key => $label) $html .= '<label><input type="checkbox" name="eclipse[' . $key . ']" value="1"' . (!empty($o[$key]) ? ' checked' : '') . '> ' . $label . '</label>';
    $html .= '</div></fieldset><fieldset data-studio-section="integrations"><legend>SEO and integrations</legend><div class="eclipse-section-heading"><button type="button" class="eclipse-section-reset" data-reset-section="integrations">Reset section</button></div><p class="eclipse-section-intro">Leave Sitemap path empty to use Geeklog <code>sitemap_file</code>. Use <code>auto</code> for the active Geeklog language. Public SEO metadata and advertising are omitted from administration pages.</p><div class="eclipse-field-grid"><label><span>Page title format</span>' . $select('page_title_mode', array('title_only' => eclipse_lang('page_title_only'), 'title_and_site' => eclipse_lang('page_title_and_site'))) . '</label><label><span>HTML language</span><input name="eclipse[html_lang]" value="' . $h($o['html_lang']) . '" placeholder="auto or fr-FR" pattern="auto|[a-zA-Z]{2,3}(?:-[a-zA-Z0-9]{2,8})*"></label><label><span>Sitemap URL or relative path</span><input name="eclipse[sitemap_path]" value="' . $h($o['sitemap_path']) . '" placeholder="sitemap.xml"></label><label><span>Google AdSense client</span><input name="eclipse[adsense_client]" value="' . $h($o['adsense_client']) . '" placeholder="ca-pub-0000000000000000" pattern="ca-pub-[0-9]{10,20}"></label></div><div class="eclipse-checks">';
    foreach (array('adsense_enabled' => 'Load the Google AdSense script', 'topic_h1_enabled' => 'Display the Geeklog topic name as an H1 on topic index pages') as $key => $label) $html .= '<label><input type="checkbox" name="eclipse[' . $key . ']" value="1"' . (!empty($o[$key]) ? ' checked' : '') . '> ' . $label . '</label>';
    $html .= '</div></fieldset>' . eclipse_footer_editor($footerData) . '<fieldset class="eclipse-portability"><legend>Portability and history</legend><div class="eclipse-portability-grid"><div><h3>Import or export</h3><p>Import a complete versioned draft containing settings, footer links and palettes. Review it, then save.</p><input type="file" id="eclipse-settings-import" accept="application/json,.json"><button type="button" id="eclipse-settings-export">Export complete Eclipse state</button></div><div><h3>Complete state history</h3><label><span>Saved snapshot</span><select id="eclipse-history-select" name="eclipse_history_id"><option value="">Select a snapshot</option>';
    foreach ($settingsHistory as $historyEntry) if (isset($historyEntry['id'], $historyEntry['date'])) $html .= '<option value="' . $h($historyEntry['id']) . '">' . $h(substr($historyEntry['date'], 0, 19) . ' -- ' . (isset($historyEntry['label']) ? $historyEntry['label'] : 'Settings')) . '</option>';
    $html .= '</select></label><button id="eclipse-history-restore" type="submit" name="eclipse_history_restore" value="1" disabled>Restore complete snapshot</button></div></div></fieldset></div><div class="eclipse-actions"><span id="eclipse-draft-status" class="eclipse-draft-status" role="status">No unsaved changes</span><button class="eclipse-cancel-preview" type="button">Cancel preview</button><button class="eclipse-reset" type="submit" name="eclipse_reset" value="1" onclick="return confirm(&quot;Restore Eclipse defaults? This will remove saved theme settings and footer links. A history snapshot will be kept. Continue?&quot;);">Restore defaults</button><button type="submit" name="eclipse_save" value="1">Save complete Eclipse state</button></div></form>';
    $customCssNoticeHtml = '';
    if (!empty($customCssNotice['message'])) {
        $customCssNoticeHtml = '<p class="eclipse-notice ' . (!empty($customCssNotice['type']) && $customCssNotice['type'] === 'success' ? 'eclipse-success' : 'eclipse-error') . '" role="status">' . $h($customCssNotice['message']) . '</p>';
    }
    $customCssEyebrow = $customCssFr ? 'Personnalisation avancée' : 'Advanced customization';
    $customCssTitle = $customCssFr ? 'CSS personnalisé' : 'Custom CSS';
    $customCssIntro = $customCssFr
        ? 'Ajoutez ici des règles propres à ce site. Elles sont stockées hors du thème, survivent aux mises à jour d’Eclipse et sont chargées après les styles publics du thème.'
        : 'Add site-specific rules here. They are stored outside the theme, survive Eclipse updates and load after the public theme styles.';
    $customCssLabel = $customCssFr ? 'Feuille CSS du site' : 'Site CSS';
    $customCssHelp = $customCssFr
        ? 'Limite : 64 Kio. Le CSS est appliqué aux pages publiques uniquement. La séquence <code>&lt;/style&gt;</code> est refusée pour éviter de sortir du bloc CSS.'
        : 'Limit: 64 KiB. CSS is applied to public pages only. The <code>&lt;/style&gt;</code> sequence is rejected to prevent leaving the CSS block.';
    $customCssSave = $customCssFr ? 'Enregistrer le CSS' : 'Save CSS';
    $customCssClear = $customCssFr ? 'Vider le CSS' : 'Clear CSS';
    $customCssConfirm = $customCssFr ? 'Vider tout le CSS personnalisé ?' : 'Clear all Custom CSS?';
    $customCssAction = !empty($_CONF['site_admin_url']) ? rtrim((string) $_CONF['site_admin_url'], '/') . '/index.php#eclipse-theme-studio' : '#eclipse-theme-studio';
    $html .= '<section id="eclipse-panel-css" class="eclipse-studio-panel eclipse-custom-css-panel" role="tabpanel" aria-labelledby="eclipse-tab-css"' . ($customCssActive ? '' : ' hidden') . '><form method="post" action="' . $h($customCssAction) . '" class="eclipse-custom-css-form"><input type="hidden" name="' . $h($tokenName) . '" value="' . $h($token) . '"><header><span class="eclipse-eyebrow">' . $h($customCssEyebrow) . '</span><h3>' . $h($customCssTitle) . '</h3><p>' . $h($customCssIntro) . '</p></header>' . $customCssNoticeHtml . '<label class="eclipse-custom-css-editor"><span>' . $h($customCssLabel) . '</span><textarea name="eclipse_custom_css" id="eclipse-custom-css-editor" rows="22" maxlength="65536" spellcheck="false" aria-describedby="eclipse-custom-css-help">' . $h($customCss) . '</textarea></label><p id="eclipse-custom-css-help" class="eclipse-section-intro">' . $customCssHelp . '</p><div class="eclipse-custom-css-actions"><button type="submit" name="eclipse_custom_css_clear" value="1" class="eclipse-reset" onclick="return window.confirm(&quot;' . $h($customCssConfirm) . '&quot;);">' . $h($customCssClear) . '</button><button type="submit" name="eclipse_custom_css_save" value="1">' . $h($customCssSave) . '</button></div></form></section>';
    // The packaged updater atomically replaces the theme directory in layout/.
    $layoutDirectory = dirname(__DIR__);
    $layoutWritable = is_dir($layoutDirectory) && is_writable($layoutDirectory);
    $layoutRequirement = '<p>' . $h(eclipse_lang('update_layout_requirement')) . '</p>';
    if (!$layoutWritable) {
        $layoutRequirement .= '<p class="eclipse-notice eclipse-error" role="alert">' . $h(eclipse_lang('update_layout_not_writable')) . '</p>';
    }
    $html .= '<section id="eclipse-panel-updates" class="eclipse-studio-panel" role="tabpanel" aria-labelledby="eclipse-tab-updates" hidden><div class="eclipse-updater"><div><span class="eclipse-eyebrow">Local update</span><h3>Install an Eclipse archive</h3><p>Select a versioned ZIP from your computer. A backup is created before files are replaced, then the Geeklog template and generated CSS caches are cleared automatically.</p>' . $layoutRequirement . '</div><form method="post" enctype="multipart/form-data"><input type="hidden" name="' . $h($tokenName) . '" value="' . $h($token) . '"><label><span>Archive ZIP</span><input type="file" id="eclipse-update-archive" name="eclipse_archive" accept=".zip,application/zip" data-filename-error="' . $h($eclipseArchiveNameError) . '" aria-describedby="eclipse-update-archive-help" required><small id="eclipse-update-archive-help">' . $h($eclipseArchiveHelp) . '</small></label><button type="submit" name="eclipse_update" value="1">Install update</button></form></div></section>';
    $html .= '<section id="eclipse-panel-documentation" class="eclipse-studio-panel eclipse-studio-documentation" role="tabpanel" aria-labelledby="eclipse-tab-documentation" hidden><header><span class="eclipse-eyebrow">Guide for Eclipse ' . $h(eclipse_theme_version()) . '</span><h3>Discover Theme Studio</h3><p>Use this short guide to configure the theme safely and understand where your choices are stored.</p>' . $environmentHtml . '</header><ol class="eclipse-onboarding"><li><b>Choose a palette</b><span>Start with a preset, then adjust individual colors. Check the contrast badges before saving.</span></li><li><b>Set layout and typography</b><span>Choose the reading width, spacing and type family that suit your content.</span></li><li><b>Review appearance and regions</b><span>Configure navigation, cards, buttons, header, footer and sidebars.</span></li><li><b>Check the public site</b><span>Save your choices, then check the real site on desktop and mobile.</span></li><li><b>Save and verify</b><span>Apply the settings, then check public and administration pages. Eclipse clears only its theme caches automatically.</span></li></ol><div class="eclipse-documentation-sections"><details open><summary>Palette feedback, drafts and saving</summary><p>Palette color feedback updates immediately. Changes are not applied site-wide until <b>Save Eclipse settings</b> is used. A successful save clears only Eclipse template and generated CSS cache entries. <b>Cancel preview</b> returns the form to its initial values.</p></details><details><summary>Palettes and accessibility</summary><p>Contrast badges report text and interface-color ratios. Prefer AA or AAA results. Warning and destructive-action colors remain protected from palette presets to avoid ambiguous buttons.</p></details><details><summary>Import, export and history</summary><p>The versioned export contains settings, footer links and named palettes. Legacy flat settings exports remain accepted. An import is only a local draft until <b>Save complete Eclipse state</b> is pressed. Up to twenty complete snapshots are retained, and a safety snapshot is created before restoration.</p></details><details><summary>Updates and rollback</summary><p>The Updates tab accepts a versioned Eclipse ZIP selected from your computer. The installer validates its contents, creates a backup and clears only Eclipse theme caches after replacement. Use Restore a theme backup if a deployment must be reversed.</p></details><details><summary>Storage, migration and permissions</summary><p>Settings, footer links, palettes and history are protected JSON documents in a sibling directory derived from <code>path_data</code>, outside Geeklog\'s cache-cleaning scope. Existing RC56-RC58 records in <code>vars</code> and older JSON files under <code>path_data</code> are copied automatically without deleting their source. Writes use locks, a validated temporary file, atomic replacement and a <code>.bak</code> recovery copy. Theme ZIP backups remain under Geeklog\'s private <code>backups/eclipse</code> directory.</p></details><details><summary>Eclipse Admin UI</summary><p>On Command &amp; Control, Modern workspace derives Core, Plugins, Tools and Users directly from Geeklog\'s permission-filtered dashboard groups and adds the existing Theme Studio link. The main area shows useful attention links, authorized quick actions and bounded recent-content panels; optional panels disappear when the feature or required right is unavailable. Other administration pages use native administrative blocks as a fallback.</p></details><details><summary>Troubleshooting</summary><ul><li>If styling appears unchanged after a manual upload, clear Geeklog\'s resource and template caches once, then force-reload the browser.</li><li>If an archive is refused, verify that it contains a single <code>eclipse/</code> directory and only supported file types.</li><li>If settings cannot be saved, verify that PHP can write to the sibling <code>{path_data}-eclipse/</code> directory.</li><li>Use the backup browser to return to the previous theme files after a failed update.</li></ul></details></div></section></section>';
    $html .= '<section id="eclipse-backup-browser" class="eclipse-backup-browser"><div><span class="eclipse-eyebrow">Rollback</span><h3>Restore a theme backup</h3><p>The current theme is backed up again before restoration.</p></div><form method="post"><input type="hidden" name="' . $h($tokenName) . '" value="' . $h($token) . '"><label><span>Available backup</span><select name="eclipse_backup_name" required><option value="">Select a backup</option>';
    foreach ($themeBackups as $backupName) $html .= '<option value="' . $h($backupName) . '">' . $h($backupName) . '</option>';
    $html .= '</select></label><button type="submit" name="eclipse_backup_restore" value="1"' . (!$themeBackups ? ' disabled' : '') . '>Restore selected backup</button></form></section>';
    return $html;
}

function eclipse_admin_studio_source()
{
    global $_CONF;
    if (!function_exists('SEC_inGroup') || !SEC_inGroup('Root') || empty($_CONF['site_admin_url'])) return '';
    return '<a class="eclipse-native-studio-link" href="' . htmlspecialchars(rtrim($_CONF['site_admin_url'], '/') . '/index.php#eclipse-theme-studio', ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars(eclipse_lang('theme_studio'), ENT_QUOTES, 'UTF-8') . '</a>';
}

function eclipse_theme_version()
{
    static $version;
    if (isset($version)) return $version;
    $ini = @parse_ini_file(__DIR__ . '/theme.ini', true);
    $version = isset($ini['theme']['version']) ? $ini['theme']['version'] : 'unknown';
    return $version;
}

// Build metadata is generated inside the installable archive, before its manifest.
function eclipse_theme_build_label()
{
    $path = __DIR__ . '/BUILD.json';
    $raw = is_readable($path) ? @file_get_contents($path, false, null, 0, 4096) : false;
    $info = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($info) || !isset($info['built_at'])
        || !is_string($info['built_at'])
        || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2} UTC$/D', $info['built_at'])) {
        return eclipse_lang('build_unknown');
    }
    $label = $info['built_at'];
    if (isset($info['commit']) && is_string($info['commit'])
        && preg_match('/^[0-9a-f]{40}$/D', $info['commit'])) {
        $label .= ' · ' . substr($info['commit'], 0, 12);
    }
    return $label;
}

function eclipse_install_uploaded_update($upload)
{
    global $_CONF;
    $fail = function ($message) { return array('success' => false, 'message' => $message); };
    if (!class_exists('ZipArchive')) return $fail(eclipse_lang('zip_missing'));
    if (!is_array($upload) || !isset($upload['error']) || $upload['error'] !== UPLOAD_ERR_OK) return $fail(eclipse_lang('zip_failed'));
    if (empty($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) return $fail(eclipse_lang('zip_unverified'));
    if (empty($upload['size']) || $upload['size'] > 20971520) return $fail(eclipse_lang('zip_size'));
    $archiveName = isset($upload['name']) ? basename((string) $upload['name']) : '';
    if (!preg_match('/\.zip$/i', $archiveName)) return $fail(eclipse_lang('zip_only'));
    if (stripos($archiveName, 'eclipse') === false) {
        return $fail(eclipse_lang('archive_filename_error'));
    }
    $dataDir = !empty($_CONF['path_data']) ? rtrim($_CONF['path_data'], '/\\') : '';
    if ($dataDir === '' || !is_dir($dataDir) || !is_writable($dataDir)) return $fail(eclipse_lang('zip_data_dir'));
    $workRoot = $dataDir . DIRECTORY_SEPARATOR . 'eclipse-updates';
    if (!is_dir($workRoot) && !@mkdir($workRoot, 0750, true)) return $fail(eclipse_lang('zip_work_dir'));
    $job = $workRoot . DIRECTORY_SEPARATOR . 'update-' . date('Ymd-His') . '-' . substr(sha1(uniqid('', true)), 0, 8);
    if (!@mkdir($job, 0750, true)) return $fail(eclipse_lang('zip_temp_dir'));
    $zip = new ZipArchive();
    if ($zip->open($upload['tmp_name']) !== true) return $fail(eclipse_lang('zip_unreadable'));

    $packageMarker = 'eclipse/ECLIPSE_THEME_PACKAGE.txt';
    $markerData = false;
    if (method_exists($zip, 'getFromName')) {
        $markerData = $zip->getFromName($packageMarker);
    } elseif (method_exists($zip, 'getStream')) {
        $markerStream = $zip->getStream($packageMarker);
        if (is_resource($markerStream)) {
            $markerData = stream_get_contents($markerStream);
            fclose($markerStream);
        }
    }
    if (!is_string($markerData) || strlen($markerData) > 1024
        || !preg_match('/^package_type=geeklog-theme$/m', $markerData)
        || !preg_match('/^theme=eclipse$/m', $markerData)
        || !preg_match('/^format=1$/m', $markerData)) {
        $zip->close(); eclipse_remove_tree($job);
        return $fail(eclipse_lang('zip_marker'));
    }

    $allowed = '/\.(?:php|ini|thtml|thtmlx|css|js|json|md|txt|html|svg|png|jpe?g|gif|ico)$/i';
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
        if ($name === '' || strpos($name, "\0") !== false || $name[0] === '/' || preg_match('#(^|/)\.\.(/|$)#', $name) || strpos($name, 'eclipse/') !== 0) {
            $zip->close(); eclipse_remove_tree($job); return $fail(sprintf(eclipse_lang('zip_path_unsafe'), $name));
        }
        if (substr($name, -1) === '/') continue;
        if (!preg_match($allowed, $name)) {
            $zip->close(); eclipse_remove_tree($job); return $fail(sprintf(eclipse_lang('zip_type_invalid'), $name));
        }
        if (method_exists($zip, 'getExternalAttributesIndex')) {
            $opsys = 0; $attr = 0;
            if ($zip->getExternalAttributesIndex($i, $opsys, $attr) && (($attr >> 16) & 0170000) === 0120000) {
                $zip->close(); eclipse_remove_tree($job); return $fail(eclipse_lang('zip_symlinks'));
            }
        }
        $target = $job . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $name);
        $parent = dirname($target);
        if (!is_dir($parent) && !@mkdir($parent, 0750, true)) {
            $zip->close(); eclipse_remove_tree($job); return $fail(eclipse_lang('zip_prepare_tree'));
        }
        $source = $zip->getStream($zip->getNameIndex($i));
        $destination = @fopen($target, 'wb');
        if (!$source || !$destination) {
            if (is_resource($source)) fclose($source); if (is_resource($destination)) fclose($destination);
            $zip->close(); eclipse_remove_tree($job); return $fail(sprintf(eclipse_lang('zip_extract_failed'), $name));
        }
        stream_copy_to_stream($source, $destination); fclose($source); fclose($destination);
    }
    $zip->close();
    $sourceTheme = $job . DIRECTORY_SEPARATOR . 'eclipse';
    $manifest = $sourceTheme . DIRECTORY_SEPARATOR . 'theme.ini';
    $functions = $sourceTheme . DIRECTORY_SEPARATOR . 'functions.php';
    if (!is_file($manifest) || !is_file($functions)) { eclipse_remove_tree($job); return $fail(eclipse_lang('zip_incomplete')); }
    $ini = @parse_ini_file($manifest, true);
    $newVersion = isset($ini['theme']['version']) ? $ini['theme']['version'] : '';
    if (!preg_match('/^\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?$/', $newVersion)) { eclipse_remove_tree($job); return $fail(eclipse_lang('zip_version')); }
    $integrityError = eclipse_verify_package_manifest($sourceTheme, $newVersion);
    if ($integrityError !== '') { eclipse_remove_tree($job); return $fail($integrityError); }
    $themeDir = __DIR__;
    if (!is_dir($themeDir) || !is_writable($themeDir)) { eclipse_remove_tree($job); return $fail(eclipse_lang('zip_theme_writable')); }
    $backupRoot = eclipse_persistent_root();
    if ($backupRoot === '' || (!is_dir($backupRoot) && !@mkdir($backupRoot, 0750, true))) { eclipse_remove_tree($job); return $fail(eclipse_lang('zip_backup_dir')); }
    $backup = $backupRoot . DIRECTORY_SEPARATOR . 'eclipse-' . date('Ymd-His');
    if (!eclipse_copy_tree($themeDir, $backup, 0750, 0640)) { eclipse_remove_tree($job); return $fail(eclipse_lang('zip_backup_failed')); }
    if (!eclipse_copy_tree($sourceTheme, $themeDir, 0755, 0644)) { eclipse_remove_tree($job); return $fail(eclipse_lang('zip_copy_failed')); }

    $installedError = eclipse_verify_installed_manifest($themeDir);
    if ($installedError !== '') {
        eclipse_remove_tree($job);
        return $fail($installedError . ' ' . eclipse_lang('zip_restore_advice'));
    }

    $touchedTemplates = eclipse_touch_installed_templates($themeDir);

    eclipse_remove_tree($job);
    $cacheMessage = eclipse_clear_theme_cache()
        ? ' ' . eclipse_lang('zip_cache_cleared')
        : ' ' . eclipse_lang('zip_cache_failed');

    return array(
        'success' => true,
        'message' => sprintf(eclipse_lang('zip_installed'), $newVersion, $themeDir)
            . $cacheMessage
            . ($touchedTemplates === false
                ? ' ' . eclipse_lang('zip_timestamps_failed')
                : ' ' . sprintf(eclipse_lang('zip_timestamps'), (int) $touchedTemplates))
            . ' ' . eclipse_lang('zip_opcache')
    );
}

function eclipse_touch_installed_templates($themeRoot)
{
    $themeRoot = rtrim((string) $themeRoot, "/\\");
    if ($themeRoot === '' || !is_dir($themeRoot)) {
        return false;
    }

    $timestamp = time() + 2;
    $count = 0;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($themeRoot, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (!$file->isFile() || $file->isLink()) {
            continue;
        }

        $extension = strtolower(pathinfo($file->getFilename(), PATHINFO_EXTENSION));
        if ($extension !== 'thtml' && $extension !== 'thtmlx') {
            continue;
        }

        if (!@touch($file->getPathname(), $timestamp)) {
            return false;
        }
        $count++;
    }

    return $count;
}

function eclipse_verify_installed_manifest($themeRoot)
{
    $manifestPath = rtrim($themeRoot, "/\\") . DIRECTORY_SEPARATOR . 'MANIFEST.json';
    if (!is_file($manifestPath)) {
        return eclipse_lang('installed_manifest_missing');
    }

    $manifest = json_decode(@file_get_contents($manifestPath), true);
    if (!is_array($manifest) || !isset($manifest['files']) || !is_array($manifest['files'])) {
        return eclipse_lang('installed_manifest_invalid');
    }

    foreach ($manifest['files'] as $relative => $hash) {
        $relative = str_replace('\\', '/', (string) $relative);
        if ($relative === '' || $relative === 'MANIFEST.json') {
            continue;
        }

        $path = rtrim($themeRoot, "/\\") . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relative);

        if (!is_file($path) || strtolower(hash_file('sha256', $path)) !== strtolower((string) $hash)) {
            return sprintf(eclipse_lang('installed_file_failed'), $relative);
        }

        if (substr($relative, -4) === '.php'
            && function_exists('opcache_invalidate')) {
            @opcache_invalidate($path, true);
        }
    }

    return '';
}

function eclipse_verify_package_manifest($themeRoot, $expectedVersion)
{
    $manifestPath = $themeRoot . DIRECTORY_SEPARATOR . 'MANIFEST.json';
    if (!is_file($manifestPath)) return eclipse_lang('integrity_missing');
    $manifest = json_decode(@file_get_contents($manifestPath), true);
    if (!is_array($manifest) || !isset($manifest['version'], $manifest['algorithm'], $manifest['files']) || $manifest['version'] !== $expectedVersion || strtolower($manifest['algorithm']) !== 'sha256' || !is_array($manifest['files'])) return eclipse_lang('integrity_invalid');
    $expected = array();
    foreach ($manifest['files'] as $relative => $hash) {
        $relative = str_replace('\\', '/', (string) $relative);
        if ($relative === '' || $relative === 'MANIFEST.json' || $relative[0] === '/' || strpos($relative, '../') !== false || !preg_match('/^[0-9A-Za-z._\/-]+$/', $relative) || !preg_match('/^[0-9a-f]{64}$/i', $hash)) return eclipse_lang('integrity_unsafe');
        $path = $themeRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!is_file($path) || strtolower(hash_file('sha256', $path)) !== strtolower($hash)) return sprintf(eclipse_lang('zip_integrity_failed'), $relative);
        $expected[$relative] = true;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($themeRoot, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (!$file->isFile() || $file->isLink()) continue;
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($themeRoot) + 1));
        if ($relative !== 'MANIFEST.json' && !isset($expected[$relative])) return sprintf(eclipse_lang('zip_manifest_extra'), $relative);
    }
    return '';
}

function eclipse_copy_tree($source, $destination, $directoryMode = 0750, $fileMode = 0640)
{
    if (!is_dir($destination) && !@mkdir($destination, $directoryMode, true)) return false;
    @chmod($destination, $directoryMode);
    $handle = @opendir($source); if (!$handle) return false;
    $ok = true;
    while (($name = readdir($handle)) !== false) {
        if ($name === '.' || $name === '..') continue;
        $from = $source . DIRECTORY_SEPARATOR . $name; $to = $destination . DIRECTORY_SEPARATOR . $name;
        if (is_link($from)) { $ok = false; break; }
        if (is_dir($from)) { if (!eclipse_copy_tree($from, $to, $directoryMode, $fileMode)) { $ok = false; break; } }
        elseif (!@copy($from, $to)) { $ok = false; break; }
        else { @chmod($to, $fileMode); }
    }
    closedir($handle); return $ok;
}

function eclipse_remove_tree($path)
{
    if (!is_dir($path) || is_link($path)) return;
    $handle = @opendir($path); if (!$handle) return;
    while (($name = readdir($handle)) !== false) {
        if ($name === '.' || $name === '..') continue;
        $item = $path . DIRECTORY_SEPARATOR . $name;
        if (is_dir($item) && !is_link($item)) eclipse_remove_tree($item); else @unlink($item);
    }
    closedir($handle); @rmdir($path);
}

function eclipse_sidebar_classes($options, $isAdmin)
{
    return array(
        $isAdmin || !empty($options['show_left_sidebar']) ? 'show-left-sidebar' : 'hide-left-sidebar',
        $isAdmin || !empty($options['show_right_sidebar']) ? 'show-right-sidebar' : 'hide-right-sidebar'
    );
}

function eclipse_theme_classes()
{
    $o = eclipse_theme_options();
    $allowed = array(
        'color_scheme' => array('light', 'dark', 'auto'), 'spacing' => array('compact', 'normal', 'relaxed'),
        'radius' => array('none', 'small', 'medium', 'large'),
        'button_style' => array('solid', 'outline', 'soft'), 'menu_style' => array('floating', 'capsule', 'editorial', 'editorial-dark', 'contrast'), 'block_style' => array('card', 'bordered', 'flat'),
        'header_style' => array('gradient', 'solid', 'minimal'), 'header_density' => array('standard', 'compact'), 'footer_style' => array('dark', 'light', 'minimal'), 'admin_ui_mode' => array('modern', 'classic'), 'admin_navigation_source' => array('left', 'right', 'both'), 'content_link_style' => array('underline', 'hover', 'none'),
    );
    $classes = array('theme-eclipse');
    foreach ($allowed as $key => $values) {
        $value = in_array($o[$key], $values, true) ? $o[$key] : $values[0];
        $classes[] = str_replace('_', '-', $key) . '-' . $value;
        if ($key === 'menu_style' && $value === 'editorial-dark') $classes[] = 'menu-style-editorial';
    }
    // Public display preferences must never remove native administration navigation.
    // The enhanced modern workspace hides native columns only after its navigation exists.
    $classes = array_merge($classes, eclipse_sidebar_classes($o, eclipse_is_admin_request()));
    $classes[] = !empty($o['editor_hide_sidebars']) ? 'editor-sidebars-hidden' : 'editor-sidebars-visible';
    $classes[] = !empty($o['share_facebook']) ? 'share-facebook-on' : 'share-facebook-off';
    $classes[] = !empty($o['share_linkedin']) ? 'share-linkedin-on' : 'share-linkedin-off';
    $classes[] = !empty($o['share_x']) ? 'share-x-on' : 'share-x-off';
    return implode(' ', $classes);
}

function eclipse_theme_css_variables()
{
    $o = eclipse_theme_options();
    $color = '/^#[0-9a-fA-F]{6}$/';
    $length = '/^(?:[1-9][0-9]{0,3}(?:px|rem)|[1-9][0-9]{0,2}ch)$/';
    $fonts = array('system' => 'system-ui, -apple-system, "Segoe UI", sans-serif', 'serif' => 'Georgia, "Times New Roman", serif', 'humanist' => 'Verdana, Geneva, sans-serif');
    $vars = array(
        '--eclipse-primary' => preg_match($color, $o['color_primary']) ? $o['color_primary'] : '#3157d5',
        '--eclipse-secondary' => preg_match($color, $o['color_secondary']) ? $o['color_secondary'] : '#6750a4',
        '--eclipse-link' => preg_match($color, $o['color_link']) ? $o['color_link'] : '#2448bd',
        '--eclipse-bg' => preg_match($color, $o['color_background']) ? $o['color_background'] : '#f4f6fb',
        '--eclipse-surface' => preg_match($color, $o['color_surface']) ? $o['color_surface'] : '#ffffff',
        '--eclipse-text' => preg_match($color, $o['color_text']) ? $o['color_text'] : '#202431',
        '--eclipse-max' => preg_match($length, $o['site_max_width']) ? $o['site_max_width'] : '1200px',
        '--eclipse-reading' => preg_match($length, $o['reading_width']) ? $o['reading_width'] : '72ch',
        '--eclipse-font' => isset($fonts[$o['font_family']]) ? $fonts[$o['font_family']] : $fonts['system'],
        '--eclipse-font-size' => preg_match('/^(?:1[4-9]|2[0-2])px$/', $o['font_size']) ? $o['font_size'] : '16px',
    );
    $css = ':root{';
    foreach ($vars as $name => $value) {
        $css .= $name . ':' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . ';';
    }
    return $css . '}';
}

function eclipse_theme_asset($key)
{
    $o = eclipse_theme_options();
    $value = isset($o[$key]) ? str_replace('\\', '/', $o[$key]) : '';
    return preg_match('#^(?:images/)?[a-zA-Z0-9._/-]+$#', $value) ? htmlspecialchars($value, ENT_QUOTES, 'UTF-8') : '';
}

?>
