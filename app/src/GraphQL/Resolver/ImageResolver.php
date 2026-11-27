<?php

namespace App\GraphQL\Resolver;

use GraphQL\Type\Definition\ResolveInfo;
use SilverStripe\Assets\File;
use SilverStripe\Assets\Image;

/**
 * Field resolvers for {@see Image} records.
 *
 * The generated DataObject field resolver can read most asset properties, but
 * URLs and dimensions are methods rather than database columns, so the schema
 * binds them explicitly. This keeps the image surface stable for the Nuxt
 * build regardless of how the field is nested.
 */
class ImageResolver
{
    /**
     * Absolute, host-qualified URL for a published asset.
     */
    public static function resolveAbsoluteURL(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): ?string {
        if (!$value instanceof File || !$value->exists()) {
            return null;
        }

        return (string) $value->getAbsoluteURL();
    }

    /**
     * Site-relative URL for a published asset.
     */
    public static function resolveURL(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): ?string {
        if (!$value instanceof File || !$value->exists()) {
            return null;
        }

        return (string) $value->getURL();
    }

    /**
     * Intrinsic pixel width for image records.
     */
    public static function resolveWidth(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): ?int {
        if (!$value instanceof Image || !$value->exists()) {
            return null;
        }

        return $value->getWidth() ?: null;
    }

    /**
     * Intrinsic pixel height for image records.
     */
    public static function resolveHeight(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): ?int {
        if (!$value instanceof Image || !$value->exists()) {
            return null;
        }

        return $value->getHeight() ?: null;
    }

    /**
     * Editor-supplied title, falling back to the stored filename.
     */
    public static function resolveTitle(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): ?string {
        if (!$value instanceof File) {
            return null;
        }

        return (string) ($value->Title ?: $value->Name);
    }

    /**
     * Resolve a has_one image relation, returning null when the relation is
     * empty instead of an unsaved asset record.
     */
    public static function resolveHasOneImage(
        mixed $value = null,
        array $args = [],
        mixed $context = null,
        ?ResolveInfo $info = null
    ): ?File {
        if (!is_object($value) || !$info) {
            return null;
        }

        $relation = $info->fieldName;

        if (!is_callable([$value, $relation])) {
            return null;
        }

        $file = $value->$relation();

        return $file instanceof File && $file->exists() ? $file : null;
    }
}
