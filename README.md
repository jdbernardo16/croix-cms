# CROIX CMS

SilverStripe 6 content backend for the CROIX Lighting Design Studio site. The
public site is a static Nuxt build; this project owns the copy and media that
the build reads through a read-only GraphQL API.

## Requirements

- PHP 8.3+
- Composer
- MySQL or MariaDB

## Setup

```sh
composer install
cp ../.env .env          # the workspace root .env is the source template
vendor/bin/sake db:build
```

`db:build` creates the database schema, the default pages, and the GraphQL
schema cache. Re-run it (with `--flush` after class changes) whenever the
model configuration changes.

Environment variables are documented in `.env.example`:

`SS_DATABASE_CLASS`, `SS_DATABASE_SERVER`, `SS_DATABASE_USERNAME`,
`SS_DATABASE_PASSWORD`, `SS_DATABASE_NAME`, `SS_ENVIRONMENT_TYPE`,
`SS_DEFAULT_ADMIN_USERNAME`, `SS_DEFAULT_ADMIN_PASSWORD`,
`CROIX_BUILD_HOOK`.

The CMS admin is served from `/admin`. The GraphQL endpoint is `graphql`
relative to the site root (for example `http://localhost:8000/public/graphql`).

## Seeding content

Site copy lives in `app/seed/*.json`, with images in `app/seed/images/`. One
command imports everything:

```sh
vendor/bin/sake tasks:seed-croix-content
```

The task is idempotent. A second consecutive run reports `0 created, 0 updated`
when nothing changed, and it never deletes editor-created content. Records are
matched by stable keys:

| Content | Identity |
| --- | --- |
| Singleton pages (`homePage`, `workPage`, ...) | Page class plus its expected parent (`ParentID = 0`, or the studio page for the team page) |
| Legal pages | `SeedKey`, falling back to `URLSegment`; the URL segment is restored from the seed |
| Projects | `SeedKey`, falling back to `URLSegment`; project slugs stay editor-controlled |
| Repeaters | Owning page plus `SeedKey` |
| Navigation links | SiteConfig plus `SeedKey` (derived from the link URL, with a `Label` fallback for existing rows) |
| Images | Destination filename under `Uploads/Seed/` |

Image paths are validated before import: absolute paths, `..` segments, and
non-image extensions are rejected.

### Publish policy

The seed writes content to the draft stage and publishes only what it owns.

- A page is published when the seed created it, or when every draft difference
  from the live version is a field the seed manages.
- If an editor has unpublished changes in any other field, the seed still
  updates its own fields in draft but leaves the page unpublished and prints a
  warning. The editor decides when to publish their work.
- Adopting the CMS default `/home` page follows the same policy: editor changes
  on that page are preserved in draft and are not published by the seed.
- Repeater records the seed writes are published individually. Editor-created
  records that the seed did not touch are never published.

### Upload folders

Seeded images and CMS uploads share the folder constants in
`App\CMS\SeedFolders`: `Uploads/Seed/Home`, `Work`, `Projects`, `Services`,
`Studio`, `Team`, `Contact`, and `Legal`. Root-level seed artwork shared by
more than one page stays at `Uploads/Seed/`.

## GraphQL

The public schema is defined in `app/_graphql/schema.yml` and is intentionally
read-only: `mutationType` is `null`. Top-level queries:

- `siteSettings`
- `homePage`
- `workPage`
- `projects` and `project(slug)`
- `servicesPage`
- `studioPage`
- `teamPage`
- `contactPage`
- `legalPage(slug)`

Rebuild the generated schema after changing `app/_graphql`:

```sh
vendor/bin/sake graphql:build
```

Resolvers read the published stage and apply `canView()` checks for anonymous
requests.

## Build webhook

Set `CROIX_BUILD_HOOK` to the static-site build service webhook URL (for
example `https://build-hook.example.com/trigger`). It must be an absolute
HTTP(S) URL; any other value is treated as unset and logs one configuration
warning. When it is empty or missing, no requests are made.

A queued trigger sends a `POST` with a small JSON body:

```json
{ "source": "croix-cms", "event": "publish" }
```

`event` is `publish`, `unpublish`, `siteconfig`, or `navitem`.

Delivery rules:

- Publishing or unpublishing a page, publishing a versioned repeater
  (`TeamMember`, `GalleryImage`, and the other owned models), saving
  `SiteConfig`, or saving/deleting a navigation item queues the hook.
  Navigation items are not versioned and save in their own grid-field form, so
  their writes are handled directly rather than through the parent `SiteConfig`.
- The hook runs in `register_shutdown_function` after the publish has
  completed, so the publish itself is never delayed by the build service.
  Multiple events in one request (for example a nav item and its parent
  `SiteConfig`) still produce one POST.
- Where the SAPI exposes `fastcgi_finish_request()` (PHP-FPM), the response is
  flushed to the client before the hook runs. On SAPIs without a
  finish-request API (CLI, Apache mod_php) the worker remains busy until the
  hook finishes; the 3 second connection/total timeout bounds that residual
  delay.
- Redirects are followed only as POST requests and only to HTTP/HTTPS, so a
  redirect cannot downgrade the method or switch schemes.
- A 60 second debounce, keyed by the hook URL, collapses batch publishes into
  one build. The debounce is stored in the `BuildTrigger` cache, so it works
  across web and CLI processes that share the same temp directory.
- Failures (unreachable host, non-2xx response) are logged through the
  framework `Psr\Log\LoggerInterface` and never throw from the publish path.
  Attach a logger handler (or set `SS_ERROR_LOG`) to capture them.

Force a build immediately, ignoring the debounce:

```sh
vendor/bin/sake tasks:trigger-build
```

The task exits non-zero when the hook is not configured or the request fails.

## Smoke test

`scripts/smoke.sh` exercises the full local stack:

1. `db:build --flush`
2. Runs the seed.
3. Runs the seed again, requires `0 created, 0 updated`, and compares every
   repeater/page total from the two runs.
4. Runs the assertion self-test, then `graphql:build`.
5. Queries every top-level field and checks expected seed values (titles,
   slugs, ordered counts, image dimensions, legal content, and a project slug
   derived from the `projects` query).
6. Confirms the public schema exposes no mutations and that `data.__schema`
   is present.

Requirements: `curl`, `python3`, and a running site that serves the GraphQL
endpoint. The default endpoint is `http://localhost:8000/public/graphql`; the
script exits non-zero on any failure. Assertions live in
`scripts/smoke_assert.py`; update them when the seeded content changes.

```sh
scripts/smoke.sh

# Different host or docroot
SMOKE_BASE_URL=http://localhost:8080 scripts/smoke.sh
SMOKE_GRAPHQL_URL=http://localhost:8080/graphql scripts/smoke.sh
```

Set `SAKE_BIN` to use a different `sake` binary.

## Project layout

- `app/src/PageTypes` — page types and their CMS forms
- `app/src/Models` — repeaters owned by pages
- `app/src/Seeding` — focused seeders and the image importer
- `app/src/CMS` — shared CMS helpers, including the build webhook client
- `app/src/Tasks/SeedCroixContentTask.php` — the single seed command
- `app/src/Tasks/TriggerBuildTask.php` — manual build hook command
- `app/src/GraphQL/Resolver` — read-only public API resolvers
- `app/_graphql/schema.yml` — public schema
- `app/seed` — content JSON and seed images
- `scripts/smoke.sh` — local end-to-end check
- `scripts/smoke_assert.py` — GraphQL seed-value assertions used by the smoke test
