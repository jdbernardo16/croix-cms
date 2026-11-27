<?php

namespace App\Seeding;

use App\Models\NavItem;
use RuntimeException;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * Seeds SiteConfig and its navigation links from settings.json.
 */
final class SettingsSeeder extends Seeder
{
    /**
     * SiteConfig DB fields managed by settings.json. "SiteName" maps to the
     * core "Title" field and is handled separately.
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

    public function seed(array $data): SeederResult
    {
        $this->output->writeln('Seeding <info>settings.json</info>');
        $this->validateSingleton($data, 'settings.json', ['SiteName']);

        $result = new SeederResult();
        $config = SiteConfig::current_site_config();
        $settingsUpdated = 0;

        if (array_key_exists('SiteName', $data)) {
            $siteName = (string) $data['SiteName'];

            if ((string) $config->Title !== $siteName) {
                $config->Title = $siteName;
                $settingsUpdated++;
            }
        }

        foreach (self::SETTINGS_FIELDS as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $value = (string) $data[$field];

            if ((string) $config->$field !== $value) {
                $config->$field = $value;
                $settingsUpdated++;
            }
        }

        if ($settingsUpdated > 0) {
            $config->write();
        }

        $result->updated += $settingsUpdated > 0 ? 1 : 0;

        $this->output->writeln(sprintf('  SiteConfig: %s', $settingsUpdated > 0 ? 'updated' : 'unchanged'));

        $navItems = $data['NavItems'] ?? [];

        if (!is_array($navItems) || !array_is_list($navItems)) {
            throw new RuntimeException('settings.json "NavItems" must be a list.');
        }

        $seenLabels = [];
        $seenSeedKeys = [];
        $navCreated = 0;
        $navUpdated = 0;

        foreach ($navItems as $index => $item) {
            if (!is_array($item) || array_is_list($item) || empty($item['Label'])) {
                throw new RuntimeException(sprintf('settings.json NavItems[%d] requires a non-empty "Label".', $index));
            }

            $label = (string) $item['Label'];
            $url = (string) ($item['URL'] ?? '');

            // Links are identified by their target URL because it is stable
            // across label changes. Fall back to the first-run label when the
            // JSON does not provide a URL.
            $seedKey = trim((string) ($item['SeedKey'] ?? ''));

            if ($seedKey === '') {
                $seedKey = $url !== '' ? $url : $label;
            }

            if (isset($seenLabels[$label])) {
                throw new RuntimeException(sprintf('settings.json NavItems contains duplicate Label "%s".', $label));
            }

            if (isset($seenSeedKeys[$seedKey])) {
                throw new RuntimeException(sprintf('settings.json NavItems contains duplicate SeedKey "%s".', $seedKey));
            }

            $seenLabels[$label] = true;
            $seenSeedKeys[$seedKey] = true;

            /** @var NavItem|null $record */
            $record = NavItem::get()
                ->filter([
                    'SiteConfigID' => $config->ID,
                    'SeedKey' => $seedKey,
                ])
                ->first();

            if (!$record) {
                // Existing rows predate SeedKey: adopt them by their label so
                // the next run can match by the stable key.
                $record = NavItem::get()
                    ->filter([
                        'SiteConfigID' => $config->ID,
                        'Label' => $label,
                    ])
                    ->first();
            }

            $isNew = !$record;

            if ($isNew) {
                $record = NavItem::create();
                $record->SiteConfigID = $config->ID;
            } else {
                $conflict = NavItem::get()
                    ->filter([
                        'SiteConfigID' => $config->ID,
                        'SeedKey' => $seedKey,
                    ])
                    ->exclude('ID', $record->ID)
                    ->first();

                if ($conflict) {
                    throw new RuntimeException(sprintf(
                        'settings.json NavItem SeedKey "%s" matches multiple links.',
                        $seedKey
                    ));
                }
            }

            $changed = $this->applySeedKey($record, $seedKey);
            $changed += $this->applyFields($record, [
                'Label' => $label,
                'URL' => $url,
                'SortOrder' => (int) ($item['SortOrder'] ?? ($index + 1)),
                'ShowInFooter' => (bool) ($item['ShowInFooter'] ?? false),
            ], ['Label', 'URL', 'SortOrder', 'ShowInFooter']);

            if ($isNew || $changed > 0) {
                $record->write();

                if ($isNew) {
                    $navCreated++;
                } else {
                    $navUpdated++;
                }
            }
        }

        $result->add($navCreated, $navUpdated);

        $this->output->writeln(sprintf(
            '  NavItems: %d created, %d updated (%d total)',
            $navCreated,
            $navUpdated,
            NavItem::get()->filter('SiteConfigID', $config->ID)->count()
        ));

        return $result;
    }
}
