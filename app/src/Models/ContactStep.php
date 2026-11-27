<?php

namespace App\Models;

use App\PageTypes\ContactPage;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Permission;
use SilverStripe\Versioned\Versioned;

/**
 * A single "what happens next" step owned by {@see ContactPage}.
 */
class ContactStep extends DataObject
{
    private static $db = [
        'SeedKey' => 'Varchar(100)',
        'Number' => 'Varchar(20)',
        'Title' => 'Varchar(255)',
        'Body' => 'Text',
        'SortOrder' => 'Int',
    ];

    private static $extensions = [
        Versioned::class,
    ];

    private static $has_one = [
        'ContactPage' => ContactPage::class,
    ];

    private static $table_name = 'App_ContactStep';

    private static $default_sort = 'SortOrder ASC, ID ASC';

    private static $summary_fields = [
        'Number' => 'Number',
        'Title' => 'Title',
        'SortOrder' => 'Sort order',
    ];

    private static $field_labels = [
        'Body' => 'Body copy',
        'SortOrder' => 'Sort order',
    ];

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        // The owning ContactPage is assigned by the grid field relation.
        $fields->removeByName(['ContactPageID', 'SeedKey']);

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
    private function getOwningPage(): ?ContactPage
    {
        $page = $this->ContactPage();

        return $page && $page->exists() ? $page : null;
    }
}
