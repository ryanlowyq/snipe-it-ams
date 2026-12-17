<?php

namespace App\Policies;

class StatuslabelPolicy extends AmsPermissionsPolicy
{
    protected function columnName()
    {
        return 'statuslabels';
    }
}
