<?php

namespace App\Seeding;

use App\PageTypes\LegalPage;
use RuntimeException;
use SilverStripe\Versioned\Versioned;

/**
 * Seeds the legal document pages from legal.json.
 *
 * Legal routes are part of the public API contract, so the seed restores each
 * document's URL segment and identifies records by a stable seed key. Renaming
 * a seeded page in the CMS therefore cannot create a duplicate.
 */
final class LegalSeeder extends Seeder
{
    /**
     * Scalar LegalPage fields managed by legal.json. "Content" is inherited
     * from SiteTree and holds the document body.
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
        'LastUpdated',
        'Content',
        'URLSegment',
    ];

    /**
     * @param array<int, mixed> $pages
     */
    public function seed(array $pages): SeederResult
    {
        $this->output->writeln('Seeding <info>legal.json</info>');
        $this->validateList($pages, 'legal.json', 'legal pages');

        $result = new SeederResult();
        $seenKeys = [];
        $seenSegments = [];

        foreach ($pages as $index => $data) {
            if (!is_array($data) || array_is_list($data)) {
                throw new RuntimeException(sprintf('legal.json[%d] must be an object.', $index));
            }

            $urlSegment = (string) ($data['URLSegment'] ?? '');
            $title = (string) ($data['Title'] ?? '');

            if ($urlSegment === '') {
                throw new RuntimeException(sprintf('legal.json[%d] requires a "URLSegment".', $index));
            }

            if ($title === '') {
                throw new RuntimeException(sprintf('legal.json[%d] requires a "Title".', $index));
            }

            $seedKey = (string) ($data['SeedKey'] ?? $urlSegment);

            if (isset($seenKeys[$seedKey])) {
                throw new RuntimeException(sprintf('legal.json contains duplicate SeedKey "%s".', $seedKey));
            }

            if (isset($seenSegments[$urlSegment])) {
                throw new RuntimeException(sprintf('legal.json contains duplicate URLSegment "%s".', $urlSegment));
            }

            $seenKeys[$seedKey] = true;
            $seenSegments[$urlSegment] = true;

            /** @var LegalPage|null $page */
            $page = LegalPage::get()->filter('SeedKey', $seedKey)->first();

            if (!$page) {
                $page = LegalPage::get()->filter('URLSegment', $urlSegment)->first();
            }

            $pageIsNew = !$page;

            if ($pageIsNew) {
                $page = LegalPage::create();
                $page->URLSegment = $urlSegment;
                $page->ParentID = 0;
            }

            $changed = $this->applyFields($page, $data, self::FIELDS);
            $changed += $this->applySeedKey($page, $seedKey);

            if ((int) $page->ParentID !== 0) {
                $page->ParentID = 0;
                $changed++;
            }

            $changed += $this->applyImages($page, $data, ['OGImage']);

            if ($pageIsNew || $changed > 0) {
                $page->write();
            }

            if ($pageIsNew) {
                $result->created++;
            } elseif ($changed > 0) {
                $result->updated++;
            }

            $managedFields = array_merge(self::FIELDS, ['ParentID', 'SeedKey'], ['OGImage']);
            $this->publishPageIfSafe($page, $managedFields, $pageIsNew || $changed > 0, $pageIsNew);

            $this->output->writeln(sprintf(
                '  LegalPage "%s": %s',
                $page->Title,
                $pageIsNew ? 'created' : ($changed > 0 ? 'updated' : 'unchanged')
            ));
        }

        $this->output->writeln(sprintf(
            '  LegalPages: %d published (%d total)',
            Versioned::get_by_stage(LegalPage::class, Versioned::LIVE)->count(),
            LegalPage::get()->count()
        ));

        return $result;
    }
}
