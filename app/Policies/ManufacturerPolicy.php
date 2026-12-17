<?php

namespace App\Policies;

class ManufacturerPolicy extends AmsPermissionsPolicy
{
    protected function columnName()
    {
        return 'manufacturers';
    }
}
