(function () {
    'use strict';

    var THEME_KEY = 'easm-theme';
    var root = document.documentElement;

    function storedTheme() {
        try {
            return localStorage.getItem(THEME_KEY);
        } catch (e) {
            return null;
        }
    }

    function systemTheme() {
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    function applyTheme(theme) {
        root.setAttribute('data-theme', theme);

        document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
            var dark = theme === 'dark';
            button.setAttribute('aria-pressed', dark ? 'true' : 'false');
            button.textContent = dark ? 'Light mode' : 'Dark mode';
        });
    }

    function initTheme() {
        applyTheme(storedTheme() || systemTheme());

        document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                try {
                    localStorage.setItem(THEME_KEY, next);
                } catch (e) {
                    // Private mode: the toggle still works for this page.
                }
                applyTheme(next);
            });
        });

        if (window.matchMedia) {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
                if (!storedTheme()) {
                    applyTheme(systemTheme());
                }
            });
        }
    }

    function initNavDrawer() {
        var body = document.body;
        var toggles = document.querySelectorAll('[data-nav-toggle]');

        function setOpen(open) {
            body.classList.toggle('nav-open', open);
            toggles.forEach(function (toggle) {
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }

        toggles.forEach(function (toggle) {
            toggle.addEventListener('click', function () {
                setOpen(!body.classList.contains('nav-open'));
            });
        });

        document.querySelectorAll('[data-nav-close]').forEach(function (el) {
            el.addEventListener('click', function () {
                setOpen(false);
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && body.classList.contains('nav-open')) {
                setOpen(false);
                if (toggles[0]) {
                    toggles[0].focus();
                }
            }
        });
    }

    function initMegaMenus() {
        var items = Array.prototype.slice.call(document.querySelectorAll('[data-mega-item]'));
        if (!items.length) {
            return;
        }

        function closeAll(except) {
            items.forEach(function (item) {
                if (item === except) {
                    return;
                }
                var trigger = item.querySelector('[data-mega-trigger]');
                var panel = item.querySelector('[data-mega-panel]');
                item.classList.remove('is-open');
                if (trigger) {
                    trigger.setAttribute('aria-expanded', 'false');
                }
                if (panel) {
                    panel.hidden = true;
                }
            });
        }

        function openItem(item) {
            closeAll(item);
            var trigger = item.querySelector('[data-mega-trigger]');
            var panel = item.querySelector('[data-mega-panel]');
            item.classList.add('is-open');
            if (trigger) {
                trigger.setAttribute('aria-expanded', 'true');
            }
            if (panel) {
                panel.hidden = false;
                var first = panel.querySelector('[data-mega-option]');
                if (first) {
                    first.focus();
                }
            }
        }

        function optionsIn(item) {
            return Array.prototype.slice.call(item.querySelectorAll('[data-mega-option]'));
        }

        items.forEach(function (item, index) {
            var trigger = item.querySelector('[data-mega-trigger]');
            var panel = item.querySelector('[data-mega-panel]');
            if (!trigger || !panel) {
                return;
            }

            trigger.addEventListener('click', function () {
                if (item.classList.contains('is-open')) {
                    closeAll();
                    trigger.focus();
                } else {
                    openItem(item);
                }
            });

            trigger.addEventListener('keydown', function (event) {
                if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openItem(item);
                } else if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    var next = items[(index + 1) % items.length].querySelector('[data-mega-trigger]');
                    if (next) {
                        closeAll();
                        next.focus();
                    }
                } else if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    var prev = items[(index - 1 + items.length) % items.length].querySelector('[data-mega-trigger]');
                    if (prev) {
                        closeAll();
                        prev.focus();
                    }
                } else if (event.key === 'Escape') {
                    closeAll();
                }
            });

            panel.addEventListener('keydown', function (event) {
                var opts = optionsIn(item);
                var current = opts.indexOf(document.activeElement);

                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeAll();
                    trigger.focus();
                } else if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    if (opts.length) {
                        opts[(current + 1) % opts.length].focus();
                    }
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    if (opts.length) {
                        opts[(current - 1 + opts.length) % opts.length].focus();
                    }
                } else if (event.key === 'Home') {
                    event.preventDefault();
                    if (opts[0]) {
                        opts[0].focus();
                    }
                } else if (event.key === 'End') {
                    event.preventDefault();
                    if (opts.length) {
                        opts[opts.length - 1].focus();
                    }
                }
            });
        });

        document.addEventListener('click', function (event) {
            if (!event.target.closest('[data-mega-item]')) {
                closeAll();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.altKey && event.shiftKey && !event.ctrlKey && !event.metaKey && !isTypingTarget(event.target)) {
                var key = String(event.key || '').toUpperCase();
                var map = {
                    F: 'animals.index',
                    N: 'animals.create',
                    V: 'animals.shelter',
                    O: 'observations.bulk',
                    D: 'diary.index',
                    P: 'people.index',
                    C: 'compliance.cites.index'
                };
                var route = map[key];
                if (!route) {
                    return;
                }
                var link = document.querySelector('[data-mega-option][href]') && Array.prototype.find.call(
                    document.querySelectorAll('[data-mega-option]'),
                    function (el) {
                        return (el.getAttribute('data-shortcut') || '').toUpperCase().endsWith('+' + key);
                    }
                );
                if (link && link.href) {
                    event.preventDefault();
                    window.location.href = link.href;
                }
            }
        });
    }

    function isTypingTarget(el) {
        if (!el) {
            return false;
        }
        var tag = el.tagName;
        return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || el.isContentEditable;
    }

    function initPalette() {
        var dialog = document.querySelector('[data-palette]');
        if (!dialog || typeof dialog.showModal !== 'function') {
            return;
        }

        var form = dialog.querySelector('[data-palette-form]');
        var input = dialog.querySelector('[data-palette-input]');
        var results = dialog.querySelector('[data-palette-results]');
        var status = dialog.querySelector('[data-palette-status]');
        var searchUrl = dialog.getAttribute('data-search-url');
        var minLength = 2;
        var options = [];
        var optionUrls = [];
        var activeIndex = -1;
        var timer = null;
        var controller = null;
        var returnFocus = null;
        var isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);

        if (isMac) {
            document.querySelectorAll('.palette-hint kbd:first-child').forEach(function (kbd) {
                kbd.textContent = '⌘';
            });
        }

        function setStatus(text) {
            status.textContent = text;
        }

        function setActive(index) {
            options.forEach(function (option, i) {
                var selected = i === index;
                option.setAttribute('aria-selected', selected ? 'true' : 'false');
                option.classList.toggle('is-active', selected);
            });
            activeIndex = index;
            if (index >= 0 && options[index]) {
                input.setAttribute('aria-activedescendant', options[index].id);
                options[index].scrollIntoView({ block: 'nearest' });
            } else {
                input.setAttribute('aria-activedescendant', '');
            }
        }

        function navigateTo(url) {
            var target = new URL(url, window.location.href);
            if (target.origin === window.location.origin) {
                window.location.assign(target.pathname + target.search);
            }
        }

        function render(groups) {
            results.textContent = '';
            options = [];
            optionUrls = [];

            groups.forEach(function (group) {
                var wrapper = document.createElement('div');
                wrapper.setAttribute('role', 'group');
                wrapper.className = 'palette-group';
                var heading = document.createElement('div');
                heading.className = 'palette-group-label';
                heading.id = 'palette-group-' + group.key;
                heading.setAttribute('role', 'presentation');
                heading.textContent = group.label;
                wrapper.setAttribute('aria-labelledby', heading.id);
                wrapper.appendChild(heading);

                group.items.forEach(function (item) {
                    var option = document.createElement('div');
                    option.id = 'palette-option-' + options.length;
                    option.className = 'palette-option';
                    option.setAttribute('role', 'option');
                    option.setAttribute('aria-selected', 'false');

                    var title = document.createElement('span');
                    title.className = 'palette-option-title';
                    title.textContent = item.title;
                    option.appendChild(title);

                    if (item.subtitle) {
                        var subtitle = document.createElement('span');
                        subtitle.className = 'palette-option-subtitle';
                        subtitle.textContent = item.subtitle;
                        option.appendChild(subtitle);
                    }

                    option.addEventListener('mousedown', function (event) {
                        event.preventDefault();
                        navigateTo(item.url);
                    });

                    wrapper.appendChild(option);
                    options.push(option);
                    optionUrls.push(item.url);
                });

                results.appendChild(wrapper);
            });

            input.setAttribute('aria-expanded', options.length > 0 ? 'true' : 'false');
            setActive(options.length > 0 ? 0 : -1);
        }

        function runSearch() {
            var q = input.value.trim();

            if (controller) {
                controller.abort();
            }

            if (q.length < minLength) {
                render([]);
                setStatus('Type at least ' + minLength + ' characters.');
                return;
            }

            controller = new AbortController();
            setStatus('Searching…');

            fetch(searchUrl + '?q=' + encodeURIComponent(q), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: controller.signal,
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Search failed');
                    }
                    return response.json();
                })
                .then(function (data) {
                    render(data.groups || []);
                    setStatus(options.length === 0
                        ? 'No matches. Press Enter for the full results page.'
                        : options.length + (options.length === 1 ? ' result' : ' results') + '.');
                })
                .catch(function (error) {
                    if (error.name !== 'AbortError') {
                        render([]);
                        setStatus('Search is unavailable. Press Enter for the full results page.');
                    }
                });
        }

        function open() {
            if (dialog.open) {
                input.focus();
                input.select();
                return;
            }
            returnFocus = document.activeElement;
            dialog.showModal();
            input.focus();
            input.select();
            if (input.value.trim().length >= minLength) {
                runSearch();
            }
        }

        function close() {
            if (dialog.open) {
                dialog.close();
            }
        }

        dialog.addEventListener('close', function () {
            if (controller) {
                controller.abort();
            }
            if (returnFocus && typeof returnFocus.focus === 'function') {
                returnFocus.focus();
            }
            returnFocus = null;
        });

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                close();
            }
        });

        input.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(runSearch, 150);
        });

        input.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                event.preventDefault();
                close();
            } else if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (options.length > 0) {
                    setActive((activeIndex + 1) % options.length);
                }
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                if (options.length > 0) {
                    setActive((activeIndex - 1 + options.length) % options.length);
                }
            } else if (event.key === 'Home' && options.length > 0) {
                event.preventDefault();
                setActive(0);
            } else if (event.key === 'End' && options.length > 0) {
                event.preventDefault();
                setActive(options.length - 1);
            } else if (event.key === 'Enter') {
                event.preventDefault();
                if (activeIndex >= 0 && optionUrls[activeIndex]) {
                    navigateTo(optionUrls[activeIndex]);
                } else if (input.value.trim() !== '') {
                    form.requestSubmit();
                }
            }
        });

        form.addEventListener('submit', function (event) {
            if (input.value.trim() === '') {
                event.preventDefault();
            }
        });

        document.querySelectorAll('[data-palette-open]').forEach(function (button) {
            button.addEventListener('click', open);
        });

        document.addEventListener('keydown', function (event) {
            if ((event.ctrlKey || event.metaKey) && !event.altKey && (event.key === 'k' || event.key === 'K')) {
                event.preventDefault();
                if (dialog.open) {
                    close();
                } else {
                    open();
                }
                return;
            }

            if (event.key === '/' && !dialog.open && !isTypingTarget(event.target)) {
                var topbar = document.querySelector('[data-search-input]');
                if (topbar) {
                    event.preventDefault();
                    topbar.focus();
                }
            }
        });
    }

    function serializeForm(form) {
        var parts = [];
        new FormData(form).forEach(function (value, key) {
            if (key === '_token' || key === '_method') {
                return;
            }
            parts.push(key + '=' + (value instanceof File ? value.name : value));
        });
        return parts.join('&');
    }

    function initDirtyGuard() {
        var forms = document.querySelectorAll('form[data-dirty-guard]');
        if (forms.length === 0) {
            return;
        }

        var dirtyForms = new Set();
        var allowLeave = false;

        forms.forEach(function (form) {
            var initial = serializeForm(form);
            var status = form.querySelector('[data-dirty-status]');

            function check() {
                var dirty = serializeForm(form) !== initial;
                if (dirty) {
                    dirtyForms.add(form);
                } else {
                    dirtyForms.delete(form);
                }
                form.classList.toggle('is-dirty', dirty);
                if (status) {
                    status.textContent = dirty ? 'Unsaved changes' : 'No unsaved changes';
                }
            }

            form.addEventListener('input', check);
            form.addEventListener('change', check);
            form.addEventListener('submit', function () {
                allowLeave = true;
            });
        });

        window.addEventListener('beforeunload', function (event) {
            if (!allowLeave && dirtyForms.size > 0) {
                event.preventDefault();
                event.returnValue = '';
            }
        });

        document.addEventListener('click', function (event) {
            if (allowLeave || dirtyForms.size === 0 || event.defaultPrevented) {
                return;
            }
            if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
                return;
            }

            var link = event.target.closest('a[href]');
            if (!link || link.target === '_blank' || link.hasAttribute('download')) {
                return;
            }

            var target = new URL(link.href, window.location.href);
            if (target.origin !== window.location.origin) {
                return;
            }
            if (target.pathname === window.location.pathname && target.search === window.location.search && target.hash) {
                return;
            }

            if (window.confirm('You have unsaved changes. Leave this page without saving?')) {
                allowLeave = true;
            } else {
                event.preventDefault();
            }
        });
    }

    /* Service workers need HTTPS (or localhost); plain-HTTP installs simply skip it. */
    function initServiceWorker() {
        var url = document.body.getAttribute('data-sw-url');
        if (!url || !('serviceWorker' in navigator) || !window.isSecureContext) {
            return;
        }
        navigator.serviceWorker.register(url).catch(function () {});
    }

    /* Signed-out phones should not keep copies of care pages. Queued writes stay. */
    function initLogout() {
        document.querySelectorAll('form[data-logout]').forEach(function (form) {
            form.addEventListener('submit', function () {
                if (window.caches) {
                    window.caches.delete('easm-pages');
                }
            });
        });
    }

    function initPrintButtons() {
        document.querySelectorAll('[data-print]').forEach(function (button) {
            button.addEventListener('click', function () {
                window.print();
            });
        });
    }

    function isSafeEnclosureJumpUrl(raw) {
        if (!raw) {
            return false;
        }
        try {
            var url = new URL(raw, window.location.origin);
            if (url.origin !== window.location.origin) {
                return false;
            }
            // Mobile enclosure pages only (matches data-allowed-prefix on the scan page).
            return url.pathname.indexOf('/m/') === 0;
        } catch (e) {
            return false;
        }
    }

    function initEnclosureJump() {
        document.querySelectorAll('[data-enclosure-select]').forEach(function (select) {
            select.addEventListener('change', function () {
                if (isSafeEnclosureJumpUrl(select.value)) {
                    window.location.assign(select.value);
                }
            });
        });
    }

    /* New DWA licence: suggest the same calendar date N years after issue; 29 Feb falls back to 28 Feb. */
    function initDwaExpiryDefault() {
        var issued = document.querySelector('[data-dwa-issued]');
        var expiry = document.querySelector('[data-dwa-expiry]');
        if (!issued || !expiry) {
            return;
        }
        var years = parseInt(expiry.getAttribute('data-term-years'), 10) || 2;
        var suggested = '';

        issued.addEventListener('change', function () {
            var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(issued.value);
            if (!match || (expiry.value !== '' && expiry.value !== suggested)) {
                return;
            }
            var year = parseInt(match[1], 10) + years;
            var day = match[3];
            var leap = (year % 4 === 0 && year % 100 !== 0) || year % 400 === 0;
            if (match[2] === '02' && day === '29' && !leap) {
                day = '28';
            }
            suggested = year + '-' + match[2] + '-' + day;
            expiry.value = suggested;
            expiry.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }

    function initSpeciesPicker() {
        var select = document.querySelector('[data-species-picker]');
        if (!select) {
            return;
        }
        var filter = document.getElementById('species_filter');
        var otherWrap = document.getElementById('species_other_wrap');
        var otherInput = document.getElementById('species_other');
        var guidance = document.getElementById('species_guidance');
        var annexSelect = document.querySelector('[data-annex-select]');
        var wildlifeFields = document.getElementById('wildlife_trade_fields');
        var splitRule = document.getElementById('split_annex_rule');
        var splitRuleText = document.getElementById('split_annex_rule_text');
        var dwaHint = document.getElementById('dwa_generation_hint');
        var dwaHintText = document.getElementById('dwa_generation_hint_text');
        var hybridInput = document.getElementById('hybrid_generation');
        var allOptions = Array.prototype.slice.call(select.options);

        function setBadge(key, value) {
            if (!guidance) {
                return;
            }
            var el = guidance.querySelector('[data-badge="' + key + '"] strong');
            if (el) {
                el.textContent = value || 'not checked';
            }
        }

        function refreshWildlifeFields(option) {
            var show = option && option.getAttribute('data-wildlife-listing') === '1';
            if (wildlifeFields) {
                wildlifeFields.hidden = !show;
            }
            if (splitRule && splitRuleText) {
                var split = option ? option.getAttribute('data-split-annex') : '';
                if (split) {
                    splitRule.hidden = false;
                    splitRuleText.textContent = split;
                } else {
                    splitRule.hidden = true;
                }
            }
        }

        function maybeDefaultAnnex(option) {
            if (!annexSelect || !option || annexSelect.dataset.userTouched === '1') {
                return;
            }
            var letter = option.getAttribute('data-default-annex');
            if (letter) {
                annexSelect.value = letter;
            }
        }

        function refreshDwaGenerationHint() {
            if (!dwaHint || !dwaHintText || !hybridInput) {
                return;
            }
            var option = select.options[select.selectedIndex];
            var species = option && option.value !== '__other__' ? option.value : '';
            var gen = (hybridInput.value || '').trim().toUpperCase();
            if (!species || species.toLowerCase().indexOf('savannah cat') === -1 || !gen) {
                dwaHint.hidden = true;
                return;
            }
            if (gen === 'F1') {
                dwaHintText.textContent = 'yes';
                dwaHint.hidden = false;
            } else if (/^F([2-9]|\d{2,})\+?$/.test(gen)) {
                dwaHintText.textContent = 'no';
                dwaHint.hidden = false;
            } else {
                dwaHint.hidden = true;
            }
        }

        function refreshGuidance() {
            var option = select.options[select.selectedIndex];
            if (!option || option.value === '' || option.value === '__other__') {
                setBadge('cites', 'not checked');
                setBadge('annex', 'not checked');
                setBadge('dwa', 'not checked');
                refreshWildlifeFields(null);
                return;
            }
            setBadge('cites', option.getAttribute('data-cites'));
            setBadge('annex', option.getAttribute('data-annex'));
            setBadge('dwa', option.getAttribute('data-dwa'));
            refreshWildlifeFields(option);
            maybeDefaultAnnex(option);
            refreshDwaGenerationHint();
        }

        function refreshOther() {
            var isOther = select.value === '__other__';
            if (otherWrap) {
                otherWrap.hidden = !isOther;
            }
            if (otherInput) {
                otherInput.required = isOther;
            }
            refreshGuidance();
        }

        select.addEventListener('change', refreshOther);

        if (annexSelect) {
            annexSelect.addEventListener('change', function () {
                annexSelect.dataset.userTouched = '1';
            });
        }

        if (hybridInput) {
            hybridInput.addEventListener('input', refreshDwaGenerationHint);
        }

        if (filter) {
            filter.addEventListener('input', function () {
                var q = filter.value.trim().toLowerCase();
                var selected = select.value;
                select.innerHTML = '';
                allOptions.forEach(function (opt) {
                    var keep = opt.value === '' ||
                        opt.value === '__other__' ||
                        q === '' ||
                        opt.text.toLowerCase().indexOf(q) !== -1;
                    if (keep) {
                        select.appendChild(opt);
                    }
                });
                if (selected) {
                    select.value = selected;
                    if (select.value !== selected) {
                        select.value = '';
                    }
                }
                refreshOther();
            });
        }

        refreshOther();
    }

    function initBreedPicker() {
        var breedSelect = document.querySelector('[data-breed-picker]');
        var speciesSelect = document.querySelector('[data-species-picker]');
        var catalogEl = document.getElementById('breed-catalog');
        var mapEl = document.getElementById('species-id-map');
        if (!breedSelect || !speciesSelect || !catalogEl || !mapEl) {
            return;
        }

        var catalog = [];
        var speciesMap = {};
        try {
            catalog = JSON.parse(catalogEl.textContent || '[]');
            speciesMap = JSON.parse(mapEl.textContent || '{}');
        } catch (e) {
            return;
        }

        function rebuildBreeds() {
            var speciesName = speciesSelect.value;
            var speciesId = speciesMap[speciesName] || null;
            var previous = breedSelect.value;
            var keep = previous;

            breedSelect.innerHTML = '';
            var blank = document.createElement('option');
            blank.value = '';
            blank.textContent = '— Not set —';
            breedSelect.appendChild(blank);

            catalog.forEach(function (row) {
                var matches = row.species_id === null || row.species_id === '' ||
                    (speciesId !== null && String(row.species_id) === String(speciesId));
                if (!matches) {
                    return;
                }
                var opt = document.createElement('option');
                opt.value = row.name;
                opt.textContent = row.name;
                opt.setAttribute('data-species-id', row.species_id === null ? '' : row.species_id);
                breedSelect.appendChild(opt);
            });

            var stillValid = Array.prototype.some.call(breedSelect.options, function (opt) {
                return opt.value === keep && keep !== '';
            });
            breedSelect.value = stillValid ? keep : '';
        }

        speciesSelect.addEventListener('change', rebuildBreeds);
    }

    document.addEventListener('DOMContentLoaded', function () {
        initTheme();
        initNavDrawer();
        initMegaMenus();
        initPalette();
        initDirtyGuard();
        initServiceWorker();
        initLogout();
        initPrintButtons();
        initEnclosureJump();
        initDwaExpiryDefault();
        initSpeciesPicker();
        initBreedPicker();
    });
})();
