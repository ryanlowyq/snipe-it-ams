<?php

namespace App\Policies;

class DepreciationPolicy extends AmsPermissionsPolicy
{
    protected function columnName()
    {
        return 'depreciations';
    }
}
