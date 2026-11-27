<?php

namespace App\Models;

class BookCopy extends LibraryModel
{
    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function events()
    {
        return $this->hasMany(InventoryEvent::class);
    }
}
