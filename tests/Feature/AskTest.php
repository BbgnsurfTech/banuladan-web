<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Ai;
use App\Livewire\Ask;
use App\Models\Person;
use App\Models\RecordQuestion;
use App\Models\User;
use App\Support\Kinship;
use App\Support\Lookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AskTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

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
        $page = Livewire::actingAs($this->member)->test(Ask::class)->set('question', 'How is Idris related to me?')->call('ask')
            ->assertSet('question', '')->assertSee('Idris is an elder of yours. <b>Truly</b>')->assertSee('Worked out by the site')->assertSee("Idris is Halima's $term");

        $this->assertSame([], $this->sent(0)['found_in_the_record']);
        $this->assertStringNotContainsString('Halima', json_encode($this->sent(0)));
        $this->assertSame('Halima', $this->sent(1)['found_in_the_record'][0]['result']['name']);
        $this->assertStringContainsString("Idris is Halima's $term", json_encode($this->sent(2)));
        $this->assertStringNotContainsString($this->member->email, Http::recorded()->map(fn ($pair) => $pair[0]->body())->implode(''));

        // A second question carries the first one with it.
        $page->set('question', 'And who was that?')->call('ask')->assertSee('It was the same Idris.');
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
        Livewire::actingAs($this->member)->test(Ask::class)->set('question', 'Hm?')->call('ask')->assertSee('The record does not say.');
        $this->assertSame('none, so answer now', $this->sent(2)['look_ups_left']);
    }

    public function test_a_member_does_not_read_what_is_wrong_with_the_account(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 402, 'message' => 'Buy more']], 402)]);
        Livewire::actingAs($this->member)->test(Ask::class)->set('question', 'Who?')->call('ask')->assertSet('turns', [])
            ->assertDispatched('told', text: 'The question could not be answered now. Please try again later.', good: false);
    }

    public function test_each_member_has_a_number_of_questions_a_day_and_the_page_can_be_switched_off(): void
    {
        config(['family.ask_limit' => 1]);
        $this->says(['answer' => 'One.'], ['answer' => 'Two.']);
        Livewire::actingAs($this->member)->test(Ask::class)->set('question', 'First?')->call('ask')->assertSee('One.')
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
}
