<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Ai;
use App\Livewire\Ask;
use App\Models\Person;
use App\Models\RecordQuestion;
use App\Models\User;
use App\Support\Assistant;
use App\Support\Kinship;
use App\Support\Lookup;
use App\Support\Voices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class AskTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    /** @var list<string> what the page said while it worked */
    private array $seen = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->member = User::factory()->create(['person_id' => $this->id(41)]);
        config(['family.ai.service' => ['provider' => 'openrouter', 'url' => 'https://openrouter.ai/api/v1', 'key' => 'or-example', 'model' => 'openrouter/auto']]);
    }

    private function id(int $record): int
    {
        return Person::where('record_no', $record)->value('id');
    }

    /** @param array<int, array> $replies what the AI says, one after the other */
    private function says(array ...$replies): void
    {
        $sequence = Http::sequence();
        foreach ($replies as $reply) {
            $sequence->push(['choices' => [['finish_reason' => 'stop', 'message' => ['role' => 'assistant', 'content' => json_encode($reply + ['look_ups' => [], 'answer' => ''])]]]]);
        }
        Http::fake(['openrouter.ai/*' => $sequence]);
    }

    private function look(string $do, string $words = '', int $a = 0, int $b = 0): array
    {
        return ['do' => $do, 'words' => $words, 'a' => $a, 'b' => $b];
    }

    /** Does what the page does: asks, and goes on until there is an answer. */
    private function ask(Testable $page, string $question): Testable
    {
        $page->set('question', $question)->call('ask')->assertReturned(true);
        do {
            $page->call('step');
            $step = $page->effects['returns'][0];
            array_push($this->seen, ...$step['seen']);
        } while ($step['more']);

        return $page;
    }

    private function sent(int $at): array
    {
        return json_decode(Http::recorded()[$at][0]['messages'][1]['content'], true);
    }

    public function test_the_site_looks_up_and_works_out_what_the_ai_puts_into_words(): void
    {
        $this->says(
            ['look_ups' => [$this->look('me'), $this->look('find', 'Idris')]],
            ['look_ups' => [$this->look('relationship', '', 41, 7), $this->look('person', '', 7)]],
            ['answer' => 'Idris is an elder of yours. <b>Truly</b>'],
            ['answer' => 'It was the same Idris.'],
        );
        $term = app(Kinship::class)->term($this->id(41), $this->id(7));
        $page = $this->ask(Livewire::actingAs($this->member)->test(Ask::class), 'How is Idris related to me?')
            ->assertSet('question', '')->assertSee('Idris is an elder of yours. <b>Truly</b>')->assertSee('Worked out by the site')->assertSee("Idris is Halima's $term");

        $this->assertSame(['Found in the record: Idris', 'Worked out how they are related', 'Found in the record: Halima'], $this->seen);
        $this->assertSame(['effort' => 'low'], Http::recorded()[0][0]['reasoning']);
        // A step cannot be paid for twice.
        $page->call('step')->assertReturned(['more' => false, 'answered' => false, 'seen' => []])->assertDispatched('told', good: false);

        $this->assertSame([], $this->sent(0)['found_in_the_record']);
        $this->assertStringNotContainsString('Halima', json_encode($this->sent(0)));
        $this->assertSame('Halima', $this->sent(1)['found_in_the_record'][0]['result']['name']);
        $this->assertStringContainsString("Idris is Halima's $term", json_encode($this->sent(2)));
        $this->assertStringNotContainsString($this->member->email, Http::recorded()->map(fn ($pair) => $pair[0]->body())->implode(''));

        // A second question carries the first one with it.
        $this->ask($page, 'And who was that?')->assertSee('It was the same Idris.');
        $this->assertSame('Idris', $this->sent(3)['earlier_in_this_conversation'][0]['people'][7]);
        $page->call('clear')->assertSet('turns', [])->assertDontSee('It was the same Idris.');
    }

    public function test_hidden_names_never_leave_the_site(): void
    {
        Person::where('record_no', 7)->sole()->update(['name' => 'Secretname', 'name_hidden' => true]);
        RecordQuestion::create(['texts' => ['en' => ['question' => 'Is {7} a son of {2}?', 'detail' => '', 'choices' => []]], 'people' => [7]]);
        $admin = User::factory()->create();
        $admin->forceFill(['role' => Role::Admin])->save();
        $this->actingAs($admin);
        $child = Person::where('record_no', 7)->sole()->children()->first();
        $lookup = new Lookup($admin, app(Kinship::class));

        $found = array_map($lookup->run(...), [
            $this->look('find', 'Secretname'), $this->look('person', '', 7), $this->look('person', '', $child->record_no), $this->look('relationship', '', $child->record_no, 7), $this->look('questions', 'son ishaq'),
        ]);
        $this->assertSame(0, $found[0]['people_found']);
        $this->assertStringContainsString('Ishaq', json_encode($found[4]));
        $this->assertStringNotContainsStringIgnoringCase('secretname', json_encode($found));
        $this->assertStringNotContainsString('living', json_encode($found));
    }

    public function test_strange_answers_and_failures_are_handled(): void
    {
        // It asks for things that do not exist, then for the same again, and then answers.
        $this->says(['look_ups' => [$this->look('delete'), $this->look('person', '', 999999), 'x']], ['look_ups' => [$this->look('delete')]], ['answer' => 'The record does not say.']);
        $this->ask(Livewire::actingAs($this->member)->test(Ask::class), 'Hm?')->assertSee('The record does not say.');
        $this->assertSame('none, so answer now', $this->sent(2)['look_ups_left']);
    }

    public function test_models_that_cannot_think_less_or_promise_a_form_still_answer(): void
    {
        config(['family.ai.service' => ['provider' => 'gemini', 'url' => 'https://gemini.example/v1', 'key' => 'k', 'model' => 'm']]);
        $good = Http::response(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => '{"look_ups":[],"answer":"Here."}']]]]);
        Http::fake(fn ($request) => isset($request['reasoning_effort']) || isset($request['response_format']) ? Http::response(['error' => ['message' => 'No']], 400) : $good);
        $this->ask(Livewire::actingAs($this->member)->test(Ask::class), 'Who?')->assertSee('Here.');
        $this->assertSame([[true, true], [false, true], [false, false]], Http::recorded()->map(fn ($pair) => [isset($pair[0]['reasoning_effort']), isset($pair[0]['response_format'])])->all());
    }

    public function test_a_member_does_not_read_what_is_wrong_with_the_account(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 402, 'message' => 'Buy more']], 402)]);
        $this->ask(Livewire::actingAs($this->member)->test(Ask::class), 'Who?')->assertSet('turns', [])
            ->assertDispatched('told', text: 'Ladani could not answer now. Please try again later.', good: false);
    }

    public function test_each_member_has_a_number_of_questions_a_day_and_the_page_can_be_switched_off(): void
    {
        config(['family.ask_limit' => 1]);
        $this->says(['answer' => 'One.'], ['answer' => 'Two.']);
        $this->ask(Livewire::actingAs($this->member)->test(Ask::class), 'First?')->assertSee('One.')
            ->set('question', 'Second?')->call('ask')->assertHasErrors('question')->assertSet('question', 'Second?');

        $this->get('/')->assertSee('Ask a question');
        $admin = User::factory()->create();
        $admin->forceFill(['role' => Role::Admin])->save();
        Livewire::actingAs($admin)->test(Ai::class)->set('ask_limit', '0')->call('saveAsking')->assertHasErrors('ask_limit')->set('ask_limit', '5')->set('ask', false)->call('saveAsking')->assertHasNoErrors();
        $this->assertSame([false, 5], [config('family.ask'), config('family.ask_limit')]);
        $this->actingAs($this->member)->get('/ask')->assertNotFound();
        $this->get('/')->assertDontSee('Ask a question');

        config(['family.ask' => true, 'family.ai.service' => null, 'family.ai.key' => null]);
        $this->get('/ask')->assertNotFound();
    }

    public function test_the_helper_has_a_name_that_an_administrator_can_change_and_is_still_called_an_ai(): void
    {
        $this->assertSame(['Ladani', config('family.helper_ajami')], [Assistant::name('ha'), Assistant::name('ha-Arab')]);
        $admin = User::factory()->create(['role' => Role::Admin]);
        $admin->forceFill(['role' => Role::Admin])->save();
        Livewire::actingAs($admin)->test(Ai::class)->set('helper', ' ')->call('saveAsking')->assertHasErrors('helper')
            ->set('helper', 'Malama')->set('helper_ajami', '')->call('saveAsking')->assertHasNoErrors();
        $this->assertSame(['Malama', 'Malama'], [Assistant::name('en'), Assistant::name('ha-Arab')]);
        $this->actingAs($admin)->get('/ask')->assertOk()->assertSee('Malama is the AI helper of this site, not a relative.')->assertDontSee('Ladani')->assertDontSee(':helper');
        $this->actingAs($admin)->get('/how-to')->assertOk()->assertSee('<strong>Ask Malama</strong>', false)->assertDontSee(':helper');
    }

    public function test_the_chat_opens_from_a_round_button_on_every_page(): void
    {
        $this->actingAs($this->member)->get('/people')->assertOk()->assertSee('helper-button', false)->assertSee('I am Ladani, the AI helper')->assertSee('x-persist="helper"', false)
            ->assertDontSee('helper-question', false); // the chat itself is only fetched when someone opens it
        $this->get('/ask')->assertOk()->assertDontSee('helper-button', false)->assertSee('id="question"', false);

        $this->says(['answer' => 'The record says Idris.']);
        $panel = Livewire::actingAs($this->member)->test(Ask::class, ['panel' => true])->assertSee('id="helper-question"', false)->assertDontSee('<h1', false);
        $this->ask($panel, 'Who?')->assertSee('The record says Idris.');

        $admin = User::factory()->create();
        $admin->forceFill(['role' => Role::Admin])->save();
        Livewire::actingAs($admin)->test(Ai::class)->assertSet('ask_button', true)->set('ask_button', false)->call('saveAsking')->assertHasNoErrors();
        $this->actingAs($this->member)->get('/people')->assertDontSee('helper-button', false);
        $this->get('/ask')->assertOk();
    }

    public function test_the_round_button_is_only_for_those_who_may_ask(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('helper-button', false);
        $waiting = User::factory()->create(['approved_at' => null]);
        $this->actingAs($waiting)->get('/waiting')->assertDontSee('helper-button', false);

        config(['family.ask' => false]);
        $this->actingAs($this->member)->get('/people')->assertOk()->assertDontSee('helper-button', false);
        config(['family.ask' => true, 'family.ai.service' => null, 'family.ai.key' => null]);
        $this->get('/people')->assertOk()->assertDontSee('helper-button', false);
    }

    /** Sends a short sound in the way the page does. @return string its token */
    private function speaks(string $sound = "RIFF\x24\x00\x00\x00WAVEfmt the words"): string
    {
        $token = str_repeat('a1', 16);
        $this->actingAs($this->member)->post(route('voices.part', $token), ['at' => 0, 'piece' => UploadedFile::fake()->createWithContent('piece', $sound)])->assertOk();

        return $token;
    }

    public function test_a_spoken_question_is_written_in_the_box_and_the_member_sends_it(): void
    {
        $this->says(['question' => 'Who is the father of Halima?'], ['question' => 'And her mother?'], ['answer' => 'The record says Idris.'], ['question' => '']);
        $page = Livewire::actingAs($this->member)->test(Ask::class)->assertSee('dictation(', false)
            ->call('hear', $this->speaks())->assertSet('question', 'Who is the father of Halima?')->assertSet('turns', [])->assertSee('Check the words');
        $this->assertSame('input_audio', Http::recorded()[0][0]['messages'][1]['content'][1]['type']);
        $this->assertFalse(Voices::has($this->member->id, str_repeat('a1', 16)), 'the sound is deleted');

        // What was there stays when someone speaks again.
        $page->call('hear', $this->speaks())->assertSet('question', 'Who is the father of Halima? And her mother?');
        $this->ask($page, 'Who is the father of Halima?')->assertSee('The record says Idris.')->assertSet('spoken', false)->assertDontSee('Check the words');

        $page->set('question', 'Typed')->call('hear', $this->speaks())->assertSet('question', 'Typed')->assertDispatched('told', fn ($name, $told) => str_contains($told['text'], 'could not understand') && ! $told['good']);
        $page->call('hear', $this->speaks('ID3 no wav'))->assertDispatched('told', fn ($name, $told) => str_contains($told['text'], 'did not arrive'));
        $page->call('hear', str_repeat('b2', 16))->assertNotFound();
    }

    public function test_speaking_counts_as_a_question_and_needs_a_service_that_hears(): void
    {
        config(['family.ask_limit' => 1]);
        $this->says(['question' => 'Who?']);
        Livewire::actingAs($this->member)->test(Ask::class)->call('hear', $this->speaks())->assertSet('question', 'Who?')
            ->call('hear', $this->speaks())->assertDispatched('told', fn ($name, $told) => str_contains($told['text'], 'come back tomorrow'));
        Http::assertSentCount(1);

        config(['family.ai.service' => ['provider' => 'anthropic', 'url' => 'https://api.anthropic.com', 'key' => 'k', 'model' => 'm']]);
        $token = $this->speaks();
        Livewire::actingAs($this->member)->test(Ask::class)->assertDontSee('dictation(', false)->assertSee('microphone on the keyboard')->call('hear', $token)->assertNotFound();
    }
}
