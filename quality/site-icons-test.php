<?php
require dirname(__DIR__) . '/eclipse/includes/site-icons.php';
function icon_assert($ok, $message) {
    if (!$ok) { fwrite(STDERR, "FAIL site icons: " . $message . PHP_EOL); exit(1); }
}
$root = sys_get_temp_dir() . '/eclipse-icons-' . uniqid();
$one = $root . '/one/images';
$two = $root . '/two/custom images';
mkdir($one, 0777, true);
mkdir($two, 0777, true);
$assets = dirname(__DIR__) . '/eclipse/images/';
register_shutdown_function(function () use ($root, $one, $two) {
    foreach (array($one, $two) as $dir) {
        foreach (glob($dir . '/*') as $file) unlink($file);
        rmdir($dir); rmdir(dirname($dir));
    }
    rmdir($root);
});
$a = array('path_images' => $one, 'path_html' => $root . '/one', 'site_url' => 'https://one.example/blog');
$b = array('path_images' => $two, 'path_html' => $root . '/two', 'site_url' => 'https://two.example');
$empty = eclipse_site_icons($a);
icon_assert($empty['favicon'] === '' && $empty['apple'] === '', 'default icons');
copy($assets . 'favicon.ico', $one . '/favicon.ico');
icon_assert(eclipse_site_icons($a)['type'] === 'image/x-icon', 'custom ICO');
copy($assets . 'favicon.png', $one . '/favicon.png');
$result = eclipse_site_icons($a);
icon_assert($result['favicon'] === 'https://one.example/blog/images/favicon.png', 'PNG precedence and subdirectory');
icon_assert($result['apple'] === $result['favicon'] && !$result['apple180'], 'site PNG Apple fallback without false size');
copy($assets . 'apple-touch-icon.png', $one . '/apple-touch-icon-precomposed.png');
icon_assert(eclipse_site_icons($a)['apple180'], 'legacy Apple icon');
copy($assets . 'apple-touch-icon.png', $one . '/apple-touch-icon.png');
icon_assert(eclipse_site_icons($a)['apple'] === 'https://one.example/blog/images/apple-touch-icon.png', 'Apple precedence');
icon_assert(eclipse_site_icons($b)['favicon'] === '', 'second site isolation');
copy($assets . 'favicon.png', $two . '/favicon.png');
icon_assert(eclipse_site_icons($b)['favicon'] === 'https://two.example/custom%20images/favicon.png', 'custom images path escaped');
$b['path_html'] = $root . '/external';
icon_assert(eclipse_site_icons($b)['favicon'] === 'https://two.example/images/favicon.png', 'historical external mapping');
$header = file_get_contents(dirname(__DIR__) . '/eclipse/header.thtml');
icon_assert(substr_count($header, 'rel="icon"') === 4 && substr_count($header, 'rel="apple-touch-icon"') === 2, 'mutually exclusive template branches');
icon_assert(strpos($header, "htmlspecialchars(\$eclipseIcons['favicon']") !== false && strpos($header, "htmlspecialchars(\$eclipseIcons['apple']") !== false, 'custom URLs escaped');
// Both page entry points must emit the same icon block (not just resolve fixture files).
function icon_template_block($name) {
    $text = file_get_contents(dirname(__DIR__) . '/eclipse/' . $name);
    $start = strpos($text, 'require_once rtrim($_CONF[\'path_layout\']');
    icon_assert($start !== false, $name . ' must use the site icon resolver');
    $end = strpos($text, '<link rel="start contents"', $start);
    icon_assert($end !== false, $name . ' must render its icon block before the site link');
    return substr($text, $start, $end - $start);
}
icon_assert(icon_template_block('index.thtml') === icon_template_block('header.thtml'), 'page and header icon markup must stay in sync');

echo "PASS: site icon priority, paths, dimensions and isolation" . PHP_EOL;
