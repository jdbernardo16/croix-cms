<?php

namespace App\Tasks;

use App\Models\Audience;
use App\Models\BenchGroup;
use App\Models\ContactStep;
use App\Models\DisciplineCard;
use App\Models\GalleryImage;
use App\Models\ModelCard;
use App\Models\NavItem;
use App\Models\Principle;
use App\Models\ServicePackage;
use App\Models\ServicePhase;
use App\Models\StatItem;
use App\Models\StepItem;
use App\Models\TeamMember;
use App\Models\TimelineItem;
use App\PageTypes\ContactPage;
use App\PageTypes\HomePage;
use App\PageTypes\LegalPage;
use App\PageTypes\ProjectPage;
use App\PageTypes\ServicesPage;
use App\PageTypes\StudioPage;
use App\PageTypes\TeamPage;
use App\PageTypes\WorkPage;
use Page;
use RuntimeException;
use SilverStripe\Assets\Image;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Dev\BuildTask;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBBoolean;
use SilverStripe\ORM\FieldType\DBInt;
use SilverStripe\PolyExecution\PolyOutput;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\Versioned\Versioned;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Imports the CROIX site copy from the JSON files in app/seed.
 *
 * Run with: vendor/bin/sake tasks:seed-croix-content
 */
class SeedCroixContentTask extends BuildTask
{
    /**
     * SS6 equivalent of the SS5 `$segment` property.
     */
    protected static string $commandName = 'seed-croix-content';

    protected string $title = 'Seed CROIX content';

    protected static string $description = 'Import CROIX site settings and content from app/seed/*.json.';

    /**
     * Seeding is a deployment/CLI operation.
     */
    private static bool $can_run_in_browser = false;

    private const SEED_DIR = 'app/seed';

    private const SEED_IMAGE_DIR = 'app/seed/images';

    /**
     * SiteConfig DB fields managed by settings.json. "SiteName" is handled
     * separately because it maps to the core "Title" field.
     */
    private const SETTINGS_FIELDS = [
        'Tagline',
        'FooterIntro',
        'Email',
        'Phone',
        'ManilaAddress',
        'MilanStudio',
        'MilanCountry',
        'ManilaCoordinates',
        'MilanCoordinates',
        'Edition',
        'Copyright',
        'ResponseTime',
        'DefaultMetaDescription',
    ];

    /**
     * Scalar HomePage fields managed by home.json.
     */
    private const HOME_FIELDS = [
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
    private const HOME_IMAGE_FIELDS = [
        'HeroImage',
        'ProofImage',
        'OGImage',
    ];

    /**
     * Scalar ProjectPage fields managed by projects.json.
     */
    private const PROJECT_FIELDS = [
        'Title',
        'MenuTitle',
        'MetaTitle',
        'MetaDescription',
        'Location',
        'Sector',
        'Collaborator',
        'Scope',
        'Summary',
        'Context',
        'Approach',
        'HeroImageAlt',
        'HeroImagePosition',
        'Plate',
        'ServicesList',
        'Featured',
        'SortOrder',
    ];

    /**
     * Scalar WorkPage fields managed by work.json.
     */
    private const WORK_FIELDS = [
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
     * Scalar ServicesPage fields managed by services.json.
     */
    private const SERVICES_FIELDS = [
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

    /**
     * Scalar StudioPage fields managed by studio.json.
     */
    private const STUDIO_FIELDS = [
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
     * Scalar TeamPage fields managed by team.json.
     */
    private const TEAM_FIELDS = [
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

    /**
     * Scalar ContactPage fields managed by contact.json.
     */
    private const CONTACT_FIELDS = [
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

    /**
     * Scalar LegalPage fields managed by legal.json. "Content" is inherited
     * from SiteTree and holds the document body.
     */
    private const LEGAL_FIELDS = [
        'Title',
        'MenuTitle',
        'MetaTitle',
        'MetaDescription',
        'HeroSection',
        'HeroEyebrow',
        'HeroTitle',
        'HeroIntro',
        'LastUpdated',
        'Content',
    ];

    /**
     * Images already imported during this run, keyed by seed path.
     *
     * @var array<string, Image>
     */
    private array $imageCache = [];

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        try {
            $seed = $this->loadSeedFiles();

            foreach (
                ['settings', 'home', 'work', 'projects', 'services', 'studio', 'team', 'contact', 'legal'] as $required
            ) {
                if (!array_key_exists($required, $seed)) {
                    throw new RuntimeException(sprintf(
                        'Required seed file %s/%s.json is missing.',
                        self::SEED_DIR,
                        $required
                    ));
                }
            }

            $created = 0;
            $updated = 0;

            [$settingsUpdated, $navCreated, $navUpdated] = $this->seedSettings($seed['settings'], $output);
            $created += $navCreated;
            $updated += $settingsUpdated + $navUpdated;

            [$homeCreated, $homeUpdated] = $this->seedHome($seed['home'], $output);
            $created += $homeCreated;
            $updated += $homeUpdated;

            [$workCreated, $workUpdated, $workPage] = $this->seedWork($seed['work'], $output);
            $created += $workCreated;
            $updated += $workUpdated;

            // Projects live under the work page; the work page must exist first.
            [$projectCreated, $projectUpdated] = $this->seedProjects($seed['projects'], $workPage, $output);
            $created += $projectCreated;
            $updated += $projectUpdated;

            [$servicesCreated, $servicesUpdated] = $this->seedServices($seed['services'], $output);
            $created += $servicesCreated;
            $updated += $servicesUpdated;

            [$studioCreated, $studioUpdated, $studioPage] = $this->seedStudio($seed['studio'], $output);
            $created += $studioCreated;
            $updated += $studioUpdated;

            // Team profiles live under the studio page.
            [$teamCreated, $teamUpdated] = $this->seedTeam($seed['team'], $studioPage, $output);
            $created += $teamCreated;
            $updated += $teamUpdated;

            [$contactCreated, $contactUpdated] = $this->seedContact($seed['contact'], $output);
            $created += $contactCreated;
            $updated += $contactUpdated;

            [$legalCreated, $legalUpdated] = $this->seedLegal($seed['legal'], $output);
            $created += $legalCreated;
            $updated += $legalUpdated;

            $output->writeln('');
            $output->writeln(sprintf('<info>Seed complete: %d created, %d updated.</info>', $created, $updated));
        } catch (RuntimeException $e) {
            $output->writeln(sprintf('<error>%s</error>', $e->getMessage()));

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /**
     * Read and validate every JSON file in app/seed.
     *
     * @return array<string, array<mixed>>
     */
    private function loadSeedFiles(): array
    {
        $directory = BASE_PATH . '/' . self::SEED_DIR;
        $files = glob($directory . '/*.json') ?: [];

        if (!$files) {
            throw new RuntimeException(sprintf('No seed files found in %s.', $directory));
        }

        $seed = [];

        foreach ($files as $file) {
            $contents = file_get_contents($file);

            if ($contents === false) {
                throw new RuntimeException(sprintf('Could not read seed file %s.', $file));
            }

            $data = json_decode($contents, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new RuntimeException(sprintf('Invalid JSON in %s: %s', $file, json_last_error_msg()));
            }

            if (!is_array($data)) {
                throw new RuntimeException(sprintf('Seed file %s must contain a JSON object or array.', $file));
            }

            $seed[basename($file, '.json')] = $data;
        }

        return $seed;
    }

    /**
     * Seed SiteConfig and its NavItems from settings.json.
     *
     * @return array{0: int, 1: int, 2: int} [settingsUpdated, navCreated, navUpdated]
     */
    private function seedSettings(array $settings, PolyOutput $output): array
    {
        $output->writeln('Seeding <info>settings.json</info>');

        $config = SiteConfig::current_site_config();
        $settingsUpdated = 0;

        if (array_key_exists('SiteName', $settings)) {
            $siteName = (string) $settings['SiteName'];

            if ((string) $config->Title !== $siteName) {
                $config->Title = $siteName;
                $settingsUpdated++;
            }
        }

        foreach (self::SETTINGS_FIELDS as $field) {
            if (!array_key_exists($field, $settings)) {
                continue;
            }

            $value = (string) $settings[$field];

            if ((string) $config->$field !== $value) {
                $config->$field = $value;
                $settingsUpdated++;
            }
        }

        if ($settingsUpdated > 0) {
            $config->write();
        }

        $output->writeln(sprintf('  SiteConfig: %s', $settingsUpdated > 0 ? 'updated' : 'unchanged'));

        $navCreated = 0;
        $navUpdated = 0;
        $navItems = $settings['NavItems'] ?? [];

        if (!is_array($navItems)) {
            throw new RuntimeException('settings.json "NavItems" must be an array.');
        }

        foreach ($navItems as $index => $item) {
            if (!is_array($item) || empty($item['Label'])) {
                throw new RuntimeException(sprintf('settings.json NavItems[%d] requires a non-empty "Label".', $index));
            }

            $record = NavItem::get()
                ->filter([
                    'SiteConfigID' => $config->ID,
                    'Label' => $item['Label'],
                ])
                ->first();

            if (!$record) {
                $record = NavItem::create();
                $record->SiteConfigID = $config->ID;
                $record->Label = $item['Label'];
                $navCreated++;
            } else {
                $navUpdated++;
            }

            $record->URL = (string) ($item['URL'] ?? '');
            $record->SortOrder = (int) ($item['SortOrder'] ?? ($index + 1));
            $record->ShowInFooter = (bool) ($item['ShowInFooter'] ?? false);
            $record->write();
        }

        $output->writeln(sprintf(
            '  NavItems: %d created, %d updated (%d total)',
            $navCreated,
            $navUpdated,
            NavItem::get()->filter('SiteConfigID', $config->ID)->count()
        ));

        return [$settingsUpdated > 0 ? 1 : 0, $navCreated, $navUpdated];
    }

    /**
     * Seed the home page singleton and its owned records from home.json.
     *
     * @return array{0: int, 1: int} [created, updated]
     */
    private function seedHome(array $data, PolyOutput $output): array
    {
        $output->writeln('Seeding <info>home.json</info>');

        $urlSegment = (string) ($data['URLSegment'] ?? 'home');
        // The home page is a singleton: identify it by class, not by slug, so a
        // CMS-renamed URL segment cannot spawn a second home page.
        $page = HomePage::get()->first();
        $created = 0;
        $updated = 0;
        $pageIsNew = false;
        $adopted = false;

        if (!$page) {
            $candidate = SiteTree::get()->filter('URLSegment', $urlSegment)->first();

            // Only adopt the untouched CMS default home page. Reclassifying
            // any other page type (or a child page) would orphan its own table
            // data, so those cases fall through to a new HomePage.
            $canAdopt = $candidate
                && get_class($candidate) === Page::class
                && (int) $candidate->ParentID === 0
                && $candidate->isHomePage();

            if ($canAdopt) {
                $page = $candidate->newClassInstance(HomePage::class);
                $adopted = true;
            } else {
                $page = HomePage::create();
                $page->URLSegment = $urlSegment;
                $page->ParentID = 0;
                $pageIsNew = true;

                if ($candidate) {
                    $output->writeln(sprintf(
                        '  <comment>Not adopting %s "%s" at /%s; creating a new HomePage.</comment>',
                        get_class($candidate),
                        $candidate->Title,
                        $urlSegment
                    ));
                }
            }
        }

        $changed = $this->applyFields($page, $data, self::HOME_FIELDS);

        foreach (self::HOME_IMAGE_FIELDS as $field) {
            $path = (string) ($data[$field] ?? '');

            if ($path === '') {
                continue;
            }

            $image = $this->seedImage($path);

            if ((int) $page->{$field . 'ID'} !== (int) $image->ID) {
                $page->{$field . 'ID'} = $image->ID;
                $changed++;
            }
        }

        // Adoption changes the class name, which must be written even when
        // every seed field already matches the existing record.
        if ($pageIsNew || $adopted || $changed > 0) {
            $page->write();
        }

        if ($pageIsNew) {
            $created++;
        } elseif ($adopted || $changed > 0) {
            $updated++;
        }

        $repeaters = [
            ['DisciplineCards', DisciplineCard::class, $this->seedRepeater(
                DisciplineCard::class,
                'HomePage',
                (int) $page->ID,
                $data['DisciplineCards'] ?? [],
                ['Number', 'Title', 'Body', 'Meta', 'ImageAlt', 'SortOrder'],
                ['Image'],
                'DisciplineCards'
            )],
            ['StatItems', StatItem::class, $this->seedRepeater(
                StatItem::class,
                'HomePage',
                (int) $page->ID,
                $data['StatItems'] ?? [],
                ['Value', 'Label', 'Note', 'SortOrder'],
                [],
                'StatItems'
            )],
            ['StepItems', StepItem::class, $this->seedRepeater(
                StepItem::class,
                'HomePage',
                (int) $page->ID,
                $data['StepItems'] ?? [],
                ['Title', 'Note', 'SortOrder'],
                [],
                'StepItems'
            )],
        ];

        $repeatersNeedPublish = false;

        foreach ($repeaters as [$label, $recordClass, [$repeaterCreated, $repeaterUpdated, $needsPublish]]) {
            $output->writeln(sprintf(
                '  %s: %d created, %d updated (%d total)',
                $label,
                $repeaterCreated,
                $repeaterUpdated,
                $recordClass::get()->filter('HomePageID', $page->ID)->count()
            ));
            $created += $repeaterCreated;
            $updated += $repeaterUpdated;
            $repeatersNeedPublish = $repeatersNeedPublish || $needsPublish;
        }

        $this->publishPage($page, $repeatersNeedPublish);

        $output->writeln(sprintf(
            '  HomePage: %s',
            $pageIsNew ? 'created' : ($adopted ? 'adopted' : ($changed > 0 ? 'updated' : 'unchanged'))
        ));

        return [$created, $updated];
    }

    /**
     * Seed the project case studies and their galleries from projects.json.
     *
     * Projects live underneath the work page; existing root-level projects are
     * re-parented in place so their URL segments and IDs stay stable.
     *
     * @return array{0: int, 1: int} [created, updated]
     */
    private function seedProjects(array $projects, WorkPage $workPage, PolyOutput $output): array
    {
        $output->writeln('Seeding <info>projects.json</info>');

        if (!array_is_list($projects)) {
            throw new RuntimeException('projects.json must contain a list of projects.');
        }

        $created = 0;
        $updated = 0;
        $galleryCreatedTotal = 0;
        $galleryUpdatedTotal = 0;

        foreach ($projects as $index => $data) {
            if (!is_array($data)) {
                throw new RuntimeException(sprintf('projects.json[%d] must be an object.', $index));
            }

            $urlSegment = (string) ($data['URLSegment'] ?? '');

            if ($urlSegment === '') {
                throw new RuntimeException(sprintf('projects.json[%d] requires a "URLSegment".', $index));
            }

            $page = ProjectPage::get()->filter('URLSegment', $urlSegment)->first();
            $pageIsNew = !$page;

            if ($pageIsNew) {
                $page = ProjectPage::create();
                $page->URLSegment = $urlSegment;
            }

            $changed = $this->applyFields($page, $data, self::PROJECT_FIELDS);

            if ((int) $page->ParentID !== (int) $workPage->ID) {
                $page->ParentID = $workPage->ID;
                $changed++;
            }

            foreach (['HeroImage', 'OGImage'] as $field) {
                $path = (string) ($data[$field] ?? '');

                if ($path === '') {
                    continue;
                }

                $image = $this->seedImage($path);

                if ((int) $page->{$field . 'ID'} !== (int) $image->ID) {
                    $page->{$field . 'ID'} = $image->ID;
                    $changed++;
                }
            }

            if ($pageIsNew || $changed > 0) {
                $page->write();
            }

            if ($pageIsNew) {
                $created++;
            } elseif ($changed > 0) {
                $updated++;
            }

            [$galleryCreated, $galleryUpdated, $galleryNeedsPublish] = $this->seedRepeater(
                GalleryImage::class,
                'ProjectPage',
                (int) $page->ID,
                $data['Gallery'] ?? [],
                ['Alt', 'Caption', 'SortOrder'],
                ['Image'],
                'Gallery'
            );

            $galleryCreatedTotal += $galleryCreated;
            $galleryUpdatedTotal += $galleryUpdated;

            $this->publishPage($page, $galleryNeedsPublish);
        }

        $created += $galleryCreatedTotal;
        $updated += $galleryUpdatedTotal;

        $output->writeln(sprintf(
            '  Gallery: %d created, %d updated (%d total)',
            $galleryCreatedTotal,
            $galleryUpdatedTotal,
            GalleryImage::get()->count()
        ));
        $output->writeln(sprintf(
            '  ProjectPages: %d published (%d total)',
            Versioned::get_by_stage(ProjectPage::class, Versioned::LIVE)->count(),
            ProjectPage::get()->count()
        ));

        return [$created, $updated];
    }

    /**
     * Seed the work index page and its hero statistics.
     *
     * @return array{0: int, 1: int, 2: WorkPage}
     */
    private function seedWork(array $data, PolyOutput $output): array
    {
        $output->writeln('Seeding <info>work.json</info>');

        [$created, $updated, $page] = $this->seedPage(
            WorkPage::class,
            'WorkPage',
            (string) ($data['URLSegment'] ?? 'work'),
            0,
            $data,
            self::WORK_FIELDS,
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
            $output
        );

        if (!$page instanceof WorkPage) {
            throw new RuntimeException('Seeded work page is not a WorkPage.');
        }

        return [$created, $updated, $page];
    }

    /**
     * Seed the services page and its owned records from services.json.
     *
     * @return array{0: int, 1: int} [created, updated]
     */
    private function seedServices(array $data, PolyOutput $output): array
    {
        $output->writeln('Seeding <info>services.json</info>');

        [$created, $updated] = $this->seedPage(
            ServicesPage::class,
            'ServicesPage',
            (string) ($data['URLSegment'] ?? 'services'),
            0,
            $data,
            self::SERVICES_FIELDS,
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
            $output
        );

        return [$created, $updated];
    }

    /**
     * Seed the studio page and its owned records from studio.json.
     *
     * @return array{0: int, 1: int, 2: StudioPage}
     */
    private function seedStudio(array $data, PolyOutput $output): array
    {
        $output->writeln('Seeding <info>studio.json</info>');

        [$created, $updated, $page] = $this->seedPage(
            StudioPage::class,
            'StudioPage',
            (string) ($data['URLSegment'] ?? 'studio'),
            0,
            $data,
            self::STUDIO_FIELDS,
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
            $output
        );

        if (!$page instanceof StudioPage) {
            throw new RuntimeException('Seeded studio page is not a StudioPage.');
        }

        return [$created, $updated, $page];
    }

    /**
     * Seed the team page and its owned records from team.json.
     *
     * Team profiles live underneath the studio page.
     *
     * @return array{0: int, 1: int} [created, updated]
     */
    private function seedTeam(array $data, StudioPage $studioPage, PolyOutput $output): array
    {
        $output->writeln('Seeding <info>team.json</info>');

        [$created, $updated] = $this->seedPage(
            TeamPage::class,
            'TeamPage',
            (string) ($data['URLSegment'] ?? 'team'),
            (int) $studioPage->ID,
            $data,
            self::TEAM_FIELDS,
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
            $output
        );

        return [$created, $updated];
    }

    /**
     * Seed the contact page and its owned records from contact.json.
     *
     * @return array{0: int, 1: int} [created, updated]
     */
    private function seedContact(array $data, PolyOutput $output): array
    {
        $output->writeln('Seeding <info>contact.json</info>');

        [$created, $updated] = $this->seedPage(
            ContactPage::class,
            'ContactPage',
            (string) ($data['URLSegment'] ?? 'contact'),
            0,
            $data,
            self::CONTACT_FIELDS,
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
            $output
        );

        return [$created, $updated];
    }

    /**
     * Seed the legal document pages from legal.json.
     *
     * @param array<int, mixed> $pages
     * @return array{0: int, 1: int} [created, updated]
     */
    private function seedLegal(array $pages, PolyOutput $output): array
    {
        $output->writeln('Seeding <info>legal.json</info>');

        if (!array_is_list($pages)) {
            throw new RuntimeException('legal.json must contain a list of legal pages.');
        }

        $created = 0;
        $updated = 0;

        foreach ($pages as $index => $data) {
            if (!is_array($data)) {
                throw new RuntimeException(sprintf('legal.json[%d] must be an object.', $index));
            }

            $urlSegment = (string) ($data['URLSegment'] ?? '');

            if ($urlSegment === '') {
                throw new RuntimeException(sprintf('legal.json[%d] requires a "URLSegment".', $index));
            }

            /** @var LegalPage|null $page */
            $page = LegalPage::get()->filter('URLSegment', $urlSegment)->first();
            $pageIsNew = !$page;

            if ($pageIsNew) {
                $page = LegalPage::create();
                $page->URLSegment = $urlSegment;
                $page->ParentID = 0;
            }

            $changed = $this->applyFields($page, $data, self::LEGAL_FIELDS);

            foreach (['OGImage'] as $field) {
                $path = (string) ($data[$field] ?? '');

                if ($path === '') {
                    continue;
                }

                $image = $this->seedImage($path);

                if ((int) $page->{$field . 'ID'} !== (int) $image->ID) {
                    $page->{$field . 'ID'} = $image->ID;
                    $changed++;
                }
            }

            if ($pageIsNew || $changed > 0) {
                $page->write();
            }

            $this->publishPage($page);

            if ($pageIsNew) {
                $created++;
            } elseif ($changed > 0) {
                $updated++;
            }

            $output->writeln(sprintf(
                '  LegalPage "%s": %s',
                $page->Title,
                $pageIsNew ? 'created' : ($changed > 0 ? 'updated' : 'unchanged')
            ));
        }

        $output->writeln(sprintf(
            '  LegalPages: %d published (%d total)',
            Versioned::get_by_stage(LegalPage::class, Versioned::LIVE)->count(),
            LegalPage::get()->count()
        ));

        return [$created, $updated];
    }

    /**
     * Upsert a singleton page and its owned repeaters.
     *
     * @param class-string<SiteTree> $pageClass
     * @param array<int, string> $fields
     * @param array<int, string> $imageFields
     * @param array<int, array{
     *     relation: string,
     *     class: class-string<DataObject>,
     *     owner: string,
     *     fields: array<int, string>,
     *     images: array<int, string>,
     *     label: string
     * }> $repeaters
     * @return array{0: int, 1: int, 2: SiteTree} [created, updated, page]
     */
    private function seedPage(
        string $pageClass,
        string $label,
        string $urlSegment,
        int $parentID,
        array $data,
        array $fields,
        array $imageFields,
        array $repeaters,
        PolyOutput $output
    ): array {
        /** @var SiteTree|null $page */
        $page = $pageClass::get()->first();
        $pageIsNew = !$page;

        if ($pageIsNew) {
            $page = $pageClass::create();
            $page->URLSegment = $urlSegment;
            $page->ParentID = $parentID;
        }

        $changed = $this->applyFields($page, $data, $fields);

        if (!$pageIsNew && (int) $page->ParentID !== $parentID) {
            $page->ParentID = $parentID;
            $changed++;
        }

        foreach ($imageFields as $field) {
            $path = (string) ($data[$field] ?? '');

            if ($path === '') {
                continue;
            }

            $image = $this->seedImage($path);

            if ((int) $page->{$field . 'ID'} !== (int) $image->ID) {
                $page->{$field . 'ID'} = $image->ID;
                $changed++;
            }
        }

        if ($pageIsNew || $changed > 0) {
            $page->write();
        }

        $created = $pageIsNew ? 1 : 0;
        $updated = !$pageIsNew && $changed > 0 ? 1 : 0;
        $repeatersNeedPublish = false;

        foreach ($repeaters as $repeater) {
            [$repeaterCreated, $repeaterUpdated, $needsPublish] = $this->seedRepeater(
                $repeater['class'],
                $repeater['owner'],
                (int) $page->ID,
                $data[$repeater['relation']] ?? [],
                $repeater['fields'],
                $repeater['images'],
                $repeater['label']
            );

            $created += $repeaterCreated;
            $updated += $repeaterUpdated;
            $repeatersNeedPublish = $repeatersNeedPublish || $needsPublish;

            $ownerColumn = $repeater['owner'] . 'ID';
            $output->writeln(sprintf(
                '  %s: %d created, %d updated (%d total)',
                $repeater['label'],
                $repeaterCreated,
                $repeaterUpdated,
                $repeater['class']::get()->filter($ownerColumn, $page->ID)->count()
            ));
        }

        $this->publishPage($page, $repeatersNeedPublish);

        $output->writeln(sprintf(
            '  %s: %s',
            $label,
            $pageIsNew ? 'created' : ($changed > 0 ? 'updated' : 'unchanged')
        ));

        return [$created, $updated, $page];
    }

    /**
     * Upsert owned records for a page relation, keyed by SeedKey.
     *
     * @param class-string<DataObject> $recordClass
     * @param array<int, mixed> $items
     * @param array<int, string> $fields
     * @param array<int, string> $imageFields
     * @return array{0: int, 1: int, 2: bool} [created, updated, needsPublish]
     */
    private function seedRepeater(
        string $recordClass,
        string $ownerField,
        int $ownerID,
        array $items,
        array $fields,
        array $imageFields,
        string $label
    ): array {
        if (!is_array($items)) {
            throw new RuntimeException(sprintf('%s must be an array of records.', $label));
        }

        $created = 0;
        $updated = 0;
        $needsPublish = false;
        $ownerColumn = $ownerField . 'ID';

        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                throw new RuntimeException(sprintf('%s[%d] must be an object.', $label, $index));
            }

            $seedKey = (string) ($item['SeedKey'] ?? '');

            if ($seedKey === '') {
                throw new RuntimeException(sprintf('%s[%d] requires a "SeedKey".', $label, $index));
            }

            /** @var DataObject|null $record */
            $record = $recordClass::get()
                ->filter([
                    $ownerColumn => $ownerID,
                    'SeedKey' => $seedKey,
                ])
                ->first();

            $isNew = !$record;

            if ($isNew) {
                $record = $recordClass::create();
                $record->{$ownerColumn} = $ownerID;
                $record->SeedKey = $seedKey;
                $created++;
            }

            $item['SortOrder'] = $item['SortOrder'] ?? ($index + 1);
            $changed = $this->applyFields($record, $item, $fields);

            foreach ($imageFields as $field) {
                $path = (string) ($item[$field] ?? '');

                if ($path === '') {
                    continue;
                }

                $image = $this->seedImage($path);

                if ((int) $record->{$field . 'ID'} !== (int) $image->ID) {
                    $record->{$field . 'ID'} = $image->ID;
                    $changed++;
                }
            }

            if ($isNew || $changed > 0) {
                $record->write();

                if (!$isNew) {
                    $updated++;
                }
            }

            if (
                $record->hasExtension(Versioned::class)
                && (!$record->isPublished() || $record->isModifiedOnDraft())
            ) {
                $needsPublish = true;
            }
        }

        return [$created, $updated, $needsPublish];
    }

    /**
     * Assign the given scalar fields from seed data, returning the change count.
     *
     * @param array<int, string> $fields
     */
    private function applyFields(DataObject $record, array $data, array $fields): int
    {
        $changed = 0;

        foreach ($fields as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $dbObject = $record->dbObject($field);

            if (!$dbObject) {
                throw new RuntimeException(sprintf(
                    'Seed field "%s" does not exist on %s.',
                    $field,
                    get_class($record)
                ));
            }

            $value = $data[$field];

            if ($dbObject instanceof DBBoolean) {
                $value = (bool) $value;
                $isDifferent = (bool) $record->$field !== $value;
            } elseif ($dbObject instanceof DBInt) {
                $value = (int) $value;
                $isDifferent = (int) $record->$field !== $value;
            } else {
                $value = (string) $value;
                $isDifferent = (string) $record->$field !== $value;
            }

            if ($isDifferent) {
                $record->$field = $value;
                $changed++;
            }
        }

        return $changed;
    }

    /**
     * Import a seed image once per run and return its published record.
     */
    private function seedImage(string $relativePath): Image
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');

        if (isset($this->imageCache[$relativePath])) {
            return $this->imageCache[$relativePath];
        }

        $source = BASE_PATH . '/' . self::SEED_IMAGE_DIR . '/' . $relativePath;

        if (!is_file($source)) {
            throw new RuntimeException(sprintf('Seed image %s is missing.', $source));
        }

        $targetPath = 'Uploads/Seed/' . $relativePath;

        /** @var Image|null $image */
        $image = Image::get()->filter('FileFilename', $targetPath)->first();

        if (!$image) {
            $image = Image::create();
            $result = $image->setFromLocalFile($source, $targetPath);

            if ($result === false) {
                throw new RuntimeException(sprintf('Could not import seed image %s.', $relativePath));
            }

            $image->Title = pathinfo($relativePath, PATHINFO_FILENAME);
            $image->write();
        }

        if (!$image->isPublished()) {
            $image->publishSingle();
        }

        return $this->imageCache[$relativePath] = $image;
    }

    /**
     * Publish a page (and its owned assets) when it has draft changes.
     */
    private function publishPage(SiteTree $page, bool $force = false): void
    {
        if ($force || !$page->isPublished() || $page->isModifiedOnDraft()) {
            $page->publishRecursive();
        }
    }
}
