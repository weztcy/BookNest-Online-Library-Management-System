<?php

namespace App\Models;

class BookIncident extends LibraryModel
{
    public function copy()
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }
}
