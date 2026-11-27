<?php

namespace App\Models;

class LoanItem extends LibraryModel
{
    protected function casts(): array
    {
        return ['due_date' => 'date', 'borrowed_at' => 'datetime', 'returned_at' => 'datetime'];
    }

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    public function copy()
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }

    public function renewals()
    {
        return $this->hasMany(Renewal::class);
    }
}
