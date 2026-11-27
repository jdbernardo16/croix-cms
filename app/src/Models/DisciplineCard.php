<?php

namespace App\Models;

use App\CMS\SeedFolders;
use App\Models\Concerns\OwnedByPage;
use App\PageTypes\HomePage;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\Versioned;

/**
 * A single discipline panel owned by {@see HomePage}.
 */
class DisciplineCard extends DataObject
{
    use OwnedByPage;

    private static $db = [
        'SeedKey' => 'Varchar(100)',
        'Number' => 'Varchar(50)',
        'Title' => 'Varchar(255)',
        'Body' => 'Text',
        'Meta' => 'Varchar(255)',
        'ImageAlt' => 'Varchar(255)',
        'SortOrder' => 'Int',
    ];

    private static $extensions = [
        Versioned::class,
    ];

    private static $has_one = [
        'Image' => Image::class,
        'HomePage' => HomePage::class,
    ];

    private static $owns = [
        'Image',
    ];

    private static $table_name = 'App_DisciplineCard';

    private static $default_sort = 'SortOrder ASC, ID ASC';

    private static $summary_fields = [
        'Number' => 'Number',
        'Title' => 'Title',
        'SortOrder' => 'Sort order',
    ];

    private static $field_labels = [
        'Number' => 'Eyebrow number',
        'Body' => 'Body copy',
        'Meta' => 'Meta line',
        'ImageAlt' => 'Image alt text',
        'SortOrder' => 'Sort order',
    ];

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        // The owning HomePage is assigned by the grid field relation.
        $fields->removeByName(['HomePageID', 'SeedKey']);

        // Replace the scaffolded upload field so seed assets keep a known folder.
        $fields->replaceField(
            'Image',
            UploadField::create('Image', 'Image')
                ->setFolderName(SeedFolders::HOME)
                ->setAllowedExtensions(['jpg', 'jpeg', 'png', 'webp'])
        );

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
