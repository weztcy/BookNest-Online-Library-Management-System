<?php

namespace App\Models;

class Book extends LibraryModel
{
    protected function casts(): array
    {
        return ['archived' => 'boolean'];
    }

    public function authors()
    {
        return $this->belongsToMany(Author::class, 'book_author');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'book_category');
    }

    public function publisher()
    {
        return $this->belongsTo(Publisher::class);
    }

    public function copies()
    {
        return $this->hasMany(BookCopy::class);
    }
}
