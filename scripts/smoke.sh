#!/usr/bin/env bash
#
# End-to-end smoke test for the CROIX CMS content API.
#
# Checks:
#   1. The database schema builds.
#   2. The seed imports the content.
#   3. A second seed run is a no-op (idempotency).
#   4. The GraphQL schema builds.
#   5. Every top-level query resolves with data.
#   6. The public schema exposes no mutations.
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

fail() {
    printf 'FAIL: %s\n' "$*" >&2
    exit 1
}

pass() {
    printf 'ok   %s\n' "$*"
}

command -v curl >/dev/null 2>&1 || fail "curl is required"
command -v python3 >/dev/null 2>&1 || fail "python3 is required"
[ -x "$SAKE" ] || fail "$SAKE is not executable"

printf '==> Building database\n'
"$SAKE" db:build --flush --no-interaction

printf '==> Seeding content\n'
"$SAKE" tasks:seed-croix-content --no-interaction

printf '==> Seeding again (idempotency)\n'
second_seed="$("$SAKE" tasks:seed-croix-content --no-interaction 2>&1)"
printf '%s\n' "$second_seed"
printf '%s\n' "$second_seed" | grep -Eq 'Seed complete: 0 created, 0 updated\.' \
    || fail "second seed run was not a no-op"
pass "second seed run created and updated nothing"

printf '==> Building GraphQL schema\n'
"$SAKE" graphql:build --no-interaction

graphql_raw() {
    python3 -c 'import json, sys; print(json.dumps({"query": sys.argv[1]}))' "$1" \
        | curl --silent --show-error --fail-with-body --max-time 60 \
            -H 'Content-Type: application/json' \
            --data-binary @- \
            "$GRAPHQL_URL"
}

GRAPHQL_VALIDATOR=$(cat <<'PY'
import json
import sys

label = sys.argv[1]
raw = sys.stdin.read()

try:
    payload = json.loads(raw)
except json.JSONDecodeError as error:
    print(f"FAIL: {label}: invalid JSON response ({error})", file=sys.stderr)
    print(raw[:500], file=sys.stderr)
    sys.exit(1)

errors = payload.get("errors")

if errors:
    print(f"FAIL: {label}: {errors}", file=sys.stderr)
    sys.exit(1)

data = payload.get("data")

if not isinstance(data, dict) or not data:
    print(f"FAIL: {label}: empty data", file=sys.stderr)
    sys.exit(1)

empty = [key for key, value in data.items() if value is None or value == []]

if empty:
    print(f"FAIL: {label}: null or empty {', '.join(empty)}", file=sys.stderr)
    sys.exit(1)

print(f"ok   {label}")
PY
)

MUTATION_VALIDATOR=$(cat <<'PY'
import json
import sys

raw = sys.stdin.read()

try:
    payload = json.loads(raw)
except json.JSONDecodeError as error:
    print(f"FAIL: mutation check: invalid JSON response ({error})", file=sys.stderr)
    sys.exit(1)

errors = payload.get("errors")

if errors:
    print(f"FAIL: mutation check: {errors}", file=sys.stderr)
    sys.exit(1)

mutation_type = (payload.get("data") or {}).get("__schema", {}).get("mutationType")

if mutation_type is not None:
    print(f"FAIL: public schema exposes mutations: {mutation_type}", file=sys.stderr)
    sys.exit(1)

print("ok   public schema exposes no mutations")
PY
)

graphql_query() {
    local label="$1"
    local query="$2"
    local response

    response="$(graphql_raw "$query")" || fail "GraphQL request failed: $label"
    printf '%s' "$response" | python3 -c "$GRAPHQL_VALIDATOR" "$label"
}

printf '==> Querying %s\n' "$GRAPHQL_URL"

graphql_query "siteSettings" '{ siteSettings { SiteName Tagline FooterIntro Email Phone NavItems { Label URL SortOrder ShowInFooter } } }'
graphql_query "homePage" '{ homePage { Title URLSegment HeroImage { URL Width Height } DisciplineCards { Title Image { URL } } StatItems { Value Label } StepItems { Title } } }'
graphql_query "workPage" '{ workPage { Title URLSegment HeroStats { Value Label } NoteLabel CtaTitle } }'
graphql_query "projects" '{ projects { Title URLSegment SortOrder Featured } }'
graphql_query "project(slug)" '{ project(slug: "cultural-center-philippines") { Title URLSegment HeroImage { URL } Gallery { Alt Image { URL } } } }'
graphql_query "servicesPage" '{ servicesPage { Title URLSegment Audiences { Label } ServicePackages { Name } ServicePhases { Title } } }'
graphql_query "studioPage" '{ studioPage { Title URLSegment WhoImage { URL } TimelineItems { Label } ModelCards { Title } Principles { Title } } }'
graphql_query "teamPage" '{ teamPage { Title URLSegment TeamMembers { Name Portrait { URL } } BenchGroups { Title } } }'
graphql_query "contactPage" '{ contactPage { Title URLSegment ContactSteps { Title } } }'
graphql_query "legalPage(privacy)" '{ legalPage(slug: "privacy") { Title URLSegment Content LastUpdated } }'
graphql_query "legalPage(terms)" '{ legalPage(slug: "terms") { Title URLSegment Content LastUpdated } }'

mutation_response="$(graphql_raw '{ __schema { mutationType { name } } }')" \
    || fail "GraphQL mutation check failed"
printf '%s' "$mutation_response" | python3 -c "$MUTATION_VALIDATOR"

printf '\nSmoke test passed.\n'
