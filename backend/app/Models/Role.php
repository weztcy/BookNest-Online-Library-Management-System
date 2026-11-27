<?php

namespace App\Models;

class Role extends LibraryModel
{
    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }
}
