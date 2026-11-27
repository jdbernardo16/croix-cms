#!/usr/bin/env bash
#
# End-to-end smoke test for the CROIX CMS content API.
#
# Checks:
#   1. The database schema builds.
#   2. The seed imports the content and publishes pages it creates.
#   3. A second seed run is a no-op and does not change any record totals.
#   4. An editor-unpublished page stays offline after a seed run.
#   5. The GraphQL schema builds.
#   6. Every top-level query resolves with the expected seed values.
#   7. The public schema exposes no mutations.
#
# Requires curl and python3, and a running site whose docroot contains the
# GraphQL endpoint. Override the defaults with:
#   SMOKE_BASE_URL=http://localhost:8000/public scripts/smoke.sh
#   SMOKE_GRAPHQL_URL=http://localhost:8000/public/graphql scripts/smoke.sh

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

BASE_URL="${SMOKE_BASE_URL:-http://localhost:8000/public}"
GRAPHQL_URL="${SMOKE_GRAPHQL_URL:-${BASE_URL%/}/graphql}"
SAKE="${SAKE_BIN:-vendor/bin/sake}"
ASSERT="${SMOKE_ASSERT:-scripts/smoke_assert.py}"
PHP_BIN="${PHP_BIN:-php}"
PAGE_STATE="${PAGE_STATE:-scripts/page_state.php}"

fail() {
    printf 'FAIL: %s\n' "$*" >&2
    exit 1
}

pass() {
    printf 'ok   %s\n' "$*"
}

command -v curl >/dev/null 2>&1 || fail "curl is required"
command -v python3 >/dev/null 2>&1 || fail "python3 is required"
command -v "$PHP_BIN" >/dev/null 2>&1 || fail "$PHP_BIN is required"
[ -x "$SAKE" ] || fail "$SAKE is not executable"
[ -f "$ASSERT" ] || fail "$ASSERT is missing"
[ -f "$PAGE_STATE" ] || fail "$PAGE_STATE is missing"

printf '==> Building database\n'
"$SAKE" db:build --flush --no-interaction

printf '==> Seeding content\n'
first_seed="$("$SAKE" tasks:seed-croix-content --no-interaction 2>&1)"
printf '%s\n' "$first_seed"

work_state="$("$PHP_BIN" "$PAGE_STATE" status work)" \
    || fail "could not read the publish state of /work"
[ "$work_state" = "published" ] || fail "a page created by the seed was not published (got $work_state)"
pass "new seed page /work was published"

printf '==> Seeding again (idempotency)\n'
second_seed="$("$SAKE" tasks:seed-croix-content --no-interaction 2>&1)"
printf '%s\n' "$second_seed"

printf '%s\n' "$second_seed" | grep -Eq 'Seed complete: 0 created, 0 updated\.' \
    || fail "second seed run was not a no-op"

first_totals="$(printf '%s' "$first_seed" | python3 "$ASSERT" --seed-totals)" \
    || fail "could not parse record totals from the first seed run"
second_totals="$(printf '%s' "$second_seed" | python3 "$ASSERT" --seed-totals)" \
    || fail "could not parse record totals from the second seed run"

if [ "$first_totals" != "$second_totals" ]; then
    printf 'first-run totals:\n%s\n\nsecond-run totals:\n%s\n' "$first_totals" "$second_totals" >&2
    fail "record totals changed on the second seed run"
fi

pass "second seed run created/updated nothing and record totals were unchanged"

printf '==> Checking the unpublished-page policy\n'
"$PHP_BIN" "$PAGE_STATE" unpublish terms >/dev/null \
    || fail "could not unpublish /terms for the regression check"

third_seed="$("$SAKE" tasks:seed-croix-content --no-interaction 2>&1)"
printf '%s\n' "$third_seed"

printf '%s\n' "$third_seed" | grep -q 'no live version; seed fields updated in draft' \
    || fail "the seed did not warn about the unpublished page"

terms_state="$("$PHP_BIN" "$PAGE_STATE" status terms)" \
    || fail "could not read the publish state of /terms"
[ "$terms_state" = "draft" ] || fail "the seed republished an editor-unpublished page (got $terms_state)"
pass "editor-unpublished /terms stayed offline after a seed run"

"$PHP_BIN" "$PAGE_STATE" publish terms >/dev/null \
    || fail "could not restore /terms after the regression check"
terms_state="$("$PHP_BIN" "$PAGE_STATE" status terms)" \
    || fail "could not read the restored publish state of /terms"
[ "$terms_state" = "published" ] || fail "could not restore /terms (got $terms_state)"
pass "/terms was restored for the remaining checks"

printf '==> Checking smoke assertions\n'
python3 "$ASSERT" --self-test || fail "smoke assertion self-test failed"

printf '==> Building GraphQL schema\n'
"$SAKE" graphql:build --no-interaction

graphql_raw() {
    python3 -c 'import json, sys; print(json.dumps({"query": sys.argv[1]}))' "$1" \
        | curl --silent --show-error --fail-with-body --max-time 60 \
            -H 'Content-Type: application/json' \
            --data-binary @- \
            "$GRAPHQL_URL"
}

graphql_query() {
    local label="$1"
    local query="$2"
    local slug="${3:-}"
    local response

    response="$(graphql_raw "$query")" || fail "GraphQL request failed: $label"

    if [ -n "$slug" ]; then
        printf '%s' "$response" | python3 "$ASSERT" "$label" --slug "$slug"
    else
        printf '%s' "$response" | python3 "$ASSERT" "$label"
    fi
}

printf '==> Querying %s\n' "$GRAPHQL_URL"

graphql_query "siteSettings" '{ siteSettings { SiteName Tagline Email NavItems { Label URL SortOrder ShowInFooter } } }'
graphql_query "homePage" '{ homePage { Title URLSegment HeroImage { URL Width Height } DisciplineCards { Title Image { URL Width Height } } StatItems { Value Label } StepItems { Title } } }'
graphql_query "workPage" '{ workPage { Title URLSegment HeroStats { Value Label } NoteLabel CtaTitle } }'

projects_response="$(graphql_raw '{ projects { Title URLSegment SortOrder Featured } }')" \
    || fail "GraphQL request failed: projects"
printf '%s' "$projects_response" | python3 "$ASSERT" "projects"

project_slug="$(
    printf '%s' "$projects_response" | python3 -c '
import json
import sys

payload = json.load(sys.stdin)
print(payload["data"]["projects"][0]["URLSegment"])
'
)" || fail "could not derive the first project slug"

[ -n "$project_slug" ] || fail "projects returned no slug"
pass "project slug derived from projects: $project_slug"

graphql_query "project(slug)" \
    "{ project(slug: \"$project_slug\") { Title URLSegment HeroImage { URL Width Height } Gallery { Alt Image { URL Width Height } } } }" \
    "$project_slug"

graphql_query "servicesPage" '{ servicesPage { Title URLSegment Audiences { Label Title } ServicePackages { Name } ServicePhases { Title } } }'
graphql_query "studioPage" '{ studioPage { Title URLSegment WhoImage { URL Width Height } TimelineItems { Label Title } ModelCards { Title } Principles { Title } } }'
graphql_query "teamPage" '{ teamPage { Title URLSegment TeamMembers { Name Portrait { URL Width Height } } BenchGroups { Title } } }'
graphql_query "contactPage" '{ contactPage { Title URLSegment ContactSteps { Title } } }'
graphql_query "legalPage(privacy)" '{ legalPage(slug: "privacy") { Title URLSegment Content LastUpdated } }'
graphql_query "legalPage(terms)" '{ legalPage(slug: "terms") { Title URLSegment Content LastUpdated } }'

mutation_response="$(graphql_raw '{ __schema { mutationType { name } } }')" \
    || fail "GraphQL mutation check failed"
printf '%s' "$mutation_response" | python3 "$ASSERT" --mutation

printf '\nSmoke test passed.\n'
