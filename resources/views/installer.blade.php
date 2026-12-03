<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Install {{ config('app.name') }}</title>
        <link rel="icon" href="{{ asset('images/pwa/easm.svg') }}" type="image/svg+xml">
        <link rel="stylesheet" href="{{ asset('css/easm.css') }}">
        <link rel="stylesheet" href="{{ asset('css/installer.css') }}">
        <script>
            (() => {
                const dark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
            })();
        </script>
    </head>
    <body class="installer-body">
        <div class="installer-shell">
            <aside class="installer-rail" aria-label="Install progress">
                <div class="installer-brand">
                    <img src="{{ asset('images/easm-logo.svg') }}" alt="EASM" width="160" height="183">
                    <p class="installer-brand-title">EASM</p>
                    <p class="installer-brand-sub">Exotic Animal Shelter Manager</p>
                </div>
                <div class="installer-progress">
                    <p class="installer-progress-label" id="rail-progress-label">Step 1 of 6: Check host</p>
                    <div class="installer-progress-track" aria-hidden="true">
                        <div class="installer-progress-bar" id="rail-progress-bar"></div>
                    </div>
                </div>
                <ol class="installer-steps" id="step-list" aria-label="Install steps">
                    <li data-step="requirements" aria-current="step"><span class="installer-step-index" aria-hidden="true">1</span> Check host</li>
                    <li data-step="database"><span class="installer-step-index" aria-hidden="true">2</span> Database</li>
                    <li data-step="shelter"><span class="installer-step-index" aria-hidden="true">3</span> Shelter</li>
                    <li data-step="signin"><span class="installer-step-index" aria-hidden="true">4</span> Sign-in and admin</li>
                    <li data-step="review"><span class="installer-step-index" aria-hidden="true">5</span> Review</li>
                    <li data-step="install"><span class="installer-step-index" aria-hidden="true">6</span> Install</li>
                </ol>
            </aside>

            <main class="installer-main" id="main">
                <h1>Install Exotic Animal Shelter Manager</h1>
                <p class="installer-lead">One shelter per install. Check the host, connect a database, set the shelter and first admin, review your answers, then install. No shell or Composer on the host.</p>

                <div id="flash" class="installer-flash" hidden></div>

                <div class="installer-card">
                    <section class="installer-panel" data-panel="requirements">
                        <h2>Check host</h2>
                        <p class="installer-hint">Same checks as <code>/check.php</code>, grouped so you can see what to fix.</p>
                        <div id="requirements-summary" class="installer-flash" hidden role="status"></div>
                        <div id="requirements-body"><p class="installer-hint">Checking…</p></div>
                        <div class="installer-actions">
                            <button type="button" class="installer-btn" id="btn-requirements-rerun">Run the checks again</button>
                            <button type="button" class="installer-btn installer-btn-primary" id="btn-requirements-next" disabled>Continue</button>
                        </div>
                    </section>

                    <section class="installer-panel" data-panel="database" hidden>
                        <h2>Database</h2>
                        @if ($managedDatabase)
                            <p class="installer-hint">The hosting platform provides the database, so there are no database settings to enter.</p>
                        @else
                            <p class="installer-hint">Choose how EASM should connect to MySQL or MariaDB.</p>
                            @if ($cloudronDatabase)
                                <div class="installer-choice-cards" role="radiogroup" aria-label="Database source">
                                    <label class="installer-choice-card">
                                        <input type="radio" id="db_source_cloudron" name="db_source" value="cloudron" checked>
                                        <span class="installer-choice-title">Use the Cloudron database (recommended)</span>
                                        <span class="installer-choice-hint">Cloudron already created a MySQL database for this app.</span>
                                    </label>
                                    <label class="installer-choice-card">
                                        <input type="radio" id="db_source_custom" name="db_source" value="custom">
                                        <span class="installer-choice-title">Use a different database</span>
                                        <span class="installer-choice-hint">Enter host, name and credentials yourself.</span>
                                    </label>
                                </div>
                            @else
                                <p class="installer-hint">Create an empty MySQL or MariaDB database in the host panel, then enter its credentials.</p>
                            @endif

                            <div id="custom-database" @if ($cloudronDatabase) hidden @endif>
                                <div class="installer-field">
                                    <label for="db_host">Host</label>
                                    <input id="db_host" name="db_host" class="installer-input" value="{{ $dbDefaults['host'] }}" autocomplete="off">
                                    <p id="db_host-error" class="installer-field-error" hidden></p>
                                </div>
                                <div class="installer-field">
                                    <label for="db_port">Port</label>
                                    <input id="db_port" name="db_port" class="installer-input" type="number" min="1" max="65535" value="{{ $dbDefaults['port'] }}">
                                    <p id="db_port-error" class="installer-field-error" hidden></p>
                                </div>
                                <div class="installer-field">
                                    <label for="db_database">Database name</label>
                                    <input id="db_database" name="db_database" class="installer-input" value="{{ $dbDefaults['database'] }}" autocomplete="off">
                                    <p id="db_database-error" class="installer-field-error" hidden></p>
                                </div>
                                <div class="installer-field">
                                    <label for="db_username">Username</label>
                                    <input id="db_username" name="db_username" class="installer-input" value="{{ $dbDefaults['username'] }}" autocomplete="off">
                                    <p id="db_username-error" class="installer-field-error" hidden></p>
                                </div>
                                <div class="installer-field">
                                    <label for="db_password">Password</label>
                                    <div class="installer-password-row">
                                        <input id="db_password" name="db_password" class="installer-input" type="password" autocomplete="new-password">
                                        <button type="button" class="installer-btn" id="btn-db-show-password" aria-pressed="false">Show</button>
                                    </div>
                                    <p id="db_password-error" class="installer-field-error" hidden></p>
                                </div>
                            </div>
                        @endif
                        <div id="database-callout" class="installer-flash" hidden role="status"></div>
                        <div class="installer-actions">
                            <button type="button" class="installer-btn" id="btn-database-back">Back</button>
                            <button type="button" class="installer-btn installer-btn-primary" id="btn-database-next">Test and continue</button>
                        </div>
                    </section>

                    <section class="installer-panel" data-panel="shelter" hidden>
                        <h2>Shelter</h2>
                        <p class="installer-hint">Dates in EASM show as dd/mm/yyyy in the timezone you choose.</p>
                        <div class="installer-field">
                            <label for="organisation">Shelter name</label>
                            <input id="organisation" name="organisation" class="installer-input" required maxlength="255" autocomplete="organization">
                            <p id="organisation-error" class="installer-field-error" hidden></p>
                        </div>
                        <div class="installer-field">
                            <label for="timezone">Timezone</label>
                            <select id="timezone" name="timezone" class="installer-input" required>
                                @foreach ($timezones as $timezone)
                                    <option value="{{ $timezone }}" @selected($timezone === 'Europe/London')>{{ $timezone }}</option>
                                @endforeach
                            </select>
                            <p class="installer-hint">Default Europe/London. Dates show as dd/mm/yyyy.</p>
                            <p id="timezone-error" class="installer-field-error" hidden></p>
                        </div>
                        <div class="installer-actions">
                            <button type="button" class="installer-btn" id="btn-shelter-back">Back</button>
                            <button type="button" class="installer-btn installer-btn-primary" id="btn-shelter-next">Continue</button>
                        </div>
                    </section>

                    <section class="installer-panel" data-panel="signin" hidden>
                        <h2>Sign-in and admin</h2>
                        @if ($cloudronDatabase)
                            <div class="installer-field">
                                <label class="installer-choice-card" for="oidc_enabled">
                                    <input type="checkbox" id="oidc_enabled" name="oidc_enabled" value="1">
                                    <span class="installer-choice-title">Use Cloudron sign-in</span>
                                    <span class="installer-choice-hint">Staff sign in with Cloudron. Turn this off to create a local first admin instead.</span>
                                </label>
                            </div>
                            <div id="oidc-fields" class="installer-oidc-parts" hidden>
                                <section class="installer-oidc-part">
                                    <h3>1. Connect to Cloudron</h3>
                                    <div class="installer-field">
                                        <label for="oidc_discovery_url">OpenID discovery address</label>
                                        <input id="oidc_discovery_url" name="oidc_discovery_url" class="installer-input" value="{{ $oidcSuggestedDiscovery }}" maxlength="500" autocomplete="off">
                                        <p id="oidc_discovery_url-error" class="installer-field-error" hidden></p>
                                    </div>
                                    <button type="button" class="installer-btn" id="btn-oidc-check">Check address</button>
                                    <div id="oidc-discovery-status" class="installer-flash" hidden role="status"></div>
                                </section>
                                <section class="installer-oidc-part">
                                    <h3>2. Add EASM to Cloudron</h3>
                                    <p class="installer-hint">In Cloudron Users → OpenID, create a client with this callback URL.</p>
                                    <div class="installer-field">
                                        <label for="oidc_callback">Callback URL</label>
                                        <div class="installer-copy-row">
                                            <input id="oidc_callback" class="installer-input" value="{{ $oidcCallbackUrl }}" readonly>
                                            <button type="button" class="installer-btn" id="btn-oidc-copy">Copy</button>
                                        </div>
                                        <p id="oidc-copy-status" class="installer-hint" role="status" aria-live="polite"></p>
                                    </div>
                                </section>
                                <section class="installer-oidc-part">
                                    <h3>3. Paste client ID and secret</h3>
                                    <div class="installer-field">
                                        <label for="oidc_client_id">Client ID</label>
                                        <input id="oidc_client_id" name="oidc_client_id" class="installer-input" maxlength="255" autocomplete="off">
                                        <p id="oidc_client_id-error" class="installer-field-error" hidden></p>
                                    </div>
                                    <div class="installer-field">
                                        <label for="oidc_client_secret">Client secret</label>
                                        <div class="installer-password-row">
                                            <input id="oidc_client_secret" name="oidc_client_secret" class="installer-input" type="password" maxlength="255" autocomplete="new-password">
                                            <button type="button" class="installer-btn" id="btn-oidc-show-secret" aria-pressed="false">Show</button>
                                        </div>
                                        <p id="oidc_client_secret-error" class="installer-field-error" hidden></p>
                                    </div>
                                </section>
                                <section class="installer-oidc-part">
                                    <h3>4. Choose the first administrator</h3>
                                    <div class="installer-field">
                                        <label for="oidc_admin_email">First admin email</label>
                                        <input id="oidc_admin_email" name="oidc_admin_email" class="installer-input" type="email" maxlength="255" autocomplete="off">
                                        <p class="installer-hint">Use the primary email on the Cloudron account that will sign in first.</p>
                                        <p id="oidc_admin_email-error" class="installer-field-error" hidden></p>
                                    </div>
                                </section>
                            </div>
                        @endif
                        <div id="local-admin-fieldset">
                            <p class="installer-hint">Create the first local administrator for this shelter.</p>
                            <div class="installer-field">
                                <label for="admin_name">Name</label>
                                <input id="admin_name" name="admin_name" class="installer-input" required maxlength="255" autocomplete="name">
                                <p id="admin_name-error" class="installer-field-error" hidden></p>
                            </div>
                            <div class="installer-field">
                                <label for="admin_email">Email</label>
                                <input id="admin_email" name="admin_email" class="installer-input" type="email" required maxlength="255" autocomplete="email">
                                <p id="admin_email-error" class="installer-field-error" hidden></p>
                            </div>
                            <div class="installer-field">
                                <label for="admin_password">Password</label>
                                <div class="installer-password-row">
                                    <input id="admin_password" name="admin_password" class="installer-input" type="password" required minlength="8" autocomplete="new-password">
                                    <button type="button" class="installer-btn" id="btn-admin-show-password" aria-pressed="false">Show</button>
                                </div>
                                <p id="admin-password-strength" class="installer-strength">Enter a password of at least 8 characters.</p>
                                <p id="admin_password-error" class="installer-field-error" hidden></p>
                            </div>
                            <div class="installer-field">
                                <label for="admin_password_confirmation">Confirm password</label>
                                <input id="admin_password_confirmation" name="admin_password_confirmation" class="installer-input" type="password" required minlength="8" autocomplete="new-password">
                                <p id="admin_password_confirmation-error" class="installer-field-error" hidden></p>
                            </div>
                        </div>
                        <div class="installer-actions">
                            <button type="button" class="installer-btn" id="btn-signin-back">Back</button>
                            <button type="button" class="installer-btn installer-btn-primary" id="btn-signin-next">Continue to review</button>
                        </div>
                    </section>

                    <section class="installer-panel" data-panel="review" hidden>
                        <h2>Review</h2>
                        <p class="installer-hint">Check every answer before anything is written. Secrets and passwords show as Saved, hidden.</p>
                        <div class="installer-review-sections">
                            <section class="installer-review-section">
                                <div class="installer-review-head">
                                    <h3>Host</h3>
                                    <button type="button" class="installer-btn" data-review-change="requirements">Change</button>
                                </div>
                                <dl class="installer-review-dl" id="review-host"></dl>
                            </section>
                            <section class="installer-review-section">
                                <div class="installer-review-head">
                                    <h3>Database</h3>
                                    <button type="button" class="installer-btn" data-review-change="database">Change</button>
                                </div>
                                <dl class="installer-review-dl" id="review-database"></dl>
                            </section>
                            <section class="installer-review-section">
                                <div class="installer-review-head">
                                    <h3>Shelter</h3>
                                    <button type="button" class="installer-btn" data-review-change="shelter">Change</button>
                                </div>
                                <dl class="installer-review-dl" id="review-shelter"></dl>
                            </section>
                            <section class="installer-review-section">
                                <div class="installer-review-head">
                                    <h3>Sign-in and admin</h3>
                                    <button type="button" class="installer-btn" data-review-change="signin">Change</button>
                                </div>
                                <dl class="installer-review-dl" id="review-signin"></dl>
                            </section>
                        </div>
                        <div class="installer-actions">
                            <button type="button" class="installer-btn" id="btn-review-back">Back</button>
                            <button type="button" class="installer-btn installer-btn-primary" id="btn-install-start">Install EASM</button>
                        </div>
                    </section>

                    <section class="installer-panel" data-panel="install" hidden>
                        <h2>Install</h2>
                        <div id="install-progress-block">
                            <p class="installer-hint">Migrations run one at a time so a short PHP time limit does not abort the install. Then EASM writes the environment file and locks the installer.</p>
                            <div
                                class="installer-meter"
                                role="progressbar"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="0"
                                aria-labelledby="install-live"
                            >
                                <span id="install-meter-bar"></span>
                            </div>
                            <p id="install-live" class="installer-hint" aria-live="polite">Waiting to start…</p>
                            <ul class="installer-task-list">
                                <li id="task-migrate">Run database migrations</li>
                                <li id="task-finish">Finish and lock the installer</li>
                            </ul>
                            <div class="installer-actions">
                                <button type="button" class="installer-btn installer-btn-primary" id="btn-install-retry" hidden>Try again</button>
                            </div>
                        </div>
                        <div id="install-success" class="installer-success" hidden>
                            <span class="installer-success-badge">Installed</span>
                            <h3 id="success-shelter-name">Your shelter</h3>
                            <p class="installer-hint">Installed on <span id="success-when"></span> (UK date format dd/mm/yyyy).</p>
                            <p>Next steps: sign in, invite staff, and keep the admin recovery token from APES Vault safe. This screen never shows the token.</p>
                            <div class="installer-actions">
                                <a class="installer-btn installer-btn-primary" id="btn-success-continue" href="/">Continue to EASM</a>
                            </div>
                        </div>
                    </section>
                </div>

                <noscript>
                    <div class="installer-noscript installer-card">
                        <h2>Install without JavaScript</h2>
                        <p class="installer-hint">JavaScript is off, so use this one-step form. It runs the same install as the wizard.</p>
                        <form method="post" action="{{ route('install.store') }}">
                            @csrf
                            @if (! $managedDatabase)
                                <fieldset>
                                    <legend>Database</legend>
                                    <div class="installer-field">
                                        <label for="ns_db_host">Host</label>
                                        <input id="ns_db_host" name="db_host" class="installer-input" value="{{ $dbDefaults['host'] }}">
                                    </div>
                                    <div class="installer-field">
                                        <label for="ns_db_port">Port</label>
                                        <input id="ns_db_port" name="db_port" class="installer-input" type="number" value="{{ $dbDefaults['port'] }}">
                                    </div>
                                    <div class="installer-field">
                                        <label for="ns_db_database">Database name</label>
                                        <input id="ns_db_database" name="db_database" class="installer-input" value="{{ $dbDefaults['database'] }}">
                                    </div>
                                    <div class="installer-field">
                                        <label for="ns_db_username">Username</label>
                                        <input id="ns_db_username" name="db_username" class="installer-input" value="{{ $dbDefaults['username'] }}">
                                    </div>
                                    <div class="installer-field">
                                        <label for="ns_db_password">Password</label>
                                        <input id="ns_db_password" name="db_password" class="installer-input" type="password">
                                    </div>
                                </fieldset>
                            @endif
                            <fieldset>
                                <legend>Shelter</legend>
                                <div class="installer-field">
                                    <label for="ns_organisation">Shelter name</label>
                                    <input id="ns_organisation" name="organisation" class="installer-input" required>
                                </div>
                                <div class="installer-field">
                                    <label for="ns_timezone">Timezone</label>
                                    <select id="ns_timezone" name="timezone" class="installer-input" required>
                                        @foreach ($timezones as $timezone)
                                            <option value="{{ $timezone }}" @selected($timezone === 'Europe/London')>{{ $timezone }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </fieldset>
                            <fieldset>
                                <legend>First admin</legend>
                                <div class="installer-field">
                                    <label for="ns_admin_name">Name</label>
                                    <input id="ns_admin_name" name="admin_name" class="installer-input" required>
                                </div>
                                <div class="installer-field">
                                    <label for="ns_admin_email">Email</label>
                                    <input id="ns_admin_email" name="admin_email" class="installer-input" type="email" required>
                                </div>
                                <div class="installer-field">
                                    <label for="ns_admin_password">Password</label>
                                    <input id="ns_admin_password" name="admin_password" class="installer-input" type="password" required minlength="8">
                                </div>
                                <div class="installer-field">
                                    <label for="ns_admin_password_confirmation">Confirm password</label>
                                    <input id="ns_admin_password_confirmation" name="admin_password_confirmation" class="installer-input" type="password" required minlength="8">
                                </div>
                            </fieldset>
                            <button type="submit" class="installer-btn installer-btn-primary">Install this shelter</button>
                        </form>
                    </div>
                </noscript>
            </main>
        </div>

        <script type="application/json" id="installer-boot">{!! json_encode([
            'routes' => $routes,
            'managedDatabase' => $managedDatabase,
            'cloudronDatabase' => $cloudronDatabase,
        ], JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
        <script src="{{ asset('js/installer.js') }}" defer></script>
    </body>
</html>
