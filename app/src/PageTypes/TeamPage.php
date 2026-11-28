<?php

namespace App\PageTypes;

use App\CMS\FieldFactory;
use App\CMS\SeedFolders;
use App\Models\BenchGroup;
use App\Models\TeamMember;
use Page;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Security\Permission;

/**
 * The CROIX team page.
 *
 * Owns the leadership profiles and wider-bench groups. Team members are
 * versioned owned records so portraits publish with the page.
 */
class TeamPage extends Page
{
    private static $table_name = 'App_PageTypes_TeamPage';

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

        // Bench introduction
        'BenchLabel' => 'Varchar(100)',
        'BenchIntro' => 'Text',

        // Wider bench
        'WiderBenchEyebrow' => 'Varchar(255)',
        'WiderBenchTitle' => 'Varchar(255)',
        'WiderBenchIntro' => 'Text',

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
        'BenchGroups' => BenchGroup::class,
        'TeamMembers' => TeamMember::class,
    ];

    private static $owns = [
        'OGImage',
        'BenchGroups',
        'TeamMembers',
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
        'BenchLabel' => 'Bench label',
        'BenchIntro' => 'Bench intro copy',
        'WiderBenchEyebrow' => 'Eyebrow',
        'WiderBenchTitle' => 'Title',
        'WiderBenchIntro' => 'Intro copy',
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
     * Only administrators create the team page; editors update it and its
     * team members.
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
            'BenchGroups',
            'TeamMembers',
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

        $fields->addFieldsToTab('Root.Bench', [
            TextField::create('BenchLabel', $this->fieldLabel('BenchLabel')),
            TextareaField::create('BenchIntro', $this->fieldLabel('BenchIntro'))->setRows(4),
        ]);

        $fields->addFieldsToTab('Root.Team', [
            FieldFactory::recordEditor('TeamMembers', [
                'list' => $this->TeamMembers(),
                'title' => 'Leadership profiles',
                'ShortName' => 'Name',
                'Role' => 'Role',
                'Location' => 'Location',
            ]),
        ]);

        $fields->addFieldsToTab('Root.WiderBench', [
            TextField::create('WiderBenchEyebrow', $this->fieldLabel('WiderBenchEyebrow')),
            TextField::create('WiderBenchTitle', $this->fieldLabel('WiderBenchTitle')),
            TextareaField::create('WiderBenchIntro', $this->fieldLabel('WiderBenchIntro'))->setRows(3),
            FieldFactory::recordEditor('BenchGroups', [
                'list' => $this->BenchGroups(),
                'title' => 'Wider-bench groups',
                'Title' => 'Title',
            ]),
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
                ->setFolderName(SeedFolders::TEAM)
                ->setAllowedExtensions(['jpg', 'jpeg', 'png', 'webp']),
        ]);

        return $fields;
    }
}
