<?php

namespace App\Extensions;

use App\PageTypes\ContactPage;
use App\PageTypes\HomePage;
use App\PageTypes\LegalPage;
use App\PageTypes\ProjectPage;
use App\PageTypes\ServicesPage;
use App\PageTypes\StudioPage;
use App\PageTypes\TeamPage;
use App\PageTypes\WorkPage;
use Page;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Environment;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\LiteralField;

/**
 * Removes the CMS split/preview mode for this headless site.
 *
 * SilverStripe renders the page template in the preview pane, but the public
 * site is a static Nuxt build served elsewhere. Instead of a preview that
 * mirrors nothing, each page gets a link to its published Nuxt page.
 */
class HeadlessPreviewExtension extends Extension
{
    /**
     * Base URL of the published site when CROIX_SITE_URL is not set.
     */
    private const DEFAULT_SITE_URL = 'https://croix.jdbernardo16.workers.dev';

    /**
     * CMS page classes mapped to their published Nuxt path.
     *
     * The order matters: more specific classes must precede their parents.
     */
    private const PAGE_PATHS = [
        HomePage::class => '/',
        WorkPage::class => '/work',
        ProjectPage::class => '/work/{URLSegment}',
        ServicesPage::class => '/services',
        StudioPage::class => '/studio',
        TeamPage::class => '/studio/team',
        ContactPage::class => '/contact',
        LegalPage::class => '/{URLSegment}',
        Page::class => '/{URLSegment}',
    ];

    public function updateEditForm(Form $form): void
    {
        // The split/preview mode renders the CMS template, not the Nuxt site.
        $form->removeExtraClass('cms-previewable');
        $form->Fields()->removeByName('SilverStripeNavigator');

        $record = $form->getRecord();

        if (!$record instanceof SiteTree) {
            return;
        }

        $path = $this->getLivePagePath($record);

        if ($path === null) {
            return;
        }

        $fields = $form->Fields();

        if (!$fields->fieldByName('Root.Main')) {
            return;
        }

        $base = (string) Environment::getEnv('CROIX_SITE_URL');
        $base = $base !== '' ? $base : self::DEFAULT_SITE_URL;

        $fields->addFieldToTab('Root.Main', LiteralField::create(
            'ViewLivePage',
            sprintf(
                '<p class="cms-view-live"><a class="btn btn-outline-secondary font-icon-link"'
                . ' href="%s" target="_blank" rel="noopener noreferrer">View live page</a></p>',
                Convert::raw2att(rtrim($base, '/') . $path)
            )
        ));
    }

    /**
     * The published path for a page, or null when it cannot be addressed yet.
     */
    private function getLivePagePath(SiteTree $record): ?string
    {
        foreach (self::PAGE_PATHS as $class => $path) {
            if (!$record instanceof $class) {
                continue;
            }

            if (!str_contains($path, '{URLSegment}')) {
                return $path;
            }

            $segment = (string) $record->URLSegment;

            return $segment !== '' ? str_replace('{URLSegment}', rawurlencode($segment), $path) : null;
        }

        return null;
    }
}
