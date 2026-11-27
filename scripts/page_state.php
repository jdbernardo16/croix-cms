#!/usr/bin/env php
<?php

/**
 * Small CLI probe used by scripts/smoke.sh to exercise the seed publish policy.
 *
 * Usage:
 *   php scripts/page_state.php status <URLSegment>
 *   php scripts/page_state.php unpublish <URLSegment>
 *   php scripts/page_state.php publish <URLSegment>
 *
 * "status" prints "published" or "draft" and exits 0; it exits 1 when the page
 * cannot be found.
 */

use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Core\CoreKernel;
use SilverStripe\ORM\DB;

require_once __DIR__ . '/../vendor/silverstripe/framework/src/includes/autoload.php';

DB::setMustUsePrimary();

$command = $argv[1] ?? '';
$urlSegment = $argv[2] ?? '';

if (!in_array($command, ['status', 'unpublish', 'publish'], true) || $urlSegment === '') {
    fwrite(STDERR, "usage: page_state.php status|unpublish|publish <URLSegment>\n");
    exit(2);
}

$kernel = new CoreKernel(BASE_PATH);
$kernel->boot();

try {
    /** @var SiteTree|null $page */
    $page = SiteTree::get()->filter('URLSegment', $urlSegment)->first();

    if (!$page) {
        fwrite(STDERR, sprintf("Page /%s not found.\n", $urlSegment));
        exit(1);
    }

    switch ($command) {
        case 'unpublish':
            if (!$page->isPublished()) {
                fwrite(STDERR, sprintf("Page /%s is already offline.\n", $urlSegment));
                exit(1);
            }
            $page->doUnpublish();
            break;
        case 'publish':
            $page->publishSingle();
            break;
    }

    /** @var SiteTree|null $current */
    $current = SiteTree::get()->filter('URLSegment', $urlSegment)->first();
    $state = $current && $current->isPublished() ? 'published' : 'draft';
    echo $state . "\n";
} finally {
    $kernel->shutdown();
}
