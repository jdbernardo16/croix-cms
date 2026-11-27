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
        $navCreated = 0;
        $navUpdated = 0;

        foreach ($navItems as $index => $item) {
            if (!is_array($item) || array_is_list($item) || empty($item['Label'])) {
                throw new RuntimeException(sprintf('settings.json NavItems[%d] requires a non-empty "Label".', $index));
            }

            $label = (string) $item['Label'];

            if (isset($seenLabels[$label])) {
                throw new RuntimeException(sprintf('settings.json NavItems contains duplicate Label "%s".', $label));
            }

            $seenLabels[$label] = true;

            /** @var NavItem|null $record */
            $record = NavItem::get()
                ->filter([
                    'SiteConfigID' => $config->ID,
                    'Label' => $label,
                ])
                ->first();

            $isNew = !$record;

            if ($isNew) {
                $record = NavItem::create();
                $record->SiteConfigID = $config->ID;
                $record->Label = $label;
            }

            $changed = $this->applyFields($record, [
                'URL' => (string) ($item['URL'] ?? ''),
                'SortOrder' => (int) ($item['SortOrder'] ?? ($index + 1)),
                'ShowInFooter' => (bool) ($item['ShowInFooter'] ?? false),
            ], ['URL', 'SortOrder', 'ShowInFooter']);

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
