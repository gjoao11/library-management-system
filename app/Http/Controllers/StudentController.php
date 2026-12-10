<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\DomainNotFoundException;
use App\Http\Requests\StudentRegistrationRequest;
use App\Models\Student;
use App\Services\ReferenceLists;
use App\Services\StudentService;
use Illuminate\Http\Request;

class StudentController extends BaseController
{
    public function index()
    {
        return Student::select('student_id', 'first_name', 'last_name', 'category', 'roll_num', 'branch', 'year')
            ->pending()
            ->filterFromRequest(['branch', 'year', 'category'])
            ->orderBy('student_id')
            ->get();
    }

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
        $student = Student::find($id);
        if ($student === null) {
            throw new DomainNotFoundException('Invalid Student ID');
        }

        // A tela de aprovação manda 1 (aprovar) ou 0 (rejeitar). Antes, qualquer
        // outro valor virava booleano e podia rejeitar o aluno sem querer.
        $flag = (bool) $request->validate(['flag' => 'required|in:0,1'])['flag'];

        // Só o estudante pendente pode ser aprovado ou rejeitado. Antes, um
        // rejeitado podia ser aprovado e ficar com approved=1 e rejected=1.
        if (! $student->isPending()) {
            throw new BusinessRuleException('Student is not waiting for approval');
        }

        if ($flag) {
            // if student is approved
            $student->approved = 1;
        } else {
            // if student is rejected for some reason
            $student->rejected = 1;
        }

        $student->save();

        return "Student's approval/rejection status successfully changed.";
    }

    public function renderStudents(Request $request, ReferenceLists $lists)
    {
        $branches = $lists->branches();
        $categories = $lists->studentCategories();
        $years = $lists->studentYears();

        // Filtro ausente, "All" (0), inexistente ou que não é texto vale "All", sem filtrar.
        $requested = fn (string $param) => is_string($request->query($param)) ? $request->query($param) : null;
        $branch = $branches->first(fn ($value) => (string) $value->id === $requested('branch'))?->id;
        $category = $categories->first(fn ($value) => (string) $value->cat_id === $requested('category'))?->cat_id;
        $year = $years->first(fn ($value) => (string) $value === $requested('year'));

        $students = Student::select('student_id', 'first_name', 'last_name', 'category', 'roll_num', 'branch', 'year', 'email_id', 'books_issued')
            ->approved()
            ->when($branch !== null, fn ($query) => $query->where('branch', $branch))
            ->when($year !== null, fn ($query) => $query->where('year', $year))
            ->when($category !== null, fn ($query) => $query->where('category', $category))
            ->orderBy('student_id')
            ->paginate(20)
            ->withQueryString();

        return view('panel.students', [
            'students' => $students,
            'branch_list' => $branches,
            'student_categories_list' => $categories,
            'student_years' => $years,
            'filters' => ['branch' => $branch ?? 0, 'category' => $category ?? 0, 'year' => $year ?? 0],
        ]);
    }

    public function renderApprovalStudents()
    {
        return view('panel.approval');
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
}
