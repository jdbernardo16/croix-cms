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
        $fields->removeByName('SiteConfigID');

        return $fields;
    }
}
