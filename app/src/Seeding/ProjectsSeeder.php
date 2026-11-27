<?php

namespace App\Seeding;

use App\Models\GalleryImage;
use App\PageTypes\ProjectPage;
use App\PageTypes\WorkPage;
use RuntimeException;
use SilverStripe\Versioned\Versioned;

/**
 * Seeds the project case studies and their galleries from projects.json.
 *
 * Projects live underneath the work page. Identity is a stable seed key derived
 * from the seed slug, so renaming a project in the CMS cannot create a second
 * copy; existing root-level projects are re-parented in place.
 */
final class ProjectsSeeder extends Seeder
{
    /**
     * Scalar ProjectPage fields managed by projects.json.
     */
    private const FIELDS = [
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
     * @param array<int, mixed> $projects
     */
    public function seed(array $projects, WorkPage $workPage): SeederResult
    {
        $this->output->writeln('Seeding <info>projects.json</info>');
        $this->validateList($projects, 'projects.json', 'projects');

        $result = new SeederResult();
        $galleryCreatedTotal = 0;
        $galleryUpdatedTotal = 0;
        $seenKeys = [];
        $seenSegments = [];

        foreach ($projects as $index => $data) {
            if (!is_array($data) || array_is_list($data)) {
                throw new RuntimeException(sprintf('projects.json[%d] must be an object.', $index));
            }

            $urlSegment = (string) ($data['URLSegment'] ?? '');
            $title = (string) ($data['Title'] ?? '');

            if ($urlSegment === '') {
                throw new RuntimeException(sprintf('projects.json[%d] requires a "URLSegment".', $index));
            }

            if ($title === '') {
                throw new RuntimeException(sprintf('projects.json[%d] requires a "Title".', $index));
            }

            $seedKey = (string) ($data['SeedKey'] ?? $urlSegment);

            if (isset($seenKeys[$seedKey])) {
                throw new RuntimeException(sprintf('projects.json contains duplicate SeedKey "%s".', $seedKey));
            }

            if (isset($seenSegments[$urlSegment])) {
                throw new RuntimeException(sprintf('projects.json contains duplicate URLSegment "%s".', $urlSegment));
            }

            $seenKeys[$seedKey] = true;
            $seenSegments[$urlSegment] = true;

            /** @var ProjectPage|null $page */
            $page = ProjectPage::get()->filter('SeedKey', $seedKey)->first();

            if (!$page) {
                $page = ProjectPage::get()->filter('URLSegment', $urlSegment)->first();
            }

            $pageIsNew = !$page;

            if ($pageIsNew) {
                $page = ProjectPage::create();
                $page->URLSegment = $urlSegment;
            }

            $changed = $this->applyFields($page, $data, self::FIELDS);
            $changed += $this->applySeedKey($page, $seedKey);

            if ((int) $page->ParentID !== (int) $workPage->ID) {
                $page->ParentID = $workPage->ID;
                $changed++;
            }

            $changed += $this->applyImages($page, $data, ['HeroImage', 'OGImage']);

            if ($pageIsNew || $changed > 0) {
                $page->write();
            }

            if ($pageIsNew) {
                $result->created++;
            } elseif ($changed > 0) {
                $result->updated++;
            }

            [$galleryCreated, $galleryUpdated, $galleryWritten] = $this->seedRepeater(
                GalleryImage::class,
                'ProjectPage',
                (int) $page->ID,
                $data['Gallery'] ?? [],
                ['Alt', 'Caption', 'SortOrder'],
                ['Image'],
                'Gallery'
            );

            $result->add($galleryCreated, $galleryUpdated);
            $galleryCreatedTotal += $galleryCreated;
            $galleryUpdatedTotal += $galleryUpdated;

            $this->publishWrittenRecords($galleryWritten);

            $managedFields = array_merge(self::FIELDS, ['ParentID', 'SeedKey'], ['HeroImage', 'OGImage']);
            $this->publishPageIfSafe($page, $managedFields, $pageIsNew || $changed > 0, $pageIsNew);
        }

        $this->output->writeln(sprintf(
            '  Gallery: %d created, %d updated (%d total)',
            $galleryCreatedTotal,
            $galleryUpdatedTotal,
            GalleryImage::get()->count()
        ));
        $this->output->writeln(sprintf(
            '  ProjectPages: %d published (%d total)',
            Versioned::get_by_stage(ProjectPage::class, Versioned::LIVE)->count(),
            ProjectPage::get()->count()
        ));

        return $result;
    }
}
