<?php

namespace App\Seeding;

use App\Models\StatItem;
use App\PageTypes\WorkPage;
use RuntimeException;

/**
 * Seeds the work index page and its hero statistics from work.json.
 */
final class WorkSeeder extends Seeder
{
    /**
     * Scalar WorkPage fields managed by work.json.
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
        'NoteLabel',
        'NoteBody',
        'CtaEyebrow',
        'CtaTitle',
        'CtaText',
        'CtaButtonLabel',
        'CtaButtonURL',
        'CtaEmail',
        'CtaPhone',
    ];

    /**
     * @return array{0: SeederResult, 1: WorkPage} [result, page]
     */
    public function seed(array $data): array
    {
        $this->output->writeln('Seeding <info>work.json</info>');
        $this->validateSingleton($data, 'work.json');

        [$result, $page] = $this->seedSingleton(
            WorkPage::class,
            'WorkPage',
            $data,
            self::FIELDS,
            ['OGImage'],
            [
                [
                    'relation' => 'HeroStats',
                    'class' => StatItem::class,
                    'owner' => 'WorkPage',
                    'fields' => ['Value', 'Label', 'Note', 'SortOrder'],
                    'images' => [],
                    'label' => 'HeroStats',
                ],
            ],
            0,
            'work'
        );

        if (!$page instanceof WorkPage) {
            throw new RuntimeException('Seeded work page is not a WorkPage.');
        }

        return [$result, $page];
    }
}
