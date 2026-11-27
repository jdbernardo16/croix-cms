<?php

namespace App\PageTypes;

use App\CMS\SeedFolders;
use Page;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\Forms\DateField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Security\Permission;

/**
 * A legal document page (privacy notice, terms of use).
 *
 * The document body is rich text; its hero copy and revision date are typed
 * fields so the public template stays fixed. Only administrators create legal
 * pages; editors update existing documents.
 */
class LegalPage extends Page
{
    private static $table_name = 'App_PageTypes_LegalPage';

    private static $db = [
        // Stable identity for seed-managed documents; hidden from the CMS.
        'SeedKey' => 'Varchar(100)',
        'MetaTitle' => 'Varchar(255)',

        // Hero
        'HeroSection' => 'Varchar(100)',
        'HeroEyebrow' => 'Varchar(255)',
        'HeroTitle' => 'Varchar(255)',
        'HeroIntro' => 'Text',

        // Document metadata
        'LastUpdated' => 'Date',
    ];

    private static $has_one = [
        'OGImage' => Image::class,
    ];

    private static $owns = [
        'OGImage',
    ];

    private static $field_labels = [
        'HeroSection' => 'Section label',
        'HeroEyebrow' => 'Eyebrow',
        'HeroTitle' => 'Title',
        'HeroIntro' => 'Intro copy',
        'LastUpdated' => 'Last updated',
        'MetaTitle' => 'Meta title',
    ];

    /**
     * Legal pages are route-critical documents: administrators create them,
     * editors update the copy.
     */
    public function canCreate($member = null, $context = [])
    {
        return Permission::check('ADMIN', 'any', $member);
    }

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        // The document body stays as rich text; the rest is typed fields.
        $fields->removeByName(['Metadata', 'OGImage', 'SeedKey']);

        $fields->addFieldToTab(
            'Root.Main',
            DateField::create('LastUpdated', $this->fieldLabel('LastUpdated'))
        );

        $fields->addFieldsToTab('Root.Hero', [
            TextField::create('HeroSection', $this->fieldLabel('HeroSection')),
            TextField::create('HeroEyebrow', $this->fieldLabel('HeroEyebrow')),
            TextField::create('HeroTitle', $this->fieldLabel('HeroTitle')),
            TextareaField::create('HeroIntro', $this->fieldLabel('HeroIntro'))->setRows(3),
        ]);

        $fields->addFieldsToTab('Root.SEO', [
            TextField::create('MetaTitle', $this->fieldLabel('MetaTitle')),
            TextareaField::create('MetaDescription', 'Meta description')->setRows(3),
            UploadField::create('OGImage', 'Social sharing image')
                ->setFolderName(SeedFolders::LEGAL)
                ->setAllowedExtensions(['jpg', 'jpeg', 'png', 'webp']),
        ]);

        return $fields;
    }
}
