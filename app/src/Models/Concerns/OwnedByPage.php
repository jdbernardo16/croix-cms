<?php

namespace App\Models\Concerns;

use SilverStripe\Security\Permission;

/**
 * Permissions for a record owned by a page.
 *
 * Records inherit view/edit rights from the page that owns them, so editors
 * with access to that page can manage repeaters without full ADMIN rights.
 * Unsaved records (e.g. the add-new form) fall back to CMS access. Using
 * classes provide a getOwningPage() method for the relevant page.
 */
trait OwnedByPage
{
    public function canView($member = null)
    {
        return $this->getOwningPage()?->canView($member)
            ?? Permission::check('CMS_ACCESS_CMSMain', 'any', $member);
    }

    public function canEdit($member = null)
    {
        return $this->getOwningPage()?->canEdit($member)
            ?? Permission::check('CMS_ACCESS_CMSMain', 'any', $member);
    }

    public function canCreate($member = null, $context = [])
    {
        return $this->getOwningPage()?->canEdit($member)
            ?? Permission::check('CMS_ACCESS_CMSMain', 'any', $member);
    }

    public function canDelete($member = null)
    {
        return $this->getOwningPage()?->canEdit($member)
            ?? Permission::check('CMS_ACCESS_CMSMain', 'any', $member);
    }
}
