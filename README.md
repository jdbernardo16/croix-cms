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
`SS_DEFAULT_ADMIN_USERNAME`, `SS_DEFAULT_ADMIN_PASSWORD`.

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
| Navigation links | SiteConfig plus `Label` |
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

## Smoke test

`scripts/smoke.sh` exercises the full local stack:

1. `db:build --flush`
2. Runs the seed.
3. Runs the seed again and requires `0 created, 0 updated`.
4. `graphql:build`
5. Queries every top-level field and checks for data.
6. Confirms the public schema exposes no mutations.

Requirements: `curl`, `python3`, and a running site that serves the GraphQL
endpoint. The default endpoint is `http://localhost:8000/public/graphql`; the
script exits non-zero on any failure.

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
- `app/src/Tasks/SeedCroixContentTask.php` — the single seed command
- `app/src/GraphQL/Resolver` — read-only public API resolvers
- `app/_graphql/schema.yml` — public schema
- `app/seed` — content JSON and seed images
- `scripts/smoke.sh` — local end-to-end check
