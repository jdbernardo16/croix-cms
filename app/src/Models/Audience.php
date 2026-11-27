<?php

namespace App\Models;

use App\Models\Concerns\OwnedByPage;
use App\PageTypes\ServicesPage;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\Versioned;

/**
 * A single audience tab owned by {@see ServicesPage}.
 */
class Audience extends DataObject
{
    use OwnedByPage;

    private static $db = [
        'SeedKey' => 'Varchar(100)',
        'Label' => 'Varchar(255)',
        'Title' => 'Varchar(255)',
        'Intro' => 'Text',
        'Points' => 'Text',
        'Outcome' => 'Text',
        'SortOrder' => 'Int',
    ];

    private static $extensions = [
        Versioned::class,
    ];

    private static $has_one = [
        'ServicesPage' => ServicesPage::class,
    ];

    private static $table_name = 'App_Audience';

    private static $default_sort = 'SortOrder ASC, ID ASC';

    private static $summary_fields = [
        'Label' => 'Label',
        'Title' => 'Title',
        'SortOrder' => 'Sort order',
    ];

    private static $field_labels = [
        'Label' => 'Tab label',
        'Intro' => 'Intro copy',
        'Points' => 'Points (one per line)',
        'Outcome' => 'Outcome',
        'SortOrder' => 'Sort order',
    ];

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        // The owning ServicesPage is assigned by the grid field relation.
        $fields->removeByName(['ServicesPageID', 'SeedKey']);

        return $fields;
    }

    /**
     * Permissions follow the page that owns this record, so CMS editors can
     * manage repeaters without full ADMIN rights. Unsaved records (e.g. the
     * add-new form) fall back to CMS access.
     */
    private function getOwningPage(): ?ServicesPage
    {
        $page = $this->ServicesPage();

        return $page && $page->exists() ? $page : null;
    }
}
