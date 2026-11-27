<?php

namespace App\Seeding;

use App\CMS\SeedFolders;
use RuntimeException;
use SilverStripe\Assets\Image;

/**
 * Imports the images referenced by the seed JSON files.
 *
 * Files are keyed by their destination path so a second seed run reuses the
 * existing image record instead of importing another copy. Seed paths are
 * validated before they touch the filesystem.
 */
final class SeedImageImporter
{
    public const SEED_IMAGE_DIR = 'app/seed/images';

    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * Images imported during this run, keyed by seed-relative path.
     *
     * @var array<string, Image>
     */
    private array $cache = [];

    /**
     * Import (or reuse) the image for a seed-relative path.
     */
    public function import(string $relativePath): Image
    {
        $relativePath = self::normalisePath($relativePath);

        if (isset($this->cache[$relativePath])) {
            return $this->cache[$relativePath];
        }

        $source = $this->resolveSource($relativePath);
        $targetPath = SeedFolders::forSeedImage($relativePath);
        $image = $this->findExisting($targetPath, $relativePath);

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

        return $this->cache[$relativePath] = $image;
    }

    /**
     * Validate and normalise a seed-relative image path.
     *
     * @throws RuntimeException when the path escapes the seed directory or is
     * not an allowed image type.
     */
    public static function normalisePath(string $relativePath): string
    {
        $relativePath = str_replace('\\', '/', trim($relativePath));

        if ($relativePath === '') {
            throw new RuntimeException('Seed image path must not be empty.');
        }

        if (str_contains($relativePath, "\0") || str_starts_with($relativePath, '/')) {
            throw new RuntimeException(sprintf('Seed image path "%s" must be relative.', $relativePath));
        }

        $segments = explode('/', $relativePath);

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new RuntimeException(sprintf(
                    'Seed image path "%s" contains an invalid path segment.',
                    $relativePath
                ));
            }
        }

        $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));

        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new RuntimeException(sprintf(
                'Seed image path "%s" must use one of: %s.',
                $relativePath,
                implode(', ', self::ALLOWED_EXTENSIONS)
            ));
        }

        return implode('/', $segments);
    }

    /**
     * Resolve a validated relative path to a file inside app/seed/images.
     */
    private function resolveSource(string $relativePath): string
    {
        $root = realpath(BASE_PATH . '/' . self::SEED_IMAGE_DIR);

        if ($root === false) {
            throw new RuntimeException(sprintf('Seed image directory %s is missing.', self::SEED_IMAGE_DIR));
        }

        $source = realpath($root . '/' . $relativePath);

        if (
            $source === false
            || !str_starts_with($source, $root . DIRECTORY_SEPARATOR)
            || !is_file($source)
        ) {
            throw new RuntimeException(sprintf('Seed image %s is missing.', $relativePath));
        }

        return $source;
    }

    /**
     * Find an image already stored at the canonical or legacy destination.
     *
     * Legacy paths (Uploads/Seed/team/...) predate the shared folder constants.
     * Reusing them keeps an existing database idempotent without a migration.
     */
    private function findExisting(string $targetPath, string $relativePath): ?Image
    {
        $candidates = [$targetPath];
        $legacyPath = SeedFolders::ROOT . '/' . $relativePath;

        if ($legacyPath !== $targetPath) {
            $candidates[] = $legacyPath;
        }

        foreach ($candidates as $candidate) {
            /** @var Image|null $image */
            $image = Image::get()->filter('FileFilename', $candidate)->first();

            if ($image) {
                return $image;
            }
        }

        return null;
    }
}
