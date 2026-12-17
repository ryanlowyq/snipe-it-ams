<?php

namespace App\Policies;

class CustomFieldPolicy extends AmsPermissionsPolicy
{
    protected function columnName()
    {
        return 'customfields';
    }
}
