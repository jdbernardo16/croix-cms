<?php

namespace App\Tasks;

use App\CMS\BuildTrigger;
use SilverStripe\Dev\BuildTask;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Fires the static-site build hook, bypassing the publish debounce.
 *
 * Run with: vendor/bin/sake tasks:trigger-build
 */
class TriggerBuildTask extends BuildTask
{
    /**
     * SS6 equivalent of the SS5 `$segment` property.
     */
    protected static string $commandName = 'trigger-build';

    protected string $title = 'Trigger site build';

    protected static string $description = 'POST to the CROIX_BUILD_HOOK webhook immediately, ignoring the debounce.';

    /**
     * Triggering a build is a deployment/CLI operation.
     */
    private static bool $can_run_in_browser = false;

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $result = BuildTrigger::sendNow('manual');

        if (!$result['success']) {
            $output->writeln(sprintf('<error>Build hook failed: %s</error>', $result['message']));

            return Command::FAILURE;
        }

        $output->writeln(sprintf('<info>Build hook triggered (%s).</info>', $result['message']));

        return Command::SUCCESS;
    }
}
