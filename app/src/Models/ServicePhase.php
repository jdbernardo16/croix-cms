<?php

namespace App\Models;

use App\Models\Concerns\OwnedByPage;
use App\PageTypes\ServicesPage;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\Versioned;

/**
 * A single delivery phase owned by {@see ServicesPage}.
 */
class ServicePhase extends DataObject
{
    use OwnedByPage;

    private static $db = [
        'SeedKey' => 'Varchar(100)',
        'Number' => 'Varchar(20)',
        'Title' => 'Varchar(255)',
        'Receive' => 'Text',
        'Helps' => 'Text',
        'SortOrder' => 'Int',
    ];

    private static $extensions = [
        Versioned::class,
    ];

    private static $has_one = [
        'ServicesPage' => ServicesPage::class,
    ];

    private static $table_name = 'App_ServicePhase';

    private static $default_sort = 'SortOrder ASC, ID ASC';

    private static $summary_fields = [
        'Number' => 'Number',
        'Title' => 'Title',
        'SortOrder' => 'Sort order',
    ];

    private static $field_labels = [
        'Receive' => 'What you receive',
        'Helps' => 'How it helps',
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
