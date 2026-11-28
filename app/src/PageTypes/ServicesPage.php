<?php

namespace App\PageTypes;

use App\CMS\FieldFactory;
use App\CMS\SeedFolders;
use App\Models\Audience;
use App\Models\ServicePackage;
use App\Models\ServicePhase;
use Page;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Security\Permission;

/**
 * The CROIX services page.
 *
 * Content is split into the fixed sections of the services layout: problem,
 * audiences, packages, delivery phases, and platforms/standards.
 */
class ServicesPage extends Page
{
    private static $table_name = 'App_PageTypes_ServicesPage';

    private static $db = [
        'MetaTitle' => 'Varchar(255)',

        // Hero
        'HeroSection' => 'Varchar(100)',
        'HeroEyebrow' => 'Varchar(255)',
        'HeroTitle' => 'Varchar(255)',
        'HeroIntro' => 'Text',
        'HeroStatOneValue' => 'Varchar(20)',
        'HeroStatOneLabel' => 'Varchar(255)',
        'HeroStatTwoValue' => 'Varchar(20)',
        'HeroStatTwoLabel' => 'Varchar(255)',

        // The problem
        'ProblemEyebrow' => 'Varchar(255)',
        'ProblemTitle' => 'Varchar(255)',
        'ProblemBody' => 'Text',
        'ProblemBullets' => 'Text',

        // Audiences
        'AudiencesEyebrow' => 'Varchar(255)',
        'AudiencesTitle' => 'Varchar(255)',
        'AudiencesIntro' => 'Text',

        // Packages
        'PackagesEyebrow' => 'Varchar(255)',
        'PackagesTitle' => 'Varchar(255)',
        'PackagesIntro' => 'Text',
        'VolumeLabel' => 'Varchar(255)',
        'VolumeBody' => 'Text',
        'VolumeValue' => 'Varchar(50)',

        // Delivery phases
        'PhasesEyebrow' => 'Varchar(255)',
        'PhasesTitle' => 'Varchar(255)',
        'PhasesIntro' => 'Text',
        'PlatformsLabel' => 'Varchar(100)',
        'Platforms' => 'Text',
        'StandardsLabel' => 'Varchar(100)',
        'Standards' => 'Text',

        // Call to action
        'CtaEyebrow' => 'Varchar(255)',
        'CtaTitle' => 'Varchar(255)',
        'CtaText' => 'Text',
        'CtaButtonLabel' => 'Varchar(100)',
        'CtaButtonURL' => 'Varchar(255)',
        'CtaEmail' => 'Varchar(255)',
        'CtaPhone' => 'Varchar(100)',
    ];

    private static $has_one = [
        'OGImage' => Image::class,
    ];

    private static $has_many = [
        'Audiences' => Audience::class,
        'ServicePackages' => ServicePackage::class,
        'ServicePhases' => ServicePhase::class,
    ];

    private static $owns = [
        'OGImage',
        'Audiences',
        'ServicePackages',
        'ServicePhases',
    ];

    private static $field_labels = [
        'HeroSection' => 'Section label',
        'HeroEyebrow' => 'Eyebrow',
        'HeroTitle' => 'Title',
        'HeroIntro' => 'Intro copy',
        'HeroStatOneValue' => 'Aside statistic 1 value',
        'HeroStatOneLabel' => 'Aside statistic 1 label',
        'HeroStatTwoValue' => 'Aside statistic 2 value',
        'HeroStatTwoLabel' => 'Aside statistic 2 label',
        'ProblemEyebrow' => 'Eyebrow',
        'ProblemTitle' => 'Title',
        'ProblemBody' => 'Body copy',
        'ProblemBullets' => 'Bullets (one per line)',
        'AudiencesEyebrow' => 'Eyebrow',
        'AudiencesTitle' => 'Title',
        'AudiencesIntro' => 'Intro copy',
        'PackagesEyebrow' => 'Eyebrow',
        'PackagesTitle' => 'Title',
        'PackagesIntro' => 'Intro copy',
        'VolumeLabel' => 'Volume tier label',
        'VolumeBody' => 'Volume tier body',
        'VolumeValue' => 'Volume tier value',
        'PhasesEyebrow' => 'Eyebrow',
        'PhasesTitle' => 'Title',
        'PhasesIntro' => 'Intro copy',
        'PlatformsLabel' => 'Platforms label',
        'Platforms' => 'Platforms (one per line)',
        'StandardsLabel' => 'Standards label',
        'Standards' => 'Standards (one per line)',
        'CtaEyebrow' => 'Eyebrow',
        'CtaTitle' => 'Title',
        'CtaText' => 'Body copy',
        'CtaButtonLabel' => 'Button label',
        'CtaButtonURL' => 'Button URL',
        'CtaEmail' => 'Email address',
        'CtaPhone' => 'Phone number',
        'MetaTitle' => 'Meta title',
    ];

    /**
     * Only administrators create the services page; editors update it.
     */
    public function canCreate($member = null, $context = [])
    {
        return Permission::check('ADMIN', 'any', $member);
    }

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        // Every part of this page is a typed field; no free-form content.
        // The repeaters below replace the auto-scaffolded has_many tabs.
        $fields->removeByName([
            'Content',
            'Metadata',
            'OGImage',
            'Audiences',
            'ServicePackages',
            'ServicePhases',
        ]);

        $fields->addFieldsToTab('Root.Hero', [
            TextField::create('HeroSection', $this->fieldLabel('HeroSection')),
            TextField::create('HeroEyebrow', $this->fieldLabel('HeroEyebrow')),
            TextField::create('HeroTitle', $this->fieldLabel('HeroTitle')),
            TextareaField::create('HeroIntro', $this->fieldLabel('HeroIntro'))->setRows(3),
            TextField::create('HeroStatOneValue', $this->fieldLabel('HeroStatOneValue')),
            TextField::create('HeroStatOneLabel', $this->fieldLabel('HeroStatOneLabel')),
            TextField::create('HeroStatTwoValue', $this->fieldLabel('HeroStatTwoValue')),
            TextField::create('HeroStatTwoLabel', $this->fieldLabel('HeroStatTwoLabel')),
        ]);

        $fields->addFieldsToTab('Root.Problem', [
            TextField::create('ProblemEyebrow', $this->fieldLabel('ProblemEyebrow')),
            TextField::create('ProblemTitle', $this->fieldLabel('ProblemTitle')),
            TextareaField::create('ProblemBody', $this->fieldLabel('ProblemBody'))->setRows(4),
            TextareaField::create('ProblemBullets', $this->fieldLabel('ProblemBullets'))->setRows(4),
        ]);

        $fields->addFieldsToTab('Root.Audiences', [
            TextField::create('AudiencesEyebrow', $this->fieldLabel('AudiencesEyebrow')),
            TextField::create('AudiencesTitle', $this->fieldLabel('AudiencesTitle')),
            TextareaField::create('AudiencesIntro', $this->fieldLabel('AudiencesIntro'))->setRows(3),
            FieldFactory::recordEditor('Audiences', [
                'list' => $this->Audiences(),
                'title' => 'Audience tabs',
                'Label' => 'Tab label',
                'Title' => 'Title',
            ]),
        ]);

        $fields->addFieldsToTab('Root.Packages', [
            TextField::create('PackagesEyebrow', $this->fieldLabel('PackagesEyebrow')),
            TextField::create('PackagesTitle', $this->fieldLabel('PackagesTitle')),
            TextareaField::create('PackagesIntro', $this->fieldLabel('PackagesIntro'))->setRows(3),
            FieldFactory::recordEditor('ServicePackages', [
                'list' => $this->ServicePackages(),
                'title' => 'Service packages',
                'Number' => 'Number',
                'Name' => 'Name',
                'ShortName' => 'Short name',
                'Featured' => 'Featured',
            ]),
            TextField::create('VolumeLabel', $this->fieldLabel('VolumeLabel')),
            TextareaField::create('VolumeBody', $this->fieldLabel('VolumeBody'))->setRows(3),
            TextField::create('VolumeValue', $this->fieldLabel('VolumeValue')),
        ]);

        $fields->addFieldsToTab('Root.Deliverables', [
            TextField::create('PhasesEyebrow', $this->fieldLabel('PhasesEyebrow')),
            TextField::create('PhasesTitle', $this->fieldLabel('PhasesTitle')),
            TextareaField::create('PhasesIntro', $this->fieldLabel('PhasesIntro'))->setRows(3),
            FieldFactory::recordEditor('ServicePhases', [
                'list' => $this->ServicePhases(),
                'title' => 'Delivery phases',
                'Number' => 'Number',
                'Title' => 'Title',
            ]),
            TextField::create('PlatformsLabel', $this->fieldLabel('PlatformsLabel')),
            TextareaField::create('Platforms', $this->fieldLabel('Platforms'))->setRows(7),
            TextField::create('StandardsLabel', $this->fieldLabel('StandardsLabel')),
            TextareaField::create('Standards', $this->fieldLabel('Standards'))->setRows(14),
        ]);

        $fields->addFieldsToTab('Root.CTA', [
            TextField::create('CtaEyebrow', $this->fieldLabel('CtaEyebrow')),
            TextField::create('CtaTitle', $this->fieldLabel('CtaTitle')),
            TextareaField::create('CtaText', $this->fieldLabel('CtaText'))->setRows(3),
            TextField::create('CtaButtonLabel', $this->fieldLabel('CtaButtonLabel')),
            TextField::create('CtaButtonURL', $this->fieldLabel('CtaButtonURL')),
            TextField::create('CtaEmail', $this->fieldLabel('CtaEmail')),
            TextField::create('CtaPhone', $this->fieldLabel('CtaPhone')),
        ]);

        $fields->addFieldsToTab('Root.SEO', [
            TextField::create('MetaTitle', $this->fieldLabel('MetaTitle')),
            TextareaField::create('MetaDescription', 'Meta description')->setRows(3),
            UploadField::create('OGImage', 'Social sharing image')
                ->setFolderName(SeedFolders::SERVICES)
                ->setAllowedExtensions(['jpg', 'jpeg', 'png', 'webp']),
        ]);

        return $fields;
    }
}
