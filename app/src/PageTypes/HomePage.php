<?php

namespace App\PageTypes;

use App\CMS\FieldFactory;
use App\CMS\SeedFolders;
use App\Models\DisciplineCard;
use App\Models\StatItem;
use App\Models\StepItem;
use Page;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Security\Permission;

/**
 * The CROIX home page.
 *
 * Content is split into fixed sections that mirror the bespoke home layout; the
 * public site never renders a free-form editor.
 */
class HomePage extends Page
{
    private static $table_name = 'App_PageTypes_HomePage';

    private static $db = [
        'MetaTitle' => 'Varchar(255)',

        // Hero
        'HeroTopBarLeft' => 'Varchar(255)',
        'HeroTopBarCentre' => 'Varchar(255)',
        'HeroTopBarRight' => 'Varchar(100)',
        'HeroEyebrow' => 'Varchar(255)',
        'HeroTitleLine1' => 'Varchar(100)',
        'HeroTitleLine2' => 'Varchar(100)',
        'HeroIntro' => 'Text',
        'HeroPrimaryLabel' => 'Varchar(100)',
        'HeroPrimaryURL' => 'Varchar(255)',
        'HeroSecondaryLabel' => 'Varchar(100)',
        'HeroSecondaryURL' => 'Varchar(255)',
        'HeroCredentials' => 'Text',
        'HeroImageAlt' => 'Varchar(255)',
        'HeroBadge' => 'Varchar(100)',
        'HeroPlateLabel' => 'Varchar(255)',
        'HeroPlateTitle' => 'Varchar(255)',
        'HeroPlateMeta' => 'Varchar(255)',
        'HeroCaptionLeft' => 'Varchar(100)',
        'HeroCaptionRight' => 'Varchar(100)',

        // Ticker
        'TickerItems' => 'Text',

        // Disciplines
        'DisciplinesEyebrow' => 'Varchar(255)',
        'DisciplinesTitleLine1' => 'Varchar(255)',
        'DisciplinesTitleLine2' => 'Varchar(255)',
        'DisciplinesIntro' => 'Text',
        'DisciplinesFooterLeft' => 'Varchar(255)',
        'DisciplinesFooterRight' => 'Varchar(255)',

        // Selected work
        'WorkEyebrow' => 'Varchar(255)',
        'WorkTitle' => 'Varchar(255)',
        'WorkIntro' => 'Text',
        'WorkFooterNote' => 'Varchar(255)',
        'WorkFooterLinkLabel' => 'Varchar(100)',

        // Proof
        'ProofEyebrow' => 'Varchar(255)',
        'ProofTitleLine1' => 'Varchar(255)',
        'ProofTitleLine2' => 'Varchar(255)',
        'ProofIntro' => 'Text',
        'ProofImageAlt' => 'Varchar(255)',
        'ProofImageBadge' => 'Varchar(100)',
        'ProofImageCaption' => 'Varchar(255)',
        'ProofImageMeta' => 'Varchar(255)',
        'ProofImageFooterLeft' => 'Varchar(255)',
        'ProofImageFooterRight' => 'Varchar(100)',
        'ProofSequenceLabel' => 'Varchar(100)',
        'ProofPhaseCount' => 'Varchar(100)',
        'ProofFooterNote' => 'Varchar(255)',
        'ProofFooterLinkLabel' => 'Varchar(100)',

        // Contact
        'ContactEyebrow' => 'Varchar(255)',
        'ContactTitleLine1' => 'Varchar(255)',
        'ContactTitleLine2' => 'Varchar(255)',
        'ContactIntro' => 'Text',
        'ContactEmail' => 'Varchar(255)',
        'ContactFormLabel' => 'Varchar(100)',
        'ContactChecklistTitle' => 'Varchar(100)',
        'ContactChecklist' => 'Text',
        'ContactResponseLabel' => 'Varchar(100)',
        'ContactResponseValue' => 'Varchar(100)',
        'ContactPhoneNote' => 'Text',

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
        'HeroImage' => Image::class,
        'ProofImage' => Image::class,
        'OGImage' => Image::class,
    ];

    private static $has_many = [
        'DisciplineCards' => DisciplineCard::class,
        'StatItems' => StatItem::class,
        'StepItems' => StepItem::class,
    ];

    private static $owns = [
        'HeroImage',
        'ProofImage',
        'OGImage',
        'DisciplineCards',
        'StatItems',
        'StepItems',
    ];

    private static $field_labels = [
        'HeroTopBarLeft' => 'Top bar left',
        'HeroTopBarCentre' => 'Top bar centre',
        'HeroTopBarRight' => 'Top bar right',
        'HeroEyebrow' => 'Eyebrow',
        'HeroTitleLine1' => 'Title line 1',
        'HeroTitleLine2' => 'Title line 2',
        'HeroIntro' => 'Intro copy',
        'HeroPrimaryLabel' => 'Primary link label',
        'HeroPrimaryURL' => 'Primary link URL',
        'HeroSecondaryLabel' => 'Secondary link label',
        'HeroSecondaryURL' => 'Secondary link URL',
        'HeroCredentials' => 'Credentials (one per line)',
        'HeroImageAlt' => 'Hero image alt text',
        'HeroBadge' => 'Hero image badge',
        'HeroPlateLabel' => 'Hero plate label',
        'HeroPlateTitle' => 'Hero plate title',
        'HeroPlateMeta' => 'Hero plate meta',
        'HeroCaptionLeft' => 'Hero caption left',
        'HeroCaptionRight' => 'Hero caption right',
        'TickerItems' => 'Ticker items (one per line)',
        'DisciplinesEyebrow' => 'Eyebrow',
        'DisciplinesTitleLine1' => 'Title line 1',
        'DisciplinesTitleLine2' => 'Title line 2',
        'DisciplinesIntro' => 'Intro copy',
        'DisciplinesFooterLeft' => 'Footer left',
        'DisciplinesFooterRight' => 'Footer right',
        'WorkEyebrow' => 'Eyebrow',
        'WorkTitle' => 'Title',
        'WorkIntro' => 'Intro copy',
        'WorkFooterNote' => 'Footer note',
        'WorkFooterLinkLabel' => 'Footer link label',
        'ProofEyebrow' => 'Eyebrow',
        'ProofTitleLine1' => 'Title line 1',
        'ProofTitleLine2' => 'Title line 2',
        'ProofIntro' => 'Intro copy',
        'ProofImageAlt' => 'Proof image alt text',
        'ProofImageBadge' => 'Proof image badge',
        'ProofImageCaption' => 'Proof image caption',
        'ProofImageMeta' => 'Proof image meta',
        'ProofImageFooterLeft' => 'Proof image footer left',
        'ProofImageFooterRight' => 'Proof image footer right',
        'ProofSequenceLabel' => 'Sequence label',
        'ProofPhaseCount' => 'Phase count',
        'ProofFooterNote' => 'Footer note',
        'ProofFooterLinkLabel' => 'Footer link label',
        'ContactEyebrow' => 'Eyebrow',
        'ContactTitleLine1' => 'Title line 1',
        'ContactTitleLine2' => 'Title line 2',
        'ContactIntro' => 'Intro copy',
        'ContactEmail' => 'Email address',
        'ContactFormLabel' => 'Form link label',
        'ContactChecklistTitle' => 'Checklist title',
        'ContactChecklist' => 'Checklist items (one per line)',
        'ContactResponseLabel' => 'Response label',
        'ContactResponseValue' => 'Response value',
        'ContactPhoneNote' => 'Phone note',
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
     * Only administrators create the home page; editors update it.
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
            'DisciplineCards',
            'StatItems',
            'StepItems',
        ]);

        // Replace the scaffolded upload fields so seed assets keep a known folder.
        foreach (['HeroImage' => 'Hero image', 'ProofImage' => 'Proof image'] as $name => $label) {
            $fields->replaceField(
                $name,
                UploadField::create($name, $label)
                    ->setFolderName(SeedFolders::HOME)
                    ->setAllowedExtensions(['jpg', 'jpeg', 'png', 'webp'])
            );
        }

        // The social image belongs on the SEO tab, added below.
        $fields->removeByName('OGImage');

        $fields->addFieldsToTab('Root.Hero', [
            TextField::create('HeroTopBarLeft', $this->fieldLabel('HeroTopBarLeft')),
            TextField::create('HeroTopBarCentre', $this->fieldLabel('HeroTopBarCentre')),
            TextField::create('HeroTopBarRight', $this->fieldLabel('HeroTopBarRight')),
            TextField::create('HeroEyebrow', $this->fieldLabel('HeroEyebrow')),
            TextField::create('HeroTitleLine1', $this->fieldLabel('HeroTitleLine1')),
            TextField::create('HeroTitleLine2', $this->fieldLabel('HeroTitleLine2')),
            TextareaField::create('HeroIntro', $this->fieldLabel('HeroIntro'))->setRows(3),
            TextField::create('HeroPrimaryLabel', $this->fieldLabel('HeroPrimaryLabel')),
            TextField::create('HeroPrimaryURL', $this->fieldLabel('HeroPrimaryURL')),
            TextField::create('HeroSecondaryLabel', $this->fieldLabel('HeroSecondaryLabel')),
            TextField::create('HeroSecondaryURL', $this->fieldLabel('HeroSecondaryURL')),
            TextareaField::create('HeroCredentials', $this->fieldLabel('HeroCredentials'))->setRows(4),
            TextField::create('HeroImageAlt', $this->fieldLabel('HeroImageAlt')),
            TextField::create('HeroBadge', $this->fieldLabel('HeroBadge')),
            TextField::create('HeroPlateLabel', $this->fieldLabel('HeroPlateLabel')),
            TextField::create('HeroPlateTitle', $this->fieldLabel('HeroPlateTitle')),
            TextField::create('HeroPlateMeta', $this->fieldLabel('HeroPlateMeta')),
            TextField::create('HeroCaptionLeft', $this->fieldLabel('HeroCaptionLeft')),
            TextField::create('HeroCaptionRight', $this->fieldLabel('HeroCaptionRight')),
        ]);

        $fields->addFieldsToTab('Root.Sections', [
            TextareaField::create('TickerItems', $this->fieldLabel('TickerItems'))->setRows(4),
            TextField::create('DisciplinesEyebrow', $this->fieldLabel('DisciplinesEyebrow')),
            TextField::create('DisciplinesTitleLine1', $this->fieldLabel('DisciplinesTitleLine1')),
            TextField::create('DisciplinesTitleLine2', $this->fieldLabel('DisciplinesTitleLine2')),
            TextareaField::create('DisciplinesIntro', $this->fieldLabel('DisciplinesIntro'))->setRows(3),
            TextField::create('DisciplinesFooterLeft', $this->fieldLabel('DisciplinesFooterLeft')),
            TextField::create('DisciplinesFooterRight', $this->fieldLabel('DisciplinesFooterRight')),
            FieldFactory::recordEditor('DisciplineCards', [
                'list' => $this->DisciplineCards(),
                'title' => 'Discipline cards',
                'Number' => 'Eyebrow number',
                'Title' => 'Title',
                'Meta' => 'Meta line',
            ]),
            TextField::create('WorkEyebrow', $this->fieldLabel('WorkEyebrow')),
            TextField::create('WorkTitle', $this->fieldLabel('WorkTitle')),
            TextareaField::create('WorkIntro', $this->fieldLabel('WorkIntro'))->setRows(3),
            TextField::create('WorkFooterNote', $this->fieldLabel('WorkFooterNote')),
            TextField::create('WorkFooterLinkLabel', $this->fieldLabel('WorkFooterLinkLabel')),
            TextField::create('ProofEyebrow', $this->fieldLabel('ProofEyebrow')),
            TextField::create('ProofTitleLine1', $this->fieldLabel('ProofTitleLine1')),
            TextField::create('ProofTitleLine2', $this->fieldLabel('ProofTitleLine2')),
            TextareaField::create('ProofIntro', $this->fieldLabel('ProofIntro'))->setRows(3),
            TextField::create('ProofImageAlt', $this->fieldLabel('ProofImageAlt')),
            TextField::create('ProofImageBadge', $this->fieldLabel('ProofImageBadge')),
            TextField::create('ProofImageCaption', $this->fieldLabel('ProofImageCaption')),
            TextField::create('ProofImageMeta', $this->fieldLabel('ProofImageMeta')),
            TextField::create('ProofImageFooterLeft', $this->fieldLabel('ProofImageFooterLeft')),
            TextField::create('ProofImageFooterRight', $this->fieldLabel('ProofImageFooterRight')),
            FieldFactory::recordEditor('StatItems', [
                'list' => $this->StatItems(),
                'title' => 'Evidence statistics',
                'Value' => 'Value',
                'Label' => 'Label',
                'Note' => 'Note',
            ]),
            FieldFactory::recordEditor('StepItems', [
                'list' => $this->StepItems(),
                'title' => 'Delivery sequence',
                'Title' => 'Title',
                'Note' => 'Note',
            ]),
            TextField::create('ProofSequenceLabel', $this->fieldLabel('ProofSequenceLabel')),
            TextField::create('ProofPhaseCount', $this->fieldLabel('ProofPhaseCount')),
            TextField::create('ProofFooterNote', $this->fieldLabel('ProofFooterNote')),
            TextField::create('ProofFooterLinkLabel', $this->fieldLabel('ProofFooterLinkLabel')),
        ]);

        $fields->addFieldsToTab('Root.Contact', [
            TextField::create('ContactEyebrow', $this->fieldLabel('ContactEyebrow')),
            TextField::create('ContactTitleLine1', $this->fieldLabel('ContactTitleLine1')),
            TextField::create('ContactTitleLine2', $this->fieldLabel('ContactTitleLine2')),
            TextareaField::create('ContactIntro', $this->fieldLabel('ContactIntro'))->setRows(3),
            TextField::create('ContactEmail', $this->fieldLabel('ContactEmail')),
            TextField::create('ContactFormLabel', $this->fieldLabel('ContactFormLabel')),
            TextField::create('ContactChecklistTitle', $this->fieldLabel('ContactChecklistTitle')),
            TextareaField::create('ContactChecklist', $this->fieldLabel('ContactChecklist'))->setRows(4),
            TextField::create('ContactResponseLabel', $this->fieldLabel('ContactResponseLabel')),
            TextField::create('ContactResponseValue', $this->fieldLabel('ContactResponseValue')),
            TextareaField::create('ContactPhoneNote', $this->fieldLabel('ContactPhoneNote'))->setRows(2),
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
                ->setFolderName(SeedFolders::HOME)
                ->setAllowedExtensions(['jpg', 'jpeg', 'png', 'webp']),
        ]);

        return $fields;
    }
}
