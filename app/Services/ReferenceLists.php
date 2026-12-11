<?php

namespace App\Services;

use App\Models\BookCategory;
use App\Models\Branch;
use App\Models\Student;
use App\Models\StudentCategories;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;

class ReferenceLists
{
    public function bookCategories(): Collection
    {
        return BookCategory::orderBy('category')->get();
    }

    public function branches(): Collection
    {
        return Branch::orderBy('id')->get();
    }

    public function studentCategories(): Collection
    {
        return StudentCategories::orderBy('cat_id')->get();
    }

    /**
     * Anos que existem na tabela de estudantes, do mais recente para o mais
     * antigo. Antes o filtro tinha só 2011 a 2015, fixos na view.
     */
    public function studentYears(): BaseCollection
    {
        return Student::query()->distinct()->orderByDesc('year')->pluck('year');
    }
}
