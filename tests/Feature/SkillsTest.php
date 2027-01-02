<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\MyWork;
use App\Livewire\ShowPerson;
use App\Livewire\Skills;
use App\Livewire\TellSkills;
use App\Models\Person;
use App\Models\Talent;
use App\Models\User;
use App\Support\Analytics;
use App\Support\Kinship;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class SkillsTest extends TestCase
{
    use RefreshDatabase;

    private User $nurse;

    private User $reader;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->nurse = $this->member(20);
        $this->reader = $this->member(54);
        $this->talent($this->nurse, ['name' => 'Nurse', 'field' => 'health', 'place' => 'Example Hospital', 'town' => 'Katsina', 'from_year' => 2015, 'current' => true]);
    }

    private function member(int $record): User
    {
        return User::factory()->create(['person_id' => Person::where('record_no', $record)->sole()->id]);
    }

    private function talent(User $user, array $more = []): Talent
    {
        return Talent::create($more + ['user_id' => $user->id, 'kind' => 'work', 'name' => 'Teacher', 'field' => 'teaching', 'audience' => 'members']);
    }

    private function finds(User $viewer, array $filters = []): array
    {
        $this->actingAs($viewer);

        return Livewire::test(Skills::class, $filters)->viewData('people')->pluck('id')->sort()->values()->all();
    }

    public function test_a_member_writes_work_education_and_several_skills(): void
    {
        $this->actingAs($this->reader);
        $page = Livewire::test(MyWork::class)->call('write', 'work')
            ->set('entry.name', '  Bus   driver ')->call('save')->assertHasErrors(['entry.field'])
            ->set('entry.field', 'transport')->set('entry.from_year', '2020')->set('entry.current', false)->set('entry.to_year', '2010')->call('save')->assertHasErrors(['entry.to_year'])
            ->set('entry.to_year', '2024')->call('save')->assertHasNoErrors()->assertSet('kind', '')->assertDispatched('told', good: true);
        $work = $this->reader->talents()->sole();
        $this->assertSame(['Bus driver', '2020 to 2024'], [$work->name, $work->years()]);

        $page->call('write', 'education')->set('entry.name', 'Physics')->set('entry.field', 'science')->call('save')->assertHasErrors(['entry.level'])
            ->set('entry.level', 'degree')->set('entry.to_year', '20x5')->call('save')->assertHasErrors(['entry.to_year'])->set('entry.to_year', '2015')->call('save')->assertHasNoErrors();

        $page->call('write', 'skill')->call('save')->assertHasErrors()->call('addName')->call('addName');
        [$one, $two, $three] = array_keys($page->get('names'));
        $page->set("names.$one", 'Arabic')->set("names.$two", 'First aid')->set("names.$three", 'arabic')->set('entry.field', 'languages')->call('save')->assertHasNoErrors();
        $this->assertSame(['First aid', 'arabic'], $this->reader->talents()->where('kind', 'skill')->pluck('name')->sort()->values()->all());

        $page->call('edit', $work->id)->assertSet('entry.name', 'Bus driver')->assertSet('entry.to_year', '2024')->set('entry.current', true)->call('save');
        $this->assertSame('since 2020', $work->refresh()->years());
        $page->call('remove', $work->id);
        $this->assertModelMissing($work);
    }

    public function test_nobody_changes_what_someone_else_wrote(): void
    {
        $this->actingAs($this->reader);
        $id = $this->nurse->talents()->sole()->id;
        Livewire::test(MyWork::class)->call('edit', $id)->assertNotFound();
        Livewire::test(MyWork::class)->call('remove', $id)->assertNotFound();
        $this->assertDatabaseHas('talents', ['id' => $id]);

        $this->actingAs(User::factory()->create(['person_id' => null]));
        Livewire::test(MyWork::class)->assertSee('Once your account is joined')->call('write', 'skill')->call('save')->assertForbidden();
    }

    public function test_searching_by_profession_field_town_and_workplace(): void
    {
        $this->talent($this->reader, ['kind' => 'education', 'name' => 'Nursing', 'field' => 'health', 'level' => 'diploma', 'place' => 'Example College']);
        $both = collect([$this->nurse->id, $this->reader->id])->sort()->values()->all();
        $this->assertSame($both, $this->finds($this->reader));
        $this->assertSame($both, $this->finds($this->reader, ['search' => 'nurs']));
        $this->assertSame([$this->nurse->id], $this->finds($this->reader, ['search' => 'nurse KATSINA']));
        $this->assertSame([], $this->finds($this->reader, ['search' => 'pilot']));
        $this->assertSame($both, $this->finds($this->reader, ['field' => 'health']));
        $this->assertSame([], $this->finds($this->reader, ['field' => 'law']));
        $this->assertSame($both, $this->finds($this->reader, ['search' => 'lafiya']));
        $this->assertSame([], $this->finds($this->reader, ['advises' => true]));

        $this->actingAs($this->nurse);
        Livewire::test(MyWork::class)->set('advises', true)->set('advice', 'Healthy food')->call('saveAdvice')->assertHasNoErrors();
        $this->assertSame([$this->nurse->id], $this->finds($this->reader, ['advises' => true]));
        Livewire::test(Skills::class)->assertSee('Healthy food');
    }

    public function test_the_lists_of_workplaces_and_skills_join_different_spellings(): void
    {
        $this->talent($this->reader, ['name' => 'Doctor', 'place' => 'example hospital', 'field' => 'health']);
        $this->talent($this->reader, ['name' => 'Porter', 'place' => 'Example Hospital', 'field' => 'health']);
        $this->actingAs($this->reader);
        $page = Livewire::test(Skills::class)->call('show', 'places');
        $this->assertSame([['key' => 'example hospital', 'name' => 'Example Hospital', 'people' => 2]], $page->viewData('groups')->all());
        $this->assertCount(3, $page->call('show', 'skills')->viewData('groups'));
        $page->call('filter', 'place', 'example hospital')->assertSet('list', 'people')->assertSee('Nurse')->assertSee('Show everyone');
        $this->assertSame(2, $page->viewData('people')->total());
        $page->call('everything')->call('filter', 'skill', 'doctor');
        $this->assertSame([$this->reader->id], $page->viewData('people')->pluck('id')->all());
        $page->call('filter', 'field', 'x')->assertNotFound();
    }

    public function test_who_sees_an_entry(): void
    {
        // Record 20 has a father in the example family, who is close. Record 54 is not.
        $father = $this->member($this->nurse->person->parents()->first()->record_no);
        $this->assertFalse(app(Kinship::class)->close($this->reader->person_id, $this->nurse->person_id));
        $this->talent($this->nurse, ['name' => 'Midwife', 'audience' => 'close']);
        $this->talent($this->nurse, ['name' => 'Poet', 'audience' => 'me']);
        $names = fn (User $viewer) => Talent::seenBy($viewer)->where('user_id', $this->nurse->id)->orderBy('name')->pluck('name')->all();
        $this->assertSame(['Nurse'], $names($this->reader));
        $this->assertSame(['Midwife', 'Nurse'], $names($father));
        $this->assertSame(['Midwife', 'Nurse', 'Poet'], $names($this->nurse));
        $this->assertSame([], $this->finds($this->reader, ['search' => 'midwife']));

        $this->actingAs($this->reader);
        Livewire::test(ShowPerson::class, ['person' => $this->nurse->person])->assertSee('Example Hospital')->assertDontSee('Midwife')
            ->call('removeTalent', $this->nurse->talents()->first()->id)->assertForbidden();

        $this->nurse->person->update(['name_hidden' => true]);
        $this->assertSame([], $names($this->reader));
        $this->nurse->person->update(['name_hidden' => false]);
        $this->nurse->forceFill(['approved_at' => null])->save();
        $this->assertSame([], $names($this->reader));
    }

    public function test_an_elder_can_remove_an_entry_they_can_see(): void
    {
        $private = $this->talent($this->nurse, ['name' => 'Poet', 'audience' => 'me']);
        $this->actingAs(User::factory()->create(['role' => Role::Elder]));
        $page = Livewire::test(ShowPerson::class, ['person' => $this->nurse->person])->assertDontSee('Poet');
        $page->call('removeTalent', $this->nurse->talents()->where('name', 'Nurse')->sole()->id)->assertDispatched('told');
        $this->assertSame([$private->id], $this->nurse->talents()->pluck('id')->all());
        Livewire::test(ShowPerson::class, ['person' => $this->nurse->person])->call('removeTalent', $private->id)->assertNotFound();
    }

    public function test_it_is_for_members_and_can_be_switched_off(): void
    {
        $this->get('/skills')->assertRedirect('/login');
        $this->actingAs($this->reader)->get('/skills')->assertOk()->assertSee('Nurse');
        $this->get('/me')->assertOk()->assertSee('Work, education and skills');
        $this->get('/me/work')->assertOk()->assertSee('Add work');
        config(['family.directory' => false]);
        $this->get('/skills')->assertNotFound();
        $this->get('/me')->assertOk()->assertDontSee('Work, education and skills');
        $this->get('/me/work')->assertNotFound();
        $this->get('/people/20')->assertOk()->assertDontSee('Example Hospital');
        $this->get('/how-to')->assertOk()->assertDontSee('Find a relative by skill');
    }

    public function test_the_analytics_count_what_all_members_see(): void
    {
        $this->talent($this->nurse, ['name' => 'Poet', 'audience' => 'me']);
        $this->talent($this->reader, ['kind' => 'education', 'name' => 'Physics', 'field' => 'science', 'level' => 'degree']);
        $section = collect((new Analytics(app(Kinship::class)))->report()['sections'])->firstWhere('title', 'Skills and workplaces');
        $this->assertSame(['2', '1', '1', '0'], array_column($section['tiles'], 1));
        $charts = collect($section['charts'])->keyBy('title');
        $this->assertSame([['label' => 'First degree', 'values' => [1]]], $charts['Education']['rows']);
        $this->assertSame([['label' => 'Example Hospital', 'values' => [1]]], $charts['Workplaces with the most relatives']['rows']);
        config(['family.directory' => false, 'family.market' => false]);
        $this->assertCount(3, (new Analytics(app(Kinship::class)))->report()['sections']);
    }

    /** An AI service that always answers this. */
    private function aiSays(array $answer): void
    {
        config(['family.ai.service' => ['provider' => 'openrouter', 'url' => 'https://openrouter.ai/api/v1', 'key' => 'or-example', 'model' => 'openrouter/auto']]);
        Http::fake(['openrouter.ai/*' => Http::response(['choices' => [['finish_reason' => 'stop', 'message' => ['role' => 'assistant', 'content' => json_encode($answer)]]]])]);
    }

    public function test_the_ai_turns_a_need_into_words_and_the_site_finds_the_relatives(): void
    {
        $this->actingAs($this->reader);
        Livewire::test(Skills::class)->assertDontSee('Describe the help you need')->set('need', 'medicine')->call('help')->assertNotFound();

        $cook = $this->member(30);
        $this->talent($cook, ['name' => 'Pharmacy owner', 'field' => 'health', 'current' => true]);
        $other = $this->member(31);
        $this->talent($other, ['name' => 'Tailor', 'field' => 'crafts']);
        $shy = $this->member(32);
        $this->talent($shy, ['name' => 'Nurse', 'field' => 'health', 'audience' => 'me']);

        $this->aiSays(['fields' => ['health', 'other', 'nonsense'], 'words' => ['Nurse', 'ma’aikaciyar jinya', 'it', 7]]);
        $page = Livewire::test(Skills::class)->assertSee('Describe the help you need')->call('help')->assertHasErrors('need')
            ->set('need', 'My mother needs an injection')->call('help')->assertHasNoErrors();
        $this->assertSame(['health'], $page->get('wanted')['fields']);
        $this->assertNotContains('it', $page->get('wanted')['words']);
        // Who wrote the word comes first, then who works in the same field.
        $this->assertSame([$this->nurse->id, $cook->id], $page->viewData('people')->pluck('id')->all());
        Http::assertSent(fn ($request) => str_contains($request->body(), 'My mother needs an injection') && ! str_contains($request->body(), $this->nurse->person->name) && ! str_contains($request->body(), 'Example Hospital'));

        $page->set('search', 'tailor');
        $this->assertSame([$other->id], $page->viewData('people')->pluck('id')->all());
        $this->assertSame([], $page->get('wanted'));

        Http::swap(new Factory);
        $this->aiSays(['fields' => [], 'words' => []]);
        $page->set('need', 'hm')->call('help')->assertHasErrors('need');
    }

    public function test_the_ai_reads_what_a_member_tells_and_only_what_they_mark_is_saved(): void
    {
        $this->talent($this->reader, ['kind' => 'skill', 'name' => 'Arabic', 'field' => 'languages']);
        $entry = fn (array $more) => $more + ['kind' => 'work', 'name' => 'Nurse', 'field' => 'health', 'level' => 'none', 'place' => '', 'town' => '', 'from_year' => 0, 'to_year' => 0, 'current' => false];
        $this->aiSays(['entries' => [
            $entry(['place' => 'Example Hospital', 'from_year' => 2015, 'current' => true]),
            $entry(['kind' => 'education', 'name' => 'Nursing', 'to_year' => 2014]),
            $entry(['kind' => 'skill', 'name' => 'ARABIC', 'field' => 'languages']),
            $entry(['kind' => 'skill', 'name' => 'First aid', 'place' => 'Nowhere', 'from_year' => 1200]),
            $entry(['kind' => 'king', 'name' => 'Wrong']),
        ]]);
        $this->actingAs($this->reader);
        Livewire::test(MyWork::class)->assertSee('Tell it in your own words');
        $page = Livewire::test(TellSkills::class)->call('read')->assertHasErrors('words')
            ->set('words', 'I am a nurse since 2015')->call('read')->assertHasNoErrors();
        [$work, $study, $skill] = array_keys($page->get('entries'));
        $this->assertCount(3, $page->get('entries'));
        $this->assertSame([true, false, true], array_values($page->get('keep')));
        $this->assertSame(1, $this->reader->talents()->count());

        // It is still there after leaving the page.
        $page = Livewire::test(TellSkills::class)->assertSet('words', 'I am a nurse since 2015')->assertCount('entries', 3)
            ->set("keep.$skill", false)->set("keep.$study", true)->set('audience', 'close')->call('add')->assertHasNoErrors()->assertDispatched('talents-added')->assertCount('entries', 1);
        $saved = $this->reader->talents()->where('kind', 'work')->sole();
        $this->assertSame(['Nurse', 'Example Hospital', 'since 2015', 'close'], [$saved->name, $saved->place, $saved->years(), $saved->audience->value]);
        $this->assertSame(2, $this->reader->talents()->count());

        $page->call('correct', $study)->assertDispatched('open-entry')->assertCount('entries', 0);
        Livewire::test(MyWork::class)->dispatch('open-entry', entry: ['kind' => 'education', 'name' => 'Nursing', 'field' => 'health', 'level' => null, 'to_year' => 2014, 'audience' => 'close'])
            ->assertSet('kind', 'education')->assertSet('entry.name', 'Nursing')->assertSet('entry.to_year', '2014')->call('save')->assertHasErrors('entry.level')
            ->set('entry.level', 'diploma')->call('save')->assertHasNoErrors();
        $this->assertSame(3, $this->reader->talents()->count());
    }
}
