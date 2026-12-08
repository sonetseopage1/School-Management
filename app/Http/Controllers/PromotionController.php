<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Admin: promote a whole class (or selected students) to another class. */
class PromotionController extends Controller
{
    public function index(Request $request)
    {
        $classes = SchoolClass::ordered()->with('sections')->get();
        $from = $request->query('from');
        $students = $from
            ? Student::active()->where('school_class_id', $from)
                ->when($request->query('section'), fn ($q, $v) => $q->where('section_id', $v))
                ->with('section')->orderBy('roll')->orderBy('name')->get()
            : collect();

        // Suggest the next class by level, staying in the same group where there is one.
        $suggest = null;
        if ($from && ($cur = $classes->firstWhere('id', (int) $from))) {
            $higher = $classes->where('level', '>', $cur->level);
            $next = $higher->where('level', $higher->min('level'));
            $suggest = $next->firstWhere('group', $cur->group) ?? $next->first();
        }

        return view('admin.promotions.index', [
            'classes' => $classes,
            'students' => $students,
            'from' => $from,
            'suggest' => $suggest,
            'history' => Promotion::with(['student', 'fromClass', 'toClass'])->latest()->limit(15)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'from_class_id' => 'required|exists:school_classes,id',
            'to_class_id' => 'nullable|exists:school_classes,id',
            'to_section_id' => 'nullable|exists:sections,id',
            'academic_year' => 'nullable|string|max:20',
            'students' => 'required|array|min:1',
            'students.*' => 'integer|exists:students,id',
        ], ['students.required' => __('Select at least one student.')]);

        if (! empty($data['to_section_id'])) {
            abort_unless(Section::where('id', $data['to_section_id'])->where('school_class_id', $data['to_class_id'])->exists(), 422);
        }

        $count = DB::transaction(function () use ($data, $request) {
            $students = Student::whereIn('id', $data['students'])->where('school_class_id', $data['from_class_id'])->get();
            foreach ($students as $s) {
                Promotion::create([
                    'student_id' => $s->id,
                    'from_class_id' => $s->school_class_id,
                    'from_section_id' => $s->section_id,
                    'to_class_id' => $data['to_class_id'] ?? null,
                    'to_section_id' => $data['to_section_id'] ?? null,
                    'academic_year' => $data['academic_year'] ?? null,
                    'promoted_by' => $request->user()->id,
                ]);
                if (! empty($data['to_class_id'])) {
                    $s->update(['school_class_id' => $data['to_class_id'], 'section_id' => $data['to_section_id'] ?? null, 'roll' => null]);
                } else {
                    $s->update(['status' => 'passed']); // graduated / passed out
                }
            }

            return $students->count();
        });

        return redirect()->route('app.promotions.index')->with('ok', __(':n students promoted.', ['n' => n($count)]));
    }
}
