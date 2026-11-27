<?php

namespace App\GraphQL\Resolver;

use App\PageTypes\HomePage;
use App\PageTypes\ProjectPage;
use GraphQL\Type\Definition\ResolveInfo;
use SilverStripe\ORM\DataList;
use SilverStripe\Versioned\Versioned;

/**
 * Resolvers for page content exposed to the public build.
 *
 * The public schema is read-only, so every resolver reads the published stage
 * directly and applies its own filtering instead of relying on GraphQL
 * read/readOne query plugins.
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

        return $page;
    }

    /**
     * Every published project, ordered for the work index.
     */
    public static function resolveProjects(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): DataList {
        return Versioned::get_by_stage(ProjectPage::class, Versioned::LIVE)
            ->sort('SortOrder ASC, ID ASC');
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

        return $page;
    }
}
