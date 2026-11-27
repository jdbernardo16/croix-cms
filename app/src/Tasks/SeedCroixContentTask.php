<?php

namespace App\Tasks;

use App\Seeding\ContactSeeder;
use App\Seeding\HomeSeeder;
use App\Seeding\LegalSeeder;
use App\Seeding\ProjectsSeeder;
use App\Seeding\SeederResult;
use App\Seeding\SeedImageImporter;
use App\Seeding\ServicesSeeder;
use App\Seeding\SettingsSeeder;
use App\Seeding\StudioSeeder;
use App\Seeding\TeamSeeder;
use App\Seeding\WorkSeeder;
use RuntimeException;
use SilverStripe\Dev\BuildTask;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Imports the CROIX site copy from the JSON files in app/seed.
 *
 * The seed is idempotent: pages are matched by type/singleton position or
 * stable seed key, repeaters by SeedKey, and images by destination filename.
 * Run with: vendor/bin/sake tasks:seed-croix-content
 */
class SeedCroixContentTask extends BuildTask
{
    /**
     * SS6 equivalent of the SS5 `$segment` property.
     */
    protected static string $commandName = 'seed-croix-content';

    protected string $title = 'Seed CROIX content';

    protected static string $description = 'Import CROIX site settings and content from app/seed/*.json.';

    /**
     * Seeding is a deployment/CLI operation.
     */
    private static bool $can_run_in_browser = false;

    private const SEED_DIR = 'app/seed';

    private const REQUIRED_FILES = [
        'settings',
        'home',
        'work',
        'projects',
        'services',
        'studio',
        'team',
        'contact',
        'legal',
    ];

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        try {
            $seed = $this->loadSeedFiles();

            foreach (self::REQUIRED_FILES as $required) {
                if (!array_key_exists($required, $seed)) {
                    throw new RuntimeException(sprintf(
                        'Required seed file %s/%s.json is missing.',
                        self::SEED_DIR,
                        $required
                    ));
                }
            }

            $images = new SeedImageImporter();
            $result = new SeederResult();

            $result->merge((new SettingsSeeder($images, $output))->seed($seed['settings']));
            $result->merge((new HomeSeeder($images, $output))->seed($seed['home']));

            [$workResult, $workPage] = (new WorkSeeder($images, $output))->seed($seed['work']);
            $result->merge($workResult);

            // Projects live under the work page; the work page must exist first.
            $result->merge((new ProjectsSeeder($images, $output))->seed($seed['projects'], $workPage));

            $result->merge((new ServicesSeeder($images, $output))->seed($seed['services']));

            [$studioResult, $studioPage] = (new StudioSeeder($images, $output))->seed($seed['studio']);
            $result->merge($studioResult);

            // Team profiles live under the studio page.
            $result->merge((new TeamSeeder($images, $output))->seed($seed['team'], $studioPage));

            $result->merge((new ContactSeeder($images, $output))->seed($seed['contact']));
            $result->merge((new LegalSeeder($images, $output))->seed($seed['legal']));

            $output->writeln('');
            $output->writeln(sprintf(
                '<info>Seed complete: %d created, %d updated.</info>',
                $result->created,
                $result->updated
            ));
        } catch (RuntimeException $e) {
            $output->writeln(sprintf('<error>%s</error>', $e->getMessage()));

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /**
     * Read and validate every JSON file in app/seed.
     *
     * @return array<string, array<mixed>>
     */
    private function loadSeedFiles(): array
    {
        $directory = BASE_PATH . '/' . self::SEED_DIR;
        $files = glob($directory . '/*.json') ?: [];

        if (!$files) {
            throw new RuntimeException(sprintf('No seed files found in %s.', $directory));
        }

        $seed = [];

        foreach ($files as $file) {
            $contents = file_get_contents($file);

            if ($contents === false) {
                throw new RuntimeException(sprintf('Could not read seed file %s.', $file));
            }

            $data = json_decode($contents, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new RuntimeException(sprintf('Invalid JSON in %s: %s', $file, json_last_error_msg()));
            }

            if (!is_array($data)) {
                throw new RuntimeException(sprintf('Seed file %s must contain a JSON object or array.', $file));
            }

            $seed[basename($file, '.json')] = $data;
        }

        return $seed;
    }
}
