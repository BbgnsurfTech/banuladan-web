<?php

namespace Tests\Feature;

use App\Enums\LivingStatus;
use App\Enums\Role;
use App\Livewire\ReadList;
use App\Livewire\Requests;
use App\Models\ChangeRequest;
use App\Models\Draft;
use App\Models\Marriage;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class ListTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->member = User::factory()->create(['person_id' => $this->person(41)->id]);
        config(['family.ai.service' => ['provider' => 'openrouter', 'url' => 'https://openrouter.ai/api/v1', 'key' => 'or-example', 'model' => 'openrouter/auto']]);
    }

    private function person(int $record): Person
    {
        return Person::where('record_no', $record)->firstOrFail();
    }

    /** What the AI makes of the list. Each row is a name and what differs from an unmarked child of the head. */
    private function reads(array ...$people): void
    {
        $rows = array_map(fn (int $at, array $one) => array_diff_key($one, [0 => 0]) + ['row' => $at + 1, 'number' => '', 'name' => $one[0], 'as' => 'child', 'under' => 0, 'other' => 0, 'sex' => 'unknown', 'late' => false, 'unsure' => ''], array_keys($people), $people);
        Http::fake(['openrouter.ai/*' => Http::response(['choices' => [['finish_reason' => 'stop', 'message' => ['role' => 'assistant', 'content' => json_encode(['people' => $rows])]]]])]);
    }

    /** Idris (7) is married to Talatu (10). Talatu, Murtala and Binta are his children without a mother in the record. */
    private function page(int $record = 7): Testable
    {
        return Livewire::actingAs($this->member)->test(ReadList::class, ['person' => $this->person($record)]);
    }

    private function key(Testable $page, string $name, int $which = 0): string
    {
        return array_keys(array_filter($page->get('rows'), fn (array $row) => $row['name'] === $name))[$which];
    }

    private function custodian(): User
    {
        return User::factory()->create(['role' => Role::Admin]);
    }

    public function test_a_list_is_compared_with_the_record_and_only_new_names_are_sent(): void
    {
        $this->reads(['Murtala', 'number' => '1', 'sex' => 'm'], ['Kabiru', 'number' => '2', 'sex' => 'm'], ['Kabiru', 'number' => '2', 'sex' => 'm'], ['Bintah', 'number' => '4', 'sex' => 'f'], ['Shafa', 'number' => '5', 'sex' => 'f', 'late' => true, 'unsure' => 'hard to read']);
        $page = $this->page()->set('text', '1. Murtala 2. Kabiru 2. Kabiru 4. Bintah 5. Shafa (late)')->call('read')->assertHasNoErrors();

        Http::assertSent(fn ($request) => str_contains($request['messages'][1]['content'], 'Kabiru') && str_contains($request['messages'][1]['content'], 'Idris') && ! str_contains($request->body(), 'Binta '));
        $page->assertSee('hard to read')->assertSee('these numbers are on the list more than once: 2.')->assertSee('these numbers are missing on the list: 3.')
            ->assertSee('Kabiru')->assertSee('This name is on the list twice in this family: Kabiru. Are they two people?')->assertSee('Already in the record here, so nothing is sent.');
        $this->assertSame('is-'.$this->person(23)->id, $page->get('rows')[$this->key($page, 'Murtala')]['choice']);
        $this->assertSame('', $page->get('text'));

        // The second Kabiru and Bintah need an answer first.
        $page->call('send')->assertHasErrors('rows');
        $this->assertSame(0, ChangeRequest::count());
        $page->set('rows.'.$this->key($page, 'Kabiru', 1).'.choice', 'leave')->set('rows.'.$this->key($page, 'Bintah').'.choice', 'is-'.$this->person(24)->id)
            ->set('note', 'From my aunt')->call('send')->assertHasNoErrors()->assertRedirect(route('people.show', 7));

        $change = ChangeRequest::sole();
        $this->assertSame([['name' => 'Kabiru', 'sex' => 'm', 'as' => 'child'], ['name' => 'Shafa', 'sex' => 'f', 'late' => true, 'as' => 'child']], $change->details['people']);
        $this->assertSame(5, $this->person(7)->children()->count());
        $this->assertSame(0, Draft::count());

        Livewire::actingAs($this->custodian())->test(Requests::class)->assertSee('Son of Idris')->assertSee('From my aunt')->call('approve', $change->id)->assertHasNoErrors();
        $children = $this->person(7)->children()->get();
        $this->assertCount(7, $children);
        $this->assertSame(LivingStatus::Late, $children->firstWhere('name', 'Shafa')->living_status);
        $this->assertSame('father', $children->firstWhere('name', 'Kabiru')->pivot->role);
    }

    public function test_wives_mothers_and_grandchildren_find_their_place(): void
    {
        // Children come before their parents here, which an AI may do.
        $this->reads(['Garba', 'under' => 2], ['Kabiru', 'other' => 4, 'sex' => 'm'], ['Murtala', 'other' => 4], ['Asabe', 'as' => 'spouse'], ['Lami', 'as' => 'spouse', 'under' => 2], ['Talatu', 'as' => 'spouse']);
        $page = $this->page()->set('text', 'a list')->call('read')->assertHasNoErrors()->assertSee('Children of Idris and Asabe')->assertSee('Only the other parent is added.');
        $page->call('send')->assertHasNoErrors();

        $people = ChangeRequest::sole()->details['people'];
        $this->assertSame(['name' => 'Asabe', 'sex' => 'f', 'as' => 'spouse'], $people[0]);
        $this->assertSame(5, count($people));

        Livewire::actingAs($this->custodian())->test(Requests::class)->assertSee('Child of Kabiru')->assertSee('Son of Idris. The other parent is Asabe')->call('approve', ChangeRequest::sole()->id)->assertHasNoErrors();
        $kabiru = Person::where('name', 'Kabiru')->latest('id')->first();
        $asabe = Person::where('name', 'Asabe')->latest('id')->first();
        $this->assertEqualsCanonicalizing([$this->person(7)->id, $asabe->id], $kabiru->parents->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$this->person(7)->id, $asabe->id], $this->person(23)->parents->pluck('id')->all());
        $this->assertSame(['Garba'], $kabiru->children->pluck('name')->all());
        $this->assertSame(['Lami'], $kabiru->spouses()->pluck('name')->all());
        $this->assertSame(2, $this->person(7)->spouses()->count());
        $this->assertSame(1, Marriage::where('first_person_id', min($asabe->id, $this->person(7)->id))->where('second_person_id', max($asabe->id, $this->person(7)->id))->count());
    }

    public function test_leaving_out_a_parent_leaves_out_the_children(): void
    {
        $this->reads(['Kabiru'], ['Garba', 'under' => 1], ['Shehu', 'under' => 2], ['Lawan']);
        $page = $this->page()->set('text', 'a list')->call('read');
        $page->set('rows.'.$this->key($page, 'Kabiru').'.choice', 'leave')->assertSee('Not sent, because the parent is left out.')->assertSee('Names that go to a custodian: 1.');
        $page->set('rows.'.$this->key($page, 'Kabiru').'.choice', 'add')->call('send')->assertHasNoErrors();

        // The custodian takes the mark away from Kabiru only.
        $change = ChangeRequest::sole();
        $this->assertSame(['Kabiru', 'Garba', 'Shehu', 'Lawan'], array_column($change->details['people'], 'name'));
        Livewire::actingAs($this->custodian())->test(Requests::class)->set('take.'.$change->id, ['1', '2', '3'])->call('approve', $change->id)->assertHasNoErrors();
        $this->assertTrue($this->person(7)->children()->where('name', 'Lawan')->exists());
        $this->assertFalse(Person::whereIn('name', ['Garba', 'Shehu'])->where('record_no', '>=', 100000)->exists());
    }

    public function test_someone_elsewhere_in_the_record_is_joined_and_never_to_their_own_descendants(): void
    {
        $this->reads(['Kabiru'], ['Ishaq', 'under' => 1]);
        $page = $this->page()->set('text', 'a list')->call('read');
        $key = $this->key($page, 'Ishaq');
        $page->set("rows.$key.choice", 'find')->call('send')->assertHasErrors('rows');
        // Record 2 is the father of Idris.
        $page->set("rows.$key.person", $this->person(2)->id)->call('send')->assertHasNoErrors();
        $change = ChangeRequest::sole();
        $this->assertSame(['person_id' => $this->person(2)->id, 'as' => 'child', 'under' => ['at' => 0]], $change->details['people'][1]);
        $before = Person::count();
        Livewire::actingAs($this->custodian())->test(Requests::class)->call('approve', $change->id)->assertHasErrors('change-'.$change->id);
        $this->assertSame($before, Person::count());
        $this->assertSame('waiting', $change->refresh()->status);
    }

    public function test_a_photograph_is_sent_to_the_ai_and_not_kept(): void
    {
        Storage::fake('tmp-for-tests');
        $this->reads(['Kabiru']);
        $page = $this->page()->call('read')->assertHasErrors('text');
        $page->set('photo', UploadedFile::fake()->image('list.jpg', 900, 600))->call('read')->assertHasNoErrors()->assertSee('Kabiru');
        Http::assertSent(fn ($request) => str_starts_with($request['messages'][1]['content'][1]['image_url']['url'] ?? '', 'data:image/jpeg;base64,/9j/'));
        $this->assertSame([], array_filter(Storage::disk('tmp-for-tests')->allFiles(), fn (string $file) => str_ends_with($file, '.jpg')));

        // The names are a draft at once, and another page is added to them.
        $this->assertSame('list-'.$this->person(7)->id, Draft::sole()->form);
        $again = $this->page();
        $again->set('text', 'page two')->call('read');
        $this->assertCount(2, $again->get('rows'));
        $this->actingAs($this->member)->get('/me')->assertOk()->assertSee('Family list for Idris');
    }

    public function test_the_page_is_closed_without_ai_and_for_hidden_people(): void
    {
        $this->person(7)->update(['name_hidden' => true]);
        $this->actingAs($this->member)->get('/people/7/list')->assertNotFound();
        $this->actingAs($this->member)->get('/list')->assertOk()->assertSee('Whose family is on the list?');
        config(['family.ai.service' => null]);
        $this->actingAs($this->member)->get('/list')->assertNotFound();
        $this->actingAs($this->member)->get('/people/23/suggest')->assertOk()->assertDontSee('Let the AI read it');
    }

    public function test_nonsense_from_the_ai_does_no_harm(): void
    {
        $this->reads(['Garba', 'under' => 2], ['Kabiru', 'under' => 1], ['Lawan', 'under' => 99], ['  ']);
        $page = $this->page()->set('text', 'a list')->call('read')->assertHasNoErrors();
        $this->assertCount(3, $page->get('rows'));
        $page->assertSee('The parent is not clear.');
    }
}
