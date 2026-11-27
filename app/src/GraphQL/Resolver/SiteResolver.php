<?php

namespace App\GraphQL\Resolver;

use SilverStripe\SiteConfig\SiteConfig;

/**
 * Resolvers for site-wide content.
 */
class SiteResolver
{
    /**
     * Return the singleton SiteConfig record behind the `siteSettings` query.
     */
    public static function resolveSiteSettings(
        mixed $object = null,
        array $args = [],
        mixed $context = null,
        mixed $info = null
    ): SiteConfig {
        return SiteConfig::current_site_config();
    }
}
