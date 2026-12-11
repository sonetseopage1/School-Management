<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Student;
use Illuminate\Http\Request;

/** Short link sent by SMS: /r/{exam}/{student}. Logs in first, then opens the right results page. */
class ResultLinkController extends Controller
{
    public function __invoke(Request $request, Exam $exam, Student $student)
    {
        $user = $request->user();

        if ($user->hasRole('guardian', 'student')) {
            abort_unless($user->familyStudents()->contains('id', $student->id), 403);

            return redirect()->route('app.my.results', ['student' => $student->id, 'exam' => $exam->id]);
        }

        return redirect()->route('app.exams.results', $exam);
    }
}
