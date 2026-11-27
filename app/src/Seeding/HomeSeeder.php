<?php

namespace App\Seeding;

use App\Models\DisciplineCard;
use App\Models\StatItem;
use App\Models\StepItem;
use App\PageTypes\HomePage;
use Page;
use RuntimeException;
use SilverStripe\CMS\Model\SiteTree;

/**
 * Seeds the home page singleton and its owned records from home.json.
 */
final class HomeSeeder extends Seeder
{
    /**
     * Scalar HomePage fields managed by home.json.
     */
    private const FIELDS = [
        'Title',
        'MenuTitle',
        'MetaTitle',
        'MetaDescription',
        'HeroTopBarLeft',
        'HeroTopBarCentre',
        'HeroTopBarRight',
        'HeroEyebrow',
        'HeroTitleLine1',
        'HeroTitleLine2',
        'HeroIntro',
        'HeroPrimaryLabel',
        'HeroPrimaryURL',
        'HeroSecondaryLabel',
        'HeroSecondaryURL',
        'HeroCredentials',
        'HeroImageAlt',
        'HeroBadge',
        'HeroPlateLabel',
        'HeroPlateTitle',
        'HeroPlateMeta',
        'HeroCaptionLeft',
        'HeroCaptionRight',
        'TickerItems',
        'DisciplinesEyebrow',
        'DisciplinesTitleLine1',
        'DisciplinesTitleLine2',
        'DisciplinesIntro',
        'DisciplinesFooterLeft',
        'DisciplinesFooterRight',
        'WorkEyebrow',
        'WorkTitle',
        'WorkIntro',
        'WorkFooterNote',
        'WorkFooterLinkLabel',
        'ProofEyebrow',
        'ProofTitleLine1',
        'ProofTitleLine2',
        'ProofIntro',
        'ProofImageAlt',
        'ProofImageBadge',
        'ProofImageCaption',
        'ProofImageMeta',
        'ProofImageFooterLeft',
        'ProofImageFooterRight',
        'ProofSequenceLabel',
        'ProofPhaseCount',
        'ProofFooterNote',
        'ProofFooterLinkLabel',
        'ContactEyebrow',
        'ContactTitleLine1',
        'ContactTitleLine2',
        'ContactIntro',
        'ContactEmail',
        'ContactFormLabel',
        'ContactChecklistTitle',
        'ContactChecklist',
        'ContactResponseLabel',
        'ContactResponseValue',
        'ContactPhoneNote',
        'CtaEyebrow',
        'CtaTitle',
        'CtaText',
        'CtaButtonLabel',
        'CtaButtonURL',
        'CtaEmail',
        'CtaPhone',
    ];

    /**
     * HomePage image fields managed by home.json.
     */
    private const IMAGE_FIELDS = [
        'HeroImage',
        'ProofImage',
        'OGImage',
    ];

    public function seed(array $data): SeederResult
    {
        $this->output->writeln('Seeding <info>home.json</info>');
        $this->validateSingleton($data, 'home.json');

        $urlSegment = (string) $data['URLSegment'];
        $page = $this->findSingleton(HomePage::class, 0, 'HomePage');
        $pageIsNew = false;
        $adopted = false;

        if (!$page) {
            [$page, $pageIsNew, $adopted] = $this->resolveDefaultHomePage($urlSegment);
        }

        $changed = $this->applyFields($page, $data, self::FIELDS);
        $changed += $this->applyImages($page, $data, self::IMAGE_FIELDS);

        // Adoption changes the class name, which must be written even when
        // every seed field already matches the existing record.
        if ($pageIsNew || $adopted || $changed > 0) {
            $page->write();
        }

        $result = new SeederResult();

        if ($pageIsNew) {
            $result->created++;
        } elseif ($adopted || $changed > 0) {
            $result->updated++;
        }

        $repeaters = [
            [
                'relation' => 'DisciplineCards',
                'class' => DisciplineCard::class,
                'owner' => 'HomePage',
                'fields' => ['Number', 'Title', 'Body', 'Meta', 'ImageAlt', 'SortOrder'],
                'images' => ['Image'],
                'label' => 'DisciplineCards',
            ],
            [
                'relation' => 'StatItems',
                'class' => StatItem::class,
                'owner' => 'HomePage',
                'fields' => ['Value', 'Label', 'Note', 'SortOrder'],
                'images' => [],
                'label' => 'StatItems',
            ],
            [
                'relation' => 'StepItems',
                'class' => StepItem::class,
                'owner' => 'HomePage',
                'fields' => ['Title', 'Note', 'SortOrder'],
                'images' => [],
                'label' => 'StepItems',
            ],
        ];

        $this->publishWrittenRecords($this->seedRepeaters($page, $data, $repeaters, $result));

        $managedFields = array_merge(self::FIELDS, ['ParentID', 'SeedKey'], self::IMAGE_FIELDS);
        $this->publishPageIfSafe(
            $page,
            $managedFields,
            $pageIsNew || $adopted || $changed > 0,
            $pageIsNew,
            $adopted
        );

        $this->output->writeln(sprintf(
            '  HomePage: %s',
            $pageIsNew ? 'created' : ($adopted ? 'adopted' : ($changed > 0 ? 'updated' : 'unchanged'))
        ));

        return $result;
    }

    /**
     * Reclassify the CMS default home page.
     *
     * The candidate must still be a plain Page at /home; reclassifying any
     * other page type (or a child page) would orphan its own table data, so
     * those cases fall through to a new HomePage. Editor changes on the
     * candidate are preserved in draft and protected from publication by the
     * seeder's publish policy.
     *
     * @return array{0: HomePage, 1: bool, 2: bool} [page, created, adopted]
     */
    private function resolveDefaultHomePage(string $urlSegment): array
    {
        $candidate = SiteTree::get()
            ->filter([
                'URLSegment' => $urlSegment,
                'ParentID' => 0,
            ])
            ->first();

        $canAdopt = $candidate
            && get_class($candidate) === Page::class
            && $candidate->isHomePage();

        if ($canAdopt) {
            /** @var HomePage $page */
            $page = $candidate->newClassInstance(HomePage::class);

            return [$page, false, true];
        }

        $page = HomePage::create();
        $page->URLSegment = $urlSegment;
        $page->ParentID = 0;

        if ($candidate) {
            $this->output->writeln(sprintf(
                '  <comment>Not adopting %s "%s" at /%s; creating a new HomePage.</comment>',
                get_class($candidate),
                $candidate->Title,
                $urlSegment
            ));
        }

        return [$page, true, false];
    }
}
