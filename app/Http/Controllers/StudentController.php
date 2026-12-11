<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainNotFoundException;
use App\Http\Requests\StudentRegistrationRequest;
use App\Models\Student;
use App\Services\ReferenceLists;
use App\Services\StudentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class StudentController extends BaseController
{
    public function show(StudentService $students, $id)
    {
        $student = $students->show($id);
        if ($student === null) {
            throw new DomainNotFoundException('Invalid Student ID');
        }

        return $student;
    }

    public function update(Request $request, $id)
    {
        // Só ids numéricos: um texto não depende da conversão do MySQL para não achar ninguém.
        $student = ctype_digit((string) $id) ? Student::find($id) : null;
        if ($student === null) {
            return back()->with('error', 'Invalid Student ID');
        }

        // 1 aprova e 0 rejeita; outro valor volta com o erro do flag e não muda nada.
        $flag = (bool) $request->validate(['flag' => 'required|in:0,1'])['flag'];

        // A5: só o estudante pendente pode ser aprovado ou rejeitado.
        if (! $student->isPending()) {
            return back()->with('error', 'Student is not waiting for approval');
        }

        if ($flag) {
            $student->approved = 1;
        } else {
            $student->rejected = 1;
        }

        $student->save();

        return back()->with('global', "Student's approval/rejection status successfully changed.");
    }

    public function renderStudents(Request $request, ReferenceLists $lists)
    {
        $query = Student::select('student_id', 'first_name', 'last_name', 'category', 'roll_num', 'branch', 'year', 'email_id', 'books_issued')->approved();

        return $this->studentList($request, $lists, $query, 'panel.students');
    }

    public function renderApprovalStudents(Request $request, ReferenceLists $lists)
    {
        $query = Student::select('student_id', 'first_name', 'last_name', 'category', 'roll_num', 'branch', 'year')->pending();

        return $this->studentList($request, $lists, $query, 'panel.approval');
    }

    public function getRegistration()
    {
        return view('public.registration');
    }

    public function postRegistration(StudentRegistrationRequest $request)
    {
        Student::create([
            'first_name' => $request->input('first'),
            'last_name' => $request->input('last'),
            'category' => $request->input('category'),
            'roll_num' => $request->input('rollnumber'),
            'branch' => $request->input('branch'),
            'year' => $request->input('year'),
            'email_id' => $request->input('email'),
        ]);

        return redirect()->route('student-registration')
            ->with('global', 'Your request has been raised, you will be soon approved!');
    }

    /** Lista paginada com os filtros de curso, categoria e ano das telas de estudantes. */
    private function studentList(Request $request, ReferenceLists $lists, Builder $query, string $view)
    {
        $branches = $lists->branches();
        $categories = $lists->studentCategories();
        $years = $lists->studentYears();

        // Filtro ausente, "All" (0), inexistente ou que não é texto vale "All", sem filtrar.
        $requested = fn (string $param) => is_string($request->query($param)) ? $request->query($param) : null;
        $branch = $branches->first(fn ($value) => (string) $value->id === $requested('branch'))?->id;
        $category = $categories->first(fn ($value) => (string) $value->cat_id === $requested('category'))?->cat_id;
        $year = $years->first(fn ($value) => (string) $value === $requested('year'));

        $students = $query
            ->when($branch !== null, fn ($query) => $query->where('branch', $branch))
            ->when($year !== null, fn ($query) => $query->where('year', $year))
            ->when($category !== null, fn ($query) => $query->where('category', $category))
            ->orderBy('student_id')
            ->paginate(20)
            ->withQueryString();

        return view($view, [
            'students' => $students,
            'branch_list' => $branches,
            'student_categories_list' => $categories,
            'student_years' => $years,
            'filters' => ['branch' => $branch ?? 0, 'category' => $category ?? 0, 'year' => $year ?? 0],
        ]);
    }
}
