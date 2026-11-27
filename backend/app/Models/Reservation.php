<?php

namespace App\Models;

class Reservation extends LibraryModel
{
    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function copy()
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
