<?php

namespace App\GraphQL\Resolver;

use App\PageTypes\ContactPage;
use App\PageTypes\HomePage;
use App\PageTypes\LegalPage;
use App\PageTypes\ProjectPage;
use App\PageTypes\ServicesPage;
use App\PageTypes\StudioPage;
use App\PageTypes\TeamPage;
use App\PageTypes\WorkPage;
use GraphQL\Type\Definition\ResolveInfo;
use SilverStripe\CMS\Model\SiteTree;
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
        $page = self::resolvePublishedSingleton(HomePage::class, $context);

        return $page instanceof HomePage ? $page : null;
    }

    /**
     * The published work index singleton.
     */
    public static function resolveWorkPage(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): ?WorkPage {
        $page = self::resolvePublishedSingleton(WorkPage::class, $context);

        return $page instanceof WorkPage ? $page : null;
    }

    /**
     * The published services singleton.
     */
    public static function resolveServicesPage(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): ?ServicesPage {
        $page = self::resolvePublishedSingleton(ServicesPage::class, $context);

        return $page instanceof ServicesPage ? $page : null;
    }

    /**
     * The published studio singleton.
     */
    public static function resolveStudioPage(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): ?StudioPage {
        $page = self::resolvePublishedSingleton(StudioPage::class, $context);

        return $page instanceof StudioPage ? $page : null;
    }

    /**
     * The published team singleton.
     */
    public static function resolveTeamPage(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): ?TeamPage {
        $page = self::resolvePublishedSingleton(TeamPage::class, $context);

        return $page instanceof TeamPage ? $page : null;
    }

    /**
     * The published contact singleton.
     */
    public static function resolveContactPage(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): ?ContactPage {
        $page = self::resolvePublishedSingleton(ContactPage::class, $context);

        return $page instanceof ContactPage ? $page : null;
    }

    /**
     * A published legal document selected by its URL segment.
     */
    public static function resolveLegalPage(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): ?LegalPage {
        $slug = trim((string) ($args['slug'] ?? ''));

        if ($slug === '') {
            return null;
        }

        /** @var LegalPage|null $page */
        $page = Versioned::get_by_stage(LegalPage::class, Versioned::LIVE)
            ->filter('URLSegment', $slug)
            ->first();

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
     * The first published page of a singleton type, when visible to the
     * requesting member.
     *
     * @param class-string<SiteTree> $pageClass
     */
    private static function resolvePublishedSingleton(string $pageClass, mixed $context): ?SiteTree
    {
        /** @var SiteTree|null $page */
        $page = Versioned::get_by_stage($pageClass, Versioned::LIVE)->first();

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
