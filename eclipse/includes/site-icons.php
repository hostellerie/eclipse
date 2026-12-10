<?php
/**
 * Resolve site-managed icons without writing to the web root or theme.
 * A configured PNG keeps precedence over ICO and default Eclipse branding.
 */
function eclipse_site_icons($conf)
{
    $icons = array('favicon' => '', 'type' => '', 'apple' => '', 'apple180' => false);
    if (empty($conf['path_images']) || empty($conf['site_url'])) {
        return $icons;
    }
    $directory = rtrim($conf['path_images'], '/\\');
    $images = str_replace('\\', '/', $directory);
    $html = !empty($conf['path_html']) ? str_replace('\\', '/', rtrim($conf['path_html'], '/\\')) : '';
    // Retain the historical /images mapping for externally mapped image paths.
    $relative = 'images';
    if ($html !== '' && strpos($images . '/', $html . '/') === 0) {
        $relative = ltrim(substr($images, strlen($html)), '/');
    }
    $base = rtrim($conf['site_url'], '/') . '/';
    if ($relative !== '') {
        $base .= implode('/', array_map('rawurlencode', explode('/', $relative))) . '/';
    }
    foreach (array('favicon.png' => 'image/png', 'favicon.ico' => 'image/x-icon') as $name => $type) {
        if (is_file($directory . '/' . $name)) {
            $icons['favicon'] = $base . $name;
            $icons['type'] = $type;
            break;
        }
    }
    // A site PNG is preferable to displaying the theme's branding on its home screen.
    foreach (array('apple-touch-icon.png', 'apple-touch-icon-precomposed.png', 'favicon.png') as $name) {
        $file = $directory . '/' . $name;
        if (is_file($file)) {
            $size = @getimagesize($file);
            if ($size && $size[2] === IMAGETYPE_PNG) {
                $icons['apple'] = $base . $name;
                $icons['apple180'] = $size[0] === 180 && $size[1] === 180;
                break;
            }
        }
    }
    return $icons;
}
