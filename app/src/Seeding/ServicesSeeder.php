<?php

namespace App\Seeding;

use App\Models\Audience;
use App\Models\ServicePackage;
use App\Models\ServicePhase;
use App\PageTypes\ServicesPage;

/**
 * Seeds the services page and its owned records from services.json.
 */
final class ServicesSeeder extends Seeder
{
    /**
     * Scalar ServicesPage fields managed by services.json.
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
        'ProblemEyebrow',
        'ProblemTitle',
        'ProblemBody',
        'ProblemBullets',
        'AudiencesEyebrow',
        'AudiencesTitle',
        'AudiencesIntro',
        'PackagesEyebrow',
        'PackagesTitle',
        'PackagesIntro',
        'VolumeLabel',
        'VolumeBody',
        'VolumeValue',
        'PhasesEyebrow',
        'PhasesTitle',
        'PhasesIntro',
        'PlatformsLabel',
        'Platforms',
        'StandardsLabel',
        'Standards',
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
        $this->output->writeln('Seeding <info>services.json</info>');
        $this->validateSingleton($data, 'services.json');

        [$result] = $this->seedSingleton(
            ServicesPage::class,
            'ServicesPage',
            $data,
            self::FIELDS,
            ['OGImage'],
            [
                [
                    'relation' => 'Audiences',
                    'class' => Audience::class,
                    'owner' => 'ServicesPage',
                    'fields' => ['Label', 'Title', 'Intro', 'Points', 'Outcome', 'SortOrder'],
                    'images' => [],
                    'label' => 'Audiences',
                ],
                [
                    'relation' => 'ServicePackages',
                    'class' => ServicePackage::class,
                    'owner' => 'ServicesPage',
                    'fields' => [
                        'Number',
                        'Name',
                        'ShortName',
                        'Tagline',
                        'BestFor',
                        'Includes',
                        'AddOns',
                        'Featured',
                        'SortOrder',
                    ],
                    'images' => [],
                    'label' => 'ServicePackages',
                ],
                [
                    'relation' => 'ServicePhases',
                    'class' => ServicePhase::class,
                    'owner' => 'ServicesPage',
                    'fields' => ['Number', 'Title', 'Receive', 'Helps', 'SortOrder'],
                    'images' => [],
                    'label' => 'ServicePhases',
                ],
            ],
            0,
            'services'
        );

        return $result;
    }
}
