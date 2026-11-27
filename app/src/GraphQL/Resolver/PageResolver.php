<?php

namespace App\GraphQL\Resolver;

use App\PageTypes\HomePage;
use App\PageTypes\ProjectPage;
use GraphQL\Type\Definition\ResolveInfo;
use SilverStripe\GraphQL\QueryHandler\UserContextProvider;
use SilverStripe\Model\List\SS_List;
use SilverStripe\Security\Member;
use SilverStripe\Versioned\Versioned;

/**
 * Resolvers for page content exposed to the public build.
 *
 * The public schema is read-only, so every resolver reads the published stage
 * directly and applies its own filtering instead of relying on GraphQL
 * read/readOne query plugins. Records are additionally filtered through
 * `canView()` for the requesting member so a page restricted in the CMS does
 * not leak through the anonymous endpoint.
 */
class PageResolver
{
    /**
     * The published home page singleton.
     */
    public static function resolveHomePage(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): ?HomePage {
        /** @var HomePage|null $page */
        $page = Versioned::get_by_stage(HomePage::class, Versioned::LIVE)->first();

        if (!$page || !$page->canView(self::getMember($context))) {
            return null;
        }

        return $page;
    }

    /**
     * Every published project visible to the requesting member, ordered for
     * the work index.
     */
    public static function resolveProjects(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): SS_List {
        $member = self::getMember($context);

        return Versioned::get_by_stage(ProjectPage::class, Versioned::LIVE)
            ->sort('SortOrder ASC, ID ASC')
            ->filterByCallback(
                fn (ProjectPage $page): bool => $page->canView($member)
            );
    }

    /**
     * A single published project selected by its URL segment.
     */
    public static function resolveProject(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): ?ProjectPage {
        $slug = trim((string) ($args['slug'] ?? ''));

        if ($slug === '') {
            return null;
        }

        /** @var ProjectPage|null $page */
        $page = Versioned::get_by_stage(ProjectPage::class, Versioned::LIVE)
            ->filter('URLSegment', $slug)
            ->first();

        if (!$page || !$page->canView(self::getMember($context))) {
            return null;
        }

        return $page;
    }

    /**
     * Member behind the current GraphQL request, or null for anonymous calls.
     */
    private static function getMember(mixed $context): ?Member
    {
        return is_array($context) ? UserContextProvider::get($context) : null;
    }
}
