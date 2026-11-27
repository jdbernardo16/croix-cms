<?php

namespace App\Seeding;

use RuntimeException;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBBoolean;
use SilverStripe\ORM\FieldType\DBInt;
use SilverStripe\PolyExecution\PolyOutput;
use SilverStripe\Versioned\Versioned;

/**
 * Shared upsert helpers for the CROIX content seeders.
 *
 * Every helper treats the JSON file as authoritative for the fields declared
 * for a record and leaves every other field untouched. Records are identified
 * by stable keys so a second run updates in place instead of creating copies.
 */
abstract class Seeder
{
    /**
     * Draft/live bookkeeping fields that never count as editor content.
     */
    private const BOOKKEEPING_FIELDS = [
        'ID',
        'ClassName',
        'Created',
        'LastEdited',
        'Version',
    ];

    public function __construct(
        protected SeedImageImporter $images,
        protected PolyOutput $output
    ) {
    }

    /**
     * Fail unless the decoded JSON payload is a singleton object with the
     * required keys.
     *
     * @param array<mixed> $data
     * @param array<int, string> $required
     */
    protected function validateSingleton(array $data, string $label, array $required = ['Title', 'URLSegment']): void
    {
        if ($data === [] || array_is_list($data)) {
            throw new RuntimeException(sprintf('%s must contain a JSON object.', $label));
        }

        foreach ($required as $key) {
            if (!array_key_exists($key, $data) || trim((string) $data[$key]) === '') {
                throw new RuntimeException(sprintf('%s requires a non-empty "%s".', $label, $key));
            }
        }
    }

    /**
     * Fail unless the decoded JSON payload is a list.
     *
     * @param array<mixed> $data
     */
    protected function validateList(array $data, string $label, string $noun): void
    {
        if (!array_is_list($data)) {
            throw new RuntimeException(sprintf('%s must contain a list of %s.', $label, $noun));
        }
    }

    /**
     * Assign the given scalar fields from seed data, returning the change count.
     *
     * @param array<int, string> $fields
     * @param array<string, mixed> $data
     */
    protected function applyFields(DataObject $record, array $data, array $fields): int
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
     * Assign image relations from seed data, returning the change count.
     *
     * A field present with an empty value clears the relation, so removing an
     * image from the JSON also removes it from the record.
     *
     * @param array<int, string> $fields
     * @param array<string, mixed> $data
     */
    protected function applyImages(DataObject $record, array $data, array $fields): int
    {
        $changed = 0;

        foreach ($fields as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $relation = $field . 'ID';
            $currentID = (int) $record->$relation;
            $path = trim((string) ($data[$field] ?? ''));

            if ($path === '') {
                if ($currentID !== 0) {
                    $record->$relation = 0;
                    $changed++;
                }

                continue;
            }

            $image = $this->images->import($path);

            if ($currentID !== (int) $image->ID) {
                $record->$relation = $image->ID;
                $changed++;
            }
        }

        return $changed;
    }

    /**
     * Assign the stable seed key when the record has one.
     */
    protected function applySeedKey(DataObject $record, string $seedKey): int
    {
        if (!$record->hasField('SeedKey') || (string) $record->SeedKey === $seedKey) {
            return 0;
        }

        $record->SeedKey = $seedKey;

        return 1;
    }

    /**
     * Find the single page of a type, preferring the expected parent.
     *
     * Duplicate pages are reported rather than deleted: the seed never removes
     * editor-created content.
     *
     * @param class-string<SiteTree> $pageClass
     */
    protected function findSingleton(string $pageClass, int $parentID, string $label): ?SiteTree
    {
        $count = $pageClass::get()->count();

        if ($count > 1) {
            $this->output->writeln(sprintf(
                '  <comment>Found %d %s records; using the one at ParentID %d. Remove duplicates.</comment>',
                $count,
                $label,
                $parentID
            ));
        }

        /** @var SiteTree|null $page */
        $page = $pageClass::get()
            ->filter('ParentID', $parentID)
            ->sort('ID ASC')
            ->first();

        if ($page) {
            return $page;
        }

        /** @var SiteTree|null $page */
        $page = $pageClass::get()->sort('ID ASC')->first();

        return $page;
    }

    /**
     * Upsert a singleton page and its owned repeaters.
     *
     * @param class-string<SiteTree> $pageClass
     * @param array<string, mixed> $data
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
     * @return array{0: SeederResult, 1: SiteTree} [result, page]
     */
    protected function seedSingleton(
        string $pageClass,
        string $label,
        array $data,
        array $fields,
        array $imageFields,
        array $repeaters,
        int $parentID,
        string $defaultUrlSegment
    ): array {
        $urlSegment = (string) ($data['URLSegment'] ?? $defaultUrlSegment);
        $page = $this->findSingleton($pageClass, $parentID, $label);
        $pageIsNew = !$page;
        $changed = 0;

        if ($pageIsNew) {
            /** @var SiteTree $page */
            $page = $pageClass::create();
            $page->URLSegment = $urlSegment;
            $page->ParentID = $parentID;
        }

        $changed += $this->applyFields($page, $data, $fields);

        if (!$pageIsNew && (int) $page->ParentID !== $parentID) {
            $page->ParentID = $parentID;
            $changed++;
        }

        $changed += $this->applyImages($page, $data, $imageFields);

        if ($pageIsNew || $changed > 0) {
            $page->write();
        }

        $result = new SeederResult();

        if ($pageIsNew) {
            $result->created++;
        } elseif ($changed > 0) {
            $result->updated++;
        }

        // Publish exactly the owned records the seed wrote. Editor-created
        // records that the seed did not touch stay in draft.
        $this->publishWrittenRecords($this->seedRepeaters($page, $data, $repeaters, $result));

        $managedFields = array_merge($fields, ['ParentID', 'SeedKey'], $imageFields);
        $this->publishPageIfSafe($page, $managedFields, $pageIsNew || $changed > 0, $pageIsNew);

        $this->output->writeln(sprintf(
            '  %s: %s',
            $label,
            $pageIsNew ? 'created' : ($changed > 0 ? 'updated' : 'unchanged')
        ));

        return [$result, $page];
    }

    /**
     * Upsert all configured repeater relations for a page.
     *
     * @param array<string, mixed> $data
     * @param array<int, array{
     *     relation: string,
     *     class: class-string<DataObject>,
     *     owner: string,
     *     fields: array<int, string>,
     *     images: array<int, string>,
     *     label: string
     * }> $repeaters
     * @return array<int, DataObject> written records
     */
    protected function seedRepeaters(SiteTree $page, array $data, array $repeaters, SeederResult $result): array
    {
        /** @var array<int, DataObject> $written */
        $written = [];

        foreach ($repeaters as $repeater) {
            [$repeaterCreated, $repeaterUpdated, $repeaterWritten] = $this->seedRepeater(
                $repeater['class'],
                $repeater['owner'],
                (int) $page->ID,
                $data[$repeater['relation']] ?? [],
                $repeater['fields'],
                $repeater['images'],
                $repeater['label']
            );

            $result->add($repeaterCreated, $repeaterUpdated);
            $written = array_merge($written, $repeaterWritten);

            $ownerColumn = $repeater['owner'] . 'ID';
            $this->output->writeln(sprintf(
                '  %s: %d created, %d updated (%d total)',
                $repeater['label'],
                $repeaterCreated,
                $repeaterUpdated,
                $repeater['class']::get()->filter($ownerColumn, $page->ID)->count()
            ));
        }

        return $written;
    }

    /**
     * Upsert owned records for a page relation, keyed by SeedKey.
     *
     * @param class-string<DataObject> $recordClass
     * @param mixed $items
     * @param array<int, string> $fields
     * @param array<int, string> $imageFields
     * @return array{0: int, 1: int, 2: array<int, DataObject>} [created, updated, written records]
     */
    protected function seedRepeater(
        string $recordClass,
        string $ownerField,
        int $ownerID,
        mixed $items,
        array $fields,
        array $imageFields,
        string $label
    ): array {
        if (!is_array($items) || !array_is_list($items)) {
            throw new RuntimeException(sprintf('%s must be an array of records.', $label));
        }

        $created = 0;
        $updated = 0;
        /** @var array<int, DataObject> $written */
        $written = [];
        $ownerColumn = $ownerField . 'ID';
        $seenKeys = [];

        foreach ($items as $index => $item) {
            if (!is_array($item) || array_is_list($item)) {
                throw new RuntimeException(sprintf('%s[%d] must be an object.', $label, $index));
            }

            $seedKey = (string) ($item['SeedKey'] ?? '');

            if ($seedKey === '') {
                throw new RuntimeException(sprintf('%s[%d] requires a "SeedKey".', $label, $index));
            }

            if (isset($seenKeys[$seedKey])) {
                throw new RuntimeException(sprintf('%s contains duplicate SeedKey "%s".', $label, $seedKey));
            }

            $seenKeys[$seedKey] = true;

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
            }

            $item['SortOrder'] = $item['SortOrder'] ?? ($index + 1);
            $changed = $this->applyFields($record, $item, $fields);
            $changed += $this->applyImages($record, $item, $imageFields);

            if ($isNew || $changed > 0) {
                $record->write();
                $written[] = $record;

                if ($isNew) {
                    $created++;
                } else {
                    $updated++;
                }
            }
        }

        return [$created, $updated, $written];
    }

    /**
     * Publish versioned records that the seed wrote during this run.
     *
     * @param array<int, DataObject> $records
     */
    protected function publishWrittenRecords(array $records): void
    {
        foreach ($records as $record) {
            if (!$record->hasExtension(Versioned::class)) {
                continue;
            }

            if (!$record->isPublished() || $record->stagesDiffer()) {
                $record->publishSingle();
            }
        }
    }

    /**
     * Publish the page itself when doing so cannot leak editor draft changes.
     *
     * The seed owns only its declared fields. When the draft differs from live
     * in any other field, the page is left in draft and the run reports why;
     * the editor decides when to publish their work.
     *
     * A page with no live version is published only when this run created it.
     * A pre-existing page without a live version was unpublished by an editor
     * (or never published); the seed updates its own fields in draft, leaves
     * the page offline, and warns. Never bring editor-unpublished content back
     * online.
     *
     * @param array<int, string> $managedFields
     * @param bool $pageCreated Whether this seed run created the page.
     * @param bool $pageAdopted Whether this run adopted an existing default page.
     * @return string published|unchanged|skipped|unpublished
     */
    protected function publishPageIfSafe(
        SiteTree $page,
        array $managedFields,
        bool $pageChanged,
        bool $pageCreated = false,
        bool $pageAdopted = false
    ): string {
        if (!$page->isPublished()) {
            if ($pageCreated) {
                $page->publishSingle();

                return 'published';
            }

            $message = '  <comment>%s: %spage has no live version; seed fields updated in draft '
                . 'and the page left offline. Publish it in the CMS when it is ready.</comment>';
            $this->output->writeln(sprintf($message, $page->Title, $pageAdopted ? 'adopted ' : ''));

            return 'unpublished';
        }

        if (!$pageChanged || !$page->stagesDiffer()) {
            return 'unchanged';
        }

        if ($this->hasUnmanagedDraftChanges($page, $managedFields)) {
            $this->output->writeln(sprintf(
                '  <comment>%s: draft has editor changes outside the seed; not published.</comment>',
                $page->Title
            ));

            return 'skipped';
        }

        $page->publishSingle();

        return 'published';
    }

    /**
     * Whether the draft differs from the live version outside seed fields.
     *
     * @param array<int, string> $managedFields
     */
    private function hasUnmanagedDraftChanges(SiteTree $page, array $managedFields): bool
    {
        // Use the base class: adopting the CMS default home page reclasses the
        // draft from Page to HomePage, while the live row is still a Page.
        // Looking up the live row by the draft class would miss it and fail
        // open, publishing the editor's unmanaged changes.
        /** @var SiteTree|null $live */
        $live = Versioned::get_by_stage(SiteTree::class, Versioned::LIVE)->byID($page->ID);

        if (!$live) {
            // No live row for a page we believe is published is an
            // inconsistent state. Fail safe and leave publishing to an editor.
            return $page->isPublished();
        }

        $managed = array_fill_keys(self::BOOKKEEPING_FIELDS, true);

        foreach ($managedFields as $field) {
            $managed[$field] = true;
            $managed[$field . 'ID'] = true;
        }

        $schema = DataObject::getSchema();

        foreach (array_keys($schema->fieldSpecs(get_class($page))) as $field) {
            if (isset($managed[$field])) {
                continue;
            }

            if ($this->fieldValuesDiffer($page->getField($field), $live->getField($field))) {
                return true;
            }
        }

        return false;
    }

    private function fieldValuesDiffer(mixed $draft, mixed $live): bool
    {
        // Stages can store the same visible value with different PHP types
        // (NULL vs '', false vs 0). Compare the editor-visible value instead.
        if (is_bool($draft) || is_bool($live)) {
            return (bool) $draft !== (bool) $live;
        }

        $draft = $draft === null ? '' : (string) $draft;
        $live = $live === null ? '' : (string) $live;

        return $draft !== $live;
    }
}
