<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Student extends Model
{
    use HasFactory;

    protected $fillable = ['first_name', 'last_name', 'approved', 'category', 'roll_num', 'branch', 'year', 'email_id'];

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
        return $this->belongsTo(StudentCategories::class, 'category', 'cat_id');
    }

    /**
     * Cadastrados e ainda não aprovados nem rejeitados pelo bibliotecário.
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('approved', 0)->where('rejected', 0);
    }

    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('approved', 1)->where('rejected', 0);
    }
}
