<?php

namespace App\Extensions;

use App\CMS\BuildTrigger;
use SilverStripe\Core\Extension;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * Requests a static-site rebuild when published content changes.
 */
class BuildTriggerExtension extends Extension
{
    /**
     * @param mixed $original Previously published version, if any.
     */
    public function onAfterPublish($original = null): void
    {
        BuildTrigger::queue('publish');
    }

    public function onAfterUnpublish(): void
    {
        BuildTrigger::queue('unpublish');
    }

    /**
     * SiteConfig is not versioned, so its changes are saved rather than published.
     *
     * @param mixed $dummy Unused hook argument passed by DataObject.
     */
    public function onAfterWrite($dummy = null): void
    {
        if ($this->owner instanceof SiteConfig) {
            BuildTrigger::queue('siteconfig');
        }
    }
}
