<?php

namespace App\Tasks;

use App\Models\NavItem;
use RuntimeException;
use SilverStripe\Dev\BuildTask;
use SilverStripe\PolyExecution\PolyOutput;
use SilverStripe\SiteConfig\SiteConfig;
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

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        try {
            $seed = $this->loadSeedFiles();

            if (!array_key_exists('settings', $seed)) {
                throw new RuntimeException(sprintf(
                    'Required seed file %s/settings.json is missing.',
                    self::SEED_DIR
                ));
            }

            $created = 0;
            $updated = 0;

            [$settingsUpdated, $navCreated, $navUpdated] = $this->seedSettings($seed['settings'], $output);
            $created += $navCreated;
            $updated += $settingsUpdated + $navUpdated;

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
}
