# CROIX CMS

SilverStripe 6.3 headless CMS for the CROIX Lighting Design Studio site. It owns
the copy, images, projects, team, and navigation that the static Nuxt build
reads through a **read-only GraphQL API**. There is no runtime coupling: the
public site never calls the CMS.

## Requirements

- PHP 8.3+
- Composer
- MySQL or MariaDB

## Setup

```sh
composer install
cp .env.example .env     # then fill in the database values
vendor/bin/sake db:build --no-interaction
vendor/bin/sake graphql:build --schema=default
vendor/bin/sake tasks:seed-croix-content --no-interaction
```

`db:build` creates the schema, the default pages, and the admin from
`SS_DEFAULT_ADMIN_*`. The example file omits the two admin keys; add them
before the first `db:build` or no admin is created. `graphql:build` writes
`.graphql-generated/`; it is a separate step and is **not** run by `db:build`.
Re-run both (with `--flush` after class or config changes) whenever the model
configuration changes.

Serve it locally with `public/` as the document root:

```sh
php -S localhost:8000 -t public
```

Everything then lives at the site root:

| URL | Purpose |
| --- | --- |
| `http://localhost:8000/admin` | CMS admin |
| `http://localhost:8000/graphql` | GraphQL API |
| `http://localhost:8000/assets/Uploads/Seed/beam-wall.jpg` | an uploaded image (example) |

Serving `public/` keeps the project root — `.env`, `.git/`, `composer.json`,
`vendor/` — off HTTP. An older local setup ran `php -S localhost:8000` from the
project root and prefixed every URL with `/public/`; that exposes the project
root over HTTP, so do not use it. `scripts/smoke.sh` defaults to
`http://localhost:8000/public`, so with this server use
`SMOKE_BASE_URL=http://localhost:8000 scripts/smoke.sh`.

A local `.env` may also be copied from the workspace root (`cp ../.env .env`).

Environment keys, by name only — see `.env.example`:
`SS_DATABASE_CLASS`, `SS_DATABASE_SERVER`, `SS_DATABASE_USERNAME`,
`SS_DATABASE_PASSWORD`, `SS_DATABASE_NAME`, `SS_ENVIRONMENT_TYPE`,
`SS_DEFAULT_ADMIN_USERNAME`, `SS_DEFAULT_ADMIN_PASSWORD`, `CROIX_BUILD_HOOK`,
`CROIX_SITE_URL`.

`CROIX_SITE_URL` is the base URL of the published Nuxt site
(`https://croix.jdbernardo16.workers.dev` by default). It powers the **View
live page** link on every page's edit form; CMS preview mode is disabled
because the public site is a static build. The committed root `.htaccess`
(restricted-docroot fallback) also redirects every front-end path to `/admin`:
only `/admin`, `/Security`, `/_resources`, `/assets`, `/graphql`, `/api`,
`/.well-known`, `/favicon.ico`, and `/robots.txt` are served directly.

## Seeding content

Site copy lives in `app/seed/*.json`, images in `app/seed/images/`. One command
imports everything:

```sh
vendor/bin/sake tasks:seed-croix-content
```

The task is idempotent: a second consecutive run reports
`Seed complete: 0 created, 0 updated.` and it never deletes editor-created
content. Records match on stable keys:

| Content | Identity |
| --- | --- |
| Singleton pages (`homePage`, `workPage`, ...) | Page class plus expected parent (`ParentID = 0`, or the studio page for the team page) |
| Legal pages | `SeedKey`, falling back to `URLSegment`; the URL segment is restored from the seed |
| Projects | `SeedKey`, falling back to `URLSegment`; project slugs stay editor-controlled |
| Repeaters | Owning page plus `SeedKey` |
| Navigation links | SiteConfig plus `SeedKey` (derived from the link URL, with a `Label` fallback for existing rows) |
| Images | Destination filename under `Uploads/Seed/` |

Image paths are validated before import: absolute paths, `..` segments, and
non-image extensions are rejected.

### Publish policy

The seed writes to the draft stage and publishes only what it owns.

- A page the seed creates in this run is published immediately.
- An existing page with a live version is published only when every draft
  difference from the live version is a field the seed manages.
- An existing page with no live version (an editor unpublished it, or it was
  never published) is never republished: the seed updates its own fields in
  draft, leaves the page offline, and prints a warning. Publishing stays an
  editor decision.
- If an editor has unpublished changes in any other field, the seed updates its
  own fields in draft but leaves the page unpublished and prints a warning.
- Repeater records the seed writes are published individually; editor-created
  records it does not touch are never published.

Seeded and editor-uploaded images share the folder constants in
`App\CMS\SeedFolders` (`Uploads/Seed/Home`, `Work`, `Projects`, `Services`,
`Studio`, `Team`, `Contact`, `Legal`).

## GraphQL

The public schema in `app/_graphql/schema.yml` is read-only: `mutationType` is
`null`, and version history is not exposed. Top-level queries: `siteSettings`,
`homePage`, `workPage`, `projects`, `project(slug)`, `servicesPage`,
`studioPage`, `teamPage`, `contactPage`, `legalPage(slug)`.

Rebuild after changing `app/_graphql` or the page/model classes:

```sh
vendor/bin/sake graphql:build --schema=default
```

Resolvers read the published stage and apply `canView()` checks for anonymous
requests.

## Build webhook

`CROIX_BUILD_HOOK` is the static-site deploy hook URL (Cloudflare Pages). It
must be an absolute HTTP(S) URL; anything else is treated as unset and logs one
configuration warning. Empty means no requests.

A queued trigger sends `POST {"source":"croix-cms","event":"publish"}`;
`event` is `publish`, `unpublish`, `siteconfig`, or `navitem`. Page and repeater
publishes, SiteConfig saves, and nav edits queue it; a 60 second leading-edge
debounce (the first event fires, later events in the window are collapsed)
keeps a batch to one build. Delivery runs after the response where
`fastcgi_finish_request()` exists, and failures are logged, never thrown, so a
broken hook cannot block publishing.

Fire it immediately, ignoring the debounce:

```sh
vendor/bin/sake tasks:trigger-build
```

The task exits non-zero when the hook is unset or unreachable.

## Smoke test

`scripts/smoke.sh` checks the full stack: `db:build --flush`, seed, a second
seed that must report `0 created, 0 updated`, schema build, every top-level
query, and that the public schema exposes no mutations.

**Data safety:** the `sake` steps (`db:build`, seed, `graphql:build`) use the
database in `.env`; the HTTP assertions use `SMOKE_BASE_URL`. On the server,
both point at the live database. Never run the server-side form against
production without a fresh database backup; the seed re-applies every
seed-owned field, which overwrites editor changes to those fields and may
republish seed-owned pages. Run it before editors take over, or against a
staging database.

```sh
# Legacy project-root server only (prefixed /public URLs)
scripts/smoke.sh

# Docroot server (php -S localhost:8000 -t public)
SMOKE_BASE_URL=http://localhost:8000 \
  SMOKE_GRAPHQL_URL=http://localhost:8000/graphql scripts/smoke.sh

# Production, before editors take over — back up the database first
SMOKE_BASE_URL=https://cms.croixlighting.com.ph \
  SMOKE_GRAPHQL_URL=https://cms.croixlighting.com.ph/graphql scripts/smoke.sh
```

Needs `curl`, `python3`, and a running site. Assertions live in
`scripts/smoke_assert.py`; update them when the seeded content changes.

## Deploying

Production is Hostinger on `cms.croixlighting.com.ph` (assumed hostname):
PHP 8.3+, docroot `public/`, MySQL, `.env` outside the docroot, CLI-only
seeding, publish hook, SSL, noindex.

Deploy in order: CMS with `CROIX_BUILD_HOOK` empty → seed and smoke-check →
Cloudflare Pages project → set `CROIX_BUILD_HOOK` and fire
`vendor/bin/sake tasks:trigger-build`. Full runbook and rollback: `DEPLOY.md`.
The public site deploys separately — see `../croix/DEPLOY-CLOUDFLARE.md`.

## Layout

- `app/src/PageTypes` — page types and CMS forms
- `app/src/Models` — repeaters owned by pages
- `app/src/Seeding` — focused seeders and the image importer
- `app/src/CMS` — shared helpers, including the build webhook client
- `app/src/Tasks` — seed and trigger-build commands
- `app/src/GraphQL/Resolver` — read-only API resolvers
- `app/_graphql/schema.yml` — public schema
- `app/seed` — content JSON and seed images
- `scripts/smoke.sh`, `scripts/smoke_assert.py` — end-to-end checks
