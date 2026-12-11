(function () {
    'use strict';
    var translationKeys = {
        deleteConfirm: 'delete_confirm', sendConfirm: 'send_confirm', articleDetails: 'article_details',
        articleTitle: 'article_title', articleContent: 'article_content', identity: 'editor_identity',
        publish: 'editor_publish', seo: 'editor_seo', seoOverview: 'seo_overview',
        more: 'editor_more', access: 'editor_access', draftFound: 'draft_found',
        restoreDraft: 'restore_draft', discardDraft: 'discard_draft', autosaved: 'autosaved',
        focusMode: 'focus_mode', exitFocus: 'exit_focus_mode',
        shareArticle: 'share_article', shareOn: 'share_on'
    };
    var englishFallback = {
        "delete_confirm": "Delete this?",
        "send_confirm": "Send this?",
        "article_details": "Article details",
        "article_title": "Article title",
        "article_content": "Article content",
        "editor_identity": "Title and classification",
        "editor_publish": "Publishing",
        "editor_seo": "Search and identifiers",
        "seo_overview": "SEO overview",
        "editor_more": "Additional options",
        "editor_access": "Access and permissions",
        "draft_found": "A newer local draft is available in this browser.",
        "restore_draft": "Restore draft",
        "discard_draft": "Discard",
        "autosaved": "Local draft saved",
        "focus_mode": "Focus mode",
        "exit_focus_mode": "Exit focus mode",
        "share_article": "Share this article",
        "share_on": "Share on"
    };
    var uiFallback = {
    "unsaved_preview": "Unsaved preview changes",
    "no_unsaved_changes": "No unsaved changes",
    "json_too_large": "The Eclipse JSON file exceeds 5 MiB.",
    "json_invalid": "Invalid or unsupported Eclipse state JSON.",
    "autosave_unavailable": "Local autosave unavailable",
    "seo_preview_empty": "The search description will appear here.",
    "resize_editor": "Resize editor",
    "contrast_text": "Text / cards",
    "contrast_links": "Links / cards",
    "contrast_buttons": "White / buttons",
    "seo_check_title": "Title: {count} characters (recommended 30–60)",
    "seo_check_site": "; includes separator and site name ({count} characters).",
    "seo_check_description": "Meta description: {count} characters (recommended 120–160).",
    "seo_check_no_description": "Meta description: missing; the preview currently uses an automatic content excerpt.",
    "seo_slug_ready": "Slug: format ready; uniqueness is verified when saving.",
    "seo_slug_invalid": "Slug: format should use lowercase words and hyphens.",
    "seo_slug_missing": "Slug: missing.",
    "seo_check_words": "Content: approximately {count} words",
    "seo_check_words_short": " (300 or more recommended for substantial articles)."
};
    function uiText(key, count) {
        var value = (window.ECLIPSE_LANG || {})[key] || uiFallback[key] || key;
        return count === undefined ? value : value.replace('{count}', String(count));
    }
    function strings() {
        var dictionary = window.ECLIPSE_LANG || {};
        var output = {};
        Object.keys(translationKeys).forEach(function (key) {
            var name = translationKeys[key];
            output[key] = dictionary[name] || englishFallback[name];
        });
        return output;
    }
    function loadEditorialTranslations() {
        var dictionary = window.ECLIPSE_LANG || {};
        if (Object.keys(translationKeys).every(function (key) {
            return typeof dictionary[translationKeys[key]] === 'string' && dictionary[translationKeys[key]];
        })) return Promise.resolve();
        var script = document.querySelector('script[src*="/js/theme.js"]');
        if (!script || typeof window.fetch !== 'function') return Promise.resolve();
        var language = (window.geeklog && window.geeklog.lang && window.geeklog.lang.iso639Code)
            || document.documentElement.lang || 'en';
        language = language.toLowerCase().split(/[-_]/)[0];
        if (!/^[a-z]{2,3}$/.test(language)) language = 'en';
        var url = new URL('../language/' + language + '.json', script.src);
        var version = new URL(script.src).searchParams.get('v');
        if (version) url.searchParams.set('v', version);
        return window.fetch(url.toString(), { credentials: 'same-origin' }).then(function (response) {
            if (!response.ok) throw new Error('Translation file unavailable');
            return response.json();
        }).then(function (fallback) {
            window.ECLIPSE_LANG = Object.assign({}, fallback, window.ECLIPSE_LANG || {});
        }).catch(function () {});
    }
    if (/(?:^|\/)admin(?:\/|$)/.test(window.location.pathname)) {
        document.body.classList.add('eclipse-admin-page');
    }
    if (/(?:^|\/)admin\/configuration\.php$/.test(window.location.pathname)) {
        document.body.classList.add('eclipse-configuration-page');
    }
    var toggle = document.querySelector('.menu-toggle');
    var menu = document.getElementById('navigation_ul') || document.getElementById('eclipse-menu-panel');
    if (menu && menu.id === 'eclipse-menu-panel') {
        var desktopMenuQuery = window.matchMedia('(min-width: 48rem)');
        var submenuViewportMargin = 12;

        function viewportHeight() {
            return window.visualViewport && window.visualViewport.height
                ? window.visualViewport.height
                : window.innerHeight;
        }

        function updateSubmenuViewportHeight(submenu) {
            if (!desktopMenuQuery.matches || !submenu) return;
            var rect = submenu.getBoundingClientRect();
            var available = Math.max(120, Math.floor(viewportHeight() - rect.top - submenuViewportMargin));
            submenu.style.setProperty('--eclipse-submenu-max-height', available + 'px');
        }

        function updateOpenSubmenus() {
            if (!desktopMenuQuery.matches) return;
            menu.querySelectorAll('li:hover > ul, li:focus-within > ul').forEach(updateSubmenuViewportHeight);
        }

        menu.querySelectorAll('li').forEach(function (item) {
            var submenu = Array.prototype.find.call(item.children, function (child) { return child.tagName === 'UL'; });
            var link = Array.prototype.find.call(item.children, function (child) { return child.tagName === 'A'; });
            if (!submenu || !link) return;
            item.classList.add('eclipse-has-submenu');
            link.setAttribute('aria-haspopup', 'true');
            link.setAttribute('aria-expanded', 'false');

            function prepareDesktopSubmenu() {
                if (!desktopMenuQuery.matches) return;
                window.requestAnimationFrame(function () {
                    updateSubmenuViewportHeight(submenu);
                });
            }

            item.addEventListener('mouseenter', prepareDesktopSubmenu);
            item.addEventListener('focusin', prepareDesktopSubmenu);

            link.addEventListener('click', function (event) {
                if (!window.matchMedia('(max-width: 47.99rem)').matches) return;
                event.preventDefault();
                event.stopPropagation();
                var open = item.classList.toggle('is-submenu-open');
                link.setAttribute('aria-expanded', String(open));
            });
        });

        window.addEventListener('resize', updateOpenSubmenus, { passive: true });
        window.addEventListener('scroll', updateOpenSubmenus, { passive: true });
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', updateOpenSubmenus, { passive: true });
        }
    }
    if (toggle && menu) {
        function closeMobileMenu(restoreFocus) {
            toggle.setAttribute('aria-expanded', 'false');
            menu.classList.remove('is-open');
            menu.querySelectorAll('.eclipse-has-submenu.is-submenu-open').forEach(function (item) {
                item.classList.remove('is-submenu-open');
                var link = item.querySelector('a[aria-expanded]');
                if (link) link.setAttribute('aria-expanded', 'false');
            });
            if (restoreFocus) toggle.focus();
        }
        toggle.addEventListener('click', function () {
            var open = toggle.getAttribute('aria-expanded') === 'true';
            if (open) closeMobileMenu(false);
            else {
                toggle.setAttribute('aria-expanded', 'true');
                menu.classList.add('is-open');
            }
        });
        menu.addEventListener('click', function (event) {
            var clickedLink = event.target.closest('a');
            var clickedItem = clickedLink && clickedLink.parentElement;
            if (clickedLink && (!clickedItem || !clickedItem.classList.contains('eclipse-has-submenu')) && window.matchMedia('(max-width: 47.99rem)').matches) {
                closeMobileMenu(false);
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape' || !window.matchMedia('(max-width: 47.99rem)').matches) return;
            if (menu.classList.contains('is-open')) {
                event.preventDefault();
                closeMobileMenu(true);
            }
        });
    }
    if (typeof window.delconfirm !== 'function') window.delconfirm = function () { return window.confirm(strings(document.body).deleteConfirm); };
    if (typeof window.postconfirm !== 'function') window.postconfirm = function () { return window.confirm(strings(document.body).sendConfirm); };
    function setupAccessibility() {
        document.querySelectorAll('.story_editor .navi img[onclick]').forEach(function (control) {
            if (!control.hasAttribute('tabindex')) control.tabIndex = 0;
            control.setAttribute('role','button');
            if (!control.getAttribute('aria-label')) control.setAttribute('aria-label',control.getAttribute('title') || control.getAttribute('alt') || uiText('resize_editor'));
            control.addEventListener('keydown',function(event){if(event.key==='Enter'||event.key===' '){event.preventDefault();control.click();}});
        });
        var currentPath=(window.location.pathname.replace(/\/+$/,'')||'/');
        document.querySelectorAll('#navigation_ul a[href],#eclipse-menu-panel a[href]').forEach(function(link){
            var rawHref=(link.getAttribute('href')||'').trim();
            if (!rawHref || rawHref==='#' || /^javascript:/i.test(rawHref)) return;
            try { var target=new URL(link.href,window.location.href);var targetPath=(target.pathname.replace(/\/+$/,'')||'/');if(target.origin===window.location.origin&&targetPath===currentPath)link.setAttribute('aria-current','page'); } catch(error) {}
        });
    }
    function setupArticleSharing() {
        if (!/(?:^|\/)article\.php(?:\/|$)/.test(window.location.pathname) || document.querySelector('.eclipse-share-links')) return;
        var networks=[];
        if(document.body.classList.contains('share-facebook-on'))networks.push({name:'Facebook',url:'https://www.facebook.com/sharer/sharer.php?u='});
        if(document.body.classList.contains('share-linkedin-on'))networks.push({name:'LinkedIn',url:'https://www.linkedin.com/sharing/share-offsite/?url='});
        if(document.body.classList.contains('share-x-on'))networks.push({name:'X',url:'https://twitter.com/intent/tweet?url='});
        if(!networks.length)return;
        var article=document.querySelector('.storytext');if(!article)return;
        var labels=strings(article);var canonical=document.querySelector('link[rel="canonical"]');var articleUrl=canonical?canonical.href:window.location.href.split('#')[0];
        var nav=document.createElement('nav');nav.className='eclipse-share-links';nav.setAttribute('aria-label',labels.shareArticle);
        var heading=document.createElement('span');heading.className='eclipse-share-label';heading.textContent=labels.shareArticle;nav.appendChild(heading);
        networks.forEach(function(network){var link=document.createElement('a');link.href=network.url+encodeURIComponent(articleUrl);link.target='_blank';link.rel='noopener noreferrer';link.className='eclipse-share-'+network.name.toLowerCase();link.setAttribute('aria-label',labels.shareOn+' '+network.name);link.textContent=network.name;nav.appendChild(link);});
        var footer=article.querySelector('.story-footer');if(footer)article.insertBefore(nav,footer);else article.appendChild(nav);
    }
    document.querySelectorAll('input[type="submit"],button,input[type="image"][name="delbutton"]').forEach(function (control) {
        var action = ((control.value || '') + ' ' + (control.textContent || '') + ' ' + (control.name || '')).toLowerCase();
        if (/(delete|remove|supprimer|effacer|delbutton)/.test(action)) control.classList.add('eclipse-danger-action');
    });

    function setupSeoAssistant(form) {
        var assistant = form.querySelector('[data-eclipse-seo-assistant]'); if (!assistant) return;
        var title = form.querySelector('input[name="page_title"]') || form.querySelector('input[name="title"]');
        var storyTitle = form.querySelector('input[name="title"]');
        var slug = form.querySelector('input[name="sid"]');
        var description = form.querySelector('textarea[name="meta_description"]');
        var content = Array.prototype.slice.call(form.querySelectorAll('textarea[name="introtext"],textarea[name="bodytext"],textarea[name="introhtml"],textarea[name="bodyhtml"]'));
        function text(value) { var element = document.createElement('div'); element.innerHTML = value || ''; return (element.textContent || '').replace(/\s+/g, ' ').trim(); }
        function check(name, okay, message) { var item = assistant.querySelector('[data-seo-check="' + name + '"]'); if (!item) return; item.className = okay ? 'is-good' : 'is-warning'; item.textContent = message; }
        function refresh() {
            var titleValue = (title && title.value.trim()) || (storyTitle && storyTitle.value.trim()) || '';
            var descriptionValue = description ? description.value.trim() : '';
            var siteName = document.body.getAttribute('data-eclipse-site-name') || '';
            var withSite = document.body.getAttribute('data-eclipse-title-mode') === 'title_and_site';
            var effectiveTitle = titleValue + (withSite && titleValue && siteName ? ' - ' + siteName : '');
            var slugValue = slug ? slug.value.trim() : '';
            var words = text(content.map(function (field) { return field.value; }).join(' ')).split(/\s+/).filter(Boolean).length;
            var base = window.geeklog && geeklog.site_url ? geeklog.site_url.replace(/\/$/, '') : window.location.origin;
            var previewTitle = assistant.querySelector('[data-seo-preview-title]');
            var previewUrl = assistant.querySelector('[data-seo-preview-url]');
            var previewDescription = assistant.querySelector('[data-seo-preview-description]');
            if (previewTitle) previewTitle.textContent = effectiveTitle || strings().articleTitle;
            if (previewUrl) previewUrl.textContent = base + '/article.php/' + (slugValue || 'article-slug');
            if (previewDescription) previewDescription.textContent = descriptionValue || text(content.map(function (field) { return field.value; }).join(' ')).slice(0, 160) || uiText('seo_preview_empty');
            check('title', effectiveTitle.length >= 30 && effectiveTitle.length <= 60, uiText('seo_check_title', effectiveTitle.length) + (withSite && siteName ? uiText('seo_check_site', siteName.length + 3) : '.'));
            check('description', descriptionValue.length >= 120 && descriptionValue.length <= 160, descriptionValue ? uiText('seo_check_description', descriptionValue.length) : uiText('seo_check_no_description'));
            check('slug', /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slugValue), uiText(!slugValue ? 'seo_slug_missing' : /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slugValue) ? 'seo_slug_ready' : 'seo_slug_invalid'));
            check('content', words >= 300, uiText('seo_check_words', words) + (words >= 300 ? '.' : uiText('seo_check_words_short')));
        }
        [title, storyTitle, slug, description].concat(content).forEach(function (field) { if (field) field.addEventListener('input', refresh); });
        refresh();
    }

    function setupEditorialSafety(form) {
        if (!window.localStorage || form.getAttribute('data-eclipse-autosave') === 'true') return;
        form.setAttribute('data-eclipse-autosave', 'true');
        var labels = strings(form), dirty = false, lastSaved = '', lastObserved = '';
        var oldSid = form.querySelector('[name="old_sid"],[name="oldsid"]');
        var sid = form.querySelector('[name="sid"]');
        var identity = oldSid && oldSid.value.trim() ? oldSid.value.trim() : sid && sid.defaultValue.trim() ? sid.defaultValue.trim() : 'new-story';
        // A new story's generated SID changes on reload. Reserve one separate recovery slot.
        var newStory = oldSid && !oldSid.value.trim();
        var storageKey = newStory ? 'eclipse-story-new-draft:' + window.location.pathname :
            'eclipse-story-draft:' + window.location.pathname + ':' + identity;
        var expectedDraft = null, recoveryPending = false;
        function canChangeDraft() {
            if (!newStory || localStorage.getItem(storageKey) === expectedDraft) return true;
            status.textContent = uiText('autosave_unavailable');
            return false;
        }
        var allowedNames = ['title','page_title','sid','meta_description','meta_keywords','introtext','bodytext','introhtml','bodyhtml','postmode'];
        function editorAdapter(control) {
            if (!control.id || !/^(introhtml|bodyhtml)$/.test(control.name)) return null;
            var common = window.AdvancedEditor;
            var api = common && common.api && common.api[common.editor];
            if (api && typeof api.getContent === 'function' && typeof api.setContent === 'function') return {
                read:function () { return api.getContent(control.id); },
                write:function (value) { api.setContent(control.id, value); }
            };
            var tiny = window.tinymce && window.tinymce.get(control.id);
            if (tiny && tiny.initialized) return {
                read:function () { return tiny.getContent(); },
                write:function (value) { tiny.setContent(value); }
            };
            var legacy = window.CKEDITOR && window.CKEDITOR.instances && window.CKEDITOR.instances[control.id];
            if (legacy && legacy.status === 'ready') return {
                read:function () { return legacy.getData(); },
                write:function (value) { legacy.setData(value); }
            };
            return null;
        }
        function editorValue(control) {
            var adapter = editorAdapter(control);
            if (adapter) try { return adapter.read(); } catch (error) {}
            return control.value;
        }
        function visualMode() {
            var mode = form.querySelector('[name="postmode"]');
            return mode && mode.value === ((window.AdvancedEditor && window.AdvancedEditor.ValModeAdvanced) || 'adveditor');
        }
        function snapshot() {
            var values = {};
            allowedNames.forEach(function (name) { var control = form.querySelector('[name="' + name + '"]'); if (control) values[name] = editorValue(control); });
            [['introtext','introhtml'],['bodytext','bodyhtml']].forEach(function (pair) {
                if (typeof values[pair[0]] === 'string' && typeof values[pair[1]] === 'string') {
                    values[pair[visualMode() ? 0 : 1]] = values[pair[visualMode() ? 1 : 0]];
                }
            });
            return values;
        }
        function signature(values) { return JSON.stringify(values); }
        function apply(values) {
            values = Object.assign({}, values);
            // A recovered SID is authoritative, before the restored title triggers slug generation.
            if (typeof values.sid === 'string' && values.sid.trim()) {
                form.dispatchEvent(new Event('eclipse:restore-sid'));
            }
            var advanced = values.postmode === ((window.AdvancedEditor && window.AdvancedEditor.ValModeAdvanced) || 'adveditor');
            [['introtext','introhtml'],['bodytext','bodyhtml']].forEach(function (pair) {
                var value = values[pair[advanced ? 1 : 0]];
                if (typeof value !== 'string') value = values[pair[advanced ? 0 : 1]];
                if (typeof value === 'string') values[pair[0]] = values[pair[1]] = value;
            });
            allowedNames.forEach(function (name) {
                var control = form.querySelector('[name="' + name + '"]'); if (!control || typeof values[name] !== 'string') return;
                control.value = values[name];
                var adapter = editorAdapter(control);
                if (adapter) adapter.write(values[name]);
                control.dispatchEvent(new Event('input', { bubbles:true }));
                if (name === 'postmode') control.dispatchEvent(new Event('change', { bubbles:true }));
            });
            dirty = true;
        }
        var tools = document.createElement('div'); tools.className = 'eclipse-editor-safety';
        var status = document.createElement('span'); status.className = 'eclipse-autosave-status'; status.setAttribute('role','status'); status.textContent = labels.autosaved + ': \u2014';
        var focus = document.createElement('button'); focus.type = 'button'; focus.className = 'eclipse-focus-toggle'; focus.textContent = labels.focusMode; focus.setAttribute('aria-pressed','false');
        focus.addEventListener('click', function () { var active = document.body.classList.toggle('eclipse-focus-writing'); focus.textContent = active ? labels.exitFocus : labels.focusMode; focus.setAttribute('aria-pressed', active ? 'true' : 'false'); });
        tools.appendChild(status); tools.appendChild(focus); form.insertBefore(tools, form.firstChild);
        function saveDraft() {
            if (!dirty) return;
            var values = snapshot(), serialized = signature(values); if (serialized === lastSaved) return;
            try {
                if (recoveryPending || !canChangeDraft()) { status.textContent = uiText('autosave_unavailable'); return; }
                var record = JSON.stringify({ savedAt:Date.now(), values:values });
                localStorage.setItem(storageKey, record); expectedDraft = record;
                lastSaved = serialized; status.textContent = labels.autosaved + ' \u00b7 ' + new Date().toLocaleTimeString([], { hour:'2-digit', minute:'2-digit' });
            }
            catch (error) { status.textContent = uiText('autosave_unavailable'); }
        }
        var initial = signature(snapshot()); lastObserved = initial;
        try {
            expectedDraft = localStorage.getItem(storageKey);
            var stored = JSON.parse(expectedDraft || 'null');
            if (stored && stored.values && signature(stored.values) === initial) {
                if (!newStory) localStorage.removeItem(storageKey);
            }
            else if (stored && stored.values) {
                var notice = document.createElement('div'); notice.className = 'eclipse-draft-recovery';
                var message = document.createElement('strong'); message.textContent = labels.draftFound;
                var restore = document.createElement('button'); restore.type = 'button'; restore.textContent = labels.restoreDraft;
                var discard = document.createElement('button'); discard.type = 'button'; discard.textContent = labels.discardDraft;
                recoveryPending = !!newStory;
                restore.addEventListener('click', function () {
                    if (!canChangeDraft()) return;
                    apply(stored.values); recoveryPending = false; notice.remove(); saveDraft();
                });
                discard.addEventListener('click', function () {
                    if (!canChangeDraft()) return;
                    localStorage.removeItem(storageKey); expectedDraft = null; recoveryPending = false; notice.remove();
                });
                notice.appendChild(message); notice.appendChild(restore); notice.appendChild(discard); tools.insertAdjacentElement('afterend', notice);
            }
        } catch (error) {}
        form.addEventListener('input', function (event) { if (event.target.name && allowedNames.indexOf(event.target.name) !== -1) dirty = true; });
        form.addEventListener('change', function (event) { if (event.target.name && allowedNames.indexOf(event.target.name) !== -1) dirty = true; });
        function observeChanges() {
            var current = signature(snapshot());
            if (current !== lastObserved) { dirty = true; lastObserved = current; }
        }
        form.addEventListener('submit', function () { observeChanges(); saveDraft(); dirty = false; });
        window.setInterval(function () { observeChanges(); saveDraft(); }, 15000);
        window.addEventListener('beforeunload', function (event) { observeChanges(); if (!dirty) return; saveDraft(); event.preventDefault(); event.returnValue = ''; });
    }

    function enhanceStoryEditor() {
        var advancedRoot = document.getElementById('advanced_editor');
        var advancedVisible = advancedRoot && window.getComputedStyle(advancedRoot).display !== 'none';
        var form = advancedVisible ? advancedRoot.querySelector('form[name="frmstory"]') : Array.prototype.find.call(document.querySelectorAll('form[name="frmstory"]'), function (candidate) { return !candidate.closest('#advanced_editor'); });
        if (!form) form = document.querySelector('form[name="frmstory"]');
        if (!form) return;
        if (form.getAttribute('data-eclipse-enhanced') === 'true') return;
        form.setAttribute('data-eclipse-enhanced', 'true');
        document.body.classList.add('eclipse-story-editor-page');
        form.classList.add('eclipse-story-form');
        var titleInput = form.querySelector('input[name="title"]');
        var slugInput = form.querySelector('input[name="sid"]');
        var labels = strings(form);
        if (titleInput) titleInput.removeAttribute('onkeyup');
        if (titleInput && slugInput) {
            var params = new URLSearchParams(window.location.search);
            var oldSid = form.querySelector('[name="old_sid"],[name="oldsid"]');
            var isNewStory = !params.get('sid') && !(oldSid && oldSid.value.trim());
            if (isNewStory) {
                var slugWasEdited = false;
                form.addEventListener('eclipse:restore-sid', function () { slugWasEdited = true; });
                slugInput.addEventListener('input', function (event) { if (event.isTrusted) slugWasEdited = true; });
                titleInput.addEventListener('input', function () {
                    if (slugWasEdited) return;
                    var value = titleInput.value;
                    if (value.normalize) value = value.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
                    slugInput.value = value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').substring(0, 128);
                    slugInput.dispatchEvent(new Event('change', { bubbles: true }));
                });
            }
        }
        setupSeoAssistant(form);
        setupEditorialSafety(form);
        ['#admin-storyeditor_advanced-show_topic_icon','#admin-storyeditor_advanced-draft_flag'].forEach(function (selector) {
            var checkbox = form.querySelector(selector); if (!checkbox) return;
            var valueCell = checkbox.closest('dd'); var labelCell = valueCell ? valueCell.previousElementSibling : null;
            if (valueCell) valueCell.classList.add('eclipse-checkbox-cell');
            if (labelCell && labelCell.tagName === 'DT') labelCell.classList.add('eclipse-checkbox-cell');
        });
        var advanced = form.closest('#advanced_editor');
        if (advanced) {
            advanced.classList.add('eclipse-advanced-editor');
            var advancedBasic = form.querySelector(':scope > .admin_basic');
            if (advancedBasic) {
                advancedBasic.classList.add('eclipse-editor-overview');
                advancedBasic.setAttribute('data-eclipse-heading', labels.articleDetails);
            }

            var toolbarSelector=form.querySelector('#fckeditor_toolbar_selector,#advanced_editor_toolbar_selector,select[name="fckeditor_toolbar_selector"]');
            if(toolbarSelector){var toolbarDefinition=toolbarSelector.closest('dd'),toolbarTerm=toolbarDefinition?toolbarDefinition.previousElementSibling:null;while(toolbarTerm&&toolbarTerm.tagName!=='DT')toolbarTerm=toolbarTerm.previousElementSibling;if(toolbarDefinition)toolbarDefinition.classList.add('eclipse-toolbar-control');if(toolbarTerm)toolbarTerm.classList.add('eclipse-toolbar-label');}

            var nativeIdentity=form.querySelector(':scope > .eclipse-editor-identity');
            if(!nativeIdentity&&advancedBasic&&titleInput){var titleDefinition=titleInput.closest('dd'),titleTerm=titleDefinition?titleDefinition.previousElementSibling:null;while(titleTerm&&titleTerm.tagName!=='DT')titleTerm=titleTerm.previousElementSibling;if(titleDefinition&&titleTerm){var advancedIdentity=document.createElement('section');advancedIdentity.className='eclipse-editor-identity';var identityHeader=document.createElement('header');identityHeader.className='eclipse-editor-card-header';var identityHeading=document.createElement('h2');identityHeading.textContent=labels.articleContent;identityHeader.appendChild(identityHeading);advancedIdentity.appendChild(identityHeader);var identityList=document.createElement('dl');identityList.className='form_block';identityList.appendChild(titleTerm);identityList.appendChild(titleDefinition);advancedIdentity.appendChild(identityList);form.insertBefore(advancedIdentity,form.firstChild);}}

            var identityPanel=form.querySelector(':scope > .eclipse-editor-identity');
            if(identityPanel){var cardHeader=identityPanel.querySelector(':scope > .eclipse-editor-card-header'),cardHeading=identityPanel.querySelector(':scope > h2');if(!cardHeader){cardHeader=document.createElement('header');cardHeader.className='eclipse-editor-card-header';identityPanel.insertBefore(cardHeader,identityPanel.firstChild);if(cardHeading)cardHeader.appendChild(cardHeading);}var safetyTools=form.querySelector(':scope > .eclipse-editor-safety');if(safetyTools)cardHeader.appendChild(safetyTools);var draftRecovery=form.querySelector(':scope > .eclipse-draft-recovery');if(draftRecovery)cardHeader.insertAdjacentElement('afterend',draftRecovery);}

            if (advancedBasic && !form.querySelector('.eclipse-advanced-seo-overview')) {
                var advancedSource = advancedBasic.querySelector(':scope > dl.form_block');
                var advancedSeo = document.createElement('section'); advancedSeo.className = 'eclipse-editor-panel eclipse-panel-seo eclipse-advanced-seo-overview';
                var advancedSeoHeading = document.createElement('h2'); advancedSeoHeading.textContent = labels.seo; advancedSeo.appendChild(advancedSeoHeading);
                var advancedSeoList = document.createElement('dl'); advancedSeoList.className = 'form_block'; advancedSeo.appendChild(advancedSeoList);
                var movedSeoFields = 0;
                function moveAdvancedSeoField(selector) {
                    if (!advancedSource) return; var control = advancedSource.querySelector(selector); if (!control) return;
                    var definition = control.closest('dd'); if (!definition) return; var term = definition.previousElementSibling;
                    while (term && term.tagName !== 'DT') term = term.previousElementSibling;
                    if (term) advancedSeoList.appendChild(term); advancedSeoList.appendChild(definition); movedSeoFields++;
                }
                ['#admin-storyeditor_advanced-sid','#admin-storyeditor-page_title','#admin-storyeditor-metadescription','#admin-storyeditor-metakeywords'].forEach(moveAdvancedSeoField);
                if (movedSeoFields) {
                    var seoAssistant = document.createElement('div'); seoAssistant.className = 'eclipse-seo-assistant'; seoAssistant.setAttribute('data-eclipse-seo-assistant','true');
                    seoAssistant.innerHTML = '<h3></h3><div class="eclipse-search-preview"><strong data-seo-preview-title></strong><span data-seo-preview-url></span><p data-seo-preview-description></p></div><ul><li data-seo-check="title"></li><li data-seo-check="description"></li><li data-seo-check="slug"></li><li data-seo-check="content"></li></ul>';
                    seoAssistant.querySelector('h3').textContent = labels.seoOverview; advancedSeo.appendChild(seoAssistant);
                    if (identityPanel) identityPanel.insertAdjacentElement('afterend', advancedSeo); else form.insertBefore(advancedSeo, advancedBasic);
                    setupSeoAssistant(form);
                }
            }
            var editorCanvases = Array.prototype.slice.call(form.querySelectorAll('.story_editor'));
            editorCanvases.forEach(function (editor) {
                editor.classList.add('eclipse-editor-canvas');
                editor.setAttribute('data-eclipse-heading', labels.articleContent);
                if (advancedBasic && !form.classList.contains('eclipse-native-story-editor')) form.insertBefore(editor, advancedBasic);
            });
            // One native post-mode selector, shared by both writing canvases.
            // Keep its ID and onchange handler so Geeklog can switch editors.
            var modeList = null;
            var postMode = advancedBasic && advancedBasic.querySelector('select[name="postmode"]');
            var modeDefinition = postMode && postMode.closest('dd');
            var modeTerm = modeDefinition && modeDefinition.previousElementSibling;
            if (modeTerm && modeTerm.tagName === 'DT' && editorCanvases.length) {
                modeList = document.createElement('dl');
                modeList.className = 'form_block eclipse-editor-postmode';
                modeList.appendChild(modeTerm);
                modeList.appendChild(modeDefinition);
                form.insertBefore(modeList, advancedBasic);
            }
            function syncAdvancedOverview() {
                var editorActive = editorCanvases.some(function (editor) {
                    return !editor.hidden && window.getComputedStyle(editor).display !== 'none';
                });
                form.classList.toggle('eclipse-editor-context-hidden', !editorActive);
                if (advancedBasic) advancedBasic.hidden = !editorActive;
                if (modeList) modeList.hidden = !editorActive;
            }
            editorCanvases.forEach(function (editor) {
                new MutationObserver(syncAdvancedOverview).observe(editor, { attributes: true, attributeFilter: ['style', 'class', 'hidden'] });
            });
            var optionPanels = form.querySelectorAll('#se_publish,#se_images,#se_archive,#se_perms,#se_options');
            optionPanels.forEach(function (panel) {
                new MutationObserver(syncAdvancedOverview).observe(panel, { attributes: true, attributeFilter: ['style', 'class', 'hidden'] });
            });
            syncAdvancedOverview();
            var advancedActions = advanced.querySelector('#se_bottom');
            if (advancedActions) advancedActions.classList.add('eclipse-editor-actions');
            return;
        }
        var basic = form.querySelector(':scope > .admin_basic');
        var source = basic ? basic.querySelector(':scope > dl.form_block') : null;
        if (!basic || !source || !document.getElementById('admin-storyeditor-title')) return;
        form.classList.add('eclipse-simple-story-editor');

        // Keep the native controls, labels, descriptions and event handlers intact.
        // Each DT and all of its following DDs belong to the same field.
        function makePanel(className, heading) {
            var panel = document.createElement('section');
            panel.className = 'eclipse-editor-panel ' + className;
            var title = document.createElement('h2');
            title.textContent = heading;
            panel.appendChild(title);
            var list = document.createElement('dl');
            list.className = 'form_block';
            panel.appendChild(list);
            return { node: panel, list: list };
        }

        function moveField(selector, list) {
            var control = source.querySelector(selector);
            var definition = control && control.closest('dd');
            if (!definition && control && control.closest('dt')) definition = control.closest('dt').nextElementSibling;
            if (!definition || definition.parentNode !== source) return;
            var term = definition.previousElementSibling;
            while (term && term.tagName === 'DD') term = term.previousElementSibling;
            if (!term || term.tagName !== 'DT') return;
            var group = [term];
            var next = term.nextElementSibling;
            while (next && next.tagName === 'DD') {
                group.push(next);
                next = next.nextElementSibling;
            }
            group.forEach(function (node) { list.appendChild(node); });
        }

        var content = makePanel('eclipse-panel-content', labels.articleContent);
        var seo = makePanel('eclipse-panel-seo', labels.seo);
        var publish = makePanel('eclipse-panel-publish', labels.publish);
        ['[name="title"]', '[name="introtext"]', '[name="bodytext"]', '[name="postmode"]'].forEach(function (selector) {
            moveField(selector, content.list);
        });
        ['[name="sid"]', '[name="page_title"]', '[name="meta_description"]', '[name="meta_keywords"]'].forEach(function (selector) {
            moveField(selector, seo.list);
        });
        // Topic selectors vary across Geeklog releases; locate the native label
        // as a fallback without relying on translated text.
        ['[name="publish_month"]', '#tid, [name="tid"], [name="tid[]"], label[for="tid"]', '[name="show_topic_icon"]', '[name="draft_flag"]', '[name="frontpage"]', '[name="archiveflag"]', '[name="expire_month"]'].forEach(function (selector) {
            moveField(selector, publish.list);
        });
        [content, seo, publish].forEach(function (panel) {
            if (panel.list.children.length) basic.insertBefore(panel.node, source);
        });

        // Unrecognized or release-specific settings remain in the original list.
        var more = makePanel('eclipse-panel-more', labels.more);
        basic.insertBefore(more.node, source);
        more.node.replaceChild(source, more.list);

        if (seo.list.children.length) {
            var assistant = document.createElement('div');
            assistant.className = 'eclipse-seo-assistant';
            assistant.setAttribute('data-eclipse-seo-assistant', 'true');
            assistant.innerHTML = '<h3></h3><div class="eclipse-search-preview"><strong data-seo-preview-title></strong><span data-seo-preview-url></span><p data-seo-preview-description></p></div><ul><li data-seo-check="title"></li><li data-seo-check="description"></li><li data-seo-check="slug"></li><li data-seo-check="content"></li></ul>';
            assistant.querySelector('h3').textContent = labels.seoOverview;
            seo.node.appendChild(assistant);
            setupSeoAssistant(form);
        }

        var access = basic.querySelector(':scope > fieldset');
        if (access) access.classList.add('eclipse-editor-access');
        var actions = basic.querySelector(':scope > .submit');
        if (actions) actions.classList.add('eclipse-editor-actions');
    }
    function setupEditorialAdministration() {
        setupAccessibility(); setupArticleSharing();
        document.querySelectorAll('.story_status>li').forEach(function (item) {
            if (!item.textContent.trim() && !item.querySelector('img,svg,[aria-label]')) item.hidden = true;
        });
        if (document.body.classList.contains('eclipse-admin-page') && !document.body.classList.contains('admin-ui-mode-modern')) return;
        if (document.body.classList.contains('eclipse-admin-page')) {
            document.documentElement.setAttribute('data-eclipse-admin-ready', 'true');
            document.dispatchEvent(new Event('eclipse:admin-ready'));
        }
        enhanceStoryEditor();
    }
    function startEditorialAdministration() {
        loadEditorialTranslations().then(setupEditorialAdministration);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', startEditorialAdministration, { once: true });
    else startEditorialAdministration();
}());
