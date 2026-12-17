<?php

namespace App\Policies;

class PredefinedKitPolicy extends AmsPermissionsPolicy
{
    protected function columnName()
    {
        return 'kits';
    }
}
