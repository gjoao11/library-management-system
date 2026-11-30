<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainNotFoundException;
use App\Http\Requests\StudentRegistrationRequest;
use App\Models\Student;
use App\Services\StudentService;
use Illuminate\Http\Request;

class StudentController extends BaseController
{
    public function __construct()
    {

        $this->filter_params = ['branch', 'year', 'category'];

    }

    public function index()
    {
        $students = Student::select('student_id', 'first_name', 'last_name', 'category', 'roll_num', 'branch', 'year')
            ->pending()
            ->orderBy('student_id');

        $this->filterQuery($students);
        $students = $students->get();

        return $students;
    }

    public function create()
    {
        $students = Student::select('student_id', 'first_name', 'last_name', 'category', 'roll_num', 'branch', 'year', 'email_id', 'books_issued')
            ->approved()
            ->orderBy('student_id');

        $this->filterQuery($students);
        $students = $students->get();

        return $students;
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store()
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function show(StudentService $students, $id)
    {
        $student = $students->show($id);
        if ($student === null) {
            throw new DomainNotFoundException('Invalid Student ID');
        }

        return $student;
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function update(Request $request, $id)
    {
        $student = Student::find($id);
        if ($student === null) {
            throw new DomainNotFoundException('Invalid Student ID');
        }

        // A tela de aprovação manda 1 (aprovar) ou 0 (rejeitar). Antes, qualquer
        // outro valor virava booleano e podia rejeitar o aluno sem querer.
        $flag = (bool) $request->validate(['flag' => 'required|in:0,1'])['flag'];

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

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        //
    }

    public function renderStudents()
    {
        return view('panel.students');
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
