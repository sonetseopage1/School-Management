<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Exam;
use App\Models\Expense;
use App\Models\Fee;
use App\Models\Inquiry;
use App\Models\Note;
use App\Models\Notice;
use App\Models\Opinion;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\ResultService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $notices = Notice::visibleTo($user)->latest('published_at')->limit(4)->get();

        return match ($user->role) {
            'admin' => view('dashboard.admin', [
                'notices' => $notices,
                'counts' => [
                    'students' => Student::active()->count(),
                    'teachers' => User::where('role', 'teacher')->count(),
                    'guardians' => User::where('role', 'guardian')->count(),
                    'classes' => SchoolClass::count(),
                ],
                'attToday' => $this->todayAttendance(),
                'month' => [
                    'collected' => Payment::whereBetween('paid_on', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
                    'expense' => Expense::whereBetween('spent_on', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
                    'due' => Fee::whereIn('status', ['unpaid', 'partial'])->selectRaw('sum(amount - paid) d')->value('d') ?? 0,
                ],
                'pendingOpinions' => Opinion::where('is_approved', false)->count(),
                'newInquiries' => Inquiry::where('is_handled', false)->count(),
                'classes' => SchoolClass::ordered()->withCount('students')->get(),
            ]),
            'accounts' => view('dashboard.accounts', [
                'notices' => $notices,
                'month' => [
                    'collected' => Payment::whereBetween('paid_on', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
                    'expense' => Expense::whereBetween('spent_on', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
                    'due' => Fee::whereIn('status', ['unpaid', 'partial'])->selectRaw('sum(amount - paid) d')->value('d') ?? 0,
                ],
                'recent' => Payment::with('fee.student')->latest('id')->limit(6)->get(),
                'overdue' => Fee::with('student')->whereIn('status', ['unpaid', 'partial'])->whereDate('due_date', '<', now())->orderBy('due_date')->limit(6)->get(),
            ]),
            'teacher' => view('dashboard.teacher', [
                'notices' => $notices,
                'sections' => Section::with('schoolClass')->withCount('students')
                    ->where(fn ($q) => $q->where('class_teacher_id', $user->id))->get(),
                'notes' => Note::with(['schoolClass', 'subject'])->where('teacher_id', $user->id)->latest()->limit(4)->get(),
                'exams' => Exam::with('schoolClass')->where('is_published', false)->latest()->limit(3)->get(),
                'attToday' => $this->todayAttendance(),
                'classes' => SchoolClass::ordered()->get(),
            ]),
            default => $this->family($request, $notices),
        };
    }

    private function family(Request $request, $notices)
    {
        $user = $request->user();
        $students = $user->familyStudents();
        $student = $user->pickStudent($request->query('student'));
        $data = ['notices' => $notices, 'students' => $students, 'student' => $student];

        if ($student) {
            $data['att'] = $student->attendanceSummary(now()->startOfMonth()->toDateString());
            $data['attAll'] = $student->attendanceSummary();
            $exam = Exam::where('school_class_id', $student->school_class_id)->where('is_published', true)->latest('published_at')->first();
            $data['result'] = $exam ? ResultService::forStudent($exam, $student) : null;
            $data['remarks'] = $student->remarks()->with('teacher')->latest()->limit(3)->get();
            $data['nextExam'] = Exam::with(['examSubjects.subject'])->where('school_class_id', $student->school_class_id)
                ->where('is_published', false)->whereDate('start_date', '>=', now())->orderBy('start_date')->first();
            $data['due'] = $student->fees()->whereIn('status', ['unpaid', 'partial'])->selectRaw('sum(amount - paid) d')->value('d') ?? 0;
            $data['notes'] = Note::with(['teacher', 'subject'])->where('school_class_id', $student->school_class_id)
                ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $student->section_id))
                ->latest()->limit(3)->get();
        }

        return view('dashboard.family', $data);
    }

    private function todayAttendance(): array
    {
        $rows = Attendance::whereDate('date', today())->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $total = $rows->sum();

        return [
            'present' => (int) ($rows['present'] ?? 0),
            'absent' => (int) ($rows['absent'] ?? 0),
            'late' => (int) ($rows['late'] ?? 0),
            'leave' => (int) ($rows['leave'] ?? 0),
            'total' => (int) $total,
            'taken' => $total > 0,
            'percent' => $total ? round((($rows['present'] ?? 0) + ($rows['late'] ?? 0)) / $total * 100) : 0,
        ];
    }
}
