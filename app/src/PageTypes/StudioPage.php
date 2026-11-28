<?php

namespace App\PageTypes;

use App\CMS\FieldFactory;
use App\CMS\SeedFolders;
use App\Models\ModelCard;
use App\Models\Principle;
use App\Models\TimelineItem;
use Page;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Security\Permission;

/**
 * The CROIX studio page.
 *
 * Holds the who-we-are copy and image, mission/vision, origin timeline,
 * practice-model cards, principles, and standards.
 */
class StudioPage extends Page
{
    private static $table_name = 'App_PageTypes_StudioPage';

    private static $db = [
        'MetaTitle' => 'Varchar(255)',

        // Hero
        'HeroSection' => 'Varchar(100)',
        'HeroEyebrow' => 'Varchar(255)',
        'HeroTitle' => 'Varchar(255)',
        'HeroIntro' => 'Text',

        // Who we are
        'WhoEyebrow' => 'Varchar(255)',
        'WhoTitle' => 'Varchar(255)',
        'WhoLead' => 'Text',
        'WhoParagraphs' => 'Text',
        'WhoImageAlt' => 'Varchar(255)',
        'WhoImageCaptionLeft' => 'Varchar(100)',
        'WhoImageCaptionRight' => 'Varchar(100)',

        // Mission and vision
        'MissionLabel' => 'Varchar(100)',
        'MissionTitle' => 'Varchar(255)',
        'MissionBody' => 'Text',
        'VisionLabel' => 'Varchar(100)',
        'VisionTitle' => 'Varchar(255)',
        'VisionBody' => 'Text',

        // Origin timeline
        'TimelineEyebrow' => 'Varchar(255)',
        'TimelineTitle' => 'Varchar(255)',
        'TimelineIntro' => 'Text',

        // Practice model
        'ModelEyebrow' => 'Varchar(255)',
        'ModelTitleLine1' => 'Varchar(255)',
        'ModelTitleLine2' => 'Varchar(255)',
        'ModelIntro' => 'Text',

        // Principles
        'PrinciplesEyebrow' => 'Varchar(255)',
        'PrinciplesTitle' => 'Varchar(255)',
        'PrinciplesIntro' => 'Text',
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
        'WhoImage' => Image::class,
        'OGImage' => Image::class,
    ];

    private static $has_many = [
        'TimelineItems' => TimelineItem::class,
        'ModelCards' => ModelCard::class,
        'Principles' => Principle::class,
    ];

    private static $owns = [
        'WhoImage',
        'OGImage',
        'TimelineItems',
        'ModelCards',
        'Principles',
    ];

    private static $field_labels = [
        'HeroSection' => 'Section label',
        'HeroEyebrow' => 'Eyebrow',
        'HeroTitle' => 'Title',
        'HeroIntro' => 'Intro copy',
        'WhoEyebrow' => 'Eyebrow',
        'WhoTitle' => 'Title',
        'WhoLead' => 'Lead copy',
        'WhoParagraphs' => 'Body paragraphs (one per line)',
        'WhoImageAlt' => 'Image alt text',
        'WhoImageCaptionLeft' => 'Image caption left',
        'WhoImageCaptionRight' => 'Image caption right',
        'MissionLabel' => 'Label',
        'MissionTitle' => 'Title',
        'MissionBody' => 'Body copy',
        'VisionLabel' => 'Label',
        'VisionTitle' => 'Title',
        'VisionBody' => 'Body copy',
        'TimelineEyebrow' => 'Eyebrow',
        'TimelineTitle' => 'Title',
        'TimelineIntro' => 'Intro copy',
        'ModelEyebrow' => 'Eyebrow',
        'ModelTitleLine1' => 'Title line 1',
        'ModelTitleLine2' => 'Title line 2',
        'ModelIntro' => 'Intro copy',
        'PrinciplesEyebrow' => 'Eyebrow',
        'PrinciplesTitle' => 'Title',
        'PrinciplesIntro' => 'Intro copy',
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
     * Only administrators create the studio page; editors update it.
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
            'TimelineItems',
            'ModelCards',
            'Principles',
        ]);

        $fields->addFieldsToTab('Root.Hero', [
            TextField::create('HeroSection', $this->fieldLabel('HeroSection')),
            TextField::create('HeroEyebrow', $this->fieldLabel('HeroEyebrow')),
            TextField::create('HeroTitle', $this->fieldLabel('HeroTitle')),
            TextareaField::create('HeroIntro', $this->fieldLabel('HeroIntro'))->setRows(3),
        ]);

        $fields->addFieldsToTab('Root.Who', [
            TextField::create('WhoEyebrow', $this->fieldLabel('WhoEyebrow')),
            TextField::create('WhoTitle', $this->fieldLabel('WhoTitle')),
            TextareaField::create('WhoLead', $this->fieldLabel('WhoLead'))->setRows(3),
            TextareaField::create('WhoParagraphs', $this->fieldLabel('WhoParagraphs'))->setRows(6),
            UploadField::create('WhoImage', 'Who-we-are image')
                ->setFolderName(SeedFolders::STUDIO)
                ->setAllowedExtensions(['jpg', 'jpeg', 'png', 'webp']),
            TextField::create('WhoImageAlt', $this->fieldLabel('WhoImageAlt')),
            TextField::create('WhoImageCaptionLeft', $this->fieldLabel('WhoImageCaptionLeft')),
            TextField::create('WhoImageCaptionRight', $this->fieldLabel('WhoImageCaptionRight')),
        ]);

        $fields->addFieldsToTab('Root.Mission', [
            TextField::create('MissionLabel', $this->fieldLabel('MissionLabel')),
            TextField::create('MissionTitle', $this->fieldLabel('MissionTitle')),
            TextareaField::create('MissionBody', $this->fieldLabel('MissionBody'))->setRows(4),
            TextField::create('VisionLabel', $this->fieldLabel('VisionLabel')),
            TextField::create('VisionTitle', $this->fieldLabel('VisionTitle')),
            TextareaField::create('VisionBody', $this->fieldLabel('VisionBody'))->setRows(4),
        ]);

        $fields->addFieldsToTab('Root.Origin', [
            TextField::create('TimelineEyebrow', $this->fieldLabel('TimelineEyebrow')),
            TextField::create('TimelineTitle', $this->fieldLabel('TimelineTitle')),
            TextareaField::create('TimelineIntro', $this->fieldLabel('TimelineIntro'))->setRows(3),
            FieldFactory::recordEditor('TimelineItems', [
                'list' => $this->TimelineItems(),
                'title' => 'Timeline entries',
                'Label' => 'Label',
                'Title' => 'Title',
            ]),
        ]);

        $fields->addFieldsToTab('Root.Model', [
            TextField::create('ModelEyebrow', $this->fieldLabel('ModelEyebrow')),
            TextField::create('ModelTitleLine1', $this->fieldLabel('ModelTitleLine1')),
            TextField::create('ModelTitleLine2', $this->fieldLabel('ModelTitleLine2')),
            TextareaField::create('ModelIntro', $this->fieldLabel('ModelIntro'))->setRows(3),
            FieldFactory::recordEditor('ModelCards', [
                'list' => $this->ModelCards(),
                'title' => 'Practice-model cards',
                'Label' => 'Label',
                'Title' => 'Title',
                'Meta' => 'Meta line',
            ]),
        ]);

        $fields->addFieldsToTab('Root.Principles', [
            TextField::create('PrinciplesEyebrow', $this->fieldLabel('PrinciplesEyebrow')),
            TextField::create('PrinciplesTitle', $this->fieldLabel('PrinciplesTitle')),
            TextareaField::create('PrinciplesIntro', $this->fieldLabel('PrinciplesIntro'))->setRows(3),
            FieldFactory::recordEditor('Principles', [
                'list' => $this->Principles(),
                'title' => 'Principles',
                'Number' => 'Number',
                'Title' => 'Title',
            ]),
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
                ->setFolderName(SeedFolders::STUDIO)
                ->setAllowedExtensions(['jpg', 'jpeg', 'png', 'webp']),
        ]);

        return $fields;
    }
}
