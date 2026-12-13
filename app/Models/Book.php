<?php

namespace App\Models;

use App\Models\Concerns\Filterable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use Filterable, HasFactory;

    protected $fillable = ['book_id', 'title', 'author', 'category_id', 'description', 'added_by'];

    public $timestamps = false;

    protected $table = 'books';

    protected $primaryKey = 'book_id';

    protected $hidden = [];

    // Exemplares do livro: cada Issue é um exemplar físico, não um empréstimo.
    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class, 'book_id', 'book_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BookCategory::class, 'category_id', 'id');
    }

    // Busca por título ou autor (página inicial e busca pública).
    public function scopeSearch(Builder $query, string $term): void
    {
        $query->where(function (Builder $query) use ($term) {
            $query->where('title', 'like', '%'.$term.'%')
                ->orWhere('author', 'like', '%'.$term.'%');
        });
    }
}
