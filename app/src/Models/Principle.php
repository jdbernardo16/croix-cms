<?php

namespace App\Models;

use App\Models\Concerns\OwnedByPage;
use App\PageTypes\StudioPage;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\Versioned;

/**
 * A single studio principle owned by {@see StudioPage}.
 */
class Principle extends DataObject
{
    use OwnedByPage;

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
        'StudioPage' => StudioPage::class,
    ];

    private static $table_name = 'App_Principle';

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

        // The owning StudioPage is assigned by the grid field relation.
        $fields->removeByName(['StudioPageID', 'SeedKey']);

        return $fields;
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
