<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

// Exemplar de um livro (tabela book_issue); o empréstimo é o Loan.
class BookCopy extends Model
{
    use HasFactory;

    protected $fillable = ['added_by', 'book_id'];

    public $timestamps = false;

    protected $table = 'book_issue';

    protected $primaryKey = 'issue_id';

    protected $hidden = [];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'book_id', 'book_id');
    }

    // Empréstimo em aberto: return_time nulo quer dizer "não devolvido".
    public function currentLoan(): HasOne
    {
        return $this->hasOne(Loan::class, 'book_issue_id', 'issue_id')->whereNull('return_time');
    }

    /**
     * Exemplares sem empréstimo em aberto. Até o E7 era a coluna
     * available_status, mantida à mão; agora vem dos empréstimos.
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->whereDoesntHave('currentLoan');
    }

    public function isAvailable(): bool
    {
        return ! $this->currentLoan()->exists();
    }
}
