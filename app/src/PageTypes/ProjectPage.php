<?php

namespace App\PageTypes;

use App\CMS\FieldFactory;
use App\CMS\SeedFolders;
use App\Models\GalleryImage;
use Page;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\NumericField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;

/**
 * A single CROIX project case study.
 *
 * Projects are seeded from the legacy site and can also be created by editors
 * with CMS access. The public schema reads published projects only.
 */
class ProjectPage extends Page
{
    private static $table_name = 'App_PageTypes_ProjectPage';

    /**
     * Sectors shown in the CMS dropdown.
     */
    public const SECTORS = [
        'Heritage',
        'Hospitality',
        'Transport',
        'Workplace',
        'Retail & Dining',
    ];

    /**
     * Plate tones used by the work index thumbnails.
     */
    public const PLATES = [
        'bronze',
        'night',
        'alloy',
        'steel',
    ];

    /**
     * Hero image crops supported by the project template.
     */
    public const IMAGE_POSITIONS = [
        'center',
        'bottom',
    ];

    private static $db = [
        // Stable identity for seed-managed projects; hidden from the CMS.
        'SeedKey' => 'Varchar(100)',
        'Location' => 'Varchar(255)',
        'Sector' => 'Varchar(50)',
        'Collaborator' => 'Varchar(255)',
        'Scope' => 'Varchar(255)',
        'Summary' => 'Text',
        'Context' => 'Text',
        'Approach' => 'Text',
        'HeroImagePosition' => 'Varchar(20)',
        'Plate' => 'Varchar(20)',
        'ServicesList' => 'Text',
        'Featured' => 'Boolean',
        'SortOrder' => 'Int',
        'HeroImageAlt' => 'Varchar(255)',
        'MetaTitle' => 'Varchar(255)',
    ];

    private static $has_one = [
        'HeroImage' => Image::class,
        'OGImage' => Image::class,
    ];

    private static $has_many = [
        'Gallery' => GalleryImage::class,
    ];

    private static $owns = [
        'HeroImage',
        'OGImage',
        'Gallery',
    ];

    private static $field_labels = [
        'ServicesList' => 'Services (one per line)',
        'HeroImagePosition' => 'Hero image position',
        'HeroImageAlt' => 'Hero image alt text',
        'MetaTitle' => 'Meta title',
    ];

    /**
     * Sector keys for {@see DropdownField}.
     *
     * @return array<string, string>
     */
    public static function getSectorOptions(): array
    {
        return array_combine(self::SECTORS, self::SECTORS) ?: [];
    }

    /**
     * Plate tone keys for {@see DropdownField}.
     *
     * @return array<string, string>
     */
    public static function getPlateOptions(): array
    {
        return array_combine(self::PLATES, self::PLATES) ?: [];
    }

    /**
     * Hero crop keys for {@see DropdownField}.
     *
     * @return array<string, string>
     */
    public static function getImagePositionOptions(): array
    {
        return array_combine(self::IMAGE_POSITIONS, self::IMAGE_POSITIONS) ?: [];
    }

    /**
     * Reject values the public template cannot render.
     */
    public function validate(): ValidationResult
    {
        $result = parent::validate();

        if ($this->Sector && !in_array($this->Sector, self::SECTORS, true)) {
            $result->addFieldError('Sector', sprintf('Sector "%s" is not supported.', $this->Sector));
        }

        if ($this->Plate && !in_array($this->Plate, self::PLATES, true)) {
            $result->addFieldError('Plate', sprintf('Plate tone "%s" is not supported.', $this->Plate));
        }

        if ($this->HeroImagePosition && !in_array($this->HeroImagePosition, self::IMAGE_POSITIONS, true)) {
            $result->addFieldError(
                'HeroImagePosition',
                sprintf('Hero image position "%s" is not supported.', $this->HeroImagePosition)
            );
        }

        return $result;
    }

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        // Every part of this page is a typed field; no free-form content.
        // The gallery repeater replaces the auto-scaffolded has_many tab.
        $fields->removeByName([
            'Content',
            'Metadata',
            'SeedKey',
            'Gallery',
        ]);

        // Replace the scaffolded upload field so seed assets keep a known folder.
        $fields->replaceField(
            'HeroImage',
            UploadField::create('HeroImage', 'Hero image')
                ->setFolderName(SeedFolders::PROJECTS)
                ->setAllowedExtensions(['jpg', 'jpeg', 'png', 'webp'])
        );

        // The social image belongs on the SEO tab, added below.
        $fields->removeByName('OGImage');

        $fields->addFieldsToTab('Root.Main', [
            TextField::create('Location', 'Location'),
            DropdownField::create('Sector', 'Sector', self::getSectorOptions())
                ->setEmptyString('Select a sector'),
            TextField::create('Collaborator', 'Collaborator'),
            TextField::create('Scope', 'Scope'),
            TextareaField::create('Summary', 'Summary')->setRows(3),
            TextareaField::create('Context', 'Context')->setRows(5),
            TextareaField::create('Approach', 'Approach')->setRows(5),
            TextField::create('HeroImageAlt', $this->fieldLabel('HeroImageAlt')),
            DropdownField::create('HeroImagePosition', $this->fieldLabel('HeroImagePosition'), self::getImagePositionOptions())
                ->setEmptyString('Center'),
            DropdownField::create('Plate', 'Plate tone', self::getPlateOptions())
                ->setEmptyString('Select a plate tone'),
            TextareaField::create('ServicesList', $this->fieldLabel('ServicesList'))->setRows(5),
            CheckboxField::create('Featured', 'Show in the featured work selection'),
            NumericField::create('SortOrder', 'Sort order'),
        ]);

        $fields->addFieldToTab('Root.Gallery', FieldFactory::recordEditor('Gallery', [
            'list' => $this->Gallery(),
            'title' => 'Gallery plates',
            'Image.Title' => 'Image',
            'Alt' => 'Alt text',
            'Caption' => 'Caption',
        ]));

        $fields->addFieldsToTab('Root.SEO', [
            TextField::create('MetaTitle', $this->fieldLabel('MetaTitle')),
            TextareaField::create('MetaDescription', 'Meta description')->setRows(3),
            UploadField::create('OGImage', 'Social sharing image')
                ->setFolderName(SeedFolders::PROJECTS)
                ->setAllowedExtensions(['jpg', 'jpeg', 'png', 'webp']),
        ]);

        return $fields;
    }
}
