<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookCategory extends Model
{
    use HasFactory;

    protected $fillable = ['category'];

    public $timestamps = false;

    protected $table = 'book_categories';

    protected $primaryKey = 'id';

    protected $hidden = [];

    public function books(): HasMany
    {
        return $this->hasMany(Books::class, 'category_id', 'id');
    }
}
