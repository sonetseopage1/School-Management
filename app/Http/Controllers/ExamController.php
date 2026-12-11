<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Services\ResultService;
use Illuminate\Http\Request;

/** Exams, exam routine, marks entry, result sheets and publishing. */
class ExamController extends Controller
{
    public function index(Request $request)
    {
        $exams = Exam::withCount('examSubjects')
            ->when($request->query('class'), fn ($q, $v) => $q->where('school_class_id', $v))
            ->latest('start_date')->latest('id')->get()
            ->groupBy('school_class_id');
        $classes = SchoolClass::ordered()->get();

        return view('exams.index', ['groups' => $classes->filter(fn (SchoolClass $class) => $exams->has($class->id))->values(), 'exams' => $exams, 'classes' => $classes]);
    }

    public function create()
    {
        return view('exams.form', ['exam' => new Exam(['academic_year' => config('school.academic_year')]), 'classes' => SchoolClass::ordered()->get()]);
    }

    public function store(Request $request)
    {
        $exam = Exam::create($this->validated($request));

        return redirect()->route('app.exams.show', $exam)->with('ok', __('Exam created. Now add the subjects to the routine.'));
    }

    public function show(Exam $exam)
    {
        $exam->load(['schoolClass.sections', 'examSubjects.subject']);
        $usedIds = $exam->examSubjects->pluck('subject_id');

        return view('exams.show', [
            'exam' => $exam,
            'available' => $exam->schoolClass->subjects()->whereNotIn('id', $usedIds)->get(),
            'markCounts' => Mark::where('exam_id', $exam->id)->where(fn ($q) => $q->whereNotNull('marks')->orWhere('absent', true))->selectRaw('subject_id, count(*) c')->groupBy('subject_id')->pluck('c', 'subject_id'),
            'progress' => $progress = $exam->marksProgress(),
            'stage' => $exam->stage($progress),
            'missingMarks' => $progress['total'] - $progress['entered'],
            'subjectMissing' => $exam->examSubjects->mapWithKeys(fn (ExamSubject $es) => [$es->id => $es->setRelation('exam', $exam)->missingMarksCount()]),
            'studentCount' => Student::active()->where('school_class_id', $exam->school_class_id)->count(),
        ]);
    }

    public function edit(Exam $exam)
    {
        return view('exams.form', ['exam' => $exam, 'classes' => SchoolClass::ordered()->get()]);
    }

    public function update(Request $request, Exam $exam)
    {
        $exam->update($this->validated($request));

        return redirect()->route('app.exams.show', $exam)->with('ok', __('Saved.'));
    }

    public function destroy(Exam $exam)
    {
        $exam->delete();

        return redirect()->route('app.exams.index')->with('ok', __('Deleted.'));
    }

    // ---- routine ---------------------------------------------------------

    public function addSubject(Request $request, Exam $exam)
    {
        $data = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'full_marks' => 'required|integer|min:1|max:1000',
            'pass_marks' => 'required|integer|min:0|lte:full_marks',
            'exam_date' => 'nullable|date',
            'start_time' => 'nullable|date_format:H:i',
            'duration' => 'required|integer|min:10|max:600',
            'room' => 'nullable|string|max:60',
        ]);
        abort_unless($exam->schoolClass->subjects()->where('id', $data['subject_id'])->exists(), 422);
        ExamSubject::updateOrCreate(['exam_id' => $exam->id, 'subject_id' => $data['subject_id']], $data);

        return back()->with('ok', __('Saved.'));
    }

    public function removeSubject(Exam $exam, ExamSubject $examSubject)
    {
        abort_unless($examSubject->exam_id === $exam->id, 404);
        Mark::where('exam_id', $exam->id)->where('subject_id', $examSubject->subject_id)->delete();
        $examSubject->delete();

        return back()->with('ok', __('Deleted.'));
    }

    public function routine(Exam $exam)
    {
        return view('exams.routine', ['exam' => $exam->load(['schoolClass', 'examSubjects.subject'])]);
    }

    // ---- marks -----------------------------------------------------------

    public function marks(Request $request, Exam $exam)
    {
        $exam->load(['schoolClass.sections', 'examSubjects.subject']);
        $es = $exam->examSubjects->firstWhere('subject_id', (int) $request->query('subject')) ?? $exam->examSubjects->first();
        $sectionId = $request->query('section');
        $students = Student::active()->where('school_class_id', $exam->school_class_id)
            ->when($sectionId, fn ($q, $v) => $q->where('section_id', $v))
            ->orderBy('roll')->orderBy('name')->get();
        $marks = $es ? Mark::where('exam_id', $exam->id)->where('subject_id', $es->subject_id)->get()->keyBy('student_id') : collect();

        return view('exams.marks', compact('exam', 'es', 'students', 'marks', 'sectionId'));
    }

    public function saveMarks(Request $request, Exam $exam)
    {
        $data = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'marks' => 'nullable|array',
            'marks.*' => 'nullable|numeric|min:0',
            'absent' => 'nullable|array',
        ]);
        $es = ExamSubject::where('exam_id', $exam->id)->where('subject_id', $data['subject_id'])->firstOrFail();
        $studentIds = Student::where('school_class_id', $exam->school_class_id)->pluck('id')->all();
        $errors = [];

        foreach ($data['marks'] ?? [] as $studentId => $value) {
            if (! in_array((int) $studentId, $studentIds, true)) {
                continue;
            }
            $absent = isset($data['absent'][$studentId]);
            if ($value !== null && $value !== '' && (float) $value > $es->full_marks) {
                $errors[] = __('Marks cannot exceed :max (student #:id).', ['max' => $es->full_marks, 'id' => $studentId]);

                continue;
            }
            if (($value === null || $value === '') && ! $absent) {
                Mark::where(['exam_id' => $exam->id, 'subject_id' => $es->subject_id, 'student_id' => $studentId])->delete();

                continue;
            }
            Mark::updateOrCreate(
                ['exam_id' => $exam->id, 'subject_id' => $es->subject_id, 'student_id' => $studentId],
                ['marks' => $absent ? null : $value, 'absent' => $absent],
            );
        }

        $back = back();

        return $errors ? $back->withErrors(['marks' => implode(' ', $errors)]) : $back->with('ok', __('Marks saved.'));
    }

    // ---- results ---------------------------------------------------------

    public function results(Request $request, Exam $exam)
    {
        $sheet = ResultService::compile($exam, $request->query('section'));

        return view('exams.results', $sheet + ['sectionId' => $request->query('section'), 'sections' => Section::where('school_class_id', $exam->school_class_id)->get()]);
    }

    public function report(Request $request, Exam $exam)
    {
        $sheet = ResultService::compile($exam, $request->query('section'));

        return view('exams.report', [
            'exam' => $exam->load('schoolClass'),
            'sections' => Section::where('school_class_id', $exam->school_class_id)->get(),
            'sectionId' => $request->query('section'),
            'report' => ResultService::analyse($sheet),
        ]);
    }

    public function reportCard(Request $request, Exam $exam, Student $student)
    {
        abort_unless($student->school_class_id === $exam->school_class_id, 404);
        if ($request->user()->hasRole('guardian', 'student')) {
            abort_unless($exam->is_published && $request->user()->familyStudents()->contains('id', $student->id), 403);
        }
        $res = ResultService::forStudent($exam, $student);
        abort_unless($res, 404);

        return view('exams.report-card', $res + ['student' => $student->load(['schoolClass', 'section', 'guardian'])]);
    }

    public function reportCards(Request $request, Exam $exam)
    {
        $sheet = ResultService::compile($exam, $request->query('section'));

        return view('exams.report-cards', $sheet);
    }

    public function publish(Exam $exam)
    {
        $publish = ! $exam->is_published;
        if ($publish && ! $exam->canBePublished()) {
            return back()->withErrors(['publish' => __('Enter marks (0 or Absent) for every student in every subject before publishing.')]);
        }
        $exam->update(['is_published' => $publish, 'published_at' => $publish ? now() : null]);

        return back()->with('ok', $publish ? __('Result published. Guardians and students can now see it.') : __('Result unpublished.'));
    }

    public function publishSubject(Exam $exam, ExamSubject $examSubject)
    {
        abort_unless($examSubject->exam_id === $exam->id, 404);
        $publish = ! $examSubject->is_published;
        if ($publish && ! $examSubject->canBePublished()) {
            return back()->withErrors(['publish' => __('Enter marks (0 or Absent) for every student in this subject before publishing.')]);
        }
        $examSubject->update(['is_published' => $publish, 'published_at' => $publish ? now() : null]);

        return back()->with('ok', $publish ? __('Subject result published. Guardians and students can now see it.') : __('Subject result unpublished.'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'name' => 'required|string|max:120',
            'name_bn' => 'nullable|string|max:120',
            'academic_year' => 'nullable|string|max:20',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);
    }
}
