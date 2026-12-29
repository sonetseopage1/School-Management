<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Http\Request;

/** Admin: classes, sections and subjects (create / update / remove). */
class AcademicController extends Controller
{
    public function index()
    {
        return view('admin.classes.index', [
            'classes' => SchoolClass::ordered()->withCount(['students' => fn ($q) => $q->where('status', 'active'), 'sections', 'subjects'])->get(),
        ]);
    }

    public function show(SchoolClass $class)
    {
        $class->load(['sections' => fn ($q) => $q->withCount(['students' => fn ($s) => $s->where('status', 'active')])->with('classTeacher'), 'subjects']);

        return view('admin.classes.show', [
            'class' => $class,
            'teachers' => User::where('role', 'teacher')->inMyBranches()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeClass(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'name_bn' => 'nullable|string|max:80',
            'level' => 'required|integer|min:0|max:100',
            'group' => 'nullable|in:science,business,humanities',
            'branch_id' => [BranchContext::mustChoose() ? 'required' : 'nullable', 'exists:branches,id'],
        ], ['branch_id.required' => __('Choose a branch for this class.')]);
        if (! BranchContext::mustChoose()) {
            unset($data['branch_id']);
        }
        SchoolClass::create($data);

        return back()->with('ok', __('Class created.'));
    }

    public function updateClass(Request $request, SchoolClass $class)
    {
        $class->update($request->validate([
            'name' => 'required|string|max:80',
            'name_bn' => 'nullable|string|max:80',
            'level' => 'required|integer|min:0|max:100',
            'group' => 'nullable|in:science,business,humanities',
        ]));

        return back()->with('ok', __('Saved.'));
    }

    public function destroyClass(SchoolClass $class)
    {
        if ($class->students()->exists()) {
            return back()->withErrors(['class' => __('Move or remove the students of this class first.')]);
        }
        $class->delete();

        return redirect()->route('app.classes.index')->with('ok', __('Deleted.'));
    }

    public function storeSection(Request $request, SchoolClass $class)
    {
        $class->sections()->create($request->validate([
            'name' => 'required|string|max:30',
            'capacity' => 'required|integer|min:1|max:200',
            'class_teacher_id' => 'nullable|exists:users,id',
        ]));

        return back()->with('ok', __('Section created.'));
    }

    public function updateSection(Request $request, Section $section)
    {
        $section->update($request->validate([
            'name' => 'required|string|max:30',
            'capacity' => 'required|integer|min:1|max:200',
            'class_teacher_id' => 'nullable|exists:users,id',
        ]));

        return back()->with('ok', __('Saved.'));
    }

    public function destroySection(Section $section)
    {
        if ($section->students()->where('status', 'active')->exists()) {
            return back()->withErrors(['section' => __('Move the students of this section first.')]);
        }
        $section->delete();

        return back()->with('ok', __('Deleted.'));
    }

    public function storeSubject(Request $request, SchoolClass $class)
    {
        $class->subjects()->create($request->validate([
            'name' => 'required|string|max:100',
            'name_bn' => 'nullable|string|max:100',
            'code' => 'nullable|string|max:20',
            'full_marks' => 'required|integer|min:1|max:1000',
            'pass_marks' => 'required|integer|min:0|lte:full_marks',
        ]));

        return back()->with('ok', __('Subject added.'));
    }

    public function updateSubject(Request $request, Subject $subject)
    {
        $subject->update($request->validate([
            'name' => 'required|string|max:100',
            'name_bn' => 'nullable|string|max:100',
            'code' => 'nullable|string|max:20',
            'full_marks' => 'required|integer|min:1|max:1000',
            'pass_marks' => 'required|integer|min:0|lte:full_marks',
        ]));

        return back()->with('ok', __('Saved.'));
    }

    public function destroySubject(Subject $subject)
    {
        $subject->delete();

        return back()->with('ok', __('Deleted.'));
    }
}
