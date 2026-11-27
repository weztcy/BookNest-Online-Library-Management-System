<?php

namespace App\Models;

class InventoryEvent extends LibraryModel
{
    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array'];
    }
}
