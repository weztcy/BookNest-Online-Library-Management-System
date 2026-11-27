<?php

namespace App\Models;

class Renewal extends LibraryModel
{
    public function item()
    {
        return $this->belongsTo(LoanItem::class, 'loan_item_id');
    }
}
