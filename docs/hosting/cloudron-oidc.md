# Cloudron OIDC sign-in

Optional staff sign-in through Cloudron OpenID Connect. Local email and password login stays available.

## Local Herd

Laravel Herd is for local development and testing only: local EASM accounts, OIDC off, no Cloudron login. Never use Laragon. Leave `EASM_OIDC_ENABLED=false` in `.env`.

## Testing on QA

Cloudron OIDC sign-in is tested on QA (QA may use a client on the QA side). Do not create or use a live APES production OpenID client until a later go-live step outside v1.7.0.

## Stock Cloudron LAMP

EASM stays on the stock Cloudron LAMP app. LAMP does **not** inject `CLOUDRON_OIDC_*`, so the installer cannot create the OpenID client the way it uses the Cloudron database. Create the client by hand.

## Create the OpenID client

1. In Cloudron: **Users → OpenID**.
2. Create a client with callback path `/auth/cloudron/callback` (on the APES instance that is `https://easm.intranet.apes.org.uk/auth/cloudron/callback`).
3. Request scopes `openid profile email groups`. Signing: RS256. There is no admin claim.
4. Look up the client ID and secret in Cloudron Users → OpenID when needed. They are **not** stored in the APES Vault. Paste them into the installer or settings; they live only in the server's `.env` (`EASM_OIDC_*` keys), never in git.

APES's production client was created on 23/11/2026 and is named **EASM**. For the APES Cloudron, the discovery URL is `https://my.cloudron.apes.org.uk/.well-known/openid-configuration`. Going live with that client is a later step; v1.7.0 ships the feature with OIDC off until configured.

## Installer option

When Cloudron's MySQL is detected (`CLOUDRON_MYSQL_HOST`), the installer shows an optional Cloudron OIDC step (off by default). Turning it on:

- Pre-fills a discovery URL when possible
- Shows the exact callback URL with a copy button
- Checks the discovery document before continuing
- Asks for the first admin's email and/or Cloudron subject (`sub`) and/or group
- Skips the local admin password and sends you to Cloudron to create the first admin

Turning the option off keeps the usual local admin step.

## Login and logout

When `EASM_OIDC_ENABLED=true` (and the app is not on local Herd), `/login` shows **Sign in with Cloudron**. Users are matched by `sub`, then email. New users are provisioned with role `readonly` unless `EASM_OIDC_GROUP_ROLE_MAP` maps a Cloudron group to an EASM role. Disabled EASM users are refused.

Logout ends the EASM session only. Cloudron has no `end_session_endpoint`, so EASM does not promise a provider-wide logout.

## Admin recovery when OIDC is down

`/recover.php` still handles update recovery with `storage/app/update/recovery.token`.

For admin access when the OpenID provider is unreachable, place a one-time token in `storage/app/admin-recovery.token` (value from APES Vault item **EASM Admin Recovery Token** — never commit it). Open `/recover.php?token=…` and set a local admin email and password. Invalid tokens receive 403.

## Env keys (names only)

See `.env.example`: `EASM_OIDC_ENABLED`, `EASM_OIDC_DISCOVERY_URL`, `EASM_OIDC_CLIENT_ID`, `EASM_OIDC_CLIENT_SECRET`, `EASM_OIDC_ADMIN_EMAIL`, `EASM_OIDC_ADMIN_SUB`, `EASM_OIDC_ADMIN_GROUP`, `EASM_OIDC_GROUP_ROLE_MAP`.
