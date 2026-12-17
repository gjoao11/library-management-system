<?php

namespace App\Models;

use App\Models\Concerns\Filterable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use Filterable, HasFactory;

    protected $fillable = ['first_name', 'last_name', 'status', 'category', 'roll_num', 'branch', 'year', 'email_id'];

    public $timestamps = false;

    protected $table = 'students';

    protected $primaryKey = 'student_id';

    protected $hidden = [];

    /**
     * Curso do estudante. As colunas "branch" e "category" guardam os IDs, e
     * o JSON que o front lê usa esses nomes. Por isso as relações têm outro
     * nome: com o mesmo nome, $student->branch devolveria a coluna, não o model.
     */
    public function studentBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch', 'id');
    }

    public function studentCategory(): BelongsTo
    {
        return $this->belongsTo(StudentCategory::class, 'category', 'cat_id');
    }

    /**
     * Empréstimos que o estudante ainda não devolveu (return_time nulo).
     */
    public function openLoans(): HasMany
    {
        return $this->hasMany(Loan::class, 'student_id', 'student_id')->whereNull('return_time');
    }

    /**
     * Quantos livros estão com o estudante. Até o E7 era uma coluna mantida à
     * mão; agora é a contagem dos empréstimos em aberto. Nas listas, use
     * withCount('openLoans as books_issued') para contar numa consulta só.
     */
    protected function booksIssued(): Attribute
    {
        return Attribute::get(fn ($value) => (int) ($value ?? $this->openLoans()->count()));
    }

    /**
     * Cadastrados e ainda não aprovados nem rejeitados pelo bibliotecário.
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', 'pending');
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('status', 'approved');
    }

    /**
     * Mesma regra do scope pending, para um estudante já carregado.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Mesma regra do scope approved.
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }
}
