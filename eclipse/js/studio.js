(function () {
    'use strict';
    var uiFallback = {
    "contrast_text": "Text / cards",
    "contrast_links": "Links / cards",
    "contrast_buttons": "White / buttons",
    "unsaved_preview": "Unsaved preview changes",
    "no_unsaved_changes": "No unsaved changes",
    "json_too_large": "The Eclipse JSON file exceeds 5 MiB.",
    "json_invalid": "Invalid or unsupported Eclipse state JSON."
};
    function uiText(key) { return (window.ECLIPSE_LANG || {})[key] || uiFallback[key] || key; }
    function setupStudioTabs() {
        var tabs = Array.prototype.slice.call(document.querySelectorAll('.eclipse-studio-tabs [role="tab"]'));
        if (!tabs.length) return;
        var backupBrowser = document.getElementById('eclipse-backup-browser');
        var updatesPanel = document.getElementById('eclipse-panel-updates');
        var studioActions = document.querySelector('.eclipse-customizer .eclipse-actions');
        if (backupBrowser && updatesPanel) updatesPanel.appendChild(backupBrowser);
        function activate(tab, focus) {
            tabs.forEach(function (item) {
                var selected = item === tab;
                item.setAttribute('aria-selected', selected ? 'true' : 'false');
                item.tabIndex = selected ? 0 : -1;
                var panel = document.getElementById(item.getAttribute('aria-controls'));
                if (panel) panel.hidden = !selected;
            });
            if (studioActions) {
                var showActions = ['eclipse-panel-design'].indexOf(tab.getAttribute('aria-controls')) !== -1;
                studioActions.hidden = !showActions;
                studioActions.style.display = showActions ? '' : 'none';
            }
            if (focus) tab.focus();
        }
        tabs.forEach(function (tab, index) {
            tab.addEventListener('click', function () { activate(tab, false); });
            tab.addEventListener('keydown', function (event) {
                var next = event.key === 'ArrowRight' ? index + 1 : event.key === 'ArrowLeft' ? index - 1 : event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : -1;
                if (next < 0 && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) next = event.key === 'ArrowLeft' ? tabs.length - 1 : 0;
                if (next >= tabs.length) next = 0;
                if (next >= 0) { event.preventDefault(); activate(tabs[next], true); }
            });
        });

    }

    function setupPalettePreview() {
        var selector = document.getElementById('eclipse-palette-preset');
        var form = selector ? selector.closest('form') : null;
        if (!selector || !form) return;
        var palettes = {
            default: ['#3157d5', '#6750a4', '#2448bd', '#f4f6fb', '#ffffff', '#202431'],
            'vivid-red': ['#ef1b23', '#c90012', '#005bbb', '#f4f6fb', '#ffffff', '#202431'],
            ocean: ['#087e8b', '#155eaa', '#075985', '#eef8fa', '#ffffff', '#16313a'],
            forest: ['#287a52', '#7a8f3a', '#17633f', '#f2f7f1', '#ffffff', '#203229'],
            sunset: ['#6d3f8c', '#e07a5f', '#58316f', '#fff5ee', '#ffffff', '#382522'],
            graphite: ['#3f4b5b', '#687386', '#334155', '#f1f3f5', '#ffffff', '#1f2933']
        };
        selector.querySelectorAll('option[data-colors]').forEach(function (option) {
            var colors = (option.getAttribute('data-colors') || '').split(',');
            if (colors.length === 6) palettes[option.value] = colors;
        });
        var names = ['color_primary', 'color_secondary', 'color_link', 'color_background', 'color_surface', 'color_text'];
        var variables = ['--eclipse-primary', '--eclipse-secondary', '--eclipse-link', '--eclipse-bg', '--eclipse-surface', '--eclipse-text'];
        var inputs = names.map(function (name) { return form.querySelector('[name="eclipse[' + name + ']"]'); });
        var initialColors = inputs.map(function (input) { return input ? input.value.toLowerCase() : ''; });
        var status = document.getElementById('eclipse-draft-status');
        var cancel = form.querySelector('.eclipse-cancel-preview');
        var contrastReport = document.getElementById('eclipse-contrast-report');
        var dirty = false;
        function currentColors() { return inputs.map(function (input) { return input ? input.value.toLowerCase() : ''; }); }
        function identifyPalette() {
            var current = currentColors().join('|');
            var match = Object.keys(palettes).find(function (key) { return palettes[key].join('|') === current; });
            selector.value = match || 'custom';
        }
        function channel(value) { value /= 255; return value <= 0.03928 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4); }
        function luminance(hex) { return 0.2126 * channel(parseInt(hex.substr(1, 2), 16)) + 0.7152 * channel(parseInt(hex.substr(3, 2), 16)) + 0.0722 * channel(parseInt(hex.substr(5, 2), 16)); }
        function contrast(first, second) { var a = luminance(first); var b = luminance(second); return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05); }
        function contrastBadge(label, first, second) {
            var ratio = contrast(first, second);
            var level = ratio >= 7 ? 'AAA' : ratio >= 4.5 ? 'AA' : 'Fail';
            return '<span class="eclipse-contrast-badge eclipse-contrast-' + level.toLowerCase() + '"><b>' + label + '</b><em>' + ratio.toFixed(2) + ':1 \u00b7 ' + level + '</em></span>';
        }
        function updateContrast(colors) {
            if (!contrastReport) return;
            contrastReport.innerHTML = contrastBadge(uiText('contrast_text'), colors[5], colors[4]) + contrastBadge(uiText('contrast_links'), colors[2], colors[4]) + contrastBadge(uiText('contrast_buttons'), '#ffffff', colors[2]);
        }
        function previewColors(colors) {
            colors.forEach(function (color, index) { document.documentElement.style.setProperty(variables[index], color); });
            updateContrast(colors);
        }
        function setDirty(value) {
            dirty = value;
            if (status) { status.textContent = value ? uiText('unsaved_preview') : uiText('no_unsaved_changes'); status.classList.toggle('is-dirty', value); }
        }
        selector.addEventListener('change', function () {
            if (!palettes[selector.value]) return;
            palettes[selector.value].forEach(function (color, index) { if (inputs[index]) inputs[index].value = color; });
            var selectedOption = selector.options[selector.selectedIndex];
            var paletteName = form.querySelector('[name="eclipse_palette_name"]');
            if (paletteName) paletteName.value = selectedOption.getAttribute('data-palette-name') || '';
            previewColors(palettes[selector.value]);
            setDirty(true);
        });
        inputs.forEach(function (input) {
            if (input) input.addEventListener('input', function () { previewColors(currentColors()); identifyPalette(); setDirty(true); });
        });
        form.querySelectorAll('input:not([type="hidden"]),select').forEach(function (control) {
            if (control !== selector && inputs.indexOf(control) === -1) control.addEventListener('change', function () { setDirty(true); });
        });
        var footerEditor = form.querySelector('.eclipse-footer-editor');
        var initialFooterHtml = footerEditor ? footerEditor.innerHTML : '';
        function footerTemplate(id) { var node = document.getElementById(id); return node ? node.innerHTML : ''; }
        if (footerEditor) {
            var footerSequence = Date.now();
            footerEditor.addEventListener('click', function (event) {
                var button = event.target.closest('button');
                if (!button || !footerEditor.contains(button)) return;
                var groups = footerEditor.querySelector('.eclipse-footer-groups');
                if (button.classList.contains('eclipse-footer-add-group')) {
                    if (!groups || groups.querySelectorAll('.eclipse-footer-group').length >= 8) return;
                    footerSequence += 1;
                    var groupHtml = footerTemplate('eclipse-footer-group-template').replace(/__G__/g, footerSequence).replace(/__L__/g, footerSequence);
                    groups.insertAdjacentHTML('beforeend', groupHtml); setDirty(true);
                } else if (button.classList.contains('eclipse-footer-add-link')) {
                    var group = button.closest('.eclipse-footer-group'); var list = group && group.querySelector('.eclipse-footer-group-links');
                    if (!group || !list || list.querySelectorAll('.eclipse-footer-link-row').length >= 12) return;
                    footerSequence += 1;
                    var linkHtml = footerTemplate('eclipse-footer-link-template').replace(/__G__/g, group.getAttribute('data-group-index')).replace(/__L__/g, footerSequence);
                    list.insertAdjacentHTML('beforeend', linkHtml); setDirty(true);
                } else if (button.classList.contains('eclipse-footer-remove-link')) {
                    var row = button.closest('.eclipse-footer-link-row'); if (row) { row.remove(); setDirty(true); }
                } else if (button.classList.contains('eclipse-footer-remove-group')) {
                    var removedGroup = button.closest('.eclipse-footer-group'); if (removedGroup) { removedGroup.remove(); setDirty(true); }
                }
            });
            footerEditor.addEventListener('input', function () { setDirty(true); });
            footerEditor.addEventListener('change', function () { setDirty(true); });
        }
        var defaults = {
            palette: { color_primary:'#3157d5',color_secondary:'#6750a4',color_link:'#2448bd',color_background:'#f4f6fb',color_surface:'#ffffff',color_text:'#202431' },
            layout: { site_max_width:'1200px',reading_width:'72ch',font_size:'16px',font_family:'humanist',content_link_style:'hover',spacing:'normal',radius:'medium' },
            appearance: { color_scheme:'light',admin_ui_mode:'modern',admin_navigation_source:'both',menu_style:'floating',block_style:'card',button_style:'solid',header_style:'gradient',footer_style:'dark' },
            brand: { logo:'images/logo-mark.svg',header_image:'',show_left_sidebar:true,show_right_sidebar:true,mobile_menu:true,editor_hide_sidebars:true },
            social: { share_facebook:false,share_linkedin:false,share_x:false },
            integrations: { adsense_enabled:false,adsense_client:'',topic_h1_enabled:false,html_lang:'auto',page_title_mode:'title_only',sitemap_path:'' }
        };
        form.querySelectorAll('[data-reset-section]').forEach(function (button) {
            button.addEventListener('click', function () {
                var values = defaults[button.getAttribute('data-reset-section')] || {};
                Object.keys(values).forEach(function (name) {
                    var control = form.querySelector('[name="eclipse[' + name + ']"]');
                    if (!control) return;
                    if (control.type === 'checkbox') control.checked = values[name]; else control.value = values[name];
                });
                previewColors(currentColors()); identifyPalette(); setDirty(true);
            });
        });
        function collectSettings() {
            var settings = {};
            form.querySelectorAll('[name^="eclipse["]').forEach(function (control) {
                var match = control.name.match(/^eclipse\[([^\]]+)\]$/); if (!match) return;
                settings[match[1]] = control.type === 'checkbox' ? control.checked : control.value;
            });
            return settings;
        }
        function collectFooter() {
            var footer = { groups: [], copyright: '', legal_notice: '' };
            if (!footerEditor) return footer;
            footerEditor.querySelectorAll('.eclipse-footer-group').forEach(function (group) {
                var links = [];
                group.querySelectorAll('.eclipse-footer-link-row').forEach(function (row) {
                    function field(suffix) { return row.querySelector('[name$="[' + suffix + ']"]'); }
                    links.push({
                        label: field('label') ? field('label').value : '', url: field('url') ? field('url').value : '',
                        enabled: !!(field('enabled') && field('enabled').checked), emphasis: !!(field('emphasis') && field('emphasis').checked),
                        new_window: !!(field('new_window') && field('new_window').checked), nofollow: !!(field('nofollow') && field('nofollow').checked)
                    });
                });
                footer.groups.push({ links: links });
            });
            var copyright = footerEditor.querySelector('[name="eclipse_footer[copyright]"]');
            var legal = footerEditor.querySelector('[name="eclipse_footer[legal_notice]"]');
            footer.copyright = copyright ? copyright.value : ''; footer.legal_notice = legal ? legal.value : '';
            return footer;
        }
        function collectPalettes() {
            var result = {};
            selector.querySelectorAll('option[data-palette-name][data-colors]').forEach(function (option) {
                var colors = option.getAttribute('data-colors').split(',');
                if (colors.length !== 6) return;
                result[option.getAttribute('data-palette-name')] = {
                    color_primary:colors[0],color_secondary:colors[1],color_link:colors[2],
                    color_background:colors[3],color_surface:colors[4],color_text:colors[5]
                };
            });
            return result;
        }
        function applyFooter(footer) {
            if (!footerEditor || !footer || typeof footer !== 'object' || !Array.isArray(footer.groups)) return false;
            var groupsNode = footerEditor.querySelector('.eclipse-footer-groups'); if (!groupsNode) return false;
            groupsNode.innerHTML = '';
            footer.groups.slice(0, 8).forEach(function (groupData, groupIndex) {
                var groupId = 'import-' + groupIndex;
                var groupHtml = footerTemplate('eclipse-footer-group-template').replace(/__G__/g, groupId).replace(/__L__/g, groupId + '-0');
                groupsNode.insertAdjacentHTML('beforeend', groupHtml);
                var groupNode = groupsNode.lastElementChild; var list = groupNode.querySelector('.eclipse-footer-group-links'); list.innerHTML = '';
                var links = groupData && Array.isArray(groupData.links) ? groupData.links.slice(0, 12) : [];
                links.forEach(function (linkData, linkIndex) {
                    list.insertAdjacentHTML('beforeend', footerTemplate('eclipse-footer-link-template').replace(/__G__/g, groupId).replace(/__L__/g, groupId + '-' + linkIndex));
                    var row = list.lastElementChild;
                    Object.keys(linkData || {}).forEach(function (key) {
                        var control = row.querySelector('[name$="[' + key + ']"]'); if (!control) return;
                        if (control.type === 'checkbox') control.checked = !!linkData[key]; else control.value = String(linkData[key]);
                    });
                });
            });
            var copyright = footerEditor.querySelector('[name="eclipse_footer[copyright]"]');
            var legal = footerEditor.querySelector('[name="eclipse_footer[legal_notice]"]');
            if (copyright) copyright.value = typeof footer.copyright === 'string' ? footer.copyright : '';
            if (legal) legal.value = typeof footer.legal_notice === 'string' ? footer.legal_notice : '';
            return true;
        }
        function applyPalettes(imported) {
            if (!imported || typeof imported !== 'object' || Array.isArray(imported)) return false;
            var hidden = document.getElementById('eclipse-portable-palettes');
            if (hidden) hidden.value = JSON.stringify(imported);
            selector.querySelectorAll('option[data-imported="true"]').forEach(function (option) { option.remove(); });
            Object.keys(imported).slice(0, 50).forEach(function (name) {
                var palette = imported[name] || {}; var colors = names.map(function (key) { return palette[key] || ''; });
                if (!colors.every(function (color) { return /^#[0-9a-fA-F]{6}$/.test(color); })) return;
                var option = document.createElement('option'); option.value = 'imported-' + name; option.textContent = name;
                option.setAttribute('data-imported', 'true'); option.setAttribute('data-palette-name', name); option.setAttribute('data-colors', colors.join(','));
                selector.appendChild(option); palettes[option.value] = colors.map(function (color) { return color.toLowerCase(); });
            });
            return true;
        }
        function applySettings(settings) {
            if (!settings || typeof settings !== 'object' || Array.isArray(settings)) return false;
            var changed = false;
            Object.keys(settings).forEach(function (name) {
                var control = form.querySelector('[name="eclipse[' + name + ']"]');
                if (!control || (typeof settings[name] !== 'string' && typeof settings[name] !== 'boolean')) return;
                if (control.type === 'checkbox') { if (typeof settings[name] !== 'boolean') return; control.checked = settings[name]; } else control.value = settings[name];
                changed = true;
            });
            if (changed) { previewColors(currentColors()); identifyPalette(); setDirty(true); }
            return changed;
        }
        var exportButton = document.getElementById('eclipse-settings-export');
        if (exportButton) exportButton.addEventListener('click', function () {
            var portable = { schema:'eclipse-studio-state', schema_version:1, eclipse_version:form.getAttribute('data-eclipse-version') || '', exported_at:new Date().toISOString(), settings:collectSettings(), footer:collectFooter(), palettes:collectPalettes() };
            var blob = new Blob([JSON.stringify(portable, null, 2) + '\n'], { type:'application/json' });
            var url = URL.createObjectURL(blob); var link = document.createElement('a');
            link.href = url; link.download = 'eclipse-studio-state.json'; document.body.appendChild(link); link.click(); link.remove(); window.setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
        });
        var importInput = document.getElementById('eclipse-settings-import');
        if (importInput) importInput.addEventListener('change', function () {
            var file = importInput.files && importInput.files[0];
            if (!file) return; if (file.size > 5242880) { window.alert(uiText('json_too_large')); importInput.value = ''; return; }
            var reader = new FileReader(); reader.onload = function () { try {
                var data = JSON.parse(reader.result); var legacy = !data.schema && !data.settings;
                if (!legacy && (data.schema !== 'eclipse-studio-state' || data.schema_version !== 1 || !data.settings)) throw new Error('schema');
                var changed = applySettings(legacy ? data : data.settings);
                if (!legacy && data.footer) changed = applyFooter(data.footer) || changed;
                if (!legacy && data.palettes) changed = applyPalettes(data.palettes) || changed;
                if (!changed) throw new Error('empty'); setDirty(true);
            } catch (error) { window.alert(uiText('json_invalid')); importInput.value = ''; } }; reader.readAsText(file);
        });
        var historySelect = document.getElementById('eclipse-history-select'); var historyRestore = document.getElementById('eclipse-history-restore');
        if (historySelect && historyRestore) historySelect.addEventListener('change', function () { historyRestore.disabled = !historySelect.value; });
        if (cancel) cancel.addEventListener('click', function () {
            form.reset(); if (footerEditor) footerEditor.innerHTML = initialFooterHtml;
            var portablePalettes = document.getElementById('eclipse-portable-palettes'); if (portablePalettes) portablePalettes.value = '';
            selector.querySelectorAll('option[data-imported="true"]').forEach(function (option) { option.remove(); });
            inputs.forEach(function (input, index) { if (input) input.value = initialColors[index]; }); previewColors(initialColors); identifyPalette(); setDirty(false);
        });
        form.addEventListener('submit', function () { setDirty(false); });
        window.addEventListener('beforeunload', function (event) { if (!dirty) return; event.preventDefault(); event.returnValue = ''; });
        identifyPalette();
        previewColors(initialColors);
    }
    function placeClassicStudio() {
        // Keep the native administration columns, but give Studio its own full-width row.
        if (!document.body.classList.contains('eclipse-admin-page') ||
            !document.body.classList.contains('admin-ui-mode-classic') ||
            !document.body.classList.contains('left-center-right')) return;
        var studio = document.getElementById('eclipse-theme-studio');
        var wrapper = document.getElementById('wrapper');
        if (!studio || !wrapper || studio.parentNode === wrapper) return;
        studio.classList.add('eclipse-studio-full-row');
        var heading = studio.querySelector('h2');
        if (heading) {
            if (!heading.id) heading.id = 'eclipse-theme-studio-title';
            studio.setAttribute('aria-labelledby', heading.id);
        }
        wrapper.appendChild(studio);
        if (window.location.hash === '#eclipse-theme-studio') {
            window.requestAnimationFrame(function () { studio.scrollIntoView({block:'start'}); });
        }
    }
    function setupStudio() { placeClassicStudio(); setupStudioTabs(); setupPalettePreview(); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setupStudio, { once: true });
    else setupStudio();

}());
