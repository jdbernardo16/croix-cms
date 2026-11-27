<?php

namespace App\Seeding;

use App\Models\ContactStep;
use App\PageTypes\ContactPage;

/**
 * Seeds the contact page and its owned records from contact.json.
 */
final class ContactSeeder extends Seeder
{
    /**
     * Scalar ContactPage fields managed by contact.json.
     */
    private const FIELDS = [
        'Title',
        'MenuTitle',
        'MetaTitle',
        'MetaDescription',
        'HeroSection',
        'HeroEyebrow',
        'HeroTitle',
        'HeroIntro',
        'HeroStatOneValue',
        'HeroStatOneLabel',
        'HeroStatTwoValue',
        'HeroStatTwoLabel',
        'SupplierNoteLabel',
        'SupplierNoteBody',
        'SupplierNoteLinkLabel',
        'SupplierNoteLinkURL',
        'StepsEyebrow',
        'StepsTitle',
        'StepsIntro',
        'CtaEyebrow',
        'CtaTitle',
        'CtaText',
        'CtaButtonLabel',
        'CtaButtonURL',
        'CtaEmail',
        'CtaPhone',
    ];

    public function seed(array $data): SeederResult
    {
        $this->output->writeln('Seeding <info>contact.json</info>');
        $this->validateSingleton($data, 'contact.json');

        [$result] = $this->seedSingleton(
            ContactPage::class,
            'ContactPage',
            $data,
            self::FIELDS,
            ['OGImage'],
            [
                [
                    'relation' => 'ContactSteps',
                    'class' => ContactStep::class,
                    'owner' => 'ContactPage',
                    'fields' => ['Number', 'Title', 'Body', 'SortOrder'],
                    'images' => [],
                    'label' => 'ContactSteps',
                ],
            ],
            0,
            'contact'
        );

        return $result;
    }
}
