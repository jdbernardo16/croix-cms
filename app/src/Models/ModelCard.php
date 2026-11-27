<?php

namespace App\Models;

use App\PageTypes\StudioPage;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Permission;
use SilverStripe\Versioned\Versioned;

/**
 * A single practice-model card owned by {@see StudioPage}.
 */
class ModelCard extends DataObject
{
    private static $db = [
        'SeedKey' => 'Varchar(100)',
        'Label' => 'Varchar(255)',
        'Meta' => 'Varchar(100)',
        'Title' => 'Varchar(255)',
        'Body' => 'Text',
        'Points' => 'Text',
        'SortOrder' => 'Int',
    ];

    private static $extensions = [
        Versioned::class,
    ];

    private static $has_one = [
        'StudioPage' => StudioPage::class,
    ];

    private static $table_name = 'App_ModelCard';

    private static $default_sort = 'SortOrder ASC, ID ASC';

    private static $summary_fields = [
        'Label' => 'Label',
        'Title' => 'Title',
        'SortOrder' => 'Sort order',
    ];

    private static $field_labels = [
        'Body' => 'Body copy',
        'Points' => 'Points (one per line)',
        'SortOrder' => 'Sort order',
    ];

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        // The owning StudioPage is assigned by the grid field relation.
        $fields->removeByName(['StudioPageID', 'SeedKey']);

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
    private function getOwningPage(): ?StudioPage
    {
        $page = $this->StudioPage();

        return $page && $page->exists() ? $page : null;
    }
}
