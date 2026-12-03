(() => {
    const boot = document.getElementById('installer-boot');
    if (!boot) {
        return;
    }

    const config = JSON.parse(boot.textContent);
    const routes = config.routes;
    const managedDatabase = !!config.managedDatabase;
    const cloudronDatabase = !!config.cloudronDatabase;
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const flash = document.getElementById('flash');
    const panels = [...document.querySelectorAll('[data-panel]')];
    const stepItems = [...document.querySelectorAll('#step-list [data-step]')];
    const progressBar = document.getElementById('rail-progress-bar');
    const progressLabel = document.getElementById('rail-progress-label');

    const oidcEnabled = document.getElementById('oidc_enabled');
    const oidcFields = document.getElementById('oidc-fields');
    const localAdmin = document.getElementById('local-admin-fieldset');

    const order = ['requirements', 'database', 'shelter', 'signin', 'review', 'install'];
    const stepTitles = {
        requirements: 'Check host',
        database: 'Database',
        shelter: 'Shelter',
        signin: 'Sign-in and admin',
        review: 'Review',
        install: 'Install',
    };

    const state = {
        hostOk: false,
        hostSummary: 'Not checked yet',
        database: null,
        shelter: { organisation: '', timezone: 'Europe/London' },
        signin: {
            mode: 'local',
            adminName: '',
            adminEmail: '',
            passwordSaved: false,
            oidcDiscovery: '',
            oidcClientId: '',
            secretSaved: false,
            oidcAdminEmail: '',
        },
        detailsSaved: false,
    };

    function preferDark() {
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    }

    function applyTheme() {
        document.documentElement.setAttribute('data-theme', preferDark() ? 'dark' : 'light');
    }

    applyTheme();
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', applyTheme);

    function showFlash(message, kind) {
        flash.hidden = !message;
        flash.textContent = message || '';
        flash.className = 'installer-flash' + (kind === 'ok' ? ' is-ok' : kind === 'warn' ? ' is-warn' : ' is-error');
        flash.setAttribute('role', kind === 'ok' ? 'status' : 'alert');
    }

    function clearFieldErrors(scope) {
        scope.querySelectorAll('.installer-field-error').forEach((el) => {
            el.hidden = true;
            el.textContent = '';
        });
        scope.querySelectorAll('[aria-invalid="true"]').forEach((el) => el.removeAttribute('aria-invalid'));
    }

    function setFieldError(inputId, message) {
        const input = document.getElementById(inputId);
        const error = document.getElementById(inputId + '-error');
        if (input) {
            input.setAttribute('aria-invalid', 'true');
            input.focus();
        }
        if (error) {
            error.hidden = false;
            error.textContent = message;
        }
    }

    function showPanel(name) {
        panels.forEach((panel) => {
            panel.hidden = panel.getAttribute('data-panel') !== name;
        });
        const idx = order.indexOf(name);
        stepItems.forEach((item) => {
            const step = item.getAttribute('data-step');
            const stepIdx = order.indexOf(step);
            const current = step === name;
            item.classList.toggle('is-done', stepIdx < idx);
            if (current) {
                item.setAttribute('aria-current', 'step');
            } else {
                item.removeAttribute('aria-current');
            }
        });
        const pct = Math.round(((idx) / (order.length - 1)) * 100);
        if (progressBar) {
            progressBar.style.width = pct + '%';
        }
        if (progressLabel) {
            progressLabel.textContent = 'Step ' + (idx + 1) + ' of ' + order.length + ': ' + stepTitles[name];
        }
        if (name === 'review') {
            renderReview();
        }
        showFlash('', 'ok');
    }

    async function postJson(url, body) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(body || {}),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            const message = data.message
                || (data.errors && Object.values(data.errors).flat().join(' '))
                || ('Request failed (' + response.status + ')');
            const error = new Error(message);
            error.errors = data.errors || null;
            throw error;
        }
        return data;
    }

    async function getJson(url) {
        const response = await fetch(url, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(data.message || ('Request failed (' + response.status + ')'));
        }
        return data;
    }

    function statusWord(status) {
        if (status === 'pass') {
            return 'Passed';
        }
        if (status === 'warn') {
            return 'Warning';
        }
        return 'Failed';
    }

    function statusIcon(status) {
        if (status === 'pass') {
            return '✓';
        }
        if (status === 'warn') {
            return '!';
        }
        return '✕';
    }

    function groupForCheck(check) {
        const id = check.id || '';
        if (id === 'php_version' || id.indexOf('ext_') === 0) {
            return 'php';
        }
        return 'server';
    }

    function renderChecks(report) {
        const body = document.getElementById('requirements-body');
        const next = document.getElementById('btn-requirements-next');
        const summary = document.getElementById('requirements-summary');

        if (report.locked) {
            summary.className = 'installer-flash is-error';
            summary.hidden = false;
            summary.textContent = 'This shelter is already installed. The installer is locked.';
            body.innerHTML = '';
            next.disabled = true;
            state.hostOk = false;
            state.hostSummary = 'Already installed';
            return;
        }

        const checks = report.checks || [];
        const failed = checks.filter((c) => c.status === 'fail').length;
        const warned = checks.filter((c) => c.status === 'warn').length;
        if (failed) {
            summary.className = 'installer-flash is-error';
            summary.textContent = failed + ' check' + (failed === 1 ? '' : 's') + ' failed. Fix them before continuing.';
        } else if (warned) {
            summary.className = 'installer-flash is-warn';
            summary.textContent = 'Host is ready with ' + warned + ' warning' + (warned === 1 ? '' : 's') + '. You can continue.';
        } else {
            summary.className = 'installer-flash is-ok';
            summary.textContent = 'Host looks ready.';
        }
        summary.hidden = false;
        state.hostOk = !!report.ok;
        state.hostSummary = summary.textContent;

        const groups = {
            php: { title: 'PHP and extensions', items: [] },
            server: { title: 'Folders and server', items: [] },
        };
        checks.forEach((check) => {
            groups[groupForCheck(check)].items.push(check);
        });

        body.innerHTML = Object.keys(groups).map((key) => {
            const group = groups[key];
            if (!group.items.length) {
                return '';
            }
            const rows = group.items.map((check) => {
                const word = statusWord(check.status);
                const cls = check.status === 'pass' ? 'is-pass' : check.status === 'warn' ? 'is-warn' : 'is-fail';
                const fix = check.fix
                    ? '<p class="installer-check-fix">How to fix: ' + escapeHtml(check.fix) + '</p>'
                    : '';
                return (
                    '<li class="installer-check-row">'
                    + '<span class="installer-check-status ' + cls + '" aria-label="' + word + '">'
                    + '<span aria-hidden="true">' + statusIcon(check.status) + '</span> ' + word
                    + '</span>'
                    + '<div class="installer-check-body">'
                    + '<strong>' + escapeHtml(check.label || check.id) + '</strong>'
                    + '<div>' + escapeHtml(check.detail || '') + '</div>'
                    + fix
                    + '</div></li>'
                );
            }).join('');
            return (
                '<section class="installer-check-group">'
                + '<h3>' + group.title + '</h3>'
                + '<ul class="installer-check-list">' + rows + '</ul>'
                + '</section>'
            );
        }).join('');

        next.disabled = !report.ok;
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    async function loadRequirements() {
        const body = document.getElementById('requirements-body');
        const next = document.getElementById('btn-requirements-next');
        body.innerHTML = '<p class="installer-hint">Checking…</p>';
        next.disabled = true;
        try {
            const report = await getJson(routes.requirements);
            renderChecks(report);
        } catch (error) {
            document.getElementById('requirements-summary').hidden = true;
            body.innerHTML = '<div class="installer-flash is-error" role="alert">' + escapeHtml(error.message) + '</div>';
            next.disabled = true;
        }
    }

    function databasePayload() {
        if (managedDatabase) {
            return {};
        }
        const payload = {
            db_host: document.getElementById('db_host')?.value || '',
            db_port: document.getElementById('db_port')?.value || '',
            db_database: document.getElementById('db_database')?.value || '',
            db_username: document.getElementById('db_username')?.value || '',
            db_password: document.getElementById('db_password')?.value || '',
        };
        if (cloudronDatabase) {
            const selected = document.querySelector('input[name="db_source"]:checked');
            payload.db_source = selected ? selected.value : 'cloudron';
        }
        return payload;
    }

    function syncOidcUi() {
        if (!oidcEnabled || !oidcFields || !localAdmin) {
            return;
        }
        const on = oidcEnabled.checked;
        oidcFields.hidden = !on;
        localAdmin.hidden = on;
        ['admin_name', 'admin_email', 'admin_password', 'admin_password_confirmation'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) {
                el.required = !on;
            }
        });
        const adminEmail = document.getElementById('oidc_admin_email');
        if (adminEmail) {
            adminEmail.required = on;
        }
    }

    function detailsPayload() {
        const payload = {
            organisation: document.getElementById('organisation').value,
            timezone: document.getElementById('timezone').value,
            admin_name: document.getElementById('admin_name')?.value || '',
            admin_email: document.getElementById('admin_email')?.value || '',
            admin_password: document.getElementById('admin_password')?.value || '',
            admin_password_confirmation: document.getElementById('admin_password_confirmation')?.value || '',
            oidc_enabled: !!(oidcEnabled && oidcEnabled.checked),
        };
        if (payload.oidc_enabled) {
            payload.oidc_discovery_url = document.getElementById('oidc_discovery_url')?.value || '';
            payload.oidc_client_id = document.getElementById('oidc_client_id')?.value || '';
            payload.oidc_client_secret = document.getElementById('oidc_client_secret')?.value || '';
            payload.oidc_admin_email = document.getElementById('oidc_admin_email')?.value || '';
        }
        return payload;
    }

    function passwordStrength(value) {
        if (!value) {
            return 'Enter a password of at least 8 characters.';
        }
        if (value.length < 8) {
            return 'Too short — use at least 8 characters.';
        }
        let score = 0;
        if (/[A-Z]/.test(value)) score += 1;
        if (/[a-z]/.test(value)) score += 1;
        if (/[0-9]/.test(value)) score += 1;
        if (/[^A-Za-z0-9]/.test(value)) score += 1;
        if (score >= 3) {
            return 'Strong password.';
        }
        if (score === 2) {
            return 'Fair password — add a number or symbol if you can.';
        }
        return 'Weak password — mix letters, numbers and symbols.';
    }

    function renderReview() {
        const hostEl = document.getElementById('review-host');
        const dbEl = document.getElementById('review-database');
        const shelterEl = document.getElementById('review-shelter');
        const signinEl = document.getElementById('review-signin');

        hostEl.innerHTML = '<dt>Status</dt><dd>' + escapeHtml(state.hostSummary) + '</dd>';

        if (managedDatabase) {
            dbEl.innerHTML = '<dt>Source</dt><dd>Managed by the host</dd>';
        } else if (state.database) {
            const sourceLabel = state.database.source === 'cloudron'
                ? 'Cloudron database'
                : 'Custom database';
            dbEl.innerHTML = (
                '<dt>Source</dt><dd>' + escapeHtml(sourceLabel) + '</dd>'
                + (state.database.source === 'custom'
                    ? ('<dt>Host</dt><dd>' + escapeHtml(state.database.host) + '</dd>'
                        + '<dt>Database</dt><dd>' + escapeHtml(state.database.database) + '</dd>'
                        + '<dt>Username</dt><dd>' + escapeHtml(state.database.username) + '</dd>'
                        + '<dt>Password</dt><dd>Saved, hidden</dd>')
                    : '<dt>Password</dt><dd>Saved, hidden</dd>')
            );
        } else {
            dbEl.innerHTML = '<dt>Status</dt><dd>Not set</dd>';
        }

        shelterEl.innerHTML = (
            '<dt>Shelter name</dt><dd>' + escapeHtml(state.shelter.organisation || '—') + '</dd>'
            + '<dt>Timezone</dt><dd>' + escapeHtml(state.shelter.timezone || '—') + '</dd>'
        );

        if (state.signin.mode === 'oidc') {
            signinEl.innerHTML = (
                '<dt>Sign-in</dt><dd>Cloudron sign-in</dd>'
                + '<dt>Discovery</dt><dd>' + escapeHtml(state.signin.oidcDiscovery || '—') + '</dd>'
                + '<dt>Client ID</dt><dd>' + escapeHtml(state.signin.oidcClientId || '—') + '</dd>'
                + '<dt>Client secret</dt><dd>' + (state.signin.secretSaved ? 'Saved, hidden' : '—') + '</dd>'
                + '<dt>First admin email</dt><dd>' + escapeHtml(state.signin.oidcAdminEmail || '—') + '</dd>'
            );
        } else {
            signinEl.innerHTML = (
                '<dt>Sign-in</dt><dd>Local first admin</dd>'
                + '<dt>Name</dt><dd>' + escapeHtml(state.signin.adminName || '—') + '</dd>'
                + '<dt>Email</dt><dd>' + escapeHtml(state.signin.adminEmail || '—') + '</dd>'
                + '<dt>Password</dt><dd>' + (state.signin.passwordSaved ? 'Saved, hidden' : '—') + '</dd>'
            );
        }
    }

    function wireShowPassword(inputId, toggleId) {
        const input = document.getElementById(inputId);
        const toggle = document.getElementById(toggleId);
        if (!input || !toggle) {
            return;
        }
        toggle.addEventListener('click', () => {
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            toggle.textContent = showing ? 'Show' : 'Hide';
            toggle.setAttribute('aria-pressed', showing ? 'false' : 'true');
        });
    }

    wireShowPassword('db_password', 'btn-db-show-password');
    wireShowPassword('admin_password', 'btn-admin-show-password');
    wireShowPassword('oidc_client_secret', 'btn-oidc-show-secret');

    document.getElementById('admin_password')?.addEventListener('input', (event) => {
        const hint = document.getElementById('admin-password-strength');
        if (hint) {
            hint.textContent = passwordStrength(event.target.value);
        }
    });

    oidcEnabled?.addEventListener('change', syncOidcUi);
    syncOidcUi();

    document.getElementById('btn-oidc-copy')?.addEventListener('click', async () => {
        const input = document.getElementById('oidc_callback');
        const status = document.getElementById('oidc-copy-status');
        try {
            await navigator.clipboard.writeText(input.value);
            if (status) {
                status.textContent = 'Copied';
            }
            showFlash('Callback URL copied.', 'ok');
        } catch (error) {
            input.select();
            if (status) {
                status.textContent = 'Copy failed — select the URL and copy it manually.';
            }
            showFlash('Select the callback URL and copy it manually.', 'error');
        }
    });

    document.getElementById('btn-oidc-check')?.addEventListener('click', async () => {
        const status = document.getElementById('oidc-discovery-status');
        status.className = 'installer-flash';
        status.hidden = false;
        try {
            const result = await postJson(routes.oidcDiscovery, {
                discovery_url: document.getElementById('oidc_discovery_url').value,
            });
            status.className = 'installer-flash is-ok';
            status.textContent = 'Cloudron found. ' + (result.message || '') + (result.issuer ? (' Issuer: ' + result.issuer) : '');
            showFlash('Cloudron found.', 'ok');
        } catch (error) {
            status.className = 'installer-flash is-error';
            status.textContent = error.message;
            showFlash(error.message, 'error');
        }
    });

    document.querySelectorAll('input[name="db_source"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            const custom = document.getElementById('custom-database');
            if (!custom) {
                return;
            }
            const selected = document.querySelector('input[name="db_source"]:checked');
            custom.hidden = selected && selected.value === 'cloudron';
        });
    });
    const initialSource = document.querySelector('input[name="db_source"]:checked');
    const customBox = document.getElementById('custom-database');
    if (customBox && initialSource) {
        customBox.hidden = initialSource.value === 'cloudron';
    }

    document.getElementById('btn-requirements-next').addEventListener('click', () => showPanel('database'));
    document.getElementById('btn-requirements-rerun').addEventListener('click', () => loadRequirements());

    document.getElementById('btn-database-back').addEventListener('click', () => showPanel('requirements'));
    document.getElementById('btn-database-next').addEventListener('click', async () => {
        const panel = document.querySelector('[data-panel="database"]');
        clearFieldErrors(panel);
        const callout = document.getElementById('database-callout');
        try {
            const payload = databasePayload();
            const result = await postJson(routes.database, payload);
            callout.hidden = false;
            callout.className = 'installer-flash is-ok';
            callout.textContent = 'Connected. ' + (result.message || '');
            state.database = {
                source: payload.db_source || (managedDatabase ? 'managed' : 'custom'),
                host: payload.db_host || '',
                database: payload.db_database || '',
                username: payload.db_username || '',
            };
            showFlash(result.message || 'Database OK.', 'ok');
            showPanel('shelter');
        } catch (error) {
            callout.hidden = false;
            callout.className = 'installer-flash is-error';
            callout.textContent = 'Could not connect. ' + error.message;
            if (error.errors) {
                Object.keys(error.errors).forEach((field) => {
                    setFieldError(field === 'db_password' ? 'db_password' : field, error.errors[field][0]);
                });
            }
            showFlash(error.message, 'error');
        }
    });

    document.getElementById('btn-shelter-back').addEventListener('click', () => showPanel('database'));
    document.getElementById('btn-shelter-next').addEventListener('click', () => {
        const panel = document.querySelector('[data-panel="shelter"]');
        clearFieldErrors(panel);
        const organisation = document.getElementById('organisation');
        if (!organisation.value.trim()) {
            setFieldError('organisation', 'Enter the shelter name.');
            showFlash('Enter the shelter name.', 'error');
            return;
        }
        state.shelter.organisation = organisation.value.trim();
        state.shelter.timezone = document.getElementById('timezone').value;
        showPanel('signin');
    });

    document.getElementById('btn-signin-back').addEventListener('click', () => showPanel('shelter'));
    document.getElementById('btn-signin-next').addEventListener('click', async () => {
        const panel = document.querySelector('[data-panel="signin"]');
        clearFieldErrors(panel);
        const usingOidc = !!(oidcEnabled && oidcEnabled.checked);

        if (!usingOidc) {
            const name = document.getElementById('admin_name');
            const email = document.getElementById('admin_email');
            const password = document.getElementById('admin_password');
            const confirm = document.getElementById('admin_password_confirmation');
            if (!name.value.trim()) {
                setFieldError('admin_name', 'Enter the administrator name.');
                return;
            }
            if (!email.value.trim()) {
                setFieldError('admin_email', 'Enter the administrator email.');
                return;
            }
            if (!password.value || password.value.length < 8) {
                setFieldError('admin_password', 'Enter a password of at least 8 characters.');
                return;
            }
            if (password.value !== confirm.value) {
                setFieldError('admin_password_confirmation', 'The password confirmation does not match.');
                return;
            }
        } else {
            const adminEmail = document.getElementById('oidc_admin_email');
            if (!adminEmail.value.trim()) {
                setFieldError('oidc_admin_email', 'Enter the first administrator email.');
                return;
            }
        }

        try {
            const payload = detailsPayload();
            const result = await postJson(routes.details, payload);
            state.detailsSaved = true;
            state.signin.mode = usingOidc ? 'oidc' : 'local';
            state.signin.adminName = payload.admin_name || '';
            state.signin.adminEmail = payload.admin_email || '';
            state.signin.passwordSaved = !usingOidc && !!payload.admin_password;
            state.signin.oidcDiscovery = payload.oidc_discovery_url || '';
            state.signin.oidcClientId = payload.oidc_client_id || '';
            state.signin.secretSaved = usingOidc && !!payload.oidc_client_secret;
            state.signin.oidcAdminEmail = payload.oidc_admin_email || '';
            // Never keep secrets in the DOM summary beyond "Saved, hidden".
            showFlash(result.message || 'Details saved.', 'ok');
            showPanel('review');
        } catch (error) {
            if (error.errors) {
                Object.keys(error.errors).forEach((field) => {
                    const idMap = {
                        organisation: 'organisation',
                        timezone: 'timezone',
                        admin_name: 'admin_name',
                        admin_email: 'admin_email',
                        admin_password: 'admin_password',
                        admin_password_confirmation: 'admin_password_confirmation',
                        oidc_admin_email: 'oidc_admin_email',
                        oidc_client_id: 'oidc_client_id',
                        oidc_client_secret: 'oidc_client_secret',
                        oidc_discovery_url: 'oidc_discovery_url',
                    };
                    const id = idMap[field];
                    if (id) {
                        setFieldError(id, error.errors[field][0]);
                    }
                });
            }
            showFlash(error.message, 'error');
        }
    });

    document.querySelectorAll('[data-review-change]').forEach((btn) => {
        btn.addEventListener('click', () => {
            showPanel(btn.getAttribute('data-review-change'));
        });
    });

    document.getElementById('btn-review-back').addEventListener('click', () => showPanel('signin'));
    document.getElementById('btn-install-start').addEventListener('click', () => {
        showPanel('install');
        runInstall();
    });

    async function runInstall() {
        const meter = document.getElementById('install-meter-bar');
        const live = document.getElementById('install-live');
        const tasks = {
            migrate: document.getElementById('task-migrate'),
            finish: document.getElementById('task-finish'),
        };
        const retry = document.getElementById('btn-install-retry');
        const success = document.getElementById('install-success');
        const progressBlock = document.getElementById('install-progress-block');

        retry.hidden = true;
        success.hidden = true;
        progressBlock.hidden = false;
        tasks.migrate.className = 'is-current';
        tasks.finish.className = '';
        live.textContent = 'Starting migrations…';

        try {
            let done = false;
            let guard = 0;
            let ran = 0;
            let pending = 1;
            while (!done && guard < 500) {
                guard += 1;
                const result = await postJson(routes.migrate, {});
                done = !!result.done;
                ran = result.ran || ran;
                pending = result.pending || 0;
                const total = ran + pending;
                const pct = total > 0 ? Math.round((ran / total) * 100) : (done ? 100 : 0);
                meter.style.width = pct + '%';
                meter.parentElement.setAttribute('aria-valuenow', String(pct));
                live.textContent = done
                    ? 'Migrations complete.'
                    : ('Ran ' + ran + ' migration' + (ran === 1 ? '' : 's') + '; ' + pending + ' remaining.');
            }
            if (!done) {
                throw new Error('Migration stopped before finishing. Try again.');
            }

            tasks.migrate.className = 'is-done';
            tasks.finish.className = 'is-current';
            live.textContent = 'Finishing install…';
            meter.style.width = '100%';
            meter.parentElement.setAttribute('aria-valuenow', '100');

            const finish = await postJson(routes.finish, {});
            tasks.finish.className = 'is-done';
            progressBlock.hidden = true;
            success.hidden = false;

            const nameEl = document.getElementById('success-shelter-name');
            const whenEl = document.getElementById('success-when');
            nameEl.textContent = state.shelter.organisation || 'Your shelter';
            const now = new Date();
            const formatted = new Intl.DateTimeFormat('en-GB', {
                timeZone: state.shelter.timezone || 'Europe/London',
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
            }).format(now);
            whenEl.textContent = formatted;

            const go = document.getElementById('btn-success-continue');
            go.href = finish.redirect || '/';
            showFlash(finish.message || 'Installed.', 'ok');
        } catch (error) {
            showFlash(error.message, 'error');
            live.textContent = error.message;
            retry.hidden = false;
            tasks.migrate.classList.remove('is-current');
            tasks.finish.classList.remove('is-current');
        }
    }

    document.getElementById('btn-install-retry').addEventListener('click', () => runInstall());

    showPanel('requirements');
    loadRequirements();
})();
