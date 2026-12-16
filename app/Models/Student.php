<?php

namespace App\Models;

use App\Models\Concerns\Filterable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
