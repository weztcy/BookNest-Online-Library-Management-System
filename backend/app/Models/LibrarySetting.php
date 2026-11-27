<?php

namespace App\Models;

class LibrarySetting extends LibraryModel
{
    protected function casts(): array
    {
        return ['data' => 'array'];
    }
}
