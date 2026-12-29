<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Requires the seeded demo database (php artisan migrate:fresh --seed). */
class ChatTest extends TestCase
{
    use DatabaseTransactions;

    private User $teacher;

    private User $guardian;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teacher = User::where('email', 'teacher@school.test')->firstOrFail();
        $this->guardian = User::where('email', 'guardian@school.test')->firstOrFail();
        Message::where(fn ($q) => $q->where('sender_id', $this->teacher->id)->where('recipient_id', $this->guardian->id))
            ->orWhere(fn ($q) => $q->where('sender_id', $this->guardian->id)->where('recipient_id', $this->teacher->id))->delete();
    }

    public function test_sending_over_ajax_returns_the_new_bubble(): void
    {
        $response = $this->actingAs($this->teacher)->postJson(route('app.messages.send'), ['recipient_id' => $this->guardian->id, 'body' => 'Hello there'])->assertOk();

        $this->assertStringContainsString('Hello there', $response->json('html'));
        $this->assertStringContainsString('data-tick', $response->json('html'));
        $this->assertDatabaseHas('messages', ['recipient_id' => $this->guardian->id, 'body' => 'Hello there']);
    }

    public function test_poll_delivers_only_messages_newer_than_the_last_seen_one_and_marks_them_read(): void
    {
        $first = Message::create(['sender_id' => $this->guardian->id, 'recipient_id' => $this->teacher->id, 'body' => 'First']);
        $second = Message::create(['sender_id' => $this->guardian->id, 'recipient_id' => $this->teacher->id, 'body' => 'Second']);

        $data = $this->actingAs($this->teacher)->getJson(route('app.messages.poll', [$this->guardian, 'after' => $first->id]))->assertOk()->json();

        $this->assertStringContainsString('Second', $data['html']);
        $this->assertStringNotContainsString('First', $data['html']);
        $this->assertSame($second->id, $data['last_id']);
        $this->assertSame(1, $data['incoming']);
        $this->assertNotNull($second->fresh()->read_at);
    }

    public function test_poll_reports_which_of_my_messages_the_other_person_has_read(): void
    {
        $mine = Message::create(['sender_id' => $this->teacher->id, 'recipient_id' => $this->guardian->id, 'body' => 'Did you see this?']);

        $this->actingAs($this->teacher)->getJson(route('app.messages.poll', [$this->guardian, 'after' => $mine->id]))->assertJsonMissing(['read' => [$mine->id]]);

        $mine->update(['read_at' => now()]);
        $this->getJson(route('app.messages.poll', [$this->guardian, 'after' => $mine->id]))->assertJson(['read' => [$mine->id]]);
    }

    public function test_poll_is_not_open_to_people_outside_the_conversation_rules(): void
    {
        $other = User::where('role', 'student')->firstOrFail();

        $this->actingAs($this->guardian)->getJson(route('app.messages.poll', $other))->assertForbidden();
    }

    public function test_chat_page_has_the_doodle_background_and_a_live_script(): void
    {
        $this->actingAs($this->teacher)->get(route('app.messages.thread', $this->guardian))
            ->assertOk()->assertSee('chat-bg.svg')->assertSee(str_replace('/', '\\/', route('app.messages.poll', $this->guardian)), false);
    }
}
