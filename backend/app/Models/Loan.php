<?php

namespace App\Models;

class Loan extends LibraryModel
{
    protected function casts(): array
    {
        return ['policy' => 'array'];
    }

    public function items()
    {
        return $this->hasMany(LoanItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
