#!/usr/bin/env python3
"""Assertions for the GraphQL responses exercised by scripts/smoke.sh.

Usage:
    python3 scripts/smoke_assert.py <label> [--slug SLUG] < response.json
    python3 scripts/smoke_assert.py --mutation < response.json
    python3 scripts/smoke_assert.py --seed-totals < seed-output.txt
    python3 scripts/smoke_assert.py --self-test

The expected values mirror app/seed/*.json. Update them when the seed content
changes; the smoke test is intentionally content-aware.
"""

import json
import re
import sys


def fail(message: str) -> None:
    print(f"FAIL: {message}", file=sys.stderr)
    raise SystemExit(1)


def equal(value, expected, path, errors):
    if value != expected:
        errors.append(f"{path} is {value!r}, expected {expected!r}")


def non_empty(value, path, errors):
    if not isinstance(value, str) or value == "":
        errors.append(f"{path} must be a non-empty string")


def mapping(value, path, errors):
    if not isinstance(value, dict):
        errors.append(f"{path} must be an object")
        return {}

    return value


def listing(value, expected_length, path, errors):
    if not isinstance(value, list):
        errors.append(f"{path} must be a list")
        return []

    if len(value) != expected_length:
        errors.append(f"{path} length {len(value)} != {expected_length}")

    return value


def image(value, path, errors):
    value = mapping(value, path, errors)

    if not value:
        return

    url = value.get("URL")
    non_empty(url, f"{path}.URL", errors)

    if isinstance(url, str) and not url.startswith("/"):
        errors.append(f"{path}.URL must start with /")

    width = value.get("Width")
    height = value.get("Height")

    if not isinstance(width, int) or width <= 0:
        errors.append(f"{path}.Width must be a positive integer")

    if not isinstance(height, int) or height <= 0:
        errors.append(f"{path}.Height must be a positive integer")


PROJECT_SLUGS = [
    "cultural-center-philippines",
    "nscr-malolos-clark",
    "arena-di-verona",
    "habitats-alula",
    "benetton-headquarters",
    "aldrovandi-sheraton-spa",
    "jw-marriott-jeju",
    "signature-retail-dining",
]

NAV_ITEMS = [
    ("Work", "/work", 1, True),
    ("Services", "/services", 2, True),
    ("Studio", "/studio", 3, True),
    ("Team", "/studio/team", 4, True),
    ("Contact", "/contact", 5, True),
]


def check_site_settings(data, slug):
    errors = []
    settings = mapping(data.get("siteSettings"), "siteSettings", errors)

    if not settings:
        return errors

    equal(settings.get("SiteName"), "CROIX Lighting Design Studio", "siteSettings.SiteName", errors)
    equal(settings.get("Tagline"), "Light, resolved.", "siteSettings.Tagline", errors)
    equal(settings.get("Email"), "info@croixlighting.com.ph", "siteSettings.Email", errors)

    items = listing(settings.get("NavItems"), len(NAV_ITEMS), "siteSettings.NavItems", errors)

    for index, (item, expected) in enumerate(zip(items, NAV_ITEMS)):
        item = mapping(item, f"siteSettings.NavItems[{index}]", errors)
        label, url, sort_order, show_in_footer = expected
        equal(item.get("Label"), label, f"siteSettings.NavItems[{index}].Label", errors)
        equal(item.get("URL"), url, f"siteSettings.NavItems[{index}].URL", errors)
        equal(item.get("SortOrder"), sort_order, f"siteSettings.NavItems[{index}].SortOrder", errors)
        equal(item.get("ShowInFooter"), show_in_footer, f"siteSettings.NavItems[{index}].ShowInFooter", errors)

    return errors


def check_home_page(data, slug):
    errors = []
    page = mapping(data.get("homePage"), "homePage", errors)

    if not page:
        return errors

    equal(page.get("Title"), "Home", "homePage.Title", errors)
    equal(page.get("URLSegment"), "home", "homePage.URLSegment", errors)
    image(page.get("HeroImage"), "homePage.HeroImage", errors)

    cards = listing(page.get("DisciplineCards"), 2, "homePage.DisciplineCards", errors)

    if len(cards) >= 1:
        card = mapping(cards[0], "homePage.DisciplineCards[0]", errors)
        equal(card.get("Title"), "Gallery light", "homePage.DisciplineCards[0].Title", errors)
        image(card.get("Image"), "homePage.DisciplineCards[0].Image", errors)

    stats = listing(page.get("StatItems"), 4, "homePage.StatItems", errors)

    if len(stats) >= 1:
        stat = mapping(stats[0], "homePage.StatItems[0]", errors)
        equal(stat.get("Value"), "35–55%", "homePage.StatItems[0].Value", errors)
        equal(stat.get("Label"), "Lower consultancy fees", "homePage.StatItems[0].Label", errors)

    steps = listing(page.get("StepItems"), 5, "homePage.StepItems", errors)

    if len(steps) >= 1:
        step = mapping(steps[0], "homePage.StepItems[0]", errors)
        equal(step.get("Title"), "Concept & simulation", "homePage.StepItems[0].Title", errors)

    return errors


def check_work_page(data, slug):
    errors = []
    page = mapping(data.get("workPage"), "workPage", errors)

    if not page:
        return errors

    equal(page.get("Title"), "Work", "workPage.Title", errors)
    equal(page.get("URLSegment"), "work", "workPage.URLSegment", errors)
    equal(page.get("NoteLabel"), "A note on imagery", "workPage.NoteLabel", errors)
    equal(page.get("CtaTitle"), "Add your building to the set.", "workPage.CtaTitle", errors)

    stats = listing(page.get("HeroStats"), 4, "workPage.HeroStats", errors)

    if len(stats) >= 1:
        stat = mapping(stats[0], "workPage.HeroStats[0]", errors)
        equal(stat.get("Value"), "08", "workPage.HeroStats[0].Value", errors)
        equal(stat.get("Label"), "Projects", "workPage.HeroStats[0].Label", errors)

    return errors


def check_projects(data, slug):
    errors = []
    projects = listing(data.get("projects"), len(PROJECT_SLUGS), "projects", errors)

    for index, (project, expected_slug) in enumerate(zip(projects, PROJECT_SLUGS)):
        project = mapping(project, f"projects[{index}]", errors)
        equal(project.get("URLSegment"), expected_slug, f"projects[{index}].URLSegment", errors)
        non_empty(project.get("Title"), f"projects[{index}].Title", errors)
        equal(project.get("SortOrder"), index + 1, f"projects[{index}].SortOrder", errors)

    return errors


def check_project(data, slug):
    errors = []

    if not slug:
        errors.append("project(slug) check requires --slug")
        return errors

    project = mapping(data.get("project"), "project", errors)

    if not project:
        return errors

    equal(project.get("URLSegment"), slug, "project.URLSegment", errors)
    non_empty(project.get("Title"), "project.Title", errors)
    image(project.get("HeroImage"), "project.HeroImage", errors)

    gallery = listing(project.get("Gallery"), 3, "project.Gallery", errors)

    for index, item in enumerate(gallery):
        item = mapping(item, f"project.Gallery[{index}]", errors)
        non_empty(item.get("Alt"), f"project.Gallery[{index}].Alt", errors)
        image(item.get("Image"), f"project.Gallery[{index}].Image", errors)

    return errors


def check_services_page(data, slug):
    errors = []
    page = mapping(data.get("servicesPage"), "servicesPage", errors)

    if not page:
        return errors

    equal(page.get("Title"), "Services", "servicesPage.Title", errors)
    equal(page.get("URLSegment"), "services", "servicesPage.URLSegment", errors)

    audiences = listing(page.get("Audiences"), 4, "servicesPage.Audiences", errors)

    if len(audiences) >= 1:
        audience = mapping(audiences[0], "servicesPage.Audiences[0]", errors)
        equal(audience.get("Label"), "Owners & developers", "servicesPage.Audiences[0].Label", errors)
        equal(
            audience.get("Title"),
            "Prevent budget overruns and rework.",
            "servicesPage.Audiences[0].Title",
            errors,
        )

    packages = listing(page.get("ServicePackages"), 3, "servicesPage.ServicePackages", errors)

    if len(packages) >= 1:
        package = mapping(packages[0], "servicesPage.ServicePackages[0]", errors)
        equal(
            package.get("Name"),
            "Partner Lighting Consultant",
            "servicesPage.ServicePackages[0].Name",
            errors,
        )

    phases = listing(page.get("ServicePhases"), 5, "servicesPage.ServicePhases", errors)

    if len(phases) >= 1:
        phase = mapping(phases[0], "servicesPage.ServicePhases[0]", errors)
        equal(phase.get("Title"), "Concept & simulation", "servicesPage.ServicePhases[0].Title", errors)

    return errors


def check_studio_page(data, slug):
    errors = []
    page = mapping(data.get("studioPage"), "studioPage", errors)

    if not page:
        return errors

    equal(page.get("Title"), "Studio", "studioPage.Title", errors)
    equal(page.get("URLSegment"), "studio", "studioPage.URLSegment", errors)
    image(page.get("WhoImage"), "studioPage.WhoImage", errors)

    timeline = listing(page.get("TimelineItems"), 6, "studioPage.TimelineItems", errors)

    if len(timeline) >= 1:
        item = mapping(timeline[0], "studioPage.TimelineItems[0]", errors)
        equal(
            item.get("Title"),
            "Rooms that only worked when the light was right",
            "studioPage.TimelineItems[0].Title",
            errors,
        )

    models = listing(page.get("ModelCards"), 2, "studioPage.ModelCards", errors)

    if len(models) >= 1:
        model = mapping(models[0], "studioPage.ModelCards[0]", errors)
        equal(model.get("Title"), "Creative direction", "studioPage.ModelCards[0].Title", errors)

    principles = listing(page.get("Principles"), 4, "studioPage.Principles", errors)

    if len(principles) >= 1:
        principle = mapping(principles[0], "studioPage.Principles[0]", errors)
        equal(principle.get("Title"), "Human comfort first", "studioPage.Principles[0].Title", errors)

    return errors


def check_team_page(data, slug):
    errors = []
    page = mapping(data.get("teamPage"), "teamPage", errors)

    if not page:
        return errors

    equal(page.get("Title"), "Team", "teamPage.Title", errors)
    equal(page.get("URLSegment"), "team", "teamPage.URLSegment", errors)

    members = listing(page.get("TeamMembers"), 5, "teamPage.TeamMembers", errors)

    if len(members) >= 1:
        member = mapping(members[0], "teamPage.TeamMembers[0]", errors)
        name = member.get("Name")
        non_empty(name, "teamPage.TeamMembers[0].Name", errors)

        if isinstance(name, str) and not (name.startswith("Jonathan") and name.endswith("Dela Cruz")):
            errors.append(f"teamPage.TeamMembers[0].Name is {name!r}, expected Jonathan Dela Cruz")

        image(member.get("Portrait"), "teamPage.TeamMembers[0].Portrait", errors)

    groups = listing(page.get("BenchGroups"), 3, "teamPage.BenchGroups", errors)

    if len(groups) >= 1:
        group = mapping(groups[0], "teamPage.BenchGroups[0]", errors)
        equal(
            group.get("Title"),
            "Electrical & lighting engineers",
            "teamPage.BenchGroups[0].Title",
            errors,
        )

    return errors


def check_contact_page(data, slug):
    errors = []
    page = mapping(data.get("contactPage"), "contactPage", errors)

    if not page:
        return errors

    equal(page.get("Title"), "Contact", "contactPage.Title", errors)
    equal(page.get("URLSegment"), "contact", "contactPage.URLSegment", errors)

    steps = listing(page.get("ContactSteps"), 3, "contactPage.ContactSteps", errors)

    if len(steps) >= 1:
        step = mapping(steps[0], "contactPage.ContactSteps[0]", errors)
        equal(step.get("Title"), "We review the drawings", "contactPage.ContactSteps[0].Title", errors)

    return errors


def check_legal_page(data, label):
    expected = {
        "legalPage(privacy)": ("privacy", "Privacy notice"),
        "legalPage(terms)": ("terms", "Terms of use"),
    }.get(label if isinstance(label, str) else "")

    errors = []
    page = mapping(data.get("legalPage"), "legalPage", errors)

    if not page or not expected:
        return errors

    url_segment, title = expected
    equal(page.get("Title"), title, "legalPage.Title", errors)
    equal(page.get("URLSegment"), url_segment, "legalPage.URLSegment", errors)
    equal(page.get("LastUpdated"), "2026-11-26", "legalPage.LastUpdated", errors)

    content = page.get("Content")

    if not isinstance(content, str) or len(content) < 1000:
        errors.append("legalPage.Content must contain the seeded document body")

    return errors


CHECKERS = {
    "siteSettings": check_site_settings,
    "homePage": check_home_page,
    "workPage": check_work_page,
    "projects": check_projects,
    "project(slug)": check_project,
    "servicesPage": check_services_page,
    "studioPage": check_studio_page,
    "teamPage": check_team_page,
    "contactPage": check_contact_page,
    "legalPage(privacy)": check_legal_page,
    "legalPage(terms)": check_legal_page,
}


def validate_query(label, data, slug):
    if not isinstance(data, dict) or not data:
        return ["empty data"]

    checker = CHECKERS.get(label)

    if checker is None:
        return [f"no expectations defined for {label}"]

    if label.startswith("legalPage"):
        # The legal checker uses the query label, not the resolved slug.
        return checker(data, label)

    return checker(data, slug)


def validate_mutation(data):
    errors = []

    if not isinstance(data, dict):
        return ["data is missing"]

    if "__schema" not in data:
        return ["data.__schema is missing"]

    schema = data.get("__schema")

    if not isinstance(schema, dict):
        return ["data.__schema is not an object"]

    if "mutationType" not in schema:
        return ["data.__schema.mutationType is missing"]

    if schema["mutationType"] is not None:
        return [f"public schema exposes mutations: {schema['mutationType']}"]

    return errors


SEED_TOTAL_PATTERNS = [
    re.compile(r"^\s*(?P<label>.+?): \d+ created, \d+ updated \((?P<total>\d+) total\)$"),
    re.compile(r"^\s*(?P<label>.+?): \d+ published \((?P<total>\d+) total\)$"),
]


def parse_seed_totals(output):
    # Keep order and duplicates: the seed reports "StatItems" for both the
    # home page and the work page.
    totals = []

    for line in output.splitlines():
        for pattern in SEED_TOTAL_PATTERNS:
            match = pattern.match(line)

            if match:
                totals.append((match.group("label"), int(match.group("total"))))
                break

    return totals


def load_payload():
    raw = sys.stdin.read()

    try:
        payload = json.loads(raw)
    except json.JSONDecodeError as error:
        fail(f"invalid JSON response ({error}): {raw[:300]}")

    if not isinstance(payload, dict):
        fail("response is not a JSON object")

    if payload.get("errors"):
        fail(f"GraphQL errors: {payload['errors']}")

    return payload


def run_self_test():
    errors = validate_query("homePage", {"homePage": {"Title": None, "URLSegment": "home"}}, None)

    if not errors:
        fail("self-test: a null homePage.Title was accepted")

    if not validate_mutation({}):
        fail("self-test: missing data.__schema was accepted")

    if not validate_mutation({"__schema": {}}):
        fail("self-test: missing __schema.mutationType was accepted")

    if validate_mutation({"__schema": {"mutationType": None}}):
        fail("self-test: a null mutationType was rejected")


def main():
    args = sys.argv[1:]

    if args == ["--self-test"]:
        run_self_test()
        print("ok   assertion self-test")
        return

    if args == ["--seed-totals"]:
        totals = parse_seed_totals(sys.stdin.read())

        if not totals:
            fail("seed output contained no record totals")

        for label, total in totals:
            print(f"{label}={total}")

        return

    if args == ["--mutation"]:
        payload = load_payload()
        errors = validate_mutation(payload.get("data"))

        if errors:
            fail("; ".join(errors))

        print("ok   public schema exposes no mutations")
        return

    if not args:
        fail("usage: smoke_assert.py <label> [--slug SLUG] | --mutation | --seed-totals | --self-test")

    label = args[0]
    slug = None

    if "--slug" in args:
        position = args.index("--slug")

        if position + 1 >= len(args):
            fail("--slug requires a value")

        slug = args[position + 1]

    payload = load_payload()
    errors = validate_query(label, payload.get("data"), slug)

    if errors:
        fail(f"{label}: " + "; ".join(errors))

    print(f"ok   {label}")


if __name__ == "__main__":
    main()
