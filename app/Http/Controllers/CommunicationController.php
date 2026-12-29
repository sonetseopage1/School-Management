<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Notice;
use App\Models\Remark;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\PushNotifier;
use App\Support\BranchContext;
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

        return view('notices.form', ['notice' => $notice, 'classes' => SchoolClass::ordered()->get(), 'branches' => BranchContext::choices()]);
    }

    public function noticeSave(Request $request, ?Notice $notice = null)
    {
        $user = $request->user();
        $notice ??= new Notice;
        $isNew = ! $notice->exists;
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
            'branch_id' => 'nullable|exists:branches,id',
        ]);
        $data['branch_id'] = $user->isSuperAdmin() ? ($data['branch_id'] ?? BranchContext::picked()?->id) : $user->branch_id;
        $data['is_important'] = $request->boolean('is_important');
        $data['is_public'] = $user->isSuperAdmin() && $request->boolean('is_public');
        $data['published_at'] = $data['published_at'] ?? now();
        if ($data['audience'] !== 'class') {
            $data['school_class_id'] = null;
        }
        if (! $notice->exists) {
            $data['created_by'] = $user->id;
        }
        $notice->fill($data)->save();

        if ($isNew && $notice->published_at <= now()) {
            dispatch(fn () => app(PushNotifier::class)->notice($notice))->afterResponse();
        }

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
        if (! $notice->exists || $user->isSuperAdmin()) {
            return;
        }
        if ($user->role === 'branch_manager') {
            abort_unless((int) $notice->branch_id === (int) $user->branch_id, 403);

            return;
        }
        abort_unless($notice->created_by === $user->id, 403);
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

    private function authorizeThread(User $me, User $user): void
    {
        abort_unless($this->recipients($me)->contains('id', $user->id) || Message::where(fn ($q) => $q->where('sender_id', $user->id)->where('recipient_id', $me->id))->exists(), 403);
    }

    /** Every message between two people, oldest first. */
    private function conversation(User $me, User $other)
    {
        return Message::with('student')->where(fn ($outer) => $outer
            ->where(fn ($q) => $q->where('sender_id', $me->id)->where('recipient_id', $other->id))
            ->orWhere(fn ($q) => $q->where('sender_id', $other->id)->where('recipient_id', $me->id)))
            ->oldest('id');
    }

    private function markRead(User $me, User $other): void
    {
        Message::where('sender_id', $other->id)->where('recipient_id', $me->id)->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function thread(Request $request, User $user)
    {
        $me = $request->user();
        $this->authorizeThread($me, $user);
        $this->markRead($me, $user);
        $messages = $this->conversation($me, $user)->get();

        return view('messages.thread', ['other' => $user, 'messages' => $messages, 'students' => $this->aboutStudents($me, $user)]);
    }

    /** Live chat: new messages since the last one the page has, plus which of mine have been read. */
    public function poll(Request $request, User $user)
    {
        $me = $request->user();
        $this->authorizeThread($me, $user);
        $after = (int) $request->query('after');

        $new = $this->conversation($me, $user)->where('id', '>', $after)->get();
        $this->markRead($me, $user);

        return response()->json([
            'html' => $new->isEmpty() ? '' : view('messages._items', ['messages' => $new, 'previous' => $after ? Message::find($after)?->created_at : null])->render(),
            'last_id' => (int) ($new->last()?->id ?? $after),
            'incoming' => $new->where('sender_id', $user->id)->count(),
            'read' => Message::where('sender_id', $me->id)->where('recipient_id', $user->id)->whereNotNull('read_at')->latest('id')->limit(80)->pluck('id'),
        ])->header('Cache-Control', 'no-store');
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
        $message = Message::create($data + ['sender_id' => $me->id]);
        dispatch(fn () => app(PushNotifier::class)->message($message->load('sender')))->afterResponse();

        if ($request->wantsJson()) {
            $previous = Message::where('id', '<', $message->id)
                ->where(fn ($outer) => $outer->where(fn ($q) => $q->where('sender_id', $me->id)->where('recipient_id', $message->recipient_id))
                    ->orWhere(fn ($q) => $q->where('sender_id', $message->recipient_id)->where('recipient_id', $me->id)))
                ->latest('id')->first();

            return response()->json([
                'html' => view('messages._items', ['messages' => collect([$message->load('student')]), 'previous' => $previous?->created_at])->render(),
                'last_id' => $message->id,
            ]);
        }

        return redirect()->route('app.messages.thread', $data['recipient_id']);
    }

    /** Who a user may start a conversation with. */
    private function recipients(User $me)
    {
        $roles = match ($me->role) {
            'admin', 'branch_manager' => ['teacher', 'accounts', 'guardian', 'student', 'branch_manager'],
            'teacher' => ['admin', 'branch_manager', 'guardian', 'student'],
            'accounts' => ['admin', 'branch_manager', 'guardian'],
            default => ['teacher', 'admin', 'branch_manager'],
        };
        $q = User::whereIn('role', $roles)->where('is_active', true)->where('id', '!=', $me->id);
        $branchIds = $me->branchIds();
        if ($branchIds !== null) {
            $q->where(fn ($b) => $b->where('role', 'admin')->orWhereIn('branch_id', $branchIds));
        }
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
        abort_unless(Student::whereKey($student->id)->exists(), 404);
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
