<?php

namespace App\Extensions;

use App\CMS\FieldFactory;
use App\Models\NavItem;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\File;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;

/**
 * Adds the CROIX site-wide settings and navigation to {@see SiteConfig}.
 */
class SiteSettingsExtension extends Extension
{
    private static $db = [
        'FooterIntro' => 'Text',
        'Email' => 'Varchar(255)',
        'Phone' => 'Varchar(100)',
        'ManilaAddress' => 'Text',
        'MilanStudio' => 'Text',
        'MilanCountry' => 'Varchar(255)',
        'ManilaCoordinates' => 'Varchar(100)',
        'MilanCoordinates' => 'Varchar(100)',
        'Edition' => 'Varchar(50)',
        'Copyright' => 'Varchar(255)',
        'ResponseTime' => 'Varchar(100)',
        'DefaultMetaDescription' => 'Text',
    ];

    private static $has_one = [
        'Wordmark' => File::class,
        'Lockup' => File::class,
        'DefaultOGImage' => File::class,
    ];

    private static $has_many = [
        'NavItems' => NavItem::class,
    ];

    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * GraphQL-friendly alias for the core SiteConfig "Title" field.
     */
    public function getSiteName(): string
    {
        return (string) $this->owner->Title;
    }

    public function updateCMSFields(FieldList $fields): void
    {
        // The record editor below replaces the auto-scaffolded has_many tab.
        $fields->removeByName('NavItems');

        $fields->addFieldsToTab('Root.SiteSettings', [
            UploadField::create('Wordmark', 'Wordmark (header logo)')
                ->setFolderName('Uploads/Settings')
                ->setAllowedExtensions(self::IMAGE_EXTENSIONS),
            UploadField::create('Lockup', 'Lockup (footer logo)')
                ->setFolderName('Uploads/Settings')
                ->setAllowedExtensions(self::IMAGE_EXTENSIONS),
            TextareaField::create('FooterIntro', 'Footer intro'),
            TextField::create('Email', 'Email'),
            TextField::create('Phone', 'Phone'),
            TextareaField::create('ManilaAddress', 'Manila address'),
            TextareaField::create('MilanStudio', 'Milan studio'),
            TextField::create('MilanCountry', 'Milan country'),
            TextField::create('ManilaCoordinates', 'Manila coordinates'),
            TextField::create('MilanCoordinates', 'Milan coordinates'),
            TextField::create('Edition', 'Edition'),
            TextField::create('Copyright', 'Copyright'),
            TextField::create('ResponseTime', 'Response time'),
            TextareaField::create('DefaultMetaDescription', 'Default meta description'),
            UploadField::create('DefaultOGImage', 'Default social image')
                ->setFolderName('Uploads/Settings')
                ->setAllowedExtensions(self::IMAGE_EXTENSIONS),
            FieldFactory::recordEditor('NavItems', [
                'list' => $this->owner->NavItems(),
                'Label' => 'Label',
                'URL' => 'URL',
                'ShowInFooter' => 'Show in footer',
            ]),
        ]);
    }

    public function onAfterWrite(): void
    {
        foreach (['Wordmark', 'Lockup', 'DefaultOGImage'] as $relation) {
            /** @var File|null $file */
            $file = $this->owner->$relation();

            if ($file && $file->exists() && !$file->isPublished()) {
                $file->publishSingle();
            }
        }
    }
}
