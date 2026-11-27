<?php

namespace App\Models;

use App\Models\Concerns\OwnedByPage;
use App\PageTypes\TeamPage;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\Versioned;

/**
 * A single wider-bench group owned by {@see TeamPage}.
 */
class BenchGroup extends DataObject
{
    use OwnedByPage;

    private static $db = [
        'SeedKey' => 'Varchar(100)',
        'Title' => 'Varchar(255)',
        'Body' => 'Text',
        'SortOrder' => 'Int',
    ];

    private static $extensions = [
        Versioned::class,
    ];

    private static $has_one = [
        'TeamPage' => TeamPage::class,
    ];

    private static $table_name = 'App_BenchGroup';

    private static $default_sort = 'SortOrder ASC, ID ASC';

    private static $summary_fields = [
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

        // The owning TeamPage is assigned by the grid field relation.
        $fields->removeByName(['TeamPageID', 'SeedKey']);

        return $fields;
    }

    /**
     * Permissions follow the page that owns this record, so CMS editors can
     * manage repeaters without full ADMIN rights. Unsaved records (e.g. the
     * add-new form) fall back to CMS access.
     */
    private function getOwningPage(): ?TeamPage
    {
        $page = $this->TeamPage();

        return $page && $page->exists() ? $page : null;
    }
}
