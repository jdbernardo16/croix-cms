<?php

namespace App\Models;

use App\PageTypes\ProjectPage;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Permission;
use SilverStripe\Versioned\Versioned;

/**
 * A single gallery plate owned by {@see ProjectPage}.
 */
class GalleryImage extends DataObject
{
    private static $db = [
        'SeedKey' => 'Varchar(100)',
        'Alt' => 'Varchar(255)',
        'Caption' => 'Varchar(255)',
        'SortOrder' => 'Int',
    ];

    private static $extensions = [
        Versioned::class,
    ];

    private static $has_one = [
        'Image' => Image::class,
        'ProjectPage' => ProjectPage::class,
    ];

    private static $owns = [
        'Image',
    ];

    private static $table_name = 'App_GalleryImage';

    private static $default_sort = 'SortOrder ASC, ID ASC';

    private static $summary_fields = [
        'Caption' => 'Caption',
        'Alt' => 'Alt text',
        'SortOrder' => 'Sort order',
    ];

    private static $field_labels = [
        'Alt' => 'Alt text',
        'SortOrder' => 'Sort order',
    ];

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        // The owning ProjectPage is assigned by the grid field relation.
        $fields->removeByName(['ProjectPageID', 'SeedKey']);

        // Replace the scaffolded upload field so seed assets keep a known folder.
        $fields->replaceField(
            'Image',
            UploadField::create('Image', 'Image')
                ->setFolderName('Uploads/Seed/Projects')
                ->setAllowedExtensions(['jpg', 'jpeg', 'png', 'webp'])
        );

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
    private function getOwningPage(): ?ProjectPage
    {
        $page = $this->ProjectPage();

        return $page && $page->exists() ? $page : null;
    }
}
