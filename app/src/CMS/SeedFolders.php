<?php

namespace App\CMS;

/**
 * Canonical upload folders for seed-managed assets.
 *
 * Both the seed importer and the CMS upload fields resolve their folder names
 * through these constants, so a seeded file and later editor uploads share the
 * same folder tree.
 */
final class SeedFolders
{
    public const ROOT = 'Uploads/Seed';

    public const HOME = self::ROOT . '/Home';

    public const WORK = self::ROOT . '/Work';

    public const PROJECTS = self::ROOT . '/Projects';

    public const SERVICES = self::ROOT . '/Services';

    public const STUDIO = self::ROOT . '/Studio';

    public const TEAM = self::ROOT . '/Team';

    public const CONTACT = self::ROOT . '/Contact';

    public const LEGAL = self::ROOT . '/Legal';

    /**
     * Canonical casing for seed-relative directory segments.
     *
     * Seed JSON paths are lowercase (team/..., projects/...) while upload
     * fields use title case; mapping here keeps both consistent.
     */
    private const DIRECTORY_SEGMENTS = [
        'home' => 'Home',
        'work' => 'Work',
        'projects' => 'Projects',
        'services' => 'Services',
        'studio' => 'Studio',
        'team' => 'Team',
        'contact' => 'Contact',
        'legal' => 'Legal',
    ];

    /**
     * Resolve a seed-relative image path to its destination inside Uploads.
     *
     * Root-level seed images are shared artwork that more than one page can
     * reference, so they stay at the root of the seed folder. Subdirectories
     * map onto the same canonical folder used by the matching upload field.
     */
    public static function forSeedImage(string $relativePath): string
    {
        $segments = explode('/', $relativePath);
        $filename = (string) array_pop($segments);

        $canonical = array_map(
            static fn (string $segment): string => self::DIRECTORY_SEGMENTS[strtolower($segment)] ?? $segment,
            $segments
        );

        $folder = $canonical
            ? self::ROOT . '/' . implode('/', $canonical)
            : self::ROOT;

        return $folder . '/' . $filename;
    }
}
