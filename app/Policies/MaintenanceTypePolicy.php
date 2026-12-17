<?php

namespace App\Policies;

class MaintenanceTypePolicy extends AmsPermissionsPolicy
{
    protected function columnName()
    {
        return 'maintenances';
    }
}
