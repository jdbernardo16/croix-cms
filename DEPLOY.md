# Deploying the CROIX CMS

SilverStripe 6.3 on Hostinger. It serves the admin UI and the read-only GraphQL
API the static site build consumes. The public site deploys separately — see
`../croix/DEPLOY-CLOUDFLARE.md`.

**Runbook only — not executed.** Task 9 verification needs hPanel, SSH,
database, and Cloudflare access. No step below is proven on the host.

## Assumptions to confirm

| Item | Value | Status |
| --- | --- | --- |
| CMS hostname | `cms.croixlighting.com.ph` | Assumed; confirm the DNS zone |
| Document root | the project's `public/` directory | Confirm hPanel allows it |
| SSH | required for `db:build`, `graphql:build`, seeding | Confirm the plan |
| PHP | 8.3 or newer | Select in hPanel |
| Database | MySQL or MariaDB | Create in hPanel |

## Order of operations

1. Deploy this CMS with `CROIX_BUILD_HOOK` empty; finish §5–§7.
2. Create the Cloudflare Pages project and verify a build
   (`../croix/DEPLOY-CLOUDFLARE.md`).
3. Set `CROIX_BUILD_HOOK` and fire `vendor/bin/sake tasks:trigger-build` (§8).

## 1. Subdomain, DNS, SSL

1. hPanel → Domains → **Subdomains** → create `cms` on the main domain (the
   assumed hostname `cms.croixlighting.com.ph`), with the document root set to
   the project's `public/` directory (§3).
2. Hostinger creates the DNS record. If the zone is hosted elsewhere, add the
   record hPanel shows.
3. hPanel → Security → **SSL** → install the free certificate for `cms` before
   the first site build. The site build (`../croix/scripts/cms-pull.mjs`)
   downloads images from the CMS over HTTPS, so a certificate error fails it.

Production URLs are the subdomain root plus `/admin`, `/graphql`, and
`/assets/`. Locally, serve the same docroot and the URLs match:
`php -S localhost:8000 -t public` in the project gives
`http://localhost:8000/graphql`.

## 2. Database

hPanel → Databases → **MySQL Databases**: create a database and a user, grant
all privileges, and note host, user, password, and database name. They go into
`.env` by name (§4), never into the repository.

## 3. Upload the project

**Preferred layout** — the project above the docroot, both outside any web root:

```
~/domains/croixlighting.com.ph/croix-cms/         project root
~/domains/croixlighting.com.ph/croix-cms/public/  document root
```

Point the subdomain's document root at the `public/` directory. Everything else
(`.env`, `app/`, `vendor/`, `composer.json`) stays above it and is never served.

**If hPanel restricts docroots to folders inside `public_html`:** upload the
project to `public_html/cms/` and set the document root to
`public_html/cms/public`. That exact pair is the only supported restricted
layout. `.env` and `vendor/` then sit in `public_html/cms/`, which the main
domain may serve at `/cms/...` if the root rewrite is absent or overridden.
Either keep them above `public_html` and adjust the app paths (`TBD`), or add
explicit deny rules for `/cms/.env`, `/cms/vendor/*`, and `/cms/composer.*`,
then verify each with `curl -I` returns 403/404 before going live.

Do not point the docroot at the project root. The committed root `.htaccess`
only rewrites into `public/` for local convenience; it is not a security
boundary.

`vendor/` is gitignored, so it must exist on the server before any `sake`
command runs:

- **With SSH (preferred):** upload the repository without `vendor/`, then run
  `composer install --no-dev --optimize-autoloader` in the project root. Re-run
  it whenever `composer.lock` changes.
- **If you cannot run Composer on the server:** run the same command locally
  and upload the resulting `vendor/` directory with the rest of the tree. This
  only produces the vendor tree — `db:build`, `graphql:build`, and seeding still
  need SSH or Hostinger's browser terminal (`TBD` by plan). Leave out `.git`,
  `.codegraph`, `silverstripe-cache`, and `.graphql-generated` (rebuilt in §5).

Make `public/assets` writable by PHP (directories 755, files 644, owner
matching the PHP user) — SilverStripe writes uploads and a generated
`.htaccess` there.

## 4. `.env`

Create `.env` in the project root, one level above the docroot, from
`.env.example`. Keys, by name only:

| Key | Purpose |
| --- | --- |
| `SS_DATABASE_CLASS` | `MySQLDatabase` |
| `SS_DATABASE_SERVER` | database host from hPanel |
| `SS_DATABASE_USERNAME` | database user |
| `SS_DATABASE_PASSWORD` | database password |
| `SS_DATABASE_NAME` | database name |
| `SS_ENVIRONMENT_TYPE` | `live` |
| `SS_DEFAULT_ADMIN_USERNAME` | first admin, created by `db:build` |
| `SS_DEFAULT_ADMIN_PASSWORD` | first admin password |
| `CROIX_BUILD_HOOK` | Cloudflare deploy hook URL (§8); empty disables it |
| `CROIX_SITE_URL` | published Nuxt base URL, used by the CMS "View live page" link |

`CROIX_BUILD_HOOK` is a secret — it can start production builds. Keep `.env`
out of git, out of the docroot, and out of shared archives. Restrict it on the
server: `chmod 600 .env` with a 750 parent directory.

The CMS is admin-only: the committed root `.htaccess` (restricted-docroot
fallback) redirects every front-end path to `/admin`, and only `/admin`,
`/Security`, `/_resources`, `/assets`, `/graphql`, `/api`, `/.well-known`,
`/favicon.ico`, and `/robots.txt` are served directly. Set `CROIX_SITE_URL` to
the published site base so the **View live page** link on the edit form points
at the Nuxt deployment; CMS preview mode is disabled.

## 5. Database and GraphQL schema

```sh
vendor/bin/sake db:build --no-interaction
vendor/bin/sake graphql:build --schema=default
```

`db:build` creates the schema, default pages, and the admin from
`SS_DEFAULT_ADMIN_*`. `graphql:build` writes `.graphql-generated/`; re-run it
after any change to `app/_graphql/` or page/model classes. Browser `dev/build`
does not build the GraphQL schema (that is the separate `dev/graphql/build`
URL), and seeding is CLI-only, so plan on SSH.

```sh
curl -sS https://cms.croixlighting.com.ph/graphql \
  -H 'Content-Type: application/json' \
  --data '{"query":"{ siteSettings { SiteName Email } }"}'
```

Expect `{"data":{"siteSettings":{...}}}`. A 404 means the docroot or the
`graphql` rule in `app/_config/graphql.yml` is wrong; a 500 usually means the
schema was never built or `.graphql-generated/` is not writable.

## 6. Seed content

```sh
vendor/bin/sake tasks:seed-croix-content --no-interaction
```

Imports `app/seed/*.json` and `app/seed/images/` into `Uploads/Seed/...`,
publishing only what the seed owns. It is idempotent: a second run prints
`Seed complete: 0 created, 0 updated.` On an existing site it re-applies
seed-owned fields, overwriting editor changes to them (§10). Seeding is CLI-only
(`$can_run_in_browser = false`), so SSH is mandatory.

## 7. Smoke test

Run on the server, where `vendor/bin/sake` and the database live:

```sh
SMOKE_BASE_URL=https://cms.croixlighting.com.ph \
SMOKE_GRAPHQL_URL=https://cms.croixlighting.com.ph/graphql \
scripts/smoke.sh
```

It runs `db:build --flush`, seeds twice, rebuilds the schema, and asserts every
top-level query. The flush empties the cache, so the first request afterwards
is slow.

**Data safety:** this writes to the live database. Export it first
(hPanel → Databases → phpMyAdmin → Export), and run the full smoke test before
editors take over — or against a staging database — not after live content
exists. The seed re-applies every seed-owned field, so editor changes to those
fields are overwritten and seed-owned pages with no editor draft changes are
republished. Pages an editor unpublished stay offline.

Needs `curl` and `python3` on the host (`TBD` on shared hosting); if `python3`
is missing, use the §5 curl check plus an `/admin` spot check.

## 8. Build hook

Create a Cloudflare Pages deploy hook (`../croix/DEPLOY-CLOUDFLARE.md`), set
`CROIX_BUILD_HOOK` to its URL in `.env`, then verify:

```sh
vendor/bin/sake tasks:trigger-build
```

Success prints `Build hook triggered (HTTP 200).`; the task exits non-zero when
the hook is missing or unreachable. Publishing pages, publishing owned
repeaters, saving SiteConfig, and editing navigation then queue a POST; the
60 second debounce is leading-edge (the first event fires, later ones in the
window are collapsed). Failures are logged, never thrown, so a broken hook
cannot block publishing.

## 9. noindex and hardening

The noindex policy is committed, not configured on the server:

- `public/robots.txt` serves `User-agent: *` + `Disallow: /`.
- `public/.htaccess` serves `X-Robots-Tag "noindex, nofollow"` on every
  response, including `/admin`.

Verify after upload:

```sh
curl -sS https://cms.croixlighting.com.ph/robots.txt
curl -sSI https://cms.croixlighting.com.ph/admin | grep -i '^x-robots-tag:'
```

The first command must print the `Disallow: /` rule; the second must print
`noindex, nofollow`. Both files are tracked in git, so a later upload must not
drop them. Also confirm `SS_ENVIRONMENT_TYPE` is `live`, `public/.htaccess`
still denies the vendor directory, `.env`, composer files, and logs, and `app/`
and `.env` are not web-reachable.

## 10. Redeploy and rollback

Redeploy: back up the database (hPanel → Databases → phpMyAdmin → Export) and
the project directory, upload the new files while keeping `.env` and
`public/assets`, then re-run:

```sh
composer install --no-dev --optimize-autoloader   # only if composer.lock changed
vendor/bin/sake db:build --no-interaction
vendor/bin/sake graphql:build --schema=default
vendor/bin/sake tasks:seed-croix-content --no-interaction
```

The seed step is destructive to seed-owned fields: it re-applies `app/seed/*.json`
and can revert editor changes to those fields. It does not republish pages an
editor unpublished.
Run it only with a fresh database export, and prefer skipping it on a redeploy
that does not change seed data.

Rollback: empty `CROIX_BUILD_HOOK`; restore the previous project directory and
`vendor/`; restore the database export if schema or content changed (there is no
migration rollback); re-run `db:build --no-interaction` and
`graphql:build --schema=default`; re-check §5 and `/admin`; then restore
`CROIX_BUILD_HOOK` and fire `vendor/bin/sake tasks:trigger-build`.

Keep one previous archive and a database export per release; release tooling is
`TBD`.
