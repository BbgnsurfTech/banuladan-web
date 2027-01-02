<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Ideas;
use App\Models\Draft;
use App\Models\Idea;
use App\Models\Person;
use App\Models\User;
use App\Notifications\FamilyMail;
use App\Support\Assistant;
use App\Support\Voices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class IdeaTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private User $other;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        Notification::fake();
        $this->member = User::factory()->create(['person_id' => Person::where('record_no', 41)->value('id')]);
        $this->other = User::factory()->create(['person_id' => Person::where('record_no', 7)->value('id')]);
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['role' => Role::Admin])->save();
    }

    private function service(string $provider, string $url): void
    {
        config(['family.ai.service' => ['provider' => $provider, 'url' => $url, 'key' => 'example', 'model' => 'example']]);
    }

    /** Sends a short sound in the way the page does. @return string its token */
    private function speaks(string $sound = "RIFF\x24\x00\x00\x00WAVEfmt the words"): string
    {
        $token = str_repeat('a1', 16);
        $this->actingAs($this->member)->post(route('voices.part', $token), ['at' => 0, 'piece' => UploadedFile::fake()->createWithContent('piece', $sound)])->assertOk();

        return $token;
    }

    private function reply(array $words): array
    {
        return ['choices' => [['finish_reason' => 'stop', 'message' => ['role' => 'assistant', 'content' => json_encode($words)]]]];
    }

    public function test_members_suggest_want_the_same_and_get_an_answer(): void
    {
        Livewire::actingAs($this->member)->test(Ideas::class)->call('send')->assertHasErrors('text')
            ->set('text', 'Show all birthdays of a month.')->set('named', false)->call('keepDraft')->call('send')->assertHasNoErrors()->assertSet('text', '')->assertSee($this->member->shownName());
        $idea = Idea::sole();
        $this->assertSame('Show all birthdays of a month.', $idea->title);
        $this->assertSame(0, Draft::count());

        $page = Livewire::actingAs($this->other)->test(Ideas::class)->assertSee('Show all birthdays')->assertDontSee($this->member->shownName())->assertSee('A member of the family')
            ->call('want', $idea->id)->assertSee('Wanted by: 2')->call('want', $idea->id)->assertSee('Wanted by: 1')->call('want', $idea->id);
        $page->call('remove', $idea->id)->assertForbidden();
        Livewire::actingAs($this->other)->test(Ideas::class)->call('startAnswer', $idea->id)->assertForbidden();
        Livewire::actingAs($this->member)->test(Ideas::class)->call('want', $idea->id)->assertForbidden();

        Livewire::actingAs($this->admin)->test(Ideas::class)->assertSee($this->member->shownName())->call('startAnswer', $idea->id)->set('status', 'wrong')->call('saveAnswer')->assertHasErrors('status')
            ->set('status', 'planned')->set('answer', 'It comes soon.')->call('saveAnswer')->assertHasNoErrors()->assertSee('It comes soon.');
        Notification::assertSentTo($this->member, FamilyMail::class, fn (FamilyMail $mail) => str_contains((string) $mail->toMail($this->member)->render(), 'It comes soon.'));
        Livewire::actingAs($this->member)->test(Ideas::class)->call('show', 'planned')->assertSee('It comes soon.')->call('show', 'done')->assertDontSee('It comes soon.')
            ->call('remove', $idea->id);
        $this->assertSame(0, Idea::count());
    }

    public function test_spoken_words_are_written_down_and_the_sound_is_deleted(): void
    {
        $this->service('gemini', 'https://generativelanguage.googleapis.com/v1beta/openai');
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()->push($this->reply(['title' => 'Birthdays', 'text' => 'I would like to see birthdays.']))->push($this->reply(['title' => '', 'text' => '']))->push([], 500)]);

        $page = Livewire::actingAs($this->member)->test(Ideas::class)->assertSee('dictation(', false)->call('listen', $this->speaks())
            ->assertSet('title', 'Birthdays')->assertSet('text', 'I would like to see birthdays.');
        Http::assertSent(fn (Request $sent) => $sent['messages'][1]['content'][1] === ['type' => 'input_audio', 'input_audio' => ['data' => base64_encode("RIFF\x24\x00\x00\x00WAVEfmt the words"), 'format' => 'wav']]);
        $this->assertFalse(Voices::has($this->member->id, str_repeat('a1', 16)));
        $this->assertSame(0, Idea::count(), 'the member sends it');

        // Nothing understood, and then a service that fails: what is there stays.
        foreach (['could not understand', 'could not answer now'] as $problem) {
            $page->call('listen', $this->speaks())->assertSet('text', 'I would like to see birthdays.')->assertDispatched('told', fn ($name, $told) => str_contains($told['text'], $problem) && ! $told['good']);
        }
        $page->call('listen', $this->speaks('ID3 no wav'))->assertDispatched('told', fn ($name, $told) => str_contains($told['text'], 'did not arrive'));
        $page->call('listen', str_repeat('b2', 16))->assertNotFound();
    }

    public function test_openai_writes_down_with_its_own_model_and_claude_does_not_hear(): void
    {
        $this->service('openai', 'https://api.openai.com/v1');
        Http::fake(['api.openai.com/v1/audio/transcriptions' => Http::response(['text' => 'uh birthdays please']), 'api.openai.com/v1/chat/completions' => Http::response($this->reply(['title' => 'Birthdays', 'text' => 'Birthdays please.']))]);
        Livewire::actingAs($this->member)->test(Ideas::class)->call('listen', $this->speaks())->assertSet('text', 'Birthdays please.');
        Http::assertSent(fn (Request $sent) => str_ends_with($sent->url(), '/chat/completions') && str_contains($sent['messages'][1]['content'], 'uh birthdays please'));

        $this->service('anthropic', 'https://api.anthropic.com');
        $this->assertFalse(Assistant::hears());
        Livewire::actingAs($this->member)->test(Ideas::class)->assertDontSee('dictation(', false)->call('listen', str_repeat('a1', 16))->assertNotFound();
    }

    public function test_the_page_can_be_switched_off(): void
    {
        config(['family.ideas' => false]);
        $this->actingAs($this->member)->get('/suggestions')->assertNotFound();
        $this->get('/more')->assertDontSee('/suggestions');
        $this->get('/how-to')->assertDontSee('Suggest something for the site');
    }
}
