<?php

namespace App\Seeding;

use App\Models\BenchGroup;
use App\Models\TeamMember;
use App\PageTypes\StudioPage;
use App\PageTypes\TeamPage;

/**
 * Seeds the team page and its owned records from team.json.
 *
 * Team profiles live underneath the studio page.
 */
final class TeamSeeder extends Seeder
{
    /**
     * Scalar TeamPage fields managed by team.json.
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
        'BenchLabel',
        'BenchIntro',
        'WiderBenchEyebrow',
        'WiderBenchTitle',
        'WiderBenchIntro',
        'CtaEyebrow',
        'CtaTitle',
        'CtaText',
        'CtaButtonLabel',
        'CtaButtonURL',
        'CtaEmail',
        'CtaPhone',
    ];

    public function seed(array $data, StudioPage $studioPage): SeederResult
    {
        $this->output->writeln('Seeding <info>team.json</info>');
        $this->validateSingleton($data, 'team.json');

        [$result] = $this->seedSingleton(
            TeamPage::class,
            'TeamPage',
            $data,
            self::FIELDS,
            ['OGImage'],
            [
                [
                    'relation' => 'TeamMembers',
                    'class' => TeamMember::class,
                    'owner' => 'TeamPage',
                    'fields' => [
                        'Name',
                        'ShortName',
                        'Role',
                        'Location',
                        'Partner',
                        'Bio',
                        'Focus',
                        'Projects',
                        'SortOrder',
                    ],
                    'images' => ['Portrait'],
                    'label' => 'TeamMembers',
                ],
                [
                    'relation' => 'BenchGroups',
                    'class' => BenchGroup::class,
                    'owner' => 'TeamPage',
                    'fields' => ['Title', 'Body', 'SortOrder'],
                    'images' => [],
                    'label' => 'BenchGroups',
                ],
            ],
            (int) $studioPage->ID,
            'team'
        );

        return $result;
    }
}
