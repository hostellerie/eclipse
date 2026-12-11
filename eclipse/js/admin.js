(function () {
    'use strict';
    var iconPaths = {
        block: '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        story: '<path d="M5 3h11l3 3v15H5z"/><path d="M8 10h8M8 14h8M8 18h5"/>',
        user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        config: '<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M19 5l-2 2M7 17l-2 2"/>',
        topic: '<path d="M3 6h7l2 2h9v11H3z"/><path d="M7 12h10M7 16h6"/>',
        plugin: '<path d="M8 3h5v5h5v5h-5v5H8v-5H3V8h5Z"/>',
        database: '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
        document: '<path d="M5 3h10l4 4v14H5z"/><path d="M14 3v5h5M8 12h8M8 16h6"/>',
        security: '<path d="M12 3 4 6v5c0 5 3.4 8.5 8 10 4.6-1.5 8-5 8-10V6z"/><path d="m9 12 2 2 4-5"/>',
        tool: '<path d="m14 6 4-3 3 3-3 4-4-4ZM13 7 4 16v4h4l9-9"/>',
        default: '<circle cx="12" cy="12" r="8"/><path d="M12 8v8M8 12h8"/>'
    };
    function commandIcon(href, text) {
        var value = (href + ' ' + text).toLowerCase();
        var key = /block/.test(value) ? 'block' : /stor|content|submission/.test(value) ? 'story' : /user|group|mail/.test(value) ? 'user' : /config|environment/.test(value) ? 'config' : /topic|syndicat|feed/.test(value) ? 'topic' : /plugin|spam/.test(value) ? 'plugin' : /database|backup/.test(value) ? 'database' : /doc|log|file/.test(value) ? 'document' : /security|clear|version/.test(value) ? 'security' : /track|tool/.test(value) ? 'tool' : 'default';
        return '<svg class="eclipse-command-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' + iconPaths[key] + '</svg>';
    }
    document.querySelectorAll('body.admin-ui-mode-modern .admin-commandcontrol li a').forEach(function (link) {
        if (!link.querySelector('.eclipse-command-icon')) link.insertAdjacentHTML('afterbegin', commandIcon(link.getAttribute('href') || '', link.textContent || ''));
    });

}());

(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('eclipse-admin-configuration')) return;

    var targetTimer = null;
    var retryTimers = [];

    function configRows() {
        return Array.prototype.slice.call(document.querySelectorAll(
            '#config_content input[type="hidden"][name$="[nameholder]"]'
        ));
    }

    function rowForHolder(holder) {
        var node = holder ? holder.parentNode : null;
        while (node && node !== document.body) {
            if ((' ' + (node.className || '') + ' ').indexOf(' config_name ') !== -1 ||
                (' ' + (node.className || '') + ' ').indexOf(' eclipse-config-field ') !== -1) {
                return node;
            }
            node = node.parentNode;
        }
        return null;
    }

    function parameterName(holder) {
        var name = holder && holder.getAttribute ? holder.getAttribute('name') : '';
        var suffix = '[nameholder]';
        if (!name || name.slice(-suffix.length) !== suffix) return '';
        return name.slice(0, -suffix.length);
    }

    function prepareAnchors() {
        configRows().forEach(function (holder) {
            var name = parameterName(holder);
            var row = rowForHolder(holder);
            if (!name || !row || row.id) return;
            if (/^[A-Za-z0-9_.:-]+$/.test(name)) row.id = name;
        });
    }

    function currentTargetName() {
        var hash = window.location.hash ? window.location.hash.slice(1) : '';
        if (!hash) return '';
        try { return decodeURIComponent(hash); } catch (ignore) { return hash; }
    }

    function findTargetRow(name) {
        if (!name) return null;

        var byId = document.getElementById(name);
        if (byId && ((' ' + (byId.className || '') + ' ').indexOf(' config_name ') !== -1 ||
            (' ' + (byId.className || '') + ' ').indexOf(' eclipse-config-field ') !== -1)) {
            return byId;
        }

        var holders = configRows();
        for (var i = 0; i < holders.length; i += 1) {
            if (parameterName(holders[i]) === name) return rowForHolder(holders[i]);
        }
        return null;
    }

    function clearTarget() {
        Array.prototype.slice.call(document.querySelectorAll('.eclipse-config-target')).forEach(function (row) {
            row.classList.remove('eclipse-config-target');
        });
    }

    function revealTarget() {
        prepareAnchors();

        var name = currentTargetName();
        var row = findTargetRow(name);
        if (!row) return false;

        clearTarget();
        row.classList.add('eclipse-config-target');

        if (targetTimer) window.clearTimeout(targetTimer);
        targetTimer = window.setTimeout(function () {
            row.classList.remove('eclipse-config-target');
        }, 5000);

        if (row.scrollIntoView) {
            try {
                row.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });
            } catch (ignore) {
                row.scrollIntoView(true);
            }
        }

        return true;
    }

    function scheduleReveal() {
        retryTimers.forEach(function (timer) { window.clearTimeout(timer); });
        retryTimers = [0, 120, 350].map(function (delay) {
            return window.setTimeout(revealTarget, delay);
        });
    }

    prepareAnchors();
    scheduleReveal();
    window.addEventListener('hashchange', scheduleReveal);
}());

(function () {
    'use strict';
    if (!document.body.classList.contains('admin-ui-mode-modern')) return;
    var main = document.getElementById('main-content');
    var wrapper = document.getElementById('wrapper');
    if (!main || !wrapper || document.querySelector('.eclipse-admin-bar')) return;

    var sourceMode = document.body.classList.contains('admin-navigation-source-left') ? 'left' : (document.body.classList.contains('admin-navigation-source-right') ? 'right' : 'both');
    var allCandidates = Array.prototype.slice.call(document.querySelectorAll('#leftblocks .block-left, #rightblocks .block-right, #admin-menu .block-left, #admin-menu .block-right'));
    var sources = allCandidates.filter(function (candidate) {
        if (!candidate.querySelector('.adminoption, .adminoption_off')) return false;
        if (candidate.closest('#admin-menu')) return true;
        return sourceMode === 'both' || (sourceMode === 'left' && candidate.closest('#leftblocks')) || (sourceMode === 'right' && candidate.closest('#rightblocks'));
    });
    if (!sources.length) sources = allCandidates.filter(function (candidate) { return candidate.querySelector('.adminoption, .adminoption_off'); });
    var bar = document.createElement('header');
    bar.className = 'eclipse-admin-bar';
    var identity = document.createElement('div');
    var eyebrow = document.createElement('span');
    var siteName = document.querySelector('.site_name');
    eyebrow.className = 'eclipse-admin-eyebrow'; eyebrow.textContent = (siteName && siteName.textContent.trim() ? siteName.textContent.trim() : 'Geeklog') + ' / Administration';
    var title = document.createElement('strong');
    var heading = main.querySelector('h1, h2, .block-title');
    title.textContent = heading && heading.textContent.trim() ? heading.textContent.trim() : 'Administration';
    identity.appendChild(eyebrow); identity.appendChild(title);

    var actions = document.createElement('div'); actions.className = 'eclipse-admin-bar-actions';
    var menuButton = document.createElement('button');
    menuButton.type = 'button'; menuButton.className = 'eclipse-admin-mobile-toggle';
    menuButton.setAttribute('aria-controls', 'eclipse-admin-sidebar'); menuButton.setAttribute('aria-expanded', 'false');
    menuButton.textContent = 'Navigation'; actions.appendChild(menuButton);
    if (window.geeklog && window.geeklog.site_url) {
        var viewSite = document.createElement('a');
        viewSite.className = 'eclipse-admin-view-site'; viewSite.href = window.geeklog.site_url; viewSite.textContent = 'View site';
        actions.appendChild(viewSite);
    }
    bar.appendChild(identity); bar.appendChild(actions); wrapper.insertBefore(bar, wrapper.firstChild);

    var sidebar = document.createElement('aside');
    sidebar.id = 'eclipse-admin-sidebar'; sidebar.className = 'eclipse-admin-sidebar-shell';
    var brand = document.createElement('a');
    brand.className = 'eclipse-admin-brand'; brand.href = window.geeklog && window.geeklog.site_url ? window.geeklog.site_url + '/admin/' : '#';
    brand.innerHTML = '<span aria-hidden="true">E</span><b>Eclipse</b><small>Administration</small>'; sidebar.appendChild(brand);
    var navigation = document.createElement('nav'); navigation.setAttribute('aria-label', 'Administration');
    var known = {}; var sectionsByLabel = {}; var sectionIndex = 0;

    function normalizeAdminHref(href) {
        href = (href || '').trim();
        if (!href) return '';
        if (href === '#eclipse-theme-studio') return href;

        try {
            var url = new URL(href, window.location.href);
            var path = url.pathname.replace(/\/+$/, '') || '/';
            // Preserve fragments: /admin/index.php and
            // /admin/index.php#eclipse-theme-studio are distinct destinations.
            // Dropping the hash makes the Studio link look like a duplicate of
            // the administration dashboard and removes it from the sidebar.
            return path + url.search + url.hash;
        } catch (ignore) {
            return href.replace(/\/+$/, '');
        }
    }

    function adminLabelHasCount(label) {
        return /\([0-9]+(?:\/[0-9]+)?\)\s*$/.test((label || '').trim());
    }

    function mergeAdminLink(existing, original) {
        if (!existing || !original) return;

        var candidate = original.textContent.trim();
        var current = existing.textContent.trim();
        if (adminLabelHasCount(candidate) && !adminLabelHasCount(current)) {
            existing.textContent = candidate;
        }

        if (original.parentNode && /adminoption_off|sideoption_off/.test(original.parentNode.className || '')) {
            existing.setAttribute('aria-current', 'page');
        }
    }

    function sortAdminList(list) {
        if (!list) return;
        var items = Array.prototype.slice.call(list.children);
        items.sort(function (a, b) {
            var al = (a.textContent || '').trim();
            var bl = (b.textContent || '').trim();
            return al.localeCompare(bl, undefined, { sensitivity: 'base', numeric: true });
        });
        items.forEach(function (item) { list.appendChild(item); });
    }
    function blockIcon(label, links) {
        var labelProbe = label.toLowerCase(); var probe = (label + ' ' + links.map(function (entry) {
            var link = entry && entry.original ? entry.original : entry;
            return link ? (link.textContent || '') + ' ' + (link.getAttribute('href') || '') : '';
        }).join(' ')).toLowerCase();
        var categoryProbe = /user|users|plugin|extension|tool|tools|config|setting|content|core|studio/.test(labelProbe) ? labelProbe : probe;
        var path = '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/>';
        if (/tool|log|backup|clear|security|outil|cache/.test(categoryProbe)) path = '<path d="M14 6a4 4 0 0 0-5 5L3 17l4 4 6-6a4 4 0 0 0 5-5l-3 2-3-3Z"/>';
        else if (/user|account|member|group|utilisateur|compte|groupe/.test(categoryProbe)) path = '<circle cx="12" cy="8" r="3"/><path d="M5 20c.5-4 3-6 7-6s6.5 2 7 6"/>';
        else if (/plugin|extension|module/.test(categoryProbe)) path = '<path d="M9 4h3a2 2 0 1 1 4 0h4v4a2 2 0 1 0 0 4v8h-8a2 2 0 1 0-4 0H4v-4a2 2 0 1 0 0-4V8h5a2 2 0 1 1 0-4Z"/>';
        else if (/config|setting|site|block|param|reglage|studio/.test(categoryProbe)) path = '<circle cx="12" cy="12" r="3"/><path d="M19 13.5v-3l-2-.7-.7-1.7.9-1.9-2.1-2.1-1.9.9-1.7-.7-.7-2h-3l-.7 2-1.7.7-1.9-.9-2.1 2.1.9 1.9-.7 1.7-2 .7v3l2 .7.7 1.7-.9 1.9 2.1 2.1 1.9-.9 1.7.7.7 2h3l.7-2 1.7-.7 1.9.9 2.1-2.1-.9-1.9.7-1.7Z"/>';
        else if (/story|article|topic|comment|content|static|page|contenu|core/.test(categoryProbe)) path = '<path d="M6 3h9l4 4v14H6Z"/><path d="M15 3v5h4M9 12h7M9 16h7"/>';
        return '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' + path + '</svg>';
    }
    function addSection(sectionLabel, rawLinks) {
        var links = [];
        rawLinks.forEach(function (original) {
            var href = original.getAttribute('href') || '';
            var text = original.textContent.trim();
            var key = normalizeAdminHref(href);

            if (!href || !text || (href.charAt(0) === '#' && href !== '#eclipse-theme-studio')) return;

            if (key && known[key]) {
                mergeAdminLink(known[key], original);
                return;
            }

            links.push({ original: original, key: key });
        });

        if (!links.length) return;
        var sectionKey = sectionLabel.trim().toLowerCase();
        if (sectionsByLabel[sectionKey]) {
            var existingList = sectionsByLabel[sectionKey].list;
            links.forEach(function (entry) {
                var original = entry.original;
                var item = document.createElement('li'); var link = document.createElement('a');
                link.href = original.href; link.textContent = /^studio$/i.test(sectionLabel) && /#eclipse-theme-studio$/.test(original.href) ? ((window.ECLIPSE_LANG && window.ECLIPSE_LANG.theme_studio) || 'Theme Studio') : original.textContent.trim();
                if (original.parentNode && /adminoption_off|sideoption_off/.test(original.parentNode.className || '')) link.setAttribute('aria-current', 'page');
                item.appendChild(link); existingList.appendChild(item);
                if (entry.key) known[entry.key] = link;
            });
            sortAdminList(existingList);
            return;
        }
        var section = document.createElement('section');
        var sectionButton = document.createElement('button'); sectionButton.type = 'button'; sectionButton.className = 'eclipse-admin-section-toggle';
        var sectionIcon = document.createElement('span'); sectionIcon.className = 'eclipse-admin-section-icon'; sectionIcon.setAttribute('aria-hidden', 'true'); sectionIcon.innerHTML = blockIcon(sectionLabel, links);
        var sectionText = document.createElement('b'); sectionText.textContent = sectionLabel; sectionButton.appendChild(sectionIcon); sectionButton.appendChild(sectionText);
        var list = document.createElement('ul'); var listId = 'eclipse-admin-section-' + sectionIndex++;
        list.id = listId; sectionButton.setAttribute('aria-controls', listId);
        links.forEach(function (entry) {
            var original = entry.original;
            var item = document.createElement('li'); var link = document.createElement('a');
            link.href = original.href; link.textContent = /^studio$/i.test(sectionLabel) && /#eclipse-theme-studio$/.test(original.href) ? ((window.ECLIPSE_LANG && window.ECLIPSE_LANG.theme_studio) || 'Theme Studio') : original.textContent.trim();
            if (original.parentNode && /adminoption_off|sideoption_off/.test(original.parentNode.className || '')) link.setAttribute('aria-current', 'page');
            item.appendChild(link); list.appendChild(item);
            if (entry.key) known[entry.key] = link;
        });
        sortAdminList(list);
        function fitDesktopSubmenu() {
            if (!window.matchMedia('(min-width:52.01rem)').matches) {
                list.style.removeProperty('position');
                list.style.removeProperty('left');
                list.style.removeProperty('top');
                list.style.removeProperty('max-height');
                list.style.removeProperty('overflow-y');
                list.style.removeProperty('overscroll-behavior');
                list.style.removeProperty('scrollbar-gutter');
                return;
            }
            var viewportPadding = 8;
            var sectionRect = section.getBoundingClientRect();
            var sectionTop = sectionRect.top;
            var maxHeight = Math.max(160, window.innerHeight - (viewportPadding * 2));
            list.style.position = 'fixed';
            list.style.left = sectionRect.right + 'px';
            list.style.top = Math.max(viewportPadding, Math.min(sectionTop, window.innerHeight - 160)) + 'px';
            list.style.maxHeight = maxHeight + 'px';
            list.style.overflowY = 'auto';
            list.style.overscrollBehavior = 'contain';
            list.style.scrollbarGutter = 'stable';
            window.requestAnimationFrame(function () {
                var height = Math.min(list.scrollHeight, maxHeight);
                var viewportTop = Math.max(viewportPadding, Math.min(sectionTop, window.innerHeight - viewportPadding - height));
                list.style.top = viewportTop + 'px';
            });
        }
        sectionButton.setAttribute('aria-expanded', 'false');
        section.addEventListener('mouseenter', fitDesktopSubmenu);
        sectionButton.addEventListener('click', function () {
            if (window.matchMedia('(min-width:52.01rem)').matches) { sectionButton.blur(); return; }
            section.classList.remove('is-dismissing');
            var expanded = sectionButton.getAttribute('aria-expanded') === 'true';
            sectionButton.setAttribute('aria-expanded', expanded ? 'false' : 'true'); section.classList.toggle('is-open', !expanded);
        });
        section.addEventListener('focusout', function (event) {
            if (event.relatedTarget && section.contains(event.relatedTarget)) return;
            section.classList.remove('is-open'); sectionButton.setAttribute('aria-expanded', 'false');
        });
        list.addEventListener('click', function () { section.classList.remove('is-open'); section.classList.add('is-dismissing'); sectionButton.setAttribute('aria-expanded', 'false'); });
        section.addEventListener('mouseleave', function () { section.classList.remove('is-dismissing'); });
        section.appendChild(sectionButton); section.appendChild(list); navigation.appendChild(section);
        sectionsByLabel[sectionKey] = { section: section, list: list };
    }
    function addSource(source) {
        var sourceTitle = source.querySelector('.block-title, h2'); var defaultLabel = sourceTitle ? sourceTitle.textContent.trim() : 'Administration';
        var groupedLists = []; var groupHeadings = Array.prototype.slice.call(source.querySelectorAll('.sideoption_group_label'));
        groupHeadings.forEach(function (heading) {
            var list = heading.nextElementSibling;
            while (list && list.tagName !== 'UL') list = list.nextElementSibling;
            if (!list) return; groupedLists.push(list); addSection(heading.textContent.trim() || defaultLabel, Array.prototype.slice.call(list.querySelectorAll('.adminoption a[href], .adminoption_off a[href]')));
        });
        var baseLinks = Array.prototype.slice.call(source.querySelectorAll('.adminoption a[href], .adminoption_off a[href]')).filter(function (link) {
            return !groupedLists.some(function (list) { return list.contains(link); });
        });
        addSection(defaultLabel, baseLinks);
    }
    var dashboard = document.querySelector('.eclipse-command-page'); var nativeSource = document.getElementById('eclipse-admin-native-source'); var dashboardGroups = [];
    var groupSource = dashboard || nativeSource;
    if (groupSource) Array.prototype.slice.call(groupSource.querySelectorAll('h2, h3')).forEach(function (child) {
        if (!/^H[23]$/.test(child.tagName)) return;
        var list = child.nextElementSibling;
        if (!list || !list.classList.contains('admin-commandcontrol')) return;
        var links = Array.prototype.slice.call(list.querySelectorAll('a[href]'));
        if (!links.length) return; dashboardGroups.push({ label: child.textContent.trim() || 'Administration', links: links });
    });
    if (dashboardGroups.length) {
        dashboardGroups.forEach(function (group) { addSection(group.label, group.links); });

        // Command & Control is built from plugin_cclabel_* while Geeklog's
        // native administration menu is built from plugin_getadminoption_*.
        // Some plugins intentionally expose only the latter. Merge the native
        // source as a completion pass; addSection() de-duplicates by normalized
        // destination URL, preserves the more informative counted label when
        // available, and sorts each merged section alphabetically.
        if (nativeSource) addSource(nativeSource);

        var studioLink = dashboard ? dashboard.querySelector('.eclipse-studio-launch[href]') : null;
        if (!studioLink) studioLink = document.querySelector('.eclipse-native-studio-link[href]');
        if (studioLink) addSection('Studio', [studioLink]);
    } else if (nativeSource) {
        addSource(nativeSource);
        var nativeStudioLink = document.querySelector('.eclipse-native-studio-link[href]'); if (nativeStudioLink) addSection('Studio', [nativeStudioLink]);
    } else {
        sources.forEach(addSource);
        var fallbackStudioLink = document.querySelector('.eclipse-native-studio-link[href]');
        if (fallbackStudioLink) addSection('Studio', [fallbackStudioLink]);
    }
    if (dashboard && dashboardGroups.length) {
        var dashboardHost = dashboard.closest ? dashboard.closest('.block-center') : null;
        if (dashboardHost) dashboardHost.classList.add('eclipse-dashboard-host');
        var overview = document.createElement('section'); overview.className = 'eclipse-admin-overview';
        var overviewTitle = document.createElement('h2'); overviewTitle.textContent = 'CMS overview'; overview.appendChild(overviewTitle);
        var overviewGrid = document.createElement('div'); overviewGrid.className = 'eclipse-admin-overview-grid';
        var dashboardLinks = []; dashboardGroups.forEach(function (group) { dashboardLinks = dashboardLinks.concat(group.links); });
        function overviewCard(title, entries, emptyText, modifier) {
            var card = document.createElement('article'); card.className = 'eclipse-overview-card' + (modifier ? ' eclipse-overview-' + modifier : ''); var heading = document.createElement('h3'); heading.textContent = title; card.appendChild(heading);
            if (!entries.length) { var empty = document.createElement('p'); empty.textContent = emptyText; card.appendChild(empty); return card; }
            var list = document.createElement('ul'); entries.forEach(function (entry) { var item = document.createElement('li'); var link = document.createElement('a'); link.href = entry.href; link.textContent = entry.label; item.appendChild(link); list.appendChild(item); }); card.appendChild(list); return card;
        }
        var attention = dashboardLinks.map(function (link) { var text = link.textContent.trim(); var match = text.match(/\(([0-9]+)(?:\/([0-9]+))?\)/); var count = match ? parseInt(match[1],10) : 0; if (match && typeof match[2] !== 'undefined' && /comment/i.test(text + ' ' + link.href)) count = parseInt(match[2],10); return { href:link.href,label:text,count:count }; }).filter(function (entry) { return entry.count > 0 && /submi|moder|pending|await|comment/i.test(entry.label + ' ' + entry.href); });
        overviewGrid.appendChild(overviewCard('Needs attention', attention, 'Nothing currently requires your attention.', 'attention'));
        var actionRules = [
            { test:/\/admin\/(?:article|story)\.php/i, label:'+ Write article' }, { test:/\/admin\/plugins\/staticpages\/index\.php/i, label:'+ Create Static Page' },
            { test:/\/admin\/comment\.php/i, label:'Manage comments', keep:true }, { test:/\/admin\/moderation\.php/i, label:'Review submissions', keep:true },
            { test:/\/admin\/block\.php/i, label:'+ Add block' }, { test:/\/admin\/user\.php/i, label:'+ Add user' }
        ];
        var quick = []; actionRules.forEach(function (rule) { var original = dashboardLinks.find(function (link) { return rule.test.test(link.href); }); if (!original) return; var href = original.href; if (!rule.keep) { try { var url = new URL(href, window.location.href); url.searchParams.set('mode','edit'); href = url.href; } catch (ignore) {} } quick.push({href:href,label:rule.label}); });
        overviewGrid.appendChild(overviewCard('Quick actions', quick, 'No quick action is available for this account.', 'actions'));
        overview.appendChild(overviewGrid); dashboard.insertBefore(overview, dashboard.firstChild);
    }
    if (!sectionIndex) { bar.remove(); return; }
    sidebar.appendChild(navigation);
    var collapseButton = document.createElement('button'); collapseButton.type = 'button'; collapseButton.className = 'eclipse-admin-collapse-toggle';
    collapseButton.setAttribute('aria-controls', 'eclipse-admin-sidebar'); collapseButton.setAttribute('aria-label', 'Collapse navigation'); collapseButton.title = 'Collapse navigation'; collapseButton.innerHTML = '<span aria-hidden="true">&#x2039;</span>';
    sidebar.appendChild(collapseButton); wrapper.insertBefore(sidebar, main.parentNode);
    function updateSidebarFit() {
        // Desktop navigation now scrolls within the sticky sidebar.
        sidebar.classList.remove('is-tall');
    }
    var storageKey = 'eclipse-admin-sidebar-collapsed'; var desktop = window.matchMedia('(min-width:52.01rem)');
    var storedCollapsed = false;
    try { storedCollapsed = window.localStorage.getItem(storageKey) === '1'; } catch (ignore) {}
    if (storedCollapsed && desktop.matches) document.body.classList.add('eclipse-admin-sidebar-collapsed');
    function updateNavigationButtons() {
        var collapsed = document.body.classList.contains('eclipse-admin-sidebar-collapsed');
        var mobileOpen = document.body.classList.contains('eclipse-admin-sidebar-open');
        collapseButton.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        collapseButton.querySelector('span').innerHTML = collapsed ? '&#x203A;' : '&#x2039;';
        collapseButton.setAttribute('aria-label', collapsed ? 'Expand navigation' : 'Collapse navigation'); collapseButton.title = collapsed ? 'Expand navigation' : 'Collapse navigation';
        menuButton.setAttribute('aria-expanded', mobileOpen ? 'true' : 'false'); menuButton.textContent = mobileOpen ? 'Close menu' : 'Menu';
    }
    document.body.classList.add('eclipse-admin-enhanced');
    menuButton.addEventListener('click', function () {
        document.body.classList.toggle('eclipse-admin-sidebar-open'); updateNavigationButtons();
    });
    collapseButton.addEventListener('click', function () {
        var collapsed = document.body.classList.toggle('eclipse-admin-sidebar-collapsed');
        try { window.localStorage.setItem(storageKey, collapsed ? '1' : '0'); } catch (ignore) {}
        updateNavigationButtons();
    });
    if (desktop.addEventListener) desktop.addEventListener('change', updateNavigationButtons); else if (desktop.addListener) desktop.addListener(updateNavigationButtons);
    window.addEventListener('resize', updateSidebarFit); updateNavigationButtons(); updateSidebarFit();
}());


(function () {
    'use strict';

    var input = document.getElementById('eclipse-update-archive');
    if (!input) return;

    input.addEventListener('change', function () {
        var file = input.files && input.files.length ? input.files[0] : null;
        var message = input.getAttribute('data-filename-error') ||
            'The file name does not contain the word "eclipse".';

        input.setCustomValidity('');
        if (!file) return;

        if (file.name.toLowerCase().indexOf('eclipse') === -1) {
            input.setCustomValidity(message);
            input.reportValidity();
            input.value = '';
        }
    });
}());

(function () {
    'use strict';
    var uiFallback = {
    "hide_tools": "Hide Eclipse tools",
    "show_tools": "Show Eclipse tools",
    "saved_filters": "Saved filters",
    "save_filter": "Save filter",
    "delete_filter": "Delete filter",
    "filter_name": "Filter name",
    "table_density": "Table density",
    "table_columns": "Columns",
    "column_prefix": "Column ",
    "selected_count": " selected",
    "dashboard_customize": "Customize dashboard",
    "dashboard_group": "Dashboard group ",
    "move_earlier": "Move earlier",
    "move_later": "Move later",
    "dashboard_reset": "Reset dashboard",
    "command_help": "↑ ↓ Navigate · Enter Open · Esc Close",
    "no_matching_command": "No matching command",
    "density_compact": "Compact",
    "density_normal": "Normal",
    "density_comfortable": "Comfortable"
};
    function uiText(key) { return (window.ECLIPSE_LANG || {})[key] || uiFallback[key] || key; }
    function setupAdminLists() {
        if (!document.body.classList.contains('eclipse-admin-page') || !window.localStorage) return;
        var pathKey = window.location.pathname + window.location.search.replace(/([?&])page=\d+/g, '$1page=');
        document.querySelectorAll('.admin-list-search').forEach(function (search, searchIndex) {
            var form = search.closest('form'); if (!form || form.getAttribute('data-eclipse-filters') === 'true') return;
            form.setAttribute('data-eclipse-filters','true');
            var key = 'eclipse-admin-filters:' + pathKey + ':' + searchIndex;
            var visibilityKey = key + ':visible';
            var saved = {}; try { saved = JSON.parse(localStorage.getItem(key) || '{}') || {}; } catch (error) {}
            var tools = document.createElement('div'); tools.className = 'eclipse-filter-tools';
            var toggleFilters = document.createElement('button'); toggleFilters.type = 'button'; toggleFilters.className = 'eclipse-filter-toggle';
            function setFiltersVisible(visible) { document.body.classList.toggle('eclipse-admin-tools-visible',visible); toggleFilters.setAttribute('aria-expanded',visible?'true':'false'); toggleFilters.textContent = visible ? '\u25b4 ' + uiText('hide_tools') : '\u25be ' + uiText('show_tools'); localStorage.setItem(visibilityKey,visible?'1':'0'); }
            toggleFilters.addEventListener('click',function(){setFiltersVisible(!document.body.classList.contains('eclipse-admin-tools-visible'));});
            var select = document.createElement('select'); select.setAttribute('aria-label',uiText('saved_filters')); var defaultFilter = document.createElement('option'); defaultFilter.value = ''; defaultFilter.textContent = uiText('saved_filters'); select.appendChild(defaultFilter);
            function render() { select.length = 1; Object.keys(saved).sort().forEach(function (name) { var option = document.createElement('option'); option.value = name; option.textContent = name; select.appendChild(option); }); }
            function values() { var result = {}; form.querySelectorAll('input[name],select[name]').forEach(function (control) { if (!control.name || /token/i.test(control.name) || /submit/i.test(control.type)) return; result[control.name] = control.type === 'checkbox' ? control.checked : control.value; }); return result; }
            var save = document.createElement('button'); save.type = 'button'; save.textContent = uiText('save_filter');
            var remove = document.createElement('button'); remove.type = 'button'; remove.textContent = uiText('delete_filter');
            save.addEventListener('click', function () { var name = window.prompt(uiText('filter_name')); if (!name) return; name = name.trim().slice(0,40); if (!name) return; saved[name] = values(); localStorage.setItem(key,JSON.stringify(saved)); render(); select.value = name; });
            remove.addEventListener('click', function () { if (!select.value) return; delete saved[select.value]; localStorage.setItem(key,JSON.stringify(saved)); render(); });
            select.addEventListener('change', function () { var data = saved[select.value]; if (!data) return; Object.keys(data).forEach(function (name) { var control = form.querySelector('[name="' + CSS.escape(name) + '"]'); if (!control) return; if (control.type === 'checkbox') control.checked = Boolean(data[name]); else control.value = data[name]; }); });
            tools.appendChild(toggleFilters); tools.appendChild(select); tools.appendChild(save); tools.appendChild(remove); var toolsHost=search.querySelector('[data-eclipse-filter-tools]'); if(toolsHost) toolsHost.appendChild(tools); else search.insertAdjacentElement('afterend',tools); render();
            setFiltersVisible(localStorage.getItem(visibilityKey) === '1');
        });
        document.querySelectorAll('table.admin-list-table').forEach(function (table, tableIndex) {
            if (table.getAttribute('data-eclipse-table') === 'true') return; table.setAttribute('data-eclipse-table','true');
            var key = 'eclipse-admin-table:' + pathKey + ':' + tableIndex;
            var state = { density:'normal', hidden:[] }; try { state = Object.assign(state,JSON.parse(localStorage.getItem(key) || '{}')); } catch (error) {}
            var rows = Array.prototype.slice.call(table.rows); if (!rows.length) return; var headers = Array.prototype.slice.call(rows[0].cells);
            var toolbar = document.createElement('div'); toolbar.className = 'eclipse-table-tools';
            var density = document.createElement('div'); density.className = 'eclipse-density-tools'; density.setAttribute('role','group'); density.setAttribute('aria-label',uiText('table_density'));
            ['compact','normal','comfortable'].forEach(function (value) { var button = document.createElement('button'); button.type='button'; button.textContent=uiText('density_'+value); button.setAttribute('aria-pressed',state.density===value?'true':'false'); button.addEventListener('click',function(){state.density=value;table.setAttribute('data-density',value);density.querySelectorAll('button').forEach(function(item){item.setAttribute('aria-pressed',item===button?'true':'false');});localStorage.setItem(key,JSON.stringify(state));}); density.appendChild(button); });
            var columns = document.createElement('details'); columns.className = 'eclipse-column-tools'; var summary = document.createElement('summary'); summary.textContent = uiText('table_columns'); columns.appendChild(summary); var columnList = document.createElement('div'); columns.appendChild(columnList);
            function setColumn(index, visible) { rows.forEach(function (row) { if (row.cells[index]) row.cells[index].hidden = !visible; }); var position=state.hidden.indexOf(index); if(visible&&position!==-1)state.hidden.splice(position,1);if(!visible&&position===-1)state.hidden.push(index);localStorage.setItem(key,JSON.stringify(state)); }
            headers.forEach(function (cell,index) { var text=(cell.textContent||'').trim()||(uiText('column_prefix')+(index+1)); var label=document.createElement('label');var input=document.createElement('input');input.type='checkbox';input.checked=state.hidden.indexOf(index)===-1;input.addEventListener('change',function(){setColumn(index,input.checked);});label.appendChild(input);label.appendChild(document.createTextNode(text));columnList.appendChild(label);if(!input.checked)setColumn(index,false); });
            var groupCounts={}; table.querySelectorAll('input[type="checkbox"][name]').forEach(function(input){groupCounts[input.name]=(groupCounts[input.name]||0)+1;}); var groupName=Object.keys(groupCounts).sort(function(a,b){return groupCounts[b]-groupCounts[a];})[0];
            if(groupName&&groupCounts[groupName]>1){var boxes=Array.prototype.slice.call(table.querySelectorAll('input[type="checkbox"][name="'+CSS.escape(groupName)+'"]'));var selection=document.createElement('label');selection.className='eclipse-selection-tool';var all=document.createElement('input');all.type='checkbox';var counter=document.createElement('span');function update(){var count=boxes.filter(function(box){return box.checked;}).length;counter.textContent=count+uiText('selected_count');all.checked=count===boxes.length;all.indeterminate=count>0&&count<boxes.length;}all.addEventListener('change',function(){boxes.forEach(function(box){box.checked=all.checked;box.dispatchEvent(new Event('change',{bubbles:true}));});update();});boxes.forEach(function(box){box.addEventListener('change',update);});selection.appendChild(all);selection.appendChild(counter);toolbar.appendChild(selection);update();}
            toolbar.appendChild(density); toolbar.appendChild(columns); table.setAttribute('data-density',state.density);
            var tableForm = table.closest('form');
            var filterToolbar = tableForm ? tableForm.querySelector('.eclipse-filter-tools') : null;
            if (!filterToolbar) {
                Array.prototype.forEach.call(document.querySelectorAll('.eclipse-filter-tools'), function (candidate) {
                    if (candidate.compareDocumentPosition(table) & Node.DOCUMENT_POSITION_FOLLOWING) filterToolbar = candidate;
                });
            }
            if (filterToolbar) {
                while (toolbar.firstChild) filterToolbar.appendChild(toolbar.firstChild);
            } else {
                var wrapper=table.closest('.table-wrapper')||table; wrapper.parentNode.insertBefore(toolbar,wrapper);
            }
        });
    }

    function setupAdminDashboard() {
        var root = document.querySelector('.eclipse-command-page');
        if (!root || !window.localStorage || root.getAttribute('data-eclipse-dashboard') === 'true') return;
        root.setAttribute('data-eclipse-dashboard','true');
        var lists = Array.prototype.slice.call(root.querySelectorAll('.admin-commandcontrol'));
        if (!lists.length) return;
        var storageKey = 'eclipse-admin-dashboard:v1';
        var state = { groups:{}, hidden:[] };
        try { state = Object.assign(state,JSON.parse(localStorage.getItem(storageKey) || '{}')); } catch (error) {}
        if (!state.groups || typeof state.groups !== 'object') state.groups = {};
        if (!Array.isArray(state.hidden)) state.hidden = [];
        function itemKey(item) { var link=item.querySelector('a'); return link ? (link.getAttribute('href') || link.textContent.trim()) : item.textContent.trim(); }
        function groupItems(list) { return Array.prototype.slice.call(list.children).filter(function(item){return item.tagName==='LI';}); }
        var defaultGroups={}; lists.forEach(function(list,index){defaultGroups[index]=groupItems(list).map(itemKey);});
        function saveState() { localStorage.setItem(storageKey,JSON.stringify(state)); }
        function applyState() {
            lists.forEach(function(list,index){
                var items=groupItems(list); var order=state.groups[index] || [];
                items.sort(function(a,b){var ai=order.indexOf(itemKey(a));var bi=order.indexOf(itemKey(b));if(ai<0)ai=9999;if(bi<0)bi=9999;return ai-bi;});
                items.forEach(function(item){item.hidden=state.hidden.indexOf(itemKey(item))!==-1;list.appendChild(item);});
                state.groups[index]=items.map(itemKey);
            });
        }
        var customizer=document.createElement('details'); customizer.className='eclipse-dashboard-customizer';
        var summary=document.createElement('summary'); summary.textContent=uiText('dashboard_customize'); customizer.appendChild(summary);
        var panel=document.createElement('div'); panel.className='eclipse-dashboard-panel'; customizer.appendChild(panel);
        function renderPanel(){
            panel.textContent='';
            lists.forEach(function(list,index){
                var section=document.createElement('section'); var heading=document.createElement('h3');
                var previous=list.previousElementSibling; heading.textContent=previous&&/^H[2-4]$/.test(previous.tagName)?previous.textContent.trim():uiText('dashboard_group')+(index+1); section.appendChild(heading);
                groupItems(list).forEach(function(item,itemIndex){
                    var key=itemKey(item); var link=item.querySelector('a'); var row=document.createElement('div'); row.className='eclipse-dashboard-option';
                    var label=document.createElement('label'); var checkbox=document.createElement('input'); checkbox.type='checkbox'; checkbox.checked=state.hidden.indexOf(key)===-1;
                    checkbox.addEventListener('change',function(){var position=state.hidden.indexOf(key);if(checkbox.checked&&position!==-1)state.hidden.splice(position,1);if(!checkbox.checked&&position===-1)state.hidden.push(key);saveState();applyState();});
                    label.appendChild(checkbox); label.appendChild(document.createTextNode(link?link.textContent.trim():item.textContent.trim())); row.appendChild(label);
                    var actions=document.createElement('span');
                    [['\u2191',uiText('move_earlier'),-1],['\u2193',uiText('move_later'),1]].forEach(function(definition){var button=document.createElement('button');button.type='button';button.textContent=definition[0];button.setAttribute('aria-label',definition[1]+' '+label.textContent);button.disabled=(definition[2]<0&&itemIndex===0)||(definition[2]>0&&itemIndex===groupItems(list).length-1);button.addEventListener('click',function(){var order=state.groups[index];var position=order.indexOf(key);var target=position+definition[2];if(position<0||target<0||target>=order.length)return;var swap=order[target];order[target]=key;order[position]=swap;saveState();applyState();renderPanel();});actions.appendChild(button);});
                    row.appendChild(actions); section.appendChild(row);
                }); panel.appendChild(section);
            });
            var reset=document.createElement('button');reset.type='button';reset.className='eclipse-dashboard-reset';reset.textContent=uiText('dashboard_reset');reset.addEventListener('click',function(){localStorage.removeItem(storageKey);state={groups:{},hidden:[]};Object.keys(defaultGroups).forEach(function(index){state.groups[index]=defaultGroups[index].slice();});lists.forEach(function(list){groupItems(list).forEach(function(item){item.hidden=false;});});applyState();renderPanel();});panel.appendChild(reset);
        }
        applyState(); renderPanel();
        var studioLaunch=root.querySelector('.eclipse-studio-launch');
        if(studioLaunch)studioLaunch.insertAdjacentElement('afterend',customizer);else root.insertBefore(customizer,root.firstChild);
    }
    function setupAdminCommandPalette() {
        if (!document.body.classList.contains('eclipse-admin-page') || document.querySelector('.eclipse-command-palette')) return;
        var commands=[]; var known={};
        document.querySelectorAll('.admin-commandcontrol a[href],.eclipse-studio-launch[href],#rightblocks a[href],#leftblocks a[href],#admin-menu a[href]').forEach(function(link){
            var href=link.getAttribute('href')||''; var label=(link.textContent||'').replace(/\s+/g,' ').trim();
            if (!href || !label || href.charAt(0)==='#' || /^javascript:/i.test(href)) return;
            try { var absolute=new URL(href,window.location.href); if(absolute.origin!==window.location.origin)return; href=absolute.href; } catch(error){return;}
            var key=href+'|'+label.toLowerCase(); if(known[key])return; known[key]=true; commands.push({label:label,href:href});
        });
        if (!commands.length) return;
        commands.sort(function(a,b){return a.label.localeCompare(b.label);});
        var trigger=document.createElement('button');trigger.type='button';trigger.className='eclipse-command-trigger';trigger.setAttribute('aria-haspopup','dialog');trigger.innerHTML='<span aria-hidden="true">\u2318K</span> Commands';document.body.appendChild(trigger);
        var palette=document.createElement('div');palette.className='eclipse-command-palette';palette.hidden=true;
        var backdrop=document.createElement('button');backdrop.type='button';backdrop.className='eclipse-command-backdrop';backdrop.setAttribute('aria-label','Close command palette');
        var dialog=document.createElement('section');dialog.className='eclipse-command-dialog';dialog.setAttribute('role','dialog');dialog.setAttribute('aria-modal','true');dialog.setAttribute('aria-labelledby','eclipse-command-title');
        var title=document.createElement('h2');title.id='eclipse-command-title';title.textContent='Administration commands';
        var input=document.createElement('input');input.type='search';input.id='eclipse-command-search';input.className='eclipse-command-search';input.placeholder='Search commands\u2026';input.setAttribute('aria-label','Search administration commands');input.setAttribute('autocomplete','off');
        var results=document.createElement('ul');results.className='eclipse-command-results';results.setAttribute('role','listbox');
        var help=document.createElement('p');help.className='eclipse-command-help';help.textContent=uiText('command_help');
        dialog.appendChild(title);dialog.appendChild(input);dialog.appendChild(results);dialog.appendChild(help);palette.appendChild(backdrop);palette.appendChild(dialog);document.body.appendChild(palette);
        var visible=[];var active=0;var previousFocus=null;
        function selectResult(index){active=index;Array.prototype.forEach.call(results.querySelectorAll('[role="option"]'),function(item,itemIndex){item.setAttribute('aria-selected',itemIndex===active?'true':'false');});}
        function draw(){var query=input.value.trim().toLowerCase();visible=commands.filter(function(command){return !query||command.label.toLowerCase().indexOf(query)!==-1;}).slice(0,12);active=Math.min(active,Math.max(0,visible.length-1));results.textContent='';visible.forEach(function(command,index){var item=document.createElement('li');item.setAttribute('role','option');item.setAttribute('aria-selected',index===active?'true':'false');var link=document.createElement('a');link.href=command.href;link.textContent=command.label;link.addEventListener('mouseenter',function(){selectResult(index);});item.appendChild(link);results.appendChild(item);});if(!visible.length){var empty=document.createElement('li');empty.className='eclipse-command-empty';empty.textContent=uiText('no_matching_command');results.appendChild(empty);}}
        function openPalette(){previousFocus=document.activeElement;palette.hidden=false;document.body.classList.add('eclipse-command-open');input.value='';active=0;draw();window.setTimeout(function(){input.focus();},0);}
        function closePalette(){palette.hidden=true;document.body.classList.remove('eclipse-command-open');if(previousFocus&&previousFocus.focus)previousFocus.focus();}
        trigger.addEventListener('click',openPalette);backdrop.addEventListener('click',closePalette);input.addEventListener('input',function(){active=0;draw();});
        input.addEventListener('keydown',function(event){if(event.key==='ArrowDown'){event.preventDefault();selectResult(Math.min(active+1,visible.length-1));}else if(event.key==='ArrowUp'){event.preventDefault();selectResult(Math.max(active-1,0));}else if(event.key==='Enter'&&visible[active]){event.preventDefault();window.location.href=visible[active].href;}else if(event.key==='Escape'){event.preventDefault();closePalette();}});
        palette.addEventListener('keydown',function(event){if(event.key!=='Tab')return;var focusable=Array.prototype.slice.call(dialog.querySelectorAll('input,a[href],button:not([disabled])'));if(!focusable.length)return;var first=focusable[0];var last=focusable[focusable.length-1];if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}});
        document.addEventListener('keydown',function(event){if((event.ctrlKey||event.metaKey)&&event.key.toLowerCase()==='k'){event.preventDefault();if(palette.hidden)openPalette();else closePalette();}else if(event.key==='Escape'&&!palette.hidden){closePalette();}});
    }
    function setupAdminTools() {
        if (!document.body.classList.contains('eclipse-admin-page') || !document.body.classList.contains('admin-ui-mode-modern')) return;
        setupAdminDashboard(); setupAdminCommandPalette(); setupAdminLists();
    }
    if (document.documentElement.getAttribute('data-eclipse-admin-ready') === 'true') setupAdminTools();
    else document.addEventListener('eclipse:admin-ready', setupAdminTools, { once: true });
}());
