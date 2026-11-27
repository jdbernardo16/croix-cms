<?php

namespace App\Extensions;

use App\CMS\BuildTrigger;
use App\Models\NavItem;
use SilverStripe\Core\Extension;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * Requests a static-site rebuild when public content changes.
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
     * SiteConfig and its non-versioned NavItem children are saved rather than
     * published, so their writes are the public change event.
     *
     * @param mixed $dummy Unused hook argument passed by DataObject.
     */
    public function onAfterWrite($dummy = null): void
    {
        if ($this->owner instanceof SiteConfig) {
            BuildTrigger::queue('siteconfig');

            return;
        }

        if ($this->owner instanceof NavItem) {
            BuildTrigger::queue('navitem');
        }
    }

    /**
     * Removing a nav item changes the live navigation just like saving it.
     */
    public function onAfterDelete(): void
    {
        if ($this->owner instanceof NavItem) {
            BuildTrigger::queue('navitem');
        }
    }
}
