<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\SchoolClass;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin, accounts and teachers take and review attendance. */
class AttendanceController extends Controller
{
    public const STATUSES = ['present', 'absent', 'late', 'leave'];

    public function index(Request $request)
    {
        $classes = SchoolClass::ordered()->with('sections')->get();
        $date = $this->date($request->query('date'));
        $classId = $request->query('class');
        $sectionId = $request->query('section');
        $students = collect();
        $existing = collect();

        if ($classId) {
            $students = $this->roster($classId, $sectionId);
            $existing = Attendance::whereDate('date', $date)->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id');
        }

        return view('attendance.index', compact('classes', 'date', 'classId', 'sectionId', 'students', 'existing'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'date' => 'required|date|before_or_equal:today',
            'status' => 'required|array',
            'status.*' => ['required', Rule::in(self::STATUSES)],
        ]);

        $valid = $this->roster($data['school_class_id'], $data['section_id'] ?? null)->pluck('id')->all();
        foreach ($data['status'] as $studentId => $status) {
            if (! in_array((int) $studentId, $valid, true)) {
                continue;
            }
            $student = Student::find($studentId);
            Attendance::updateOrCreate(
                ['student_id' => $studentId, 'date' => $data['date']],
                ['status' => $status, 'school_class_id' => $student->school_class_id, 'section_id' => $student->section_id, 'marked_by' => $request->user()->id],
            );
        }

        return redirect()->route('app.attendance.index', ['class' => $data['school_class_id'], 'section' => $data['section_id'] ?? null, 'date' => $data['date']])
            ->with('ok', __('Attendance saved.'));
    }

    public function report(Request $request)
    {
        $classes = SchoolClass::ordered()->with('sections')->get();
        $month = Carbon::parse(($request->query('month') ?: now()->format('Y-m')).'-01');
        $classId = $request->query('class');
        $sectionId = $request->query('section');
        $students = collect();
        $grid = [];

        if ($classId) {
            $students = $this->roster($classId, $sectionId);
            $records = Attendance::whereIn('student_id', $students->pluck('id'))
                ->whereBetween('date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])->get();
            foreach ($records as $r) {
                $grid[$r->student_id][$r->date->day] = $r->status;
            }
        }

        return view('attendance.report', compact('classes', 'month', 'classId', 'sectionId', 'students', 'grid'));
    }

    private function roster($classId, $sectionId)
    {
        return Student::active()->where('school_class_id', $classId)
            ->when($sectionId, fn ($q, $v) => $q->where('section_id', $v))
            ->orderBy('roll')->orderBy('name')->get();
    }

    private function date($value): string
    {
        try {
            $d = $value ? Carbon::parse($value) : today();
        } catch (\Throwable) {
            $d = today();
        }

        return $d->isFuture() ? today()->toDateString() : $d->toDateString();
    }
}
