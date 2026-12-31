<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Questions;
use App\Livewire\RecordsOffice;
use App\Models\Draft;
use App\Models\Person;
use App\Models\RecordAnswer;
use App\Models\RecordQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class RecordsOfficeTest extends TestCase
{
    use RefreshDatabase;

    private const HEAD = "key,people,question_en,detail_en,choices_en,question_ha,detail_ha,choices_ha\n";

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    private function user(Role $role = Role::Member, ?int $record = null): User
    {
        $user = User::factory()->create(['person_id' => $record ? Person::where('record_no', $record)->value('id') : null]);
        $user->forceFill(['role' => $role])->save();

        return $user->refresh();
    }

    private function question(array $more = []): RecordQuestion
    {
        return RecordQuestion::create($more + ['texts' => ['en' => ['question' => 'Are {2} and {4} twins?', 'detail' => '', 'choices' => ['Yes', 'No']], 'ha' => ['question' => '{2} da {4} tagwaye ne?', 'detail' => '', 'choices' => ['I', "A'a"]]], 'people' => [2, 4]]);
    }

    private function bring(string $rows)
    {
        return Livewire::actingAs(User::first())->test(Questions::class)->set('file', UploadedFile::fake()->createWithContent('questions.csv', self::HEAD.$rows))->call('check');
    }

    public function test_an_administrator_brings_a_list_in_and_can_send_it_again(): void
    {
        $page = $this->bring("a,2 4,Are {2} and {4} twins?,Two lists differ.,Yes|No,{2} da {4} tagwaye ne?,,I|A'a\nb,,When did it begin?,,,,,\n")->assertSet('result.new', 2);
        $this->assertSame(0, RecordQuestion::count());
        $page->call('apply')->assertDispatched('told', good: true);
        $first = RecordQuestion::where('key', 'a')->sole();
        $this->assertSame([[2, 4], ['Yes', 'No']], [$first->people, $first->texts['en']['choices']]);

        $first->answers()->create(['user_id' => $this->user()->id, 'choice' => 0]);
        RecordQuestion::where('key', 'b')->sole()->update(['settled_at' => now(), 'outcome' => 'Long ago']);
        $this->bring("a,2 4,Were {2} and {4} twins?,,Yes|No,,,\nb,,Changed?,,,,,\n")->assertSet('result.known', 1)->assertSet('result.settled', 1)->call('apply');
        $this->assertSame(['Were {2} and {4} twins?', 1], [$first->refresh()->texts['en']['question'], $first->answers()->count()]);
        $this->assertSame('When did it begin?', RecordQuestion::where('key', 'b')->sole()->texts['en']['question']);

        // The answers point at a place in the list of choices, so the choices stay once somebody chose.
        $this->bring("a,2 4,Again?,,No|Yes,,,\n")->call('apply');
        $this->assertSame(['Yes', 'No'], $first->refresh()->texts['en']['choices']);
    }

    public function test_a_wrong_list_changes_nothing(): void
    {
        $page = $this->bring("a,9999,Who?,,,,,\na,,Twice?,,,,,\nc,,,,,,,\nd,,Which?,,One|Two,Wanne?,,Ɗaya\n")->assertSet('result.ok', false);
        $this->assertCount(4, $page->get('result.errors'));
        $page->call('apply');
        $this->assertSame(0, RecordQuestion::count());
    }

    public function test_a_member_answers_and_only_those_who_decide_read_it(): void
    {
        $question = $this->question();
        [$one, $two] = Person::whereIn('record_no', [2, 4])->orderBy('record_no')->pluck('name');
        $member = $this->user();
        $page = Livewire::actingAs($member)->test(RecordsOffice::class)->assertSee("Are $one and $two twins?")
            ->call('choose', $question->id, 1)->assertDispatched('told', good: true)->assertSet('open', $question->id)
            ->call('save')->assertHasErrors('note')
            ->set('note', 'My grandmother told me about both births.')->set('heard_from', 'My grandmother')->call('save')->assertHasNoErrors()->assertSet('open', null);
        $answer = RecordAnswer::sole();
        $this->assertSame([1, 'My grandmother'], [$answer->choice, $answer->heard_from]);
        $page->call('choose', $question->id, 0);
        $this->assertSame([0, 'My grandmother told me about both births.'], [$answer->refresh()->choice, $answer->note]);
        $page->call('choose', $question->id, 7)->assertNotFound();

        Livewire::actingAs($this->user())->test(RecordsOffice::class)->assertDontSee('both births')->call('startSettling', $question->id)->assertForbidden();
        Livewire::actingAs($this->user())->test(RecordsOffice::class)->set('list', 'answered')->assertSet('list', 'open');
        Livewire::actingAs($this->user(Role::Elder))->test(RecordsOffice::class)->assertSee('both births')->assertSee('My grandmother');

        Livewire::actingAs($member)->test(RecordsOffice::class)->call('takeBack', $question->id);
        $this->assertSame(0, RecordAnswer::count());
    }

    public function test_what_someone_writes_stays_as_a_draft(): void
    {
        $question = $this->question();
        $member = $this->user();
        Livewire::actingAs($member)->test(RecordsOffice::class)->call('write', $question->id)->set('note', 'Half a story')->call('keepDraft');
        $this->assertSame(0, RecordAnswer::count());
        $this->assertStringContainsString('open='.$question->id, Draft::listFor($member)->sole()['url']);
        Livewire::withQueryParams(['open' => $question->id])->actingAs($member)->test(RecordsOffice::class)->assertSet('note', 'Half a story')->call('save');
        $this->assertSame(['Half a story', 0], [RecordAnswer::sole()->note, Draft::count()]);
    }

    public function test_a_custodian_settles_only_their_own_house(): void
    {
        $custodian = $this->user(Role::Custodian);
        $custodian->custodianOf()->create(['head_person_id' => Person::where('record_no', 4)->value('id')]);
        $mine = $this->question(['people' => [4]]);
        $other = $this->question(['people' => [2]]);
        $page = Livewire::actingAs($custodian)->test(RecordsOffice::class);
        $page->call('startSettling', $mine->id)->call('settle')->assertHasErrors('outcome')->set('outcome', 'They are twins.')->call('settle')->assertHasNoErrors();
        $this->assertNotNull($mine->refresh()->settled_at);
        $page->call('remove', $other->id)->assertForbidden();

        Livewire::actingAs($this->user())->test(RecordsOffice::class)->set('list', 'settled')->assertSee('They are twins.')->call('reopen', $mine->id)->assertForbidden();
        Livewire::actingAs($this->user())->test(RecordsOffice::class)->call('choose', $mine->id, 0)->assertNotFound();
        Livewire::actingAs(User::first())->test(RecordsOffice::class)->call('reopen', $mine->id);
        $this->assertNull($mine->refresh()->settled_at);
    }

    public function test_those_who_decide_add_questions(): void
    {
        Livewire::actingAs($this->user())->test(RecordsOffice::class)->set('new.question', 'Who?')->call('ask')->assertForbidden();
        $page = Livewire::actingAs(User::first())->test(RecordsOffice::class)->set('asking', true)->set('new.question', 'Who is {3}?')->call('ask')->assertHasErrors('new.question')
            ->set('new.question', 'Who built the well?')->set('new.choices', "Audu\n\nLadi\nAudu")->set('about', Person::where('record_no', 2)->value('id'))->call('ask')->assertHasNoErrors()->assertSee('Who built the well?');
        $question = RecordQuestion::sole();
        $this->assertSame([['Audu', 'Ladi'], [2]], [$question->texts['en']['choices'], $question->people]);
        $question->answers()->create(['user_id' => $this->user()->id, 'choice' => 0]);
        $page->call('remove', $question->id)->assertForbidden();
        $question->answers()->delete();
        Livewire::actingAs(User::first())->test(RecordsOffice::class)->call('remove', $question->id);
        $this->assertSame(0, RecordQuestion::count());
    }

    public function test_a_hidden_name_stays_hidden_and_the_search_does_not_find_it(): void
    {
        $this->question();
        $person = Person::where('record_no', 4)->sole();
        $person->update(['name_hidden' => true]);
        $page = Livewire::actingAs($this->user())->test(RecordsOffice::class)->assertSee('Name hidden')->assertDontSee($person->name);
        $page->set('search', $person->name)->assertSee('No question here has that name.');
        $page->set('search', Person::where('record_no', 2)->value('name'))->assertDontSee('No question here has that name.');
    }

    public function test_the_office_can_be_switched_off(): void
    {
        $this->question();
        $this->actingAs($member = $this->user());
        $this->get('/records')->assertOk();
        $this->get('/tree')->assertSee(route('records'));
        config(['family.office' => false]);
        $this->get('/records')->assertNotFound();
        $this->actingAs($member)->get('/how-to')->assertDontSee('Answer a question about the history')->assertDontSee(route('records'));
    }
}
