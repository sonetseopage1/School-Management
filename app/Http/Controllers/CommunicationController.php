<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Note;
use App\Models\Notice;
use App\Models\Remark;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Notices, class notes, direct messages and teacher remarks. */
class CommunicationController extends Controller
{
    // ---- notices ---------------------------------------------------------

    public function notices(Request $request)
    {
        $notices = Notice::visibleTo($request->user())->with(['author', 'schoolClass'])->latest('published_at')->paginate(12);

        return view('notices.index', compact('notices'));
    }

    public function noticeShow(Request $request, Notice $notice)
    {
        abort_unless(Notice::visibleTo($request->user())->whereKey($notice->id)->exists(), 404);

        return view('notices.show', compact('notice'));
    }

    public function noticeForm(Request $request, ?Notice $notice = null)
    {
        $notice ??= new Notice(['audience' => $request->user()->hasRole('teacher') ? 'class' : 'all', 'category' => 'general', 'published_at' => now()]);
        $this->authorizeNotice($request->user(), $notice);

        return view('notices.form', ['notice' => $notice, 'classes' => SchoolClass::ordered()->get()]);
    }

    public function noticeSave(Request $request, ?Notice $notice = null)
    {
        $user = $request->user();
        $notice ??= new Notice;
        $this->authorizeNotice($user, $notice);

        $data = $request->validate([
            'title' => 'required|string|max:200',
            'title_bn' => 'nullable|string|max:200',
            'body' => 'nullable|string|max:5000',
            'body_bn' => 'nullable|string|max:5000',
            'category' => ['required', Rule::in(Notice::CATEGORIES)],
            'audience' => ['required', Rule::in($user->hasRole('teacher') ? ['class', 'guardians'] : ['all', 'teachers', 'guardians', 'class'])],
            'school_class_id' => 'nullable|required_if:audience,class|exists:school_classes,id',
            'published_at' => 'nullable|date',
        ]);
        $data['is_important'] = $request->boolean('is_important');
        $data['is_public'] = $user->hasRole('admin') && $request->boolean('is_public');
        $data['published_at'] = $data['published_at'] ?? now();
        if ($data['audience'] !== 'class') {
            $data['school_class_id'] = null;
        }
        if (! $notice->exists) {
            $data['created_by'] = $user->id;
        }
        $notice->fill($data)->save();

        return redirect()->route('app.notices')->with('ok', __('Notice published.'));
    }

    public function noticeDelete(Request $request, Notice $notice)
    {
        $this->authorizeNotice($request->user(), $notice);
        $notice->delete();

        return redirect()->route('app.notices')->with('ok', __('Deleted.'));
    }

    private function authorizeNotice(User $user, Notice $notice): void
    {
        abort_unless($user->hasRole('admin', 'teacher', 'accounts'), 403);
        if ($notice->exists && ! $user->hasRole('admin')) {
            abort_unless($notice->created_by === $user->id, 403);
        }
    }

    // ---- notes -----------------------------------------------------------

    public function notes(Request $request)
    {
        $user = $request->user();
        abort_if($user->hasRole('accounts'), 403);
        if ($user->hasRole('guardian', 'student')) {
            $student = $user->pickStudent($request->query('student'));
            $notes = $student
                ? Note::with(['teacher', 'subject'])->where('school_class_id', $student->school_class_id)
                    ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $student->section_id))->latest()->paginate(10)
                : Note::whereRaw('1=0')->paginate(10);

            return view('notes.index', ['notes' => $notes, 'student' => $student, 'students' => $user->familyStudents(), 'mine' => false]);
        }

        $notes = Note::with(['teacher', 'schoolClass', 'section', 'subject'])
            ->when($user->hasRole('teacher'), fn ($q) => $q->where('teacher_id', $user->id))
            ->latest()->paginate(10);

        return view('notes.index', ['notes' => $notes, 'mine' => true, 'student' => null, 'students' => collect()]);
    }

    public function noteForm(Request $request, ?Note $note = null)
    {
        $note ??= new Note;
        $this->authorizeNote($request->user(), $note);

        return view('notes.form', ['note' => $note, 'classes' => SchoolClass::ordered()->with('sections')->get(), 'subjects' => Subject::orderBy('name')->get()]);
    }

    public function noteSave(Request $request, ?Note $note = null)
    {
        $note ??= new Note;
        $this->authorizeNote($request->user(), $note);
        $data = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'subject_id' => 'nullable|exists:subjects,id',
            'title' => 'required|string|max:200',
            'body' => 'nullable|string|max:8000',
            'attachment' => 'nullable|file|max:8192|mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png,txt,xls,xlsx',
        ]);
        unset($data['attachment']);
        if ($request->hasFile('attachment')) {
            delete_upload($note->attachment);
            $data['attachment'] = store_upload($request->file('attachment'), 'notes');
        }
        if (! $note->exists) {
            $data['teacher_id'] = $request->user()->id;
        }
        $note->fill($data)->save();

        return redirect()->route('app.notes')->with('ok', __('Note shared with students and guardians.'));
    }

    public function noteDelete(Request $request, Note $note)
    {
        $this->authorizeNote($request->user(), $note);
        delete_upload($note->attachment);
        $note->delete();

        return back()->with('ok', __('Deleted.'));
    }

    private function authorizeNote(User $user, Note $note): void
    {
        abort_unless($user->hasRole('admin', 'teacher'), 403);
        if ($note->exists && $user->hasRole('teacher')) {
            abort_unless($note->teacher_id === $user->id, 403);
        }
    }

    // ---- messages --------------------------------------------------------

    public function inbox(Request $request)
    {
        $me = $request->user()->id;
        $all = Message::with(['sender', 'recipient'])->where(fn ($q) => $q->where('sender_id', $me)->orWhere('recipient_id', $me))->latest()->get();
        $threads = $all->groupBy(fn ($m) => $m->sender_id === $me ? $m->recipient_id : $m->sender_id)->map(function ($msgs) use ($me) {
            $last = $msgs->first();

            return [
                'user' => $last->sender_id === $me ? $last->recipient : $last->sender,
                'last' => $last,
                'unread' => $msgs->where('recipient_id', $me)->whereNull('read_at')->count(),
            ];
        })->values();

        return view('messages.index', compact('threads'));
    }

    public function compose(Request $request)
    {
        return view('messages.compose', ['recipients' => $this->recipients($request->user()), 'to' => $request->query('to')]);
    }

    public function thread(Request $request, User $user)
    {
        $me = $request->user();
        abort_unless($this->recipients($me)->contains('id', $user->id) || Message::where(fn ($q) => $q->where('sender_id', $user->id)->where('recipient_id', $me->id))->exists(), 403);
        Message::where('sender_id', $user->id)->where('recipient_id', $me->id)->whereNull('read_at')->update(['read_at' => now()]);
        $messages = Message::with('student')->where(fn ($q) => $q->where('sender_id', $me->id)->where('recipient_id', $user->id))
            ->orWhere(fn ($q) => $q->where('sender_id', $user->id)->where('recipient_id', $me->id))
            ->oldest()->get();

        return view('messages.thread', ['other' => $user, 'messages' => $messages, 'students' => $this->aboutStudents($me, $user)]);
    }

    public function send(Request $request)
    {
        $me = $request->user();
        $data = $request->validate([
            'recipient_id' => 'required|exists:users,id',
            'body' => 'required|string|max:3000',
            'student_id' => 'nullable|exists:students,id',
        ]);
        abort_unless($this->recipients($me)->contains('id', (int) $data['recipient_id'])
            || Message::where('sender_id', $data['recipient_id'])->where('recipient_id', $me->id)->exists(), 403);
        Message::create($data + ['sender_id' => $me->id]);

        return redirect()->route('app.messages.thread', $data['recipient_id']);
    }

    /** Who a user may start a conversation with. */
    private function recipients(User $me)
    {
        $roles = match ($me->role) {
            'admin' => ['teacher', 'accounts', 'guardian', 'student'],
            'teacher' => ['admin', 'guardian', 'student'],
            'accounts' => ['admin', 'guardian'],
            default => ['teacher', 'admin'],
        };
        $q = User::whereIn('role', $roles)->where('is_active', true)->where('id', '!=', $me->id);
        if ($me->hasRole('teacher')) {
            $q->orderByRaw("field(role,'admin','guardian','student')");
        }

        return $q->orderBy('name')->get(['id', 'name', 'name_bn', 'role', 'avatar']);
    }

    private function aboutStudents(User $me, User $other)
    {
        $guardian = $me->hasRole('guardian') ? $me : ($other->hasRole('guardian') ? $other : null);

        return $guardian ? $guardian->children()->get(['id', 'name']) : collect();
    }

    // ---- remarks ---------------------------------------------------------

    public function remarkStore(Request $request, Student $student)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['praise', 'general', 'concern'])],
            'rating' => 'nullable|integer|min:1|max:5',
            'body' => 'required|string|max:1500',
        ]);
        $student->remarks()->create($data + ['teacher_id' => $request->user()->id]);

        return back()->with('ok', __('Remark added.'));
    }

    public function remarkDelete(Request $request, Remark $remark)
    {
        abort_unless($request->user()->hasRole('admin') || $remark->teacher_id === $request->user()->id, 403);
        $remark->delete();

        return back()->with('ok', __('Deleted.'));
    }
}
