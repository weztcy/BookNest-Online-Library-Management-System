<?php

namespace App\Models;

class FinePayment extends LibraryModel
{
    public function fine()
    {
        return $this->belongsTo(Fine::class);
    }
}
