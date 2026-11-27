<?php

namespace App\Models;

use App\Models\Concerns\OwnedByPage;
use App\PageTypes\HomePage;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\Versioned;

/**
 * A single delivery phase owned by {@see HomePage}.
 */
class StepItem extends DataObject
{
    use OwnedByPage;

    private static $db = [
        'SeedKey' => 'Varchar(100)',
        'Title' => 'Varchar(255)',
        'Note' => 'Text',
        'SortOrder' => 'Int',
    ];

    private static $extensions = [
        Versioned::class,
    ];

    private static $has_one = [
        'HomePage' => HomePage::class,
    ];

    private static $table_name = 'App_StepItem';

    private static $default_sort = 'SortOrder ASC, ID ASC';

    private static $summary_fields = [
        'Title' => 'Title',
        'Note' => 'Note',
        'SortOrder' => 'Sort order',
    ];

    private static $field_labels = [
        'SortOrder' => 'Sort order',
    ];

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        // The owning HomePage is assigned by the grid field relation.
        $fields->removeByName(['HomePageID', 'SeedKey']);

        return $fields;
    }

    /**
     * Permissions follow the page that owns this record, so CMS editors can
     * manage repeaters without full ADMIN rights. Unsaved records (e.g. the
     * add-new form) fall back to CMS access.
     */
    private function getOwningPage(): ?HomePage
    {
        $page = $this->HomePage();

        return $page && $page->exists() ? $page : null;
    }
}
