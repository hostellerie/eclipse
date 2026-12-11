<?php
// Diagnostic only. Run against a disposable, unmodified Core checkout.
// php quality/native-resource-probe.php /path/to/geeklog /path/to/output
if (PHP_SAPI !== 'cli' || $argc !== 3) {
    fwrite(STDERR, "Usage: php native-resource-probe.php CORE_CHECKOUT NEW_OUTPUT_DIR\n");
    exit(2);
}
$core = realpath($argv[1]);
$out = $argv[2];
if (!$core || !is_file($core . '/system/classes/Resource.php') || file_exists($out)) {
    fwrite(STDERR, "Require a Core checkout and a new output directory\n");
    exit(2);
}
mkdir($out, 0700, true);
$out = realpath($out);
mkdir($out . '/cache', 0700);
mkdir($out . '/web', 0700);
mkdir($out . '/web/layout', 0700);
mkdir($out . '/web/layout/eclipse', 0700);
mkdir($out . '/web/layout/eclipse/css', 0700);
mkdir($out . '/web/layout/eclipse/js', 0700);
mkdir($out . '/web/layout/eclipse/images', 0700);
$web = $out . '/web';
define('VERSION', 'probe');
define('XHTML', '');
function COM_isEnableDeveloperModeLog($name) { return false; }
require $core . '/system/vendor/autoload.php';
require_once $core . '/system/classes/CacheInterface.php';
require_once $core . '/system/classes/Cache.php';
require_once $core . '/system/classes/Cache/FileSystem.php';
require_once $core . '/system/classes/Resource.php';
Geeklog\Cache::init(new Geeklog\Cache\FileSystem($out . '/cache'));
$LANG_DIRECTION = 'ltr';
$config = array('path_html'=>$web, 'path_layout'=>$web.'/layout/eclipse/',
    'path_editors'=>$web.'/editors/', 'theme'=>'eclipse', 'site_url'=>'https://example.test/blog');
$resource = new Geeklog\Resource($config);
function invokeResource($object, $method, $args) {
    $reflect = new ReflectionMethod($object, $method);
    $reflect->setAccessible(true);
    return $reflect->invokeArgs($object, $args);
}
function cachePayload($tag) {
    if (!preg_match('/r\.php\?k=([a-f0-9]+)/', $tag, $matches)) {
        throw new RuntimeException('Expected native resource tag: ' . $tag);
    }
    $data = Geeklog\Cache::get($matches[1]);
    if (!is_array($data) || !isset($data['data'])) throw new RuntimeException('No cached payload');
    return array('key'=>$matches[1], 'data'=>$data['data'], 'createdAt'=>$data['createdAt']);
}
function checkProbe($ok, $message) {
    if (!$ok) throw new RuntimeException($message);
}
$cssPath = '/layout/eclipse/css/probe.css';
$jsPath = '/layout/eclipse/js/probe.js';
file_put_contents($web.$cssPath, '.probe{color:red;background:url(../images/probe.png)}');
file_put_contents($web.$jsPath, 'window.eclipseNativeProbe = "old";');
file_put_contents($web.'/layout/eclipse/images/probe.png', 'probe-image');
checkProbe($resource->setCssFile('local', $cssPath), 'local CSS rejected');
checkProbe(!$resource->setCssFile('bad', $cssPath.'?v=1'), 'query unexpectedly accepted as local CSS');
checkProbe($resource->setCssFile('external', 'https://example.test/blog'.$cssPath.'?v=1'), 'external CSS rejected');
$css = array(array('file'=>$cssPath, 'priority'=>200));
$js = array(array('file'=>$jsPath, 'priority'=>100));
$firstCss = cachePayload(invokeResource($resource, 'makeFileServerTag', array($css, true)));
$firstJs = cachePayload(invokeResource($resource, 'makeFileServerTag', array($js, false)));
checkProbe(strpos($firstCss['data'], 'color:red') !== false, 'CSS content missing');
checkProbe(strpos($firstJs['data'], 'old') !== false, 'JS content missing');
sleep(2);
file_put_contents($web.$cssPath, '.probe{color:blue;background:url(../images/probe.png)}');
file_put_contents($web.$jsPath, 'window.eclipseNativeProbe = "new";');
clearstatcache();
$secondCss = cachePayload(invokeResource($resource, 'makeFileServerTag', array($css, true)));
$secondJs = cachePayload(invokeResource($resource, 'makeFileServerTag', array($js, false)));
$report = array(
    'core'=>$core, 'php'=>PHP_VERSION,
    'css_key_unchanged'=>$firstCss['key']===$secondCss['key'],
    'css_stale_after_edit'=>strpos($secondCss['data'], 'color:red')!==false,
    'css_before'=>$firstCss['data'], 'css_after'=>$secondCss['data'],
    'js_key_unchanged'=>$firstJs['key']===$secondJs['key'],
    'js_refreshed_after_edit'=>strpos($secondJs['data'], 'new')!==false,
);
$theme = dirname(__DIR__).'/eclipse';
foreach (array('theme.js','studio.js','admin.js','staticpages-editor.js') as $file) {
    $path = '/layout/eclipse/js/'.$file;
    copy($theme.'/js/'.$file, $web.$path);
    $payload = cachePayload(invokeResource($resource, 'makeFileServerTag',
        array(array(array('file'=>$path,'priority'=>100)), false)));
    checkProbe(strlen(trim($payload['data']))>0, 'Native minifier omitted '.$file);
    file_put_contents($out.'/'.$file, $payload['data']);
    $report['native_js_bytes'][$file] = strlen($payload['data']);
}
Geeklog\Cache::disable();
$report['disabled_css_tag'] = invokeResource($resource, 'makeFileServerTag', array($css,true));
$report['disabled_js_tag'] = invokeResource($resource, 'makeFileServerTag', array($js,false));
file_put_contents($out.'/report.json', json_encode($report, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n");
echo json_encode($report, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n";
