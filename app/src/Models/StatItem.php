<?php

namespace App\Models;

use App\PageTypes\HomePage;
use App\PageTypes\WorkPage;
use Page;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Permission;
use SilverStripe\Versioned\Versioned;

/**
 * A single evidence statistic owned by {@see HomePage} or {@see WorkPage}.
 */
class StatItem extends DataObject
{
    private static $db = [
        'SeedKey' => 'Varchar(100)',
        'Value' => 'Varchar(50)',
        'Label' => 'Varchar(255)',
        'Note' => 'Text',
        'SortOrder' => 'Int',
    ];

    private static $extensions = [
        Versioned::class,
    ];

    private static $has_one = [
        'HomePage' => HomePage::class,
        'WorkPage' => WorkPage::class,
    ];

    private static $table_name = 'App_StatItem';

    private static $default_sort = 'SortOrder ASC, ID ASC';

    private static $summary_fields = [
        'Value' => 'Value',
        'Label' => 'Label',
        'SortOrder' => 'Sort order',
    ];

    private static $field_labels = [
        'Note' => 'Supporting note',
        'SortOrder' => 'Sort order',
    ];

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        // The owning page is assigned by the grid field relation.
        $fields->removeByName(['HomePageID', 'WorkPageID', 'SeedKey']);

        return $fields;
    }

    public function canView($member = null)
    {
        return $this->getOwningPage()?->canView($member)
            ?? Permission::check('CMS_ACCESS_CMSMain', 'any', $member);
    }

    public function canEdit($member = null)
    {
        return $this->getOwningPage()?->canEdit($member)
            ?? Permission::check('CMS_ACCESS_CMSMain', 'any', $member);
    }

    public function canCreate($member = null, $context = [])
    {
        return $this->getOwningPage()?->canEdit($member)
            ?? Permission::check('CMS_ACCESS_CMSMain', 'any', $member);
    }

    public function canDelete($member = null)
    {
        return $this->getOwningPage()?->canEdit($member)
            ?? Permission::check('CMS_ACCESS_CMSMain', 'any', $member);
    }

    /**
     * Permissions follow the page that owns this record, so CMS editors can
     * manage repeaters without full ADMIN rights. Unsaved records (e.g. the
     * add-new form) fall back to CMS access.
     */
    private function getOwningPage(): ?Page
    {
        foreach ([$this->WorkPage(), $this->HomePage()] as $page) {
            if ($page && $page->exists()) {
                return $page;
            }
        }

        return null;
    }
}
