<?php

namespace App\Models;

class Fine extends LibraryModel
{
    protected function casts(): array
    {
        return ['calculation' => 'array'];
    }

    public function payments()
    {
        return $this->hasMany(FinePayment::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
