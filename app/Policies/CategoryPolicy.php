<?php

namespace App\Policies;

class CategoryPolicy extends AmsPermissionsPolicy
{
    protected function columnName()
    {
        return 'categories';
    }
}
