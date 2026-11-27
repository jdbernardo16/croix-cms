<?php

namespace App\Models;

use App\PageTypes\TeamPage;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Permission;
use SilverStripe\Versioned\Versioned;

/**
 * A single leadership profile owned by {@see TeamPage}.
 *
 * Team members are versioned so their portrait publishes with the page and
 * draft edits never reach the public schema.
 */
class TeamMember extends DataObject
{
    private static $db = [
        'SeedKey' => 'Varchar(100)',
        'Name' => 'Varchar(255)',
        'ShortName' => 'Varchar(255)',
        'Role' => 'Varchar(255)',
        'Location' => 'Varchar(100)',
        'Partner' => 'Boolean',
        'Bio' => 'Text',
        'Focus' => 'Text',
        'Projects' => 'Text',
        'SortOrder' => 'Int',
    ];

    private static $extensions = [
        Versioned::class,
    ];

    private static $has_one = [
        'Portrait' => Image::class,
        'TeamPage' => TeamPage::class,
    ];

    private static $owns = [
        'Portrait',
    ];

    private static $table_name = 'App_TeamMember';

    private static $default_sort = 'SortOrder ASC, ID ASC';

    private static $summary_fields = [
        'ShortName' => 'Name',
        'Role' => 'Role',
        'Location' => 'Location',
        'SortOrder' => 'Sort order',
    ];

    private static $field_labels = [
        'ShortName' => 'Short name',
        'Bio' => 'Bio paragraphs (one per line)',
        'Focus' => 'Focus (one per line)',
        'Projects' => 'Selected projects (one per line)',
        'Partner' => 'Partner specialist',
        'SortOrder' => 'Sort order',
    ];

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        // The owning TeamPage is assigned by the grid field relation.
        $fields->removeByName(['TeamPageID', 'SeedKey']);

        // Replace the scaffolded upload field so seed assets keep a known folder.
        $fields->replaceField(
            'Portrait',
            UploadField::create('Portrait', 'Portrait')
                ->setFolderName('Uploads/Seed/Team')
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
     * manage the team without full ADMIN rights. Unsaved records (e.g. the
     * add-new form) fall back to CMS access.
     */
    private function getOwningPage(): ?TeamPage
    {
        $page = $this->TeamPage();

        return $page && $page->exists() ? $page : null;
    }
}
