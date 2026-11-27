<?php

namespace App\Models;

use SilverStripe\ORM\DataObject;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * A single navigation link owned by {@see SiteConfig}.
 *
 * Records are ordered explicitly so editors can change the order without an
 * extra ordering module.
 */
class NavItem extends DataObject
{
    private static $db = [
        // Stable identity for seed-managed links; hidden from the CMS.
        'SeedKey' => 'Varchar(100)',
        'Label' => 'Varchar(100)',
        'URL' => 'Varchar(255)',
        'SortOrder' => 'Int',
        'ShowInFooter' => 'Boolean',
    ];

    private static $table_name = 'App_NavItem';

    private static $has_one = [
        'SiteConfig' => SiteConfig::class,
    ];

    private static $default_sort = 'SortOrder ASC, ID ASC';

    private static $summary_fields = [
        'Label' => 'Label',
        'URL' => 'URL',
        'SortOrder' => 'Sort order',
        'ShowInFooter' => 'Show in footer',
    ];

    private static $field_labels = [
        'SortOrder' => 'Sort order',
        'ShowInFooter' => 'Show in footer',
    ];

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        // The owning SiteConfig is assigned by the grid field relation.
        $fields->removeByName(['SiteConfigID', 'SeedKey']);

        return $fields;
    }

    public function canView($member = null)
    {
        return $this->getOwningSiteConfig()->canView($member);
    }

    public function canEdit($member = null)
    {
        return $this->getOwningSiteConfig()->canEdit($member);
    }

    public function canCreate($member = null, $context = [])
    {
        return $this->getOwningSiteConfig()->canEdit($member);
    }

    public function canDelete($member = null)
    {
        return $this->getOwningSiteConfig()->canEdit($member);
    }

    /**
     * Navigation permissions follow the SiteConfig they belong to, so editors
     * with EDIT_SITECONFIG can manage links without full ADMIN rights. Unsaved
     * records (e.g. the add-new singleton) fall back to the current SiteConfig.
     */
    private function getOwningSiteConfig(): SiteConfig
    {
        $siteConfig = $this->SiteConfig();

        return $siteConfig && $siteConfig->exists()
            ? $siteConfig
            : SiteConfig::current_site_config();
    }
}
