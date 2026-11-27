<?php

namespace App\Seeding;

use App\Models\ModelCard;
use App\Models\Principle;
use App\Models\TimelineItem;
use App\PageTypes\StudioPage;
use RuntimeException;

/**
 * Seeds the studio page and its owned records from studio.json.
 */
final class StudioSeeder extends Seeder
{
    /**
     * Scalar StudioPage fields managed by studio.json.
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
        'WhoEyebrow',
        'WhoTitle',
        'WhoLead',
        'WhoParagraphs',
        'WhoImageAlt',
        'WhoImageCaptionLeft',
        'WhoImageCaptionRight',
        'MissionLabel',
        'MissionTitle',
        'MissionBody',
        'VisionLabel',
        'VisionTitle',
        'VisionBody',
        'TimelineEyebrow',
        'TimelineTitle',
        'TimelineIntro',
        'ModelEyebrow',
        'ModelTitleLine1',
        'ModelTitleLine2',
        'ModelIntro',
        'PrinciplesEyebrow',
        'PrinciplesTitle',
        'PrinciplesIntro',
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

    /**
     * @return array{0: SeederResult, 1: StudioPage} [result, page]
     */
    public function seed(array $data): array
    {
        $this->output->writeln('Seeding <info>studio.json</info>');
        $this->validateSingleton($data, 'studio.json');

        [$result, $page] = $this->seedSingleton(
            StudioPage::class,
            'StudioPage',
            $data,
            self::FIELDS,
            ['WhoImage', 'OGImage'],
            [
                [
                    'relation' => 'TimelineItems',
                    'class' => TimelineItem::class,
                    'owner' => 'StudioPage',
                    'fields' => ['Label', 'Title', 'Body', 'SortOrder'],
                    'images' => [],
                    'label' => 'TimelineItems',
                ],
                [
                    'relation' => 'ModelCards',
                    'class' => ModelCard::class,
                    'owner' => 'StudioPage',
                    'fields' => ['Label', 'Meta', 'Title', 'Body', 'Points', 'SortOrder'],
                    'images' => [],
                    'label' => 'ModelCards',
                ],
                [
                    'relation' => 'Principles',
                    'class' => Principle::class,
                    'owner' => 'StudioPage',
                    'fields' => ['Number', 'Title', 'Body', 'SortOrder'],
                    'images' => [],
                    'label' => 'Principles',
                ],
            ],
            0,
            'studio'
        );

        if (!$page instanceof StudioPage) {
            throw new RuntimeException('Seeded studio page is not a StudioPage.');
        }

        return [$result, $page];
    }
}
