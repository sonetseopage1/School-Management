<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\Message;
use App\Models\Notice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Decides who gets a push for a notice or a message and hands it to Firebase. */
class PushNotifier
{
    public function __construct(private FcmService $fcm) {}

    /**
     * @param  iterable<int>  $userIds
     */
    public function toUsers(iterable $userIds, string $title, string $body, string $url): void
    {
        if (! $this->fcm->configured()) {
            return;
        }

        try {
            $tokens = DeviceToken::query()->whereIn('user_id', collect($userIds)->all())->pluck('token');
            $this->fcm->send($tokens, $title, Str::limit($body, 120), ['url' => $url]);
        } catch (\Throwable $e) {
            Log::warning('Push notification failed: '.$e->getMessage());
        }
    }

    public function notice(Notice $notice): void
    {
        $users = User::query()->where('is_active', true)
            ->when($notice->branch_id, fn ($q, $branch) => $q->where('branch_id', $branch));

        $ids = match ($notice->audience) {
            'teachers' => $users->where('role', 'teacher')->pluck('id'),
            'guardians' => $users->whereIn('role', ['guardian', 'student'])->pluck('id'),
            'class' => $this->classFamilyIds((int) $notice->school_class_id),
            default => $users->pluck('id'),
        };

        $this->toUsers($ids->reject(fn ($id) => $id === $notice->created_by), $notice->t('title'), (string) $notice->t('body'), route('app.notices.show', $notice));
    }

    public function message(Message $message): void
    {
        $this->toUsers([$message->recipient_id], (string) $message->sender?->displayName(), $message->body, route('app.messages.thread', $message->sender_id));
    }

    /** Students of a class and their guardians. */
    private function classFamilyIds(int $classId)
    {
        $students = Student::withoutGlobalScopes()->where('school_class_id', $classId)->where('status', 'active')->get(['user_id', 'guardian_id']);

        return $students->pluck('user_id')->merge($students->pluck('guardian_id'))->filter()->unique()->values();
    }
}
