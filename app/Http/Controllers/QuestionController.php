<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Question;
use App\Models\QuestionPaper;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Question bank + automatic question-paper generator. */
class QuestionController extends Controller
{
    public const TYPES = ['mcq', 'fill', 'short', 'broad'];

    // ---- question bank ---------------------------------------------------

    public function index(Request $request)
    {
        $questions = Question::with(['subject', 'schoolClass'])
            ->when($request->query('class'), fn ($q, $v) => $q->where('school_class_id', $v))
            ->when($request->query('subject'), fn ($q, $v) => $q->where('subject_id', $v))
            ->when($request->query('type'), fn ($q, $v) => $q->where('type', $v))
            ->when($request->query('q'), fn ($q, $s) => $q->where('text', 'like', "%$s%"))
            ->latest('id')->paginate(15)->withQueryString();

        return view('questions.index', ['questions' => $questions] + $this->lists());
    }

    public function create(Request $request)
    {
        return view('questions.form', ['question' => new Question(['type' => 'mcq', 'difficulty' => 'medium', 'marks' => 1, 'school_class_id' => $request->query('class'), 'subject_id' => $request->query('subject')])] + $this->lists());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        Question::create($data);

        return redirect()->route('app.questions.index', ['class' => $data['school_class_id'], 'subject' => $data['subject_id']])->with('ok', __('Question added.'));
    }

    public function edit(Question $question)
    {
        return view('questions.form', ['question' => $question] + $this->lists());
    }

    public function update(Request $request, Question $question)
    {
        $question->update($this->validated($request));

        return redirect()->route('app.questions.index', ['class' => $question->school_class_id, 'subject' => $question->subject_id])->with('ok', __('Saved.'));
    }

    public function destroy(Question $question)
    {
        $question->delete();

        return back()->with('ok', __('Deleted.'));
    }

    // ---- question papers -------------------------------------------------

    public function papers()
    {
        return view('questions.papers', ['papers' => QuestionPaper::with(['schoolClass', 'subject'])->withCount('questions')->latest()->paginate(15)]);
    }

    public function generateForm()
    {
        return view('questions.generate', [
            'exams' => Exam::with('schoolClass')->latest()->limit(30)->get(),
            'available' => Question::selectRaw('subject_id, type, count(*) c')->groupBy('subject_id', 'type')->get()
                ->groupBy('subject_id')->map(fn ($g) => $g->pluck('c', 'type')),
        ] + $this->lists());
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'exam_id' => 'nullable|exists:exams,id',
            'title' => 'required|string|max:160',
            'duration' => 'required|integer|min:10|max:600',
            'instructions' => 'nullable|string|max:1000',
            'difficulty' => ['nullable', Rule::in(['easy', 'medium', 'hard'])],
            'chapter' => 'nullable|string|max:120',
            'count' => 'required|array',
            'count.*' => 'nullable|integer|min:0|max:50',
        ]);
        abort_unless(Subject::where('id', $data['subject_id'])->where('school_class_id', $data['school_class_id'])->exists(), 422);

        $picked = collect();
        foreach (self::TYPES as $type) {
            $n = (int) ($data['count'][$type] ?? 0);
            if ($n < 1) {
                continue;
            }
            $pool = Question::where('subject_id', $data['subject_id'])->where('school_class_id', $data['school_class_id'])->where('type', $type)
                ->when($data['difficulty'] ?? null, fn ($q, $v) => $q->where('difficulty', $v))
                ->when($data['chapter'] ?? null, fn ($q, $v) => $q->where('chapter', 'like', "%$v%"))
                ->inRandomOrder()->limit($n)->get();
            $picked = $picked->concat($pool);
        }

        if ($picked->isEmpty()) {
            return back()->withInput()->withErrors(['count' => __('No matching questions found in the question bank. Add questions first or relax the filters.')]);
        }

        $paper = DB::transaction(function () use ($data, $picked, $request) {
            $paper = QuestionPaper::create([
                'school_class_id' => $data['school_class_id'],
                'subject_id' => $data['subject_id'],
                'exam_id' => $data['exam_id'] ?? null,
                'title' => $data['title'],
                'duration' => $data['duration'],
                'instructions' => $data['instructions'] ?? null,
                'total_marks' => $picked->sum('marks'),
                'created_by' => $request->user()->id,
            ]);
            $i = 0;
            foreach ($picked as $q) {
                $paper->questions()->attach($q->id, ['sort' => $i++]);
            }

            return $paper;
        });

        return redirect()->route('app.papers.show', $paper)->with('ok', __('Question paper generated.'));
    }

    public function showPaper(Request $request, QuestionPaper $paper)
    {
        $paper->load(['schoolClass', 'subject', 'exam']);

        return view('questions.paper', [
            'paper' => $paper,
            'groups' => $paper->questions->groupBy('type'),
            'withKey' => $request->boolean('key'),
        ]);
    }

    public function destroyPaper(QuestionPaper $paper)
    {
        $paper->delete();

        return redirect()->route('app.papers.index')->with('ok', __('Deleted.'));
    }

    private function lists(): array
    {
        return [
            'classes' => SchoolClass::ordered()->get(),
            'subjects' => Subject::with('schoolClass')->orderBy('school_class_id')->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'type' => ['required', Rule::in(self::TYPES)],
            'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'marks' => 'required|integer|min:1|max:100',
            'chapter' => 'nullable|string|max:120',
            'text' => 'required|string|max:3000',
            'option_a' => 'nullable|string|max:255',
            'option_b' => 'nullable|string|max:255',
            'option_c' => 'nullable|string|max:255',
            'option_d' => 'nullable|string|max:255',
            'answer' => 'nullable|string|max:1000',
        ]);
        abort_unless(Subject::where('id', $data['subject_id'])->where('school_class_id', $data['school_class_id'])->exists(), 422, __('The subject does not belong to the selected class.'));
        if ($data['type'] !== 'mcq') {
            $data['option_a'] = $data['option_b'] = $data['option_c'] = $data['option_d'] = null;
        }

        return $data;
    }
}
