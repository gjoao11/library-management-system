<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

// Exemplar de um livro (tabela book_issue); o empréstimo é o Logs.
class BookCopy extends Model
{
    use HasFactory;

    protected $fillable = ['added_by', 'available_status', 'book_id'];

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
}
