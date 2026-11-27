<?php

namespace App\CMS;

use InvalidArgumentException;
use SilverStripe\Forms\FormField;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldConfig_RecordEditor;
use SilverStripe\Forms\GridField\GridFieldDataColumns;
use SilverStripe\Model\List\SS_List;

/**
 * Small helpers for building the CMS form fields shared by CROIX page types.
 */
class FieldFactory
{
    /**
     * Build a record editor for an owned has_many relation.
     *
     * `$fields` maps record field names to grid column labels. Two keys are
     * reserved for the editor itself:
     *
     * - `list`: the relation list being edited (required), e.g. `$page->StatItems()`
     * - `title`: the field label shown above the grid (optional)
     *
     * `SortOrder` is always shown so editors can reorder records, and the
     * record editor config supplies the "Add" button and detail form.
     *
     * Example:
     *
     *     FieldFactory::recordEditor('NavItems', [
     *         'list' => $this->owner->NavItems(),
     *         'Label' => 'Label',
     *         'URL' => 'URL',
     *     ]);
     *
     * @param array<string, mixed> $fields
     */
    public static function recordEditor(string $name, array $fields): GridField
    {
        $list = $fields['list'] ?? null;
        $title = $fields['title'] ?? null;

        unset($fields['list'], $fields['title']);

        if (!$list instanceof SS_List) {
            throw new InvalidArgumentException(sprintf(
                'FieldFactory::recordEditor("%s") requires a "list" item containing the relation list.',
                $name
            ));
        }

        if (!array_key_exists('SortOrder', $fields)) {
            $fields['SortOrder'] = 'Sort order';
        }

        $config = GridFieldConfig_RecordEditor::create();
        /** @var GridFieldDataColumns $columns */
        $columns = $config->getComponentByType(GridFieldDataColumns::class);
        $columns->setDisplayFields($fields);

        return GridField::create(
            $name,
            $title ?: FormField::name_to_label($name),
            $list,
            $config
        );
    }
}
