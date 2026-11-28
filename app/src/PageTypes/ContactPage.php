<?php

namespace App\PageTypes;

use App\CMS\FieldFactory;
use App\CMS\SeedFolders;
use App\Models\ContactStep;
use Page;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Security\Permission;

/**
 * The CROIX contact page.
 *
 * The contact form itself and its validation stay in code; this page holds the
 * surrounding hero, supplier note, and "what happens next" steps.
 */
class ContactPage extends Page
{
    private static $table_name = 'App_PageTypes_ContactPage';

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

        // Supplier note
        'SupplierNoteLabel' => 'Varchar(255)',
        'SupplierNoteBody' => 'Text',
        'SupplierNoteLinkLabel' => 'Varchar(100)',
        'SupplierNoteLinkURL' => 'Varchar(255)',

        // What happens next
        'StepsEyebrow' => 'Varchar(255)',
        'StepsTitle' => 'Varchar(255)',
        'StepsIntro' => 'Text',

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
        'ContactSteps' => ContactStep::class,
    ];

    private static $owns = [
        'OGImage',
        'ContactSteps',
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
        'SupplierNoteLabel' => 'Supplier note label',
        'SupplierNoteBody' => 'Supplier note body',
        'SupplierNoteLinkLabel' => 'Supplier note link label',
        'SupplierNoteLinkURL' => 'Supplier note link URL',
        'StepsEyebrow' => 'Eyebrow',
        'StepsTitle' => 'Title',
        'StepsIntro' => 'Intro copy',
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
     * Only administrators create the contact page; editors update it.
     */
    public function canCreate($member = null, $context = [])
    {
        return Permission::check('ADMIN', 'any', $member);
    }

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        // Every part of this page is a typed field; no free-form content.
        // The repeater below replaces the auto-scaffolded has_many tab.
        $fields->removeByName([
            'Content',
            'Metadata',
            'OGImage',
            'ContactSteps',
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

        $fields->addFieldsToTab('Root.Supplier', [
            TextField::create('SupplierNoteLabel', $this->fieldLabel('SupplierNoteLabel')),
            TextareaField::create('SupplierNoteBody', $this->fieldLabel('SupplierNoteBody'))->setRows(3),
            TextField::create('SupplierNoteLinkLabel', $this->fieldLabel('SupplierNoteLinkLabel')),
            TextField::create('SupplierNoteLinkURL', $this->fieldLabel('SupplierNoteLinkURL')),
        ]);

        $fields->addFieldsToTab('Root.Steps', [
            TextField::create('StepsEyebrow', $this->fieldLabel('StepsEyebrow')),
            TextField::create('StepsTitle', $this->fieldLabel('StepsTitle')),
            TextareaField::create('StepsIntro', $this->fieldLabel('StepsIntro'))->setRows(3),
            FieldFactory::recordEditor('ContactSteps', [
                'list' => $this->ContactSteps(),
                'title' => 'What happens next steps',
                'Number' => 'Number',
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
                ->setFolderName(SeedFolders::CONTACT)
                ->setAllowedExtensions(['jpg', 'jpeg', 'png', 'webp']),
        ]);

        return $fields;
    }
}
