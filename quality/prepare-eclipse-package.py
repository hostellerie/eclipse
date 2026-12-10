#!/usr/bin/env python3
from pathlib import Path
import shutil
import sys
import json
import subprocess
from datetime import datetime, timezone

ROOT = Path(__file__).resolve().parents[1]
SOURCE = ROOT / 'eclipse'
STAGE_ROOT = ROOT / '.package-stage'
STAGE = STAGE_ROOT / 'eclipse'

DEV_DOCS = {
    'ADMIN-UI.md',
    'COMPATIBILITY.md',
    'CSS-AUDIT.md',
    'MIGRATION.md',
    'PERFORMANCE.md',
    'QA-CHECKLIST.md',
    'ROADMAP.md',
    'VISUAL-REGRESSION.md',
}

NON_RUNTIME_ASSETS = {
    'images/LUCIDE-MAP.md',
}

IMAGE_EXTENSIONS = {'.png', '.svg', '.gif', '.jpg', '.jpeg', '.webp', '.ico'}

REQUIRED_RUNTIME_ASSETS = {
    'images/admin/down.png',
    'images/admin/up.png',
    'images/info.png',
    'images/info.svg',
    'images/icon_info.png',
    'images/icon_info.svg',
    'images/logo.png',
    'images/logo-mark.svg',
    'images/favicon.png',
    'images/favicon.ico',
    'images/apple-touch-icon.png',
}

UPLOAD_ERROR_HELPER = r'''function eclipse_update_upload_error_message($error)
{
    $error = (int) $error;
    if ($error === UPLOAD_ERR_INI_SIZE) {
        $limit = ini_get('upload_max_filesize');
        return sprintf(eclipse_lang('zip_ini_limit'), ($limit ? ' (' . $limit . ')' : ''));
    }
    if ($error === UPLOAD_ERR_FORM_SIZE) return eclipse_lang('zip_form_limit');
    if ($error === UPLOAD_ERR_PARTIAL) return eclipse_lang('zip_partial');
    if ($error === UPLOAD_ERR_NO_FILE) return eclipse_lang('zip_no_file');
    if (defined('UPLOAD_ERR_NO_TMP_DIR') && $error === UPLOAD_ERR_NO_TMP_DIR) return eclipse_lang('zip_no_temp');
    if (defined('UPLOAD_ERR_CANT_WRITE') && $error === UPLOAD_ERR_CANT_WRITE) return eclipse_lang('zip_cant_write');
    if (defined('UPLOAD_ERR_EXTENSION') && $error === UPLOAD_ERR_EXTENSION) return eclipse_lang('zip_extension');
    return sprintf(eclipse_lang('zip_php_error'), $error);
}

'''

POST_UPDATE_HELPERS = r'''function eclipse_theme_homepage()
{
    $ini = @parse_ini_file(__DIR__ . '/theme.ini', true);
    return isset($ini['theme']['url']) ? (string) $ini['theme']['url'] : '';
}

function eclipse_admin_post_redirect($status)
{
    global $_CONF;
    if (empty($_CONF['site_admin_url']) || headers_sent()) return false;
    $allowed = array('updated', 'restored');
    if (!in_array($status, $allowed, true)) return false;
    $url = rtrim($_CONF['site_admin_url'], '/') . '/index.php?eclipse_update_status=' . rawurlencode($status) . '#eclipse-theme-studio';
    header('Location: ' . $url, true, 303);
    exit;
}

'''


def fail(message):
    print(message, file=sys.stderr)
    raise SystemExit(1)


def replace_once(text, old, new, label):
    if old not in text:
        fail('Unable to locate ' + label)
    return text.replace(old, new, 1)


def prepare():
    if not SOURCE.is_dir():
        fail('Missing eclipse source directory')
    shutil.rmtree(STAGE_ROOT, ignore_errors=True)
    shutil.copytree(SOURCE, STAGE, symlinks=False)

    for name in DEV_DOCS:
        path = STAGE / name
        if path.exists():
            path.unlink()

    for relative in NON_RUNTIME_ASSETS:
        path = STAGE / relative
        if path.exists():
            path.unlink()

    # Runtime image assets are intentionally preserved exactly as maintained in
    # the theme source. Do not discard SVG files just because a PNG fallback is
    # present: Geeklog, plugins or templates may request either filename.
    source_images = {
        path.relative_to(SOURCE).as_posix()
        for path in (SOURCE / 'images').rglob('*')
        if path.is_file() and path.suffix.lower() in IMAGE_EXTENSIONS
    }
    staged_images = {
        path.relative_to(STAGE).as_posix()
        for path in (STAGE / 'images').rglob('*')
        if path.is_file() and path.suffix.lower() in IMAGE_EXTENSIONS
    }
    missing_images = sorted(source_images - staged_images)
    if missing_images:
        fail('Runtime image assets missing from package stage: ' + ', '.join(missing_images))

    for relative in REQUIRED_RUNTIME_ASSETS:
        if not (STAGE / relative).is_file():
            fail('Required Geeklog runtime asset is missing: ' + relative)

    functions_path = STAGE / 'functions.php'
    functions = functions_path.read_text(encoding='utf-8')
    start_marker = 'function eclipse_install_uploaded_update($upload)'
    end_marker = 'function eclipse_theme_classes()'
    start = functions.find(start_marker)
    end = functions.find(end_marker)
    if start < 0 or end < 0 or end <= start:
        fail('Unable to locate Eclipse update functions in functions.php')

    updater_body = functions[start:end].rstrip() + '\n'
    old_upload_check = "if (!is_array($upload) || !isset($upload['error']) || $upload['error'] !== UPLOAD_ERR_OK) return $fail(eclipse_lang('zip_failed'));"
    new_upload_check = "if (!is_array($upload) || !isset($upload['error'])) return $fail(eclipse_lang('zip_no_upload'));\n    if ((int) $upload['error'] !== UPLOAD_ERR_OK) return $fail(eclipse_update_upload_error_message($upload['error']));"
    updater_body = replace_once(updater_body, old_upload_check, new_upload_check, 'generic ZIP upload error handling')

    updater_body = replace_once(
        updater_body,
        '$themeDir = __DIR__;',
        '$themeDir = dirname(__DIR__);',
        'packaged updater theme root'
    )

    old_install = """    $backup = $backupRoot . DIRECTORY_SEPARATOR . 'eclipse-' . date('Ymd-His');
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
"""
    new_install = """    $backup = $backupRoot . DIRECTORY_SEPARATOR . 'eclipse-' . date('Ymd-His');
    if (!eclipse_copy_tree($themeDir, $backup, 0750, 0640)) { eclipse_remove_tree($job); return $fail(eclipse_lang('zip_backup_failed')); }

    $themeParent = dirname($themeDir);
    if (!is_dir($themeParent) || !is_writable($themeParent)) { eclipse_remove_tree($job); return $fail(eclipse_lang('update_layout_not_writable')); }
    $switchId = date('Ymd-His') . '-' . substr(sha1(uniqid('', true)), 0, 8);
    $preparedTheme = $themeParent . DIRECTORY_SEPARATOR . '.eclipse-new-' . $switchId;
    $retiredTheme = $themeParent . DIRECTORY_SEPARATOR . '.eclipse-old-' . $switchId;

    if (file_exists($preparedTheme) || file_exists($retiredTheme)) { eclipse_remove_tree($job); return $fail(eclipse_lang('zip_unique')); }
    if (!eclipse_copy_tree($sourceTheme, $preparedTheme, 0755, 0644)) {
        eclipse_remove_tree($preparedTheme); eclipse_remove_tree($job);
        return $fail(eclipse_lang('zip_prepare_new'));
    }
    $preparedIntegrityError = eclipse_verify_package_manifest($preparedTheme, $newVersion);
    if ($preparedIntegrityError !== '') {
        eclipse_remove_tree($preparedTheme); eclipse_remove_tree($job);
        return $fail(sprintf(eclipse_lang('zip_prepared_integrity'), $preparedIntegrityError));
    }

    if (!@rename($themeDir, $retiredTheme)) {
        eclipse_remove_tree($preparedTheme); eclipse_remove_tree($job);
        return $fail(eclipse_lang('zip_move_current'));
    }
    if (!@rename($preparedTheme, $themeDir)) {
        $restored = @rename($retiredTheme, $themeDir);
        eclipse_remove_tree($preparedTheme); eclipse_remove_tree($job);
        return $fail($restored
            ? eclipse_lang('zip_activate_restored')
            : eclipse_lang('zip_activate_failed'));
    }

    $installedError = eclipse_verify_installed_manifest($themeDir);
    if ($installedError !== '') {
        eclipse_remove_tree($retiredTheme);
        eclipse_remove_tree($job);
        return $fail($installedError . ' ' . eclipse_lang('zip_restore_advice'));
    }

    $touchedTemplates = eclipse_touch_installed_templates($themeDir);

    eclipse_remove_tree($retiredTheme);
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
"""
    updater_body = replace_once(updater_body, old_install, new_install, 'exact Eclipse directory replacement')

    updater_path = STAGE / 'includes' / 'theme-update.php'
    updater_path.parent.mkdir(parents=True, exist_ok=True)
    updater_path.write_text(
        "<?php\n\nif (!defined('VERSION')) {\n    die('This file can not be used on its own!');\n}\n\n"
        + UPLOAD_ERROR_HELPER
        + updater_body,
        encoding='utf-8'
    )

    updater_text = updater_path.read_text(encoding='utf-8')
    if '$themeDir = dirname(__DIR__);' not in updater_text or '$themeDir = __DIR__;' in updater_text:
        fail('Packaged updater does not target the Eclipse theme root')
    if 'if (!@rename($themeDir, $retiredTheme))' not in updater_text or 'if (!@rename($preparedTheme, $themeDir))' not in updater_text:
        fail('Packaged updater does not perform an exact Eclipse directory replacement')
    if 'eclipse_copy_tree($sourceTheme, $themeDir' in updater_text:
        fail('Packaged updater still merges the new theme into the existing Eclipse directory')
    if "method_exists($zip, 'getFromName')" not in updater_text:
        fail('Packaged updater does not detect getFromName before using it')
    if "method_exists($zip, 'getStream')" not in updater_text:
        fail('Packaged updater does not provide the Geeklog 2.1 getStream fallback')

    replacement = "require_once __DIR__ . '/includes/theme-update.php';\n\n"
    functions = functions[:start] + replacement + functions[end:]

    render_marker = 'function eclipse_render_customizer()\n{'
    functions = replace_once(functions, render_marker, POST_UPDATE_HELPERS + render_marker, 'Theme Studio render function')

    homepage_line = "        'theme_homepage'         => 'https://github.com/hostellerie/eclipse',"
    functions = replace_once(functions, homepage_line, "        'theme_homepage'         => eclipse_theme_homepage(),", 'theme homepage metadata')


    update_message = "            $message = '<p class=\"eclipse-notice ' . ($result['success'] ? 'eclipse-success' : 'eclipse-error') . '\">' . htmlspecialchars($result['message'], ENT_QUOTES, 'UTF-8') . '</p>';"
    update_replacement = "            if (!empty($result['success']) && eclipse_admin_post_redirect('updated')) return '';\n" + update_message
    functions = replace_once(functions, update_message, update_replacement, 'successful update redirect')

    rollback_old = "                $message = '<p class=\"eclipse-notice eclipse-success\">' . htmlspecialchars(eclipse_lang('rollback_success'), ENT_QUOTES, 'UTF-8') . '</p>';\n                eclipse_clear_theme_cache();"
    rollback_new = "                eclipse_clear_theme_cache();\n                if (eclipse_admin_post_redirect('restored')) return '';\n                $message = '<p class=\"eclipse-notice eclipse-success\">' . htmlspecialchars(eclipse_lang('restore_success'), ENT_QUOTES, 'UTF-8') . '</p>';"
    functions = replace_once(functions, rollback_old, rollback_new, 'successful rollback redirect')

    message_marker = "    $tokenName = defined('CSRF_TOKEN') ? CSRF_TOKEN : 'token';"
    message_replacement = "    if (isset($_GET['eclipse_update_status'])) {\n        $status = (string) $_GET['eclipse_update_status'];\n        if ($status === 'updated') $message = '<p class=\"eclipse-notice eclipse-success\">' . htmlspecialchars(eclipse_lang('update_success'), ENT_QUOTES, 'UTF-8') . '</p>';\n        elseif ($status === 'restored') $message = '<p class=\"eclipse-notice eclipse-success\">' . htmlspecialchars(eclipse_lang('restore_success'), ENT_QUOTES, 'UTF-8') . '</p>';\n    }\n    $tokenName = defined('CSRF_TOKEN') ? CSRF_TOKEN : 'token';"
    functions = replace_once(functions, message_marker, message_replacement, 'post-update status message')

    functions_path.write_text(functions, encoding='utf-8')

    markers = ('github.com', 'ZipArchive', 'copy(', 'unlink(')
    for php in STAGE.rglob('*.php'):
        text = php.read_text(encoding='utf-8', errors='ignore')
        if all(marker in text for marker in markers):
            fail('Unsafe package coupling detected in ' + str(php.relative_to(STAGE)))

    # Identify the exact source revision and packaging time in Theme Studio.
    try:
        revision = subprocess.check_output(
            ['git', 'rev-parse', 'HEAD'], cwd=ROOT, stderr=subprocess.DEVNULL,
            text=True
        ).strip()
    except (OSError, subprocess.CalledProcessError):
        revision = ''
    build_info = {
        'commit': revision,
        'built_at': datetime.now(timezone.utc).strftime('%Y-%m-%d %H:%M UTC'),
    }
    (STAGE / 'BUILD.json').write_text(
        json.dumps(build_info, indent=2) + '\n', encoding='utf-8'
    )

    print(STAGE)


if __name__ == '__main__':
    prepare()
