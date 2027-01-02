<?php

namespace Tests\Feature;

use App\Livewire\Admin\Parts;
use App\Livewire\FamilyTree;
use App\Livewire\Fathers;
use App\Livewire\People;
use App\Livewire\SuggestChange;
use App\Models\Change;
use App\Models\ParentLink;
use App\Models\Person;
use App\Models\User;
use App\Support\Kinship;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Who belongs to the family through the father and who through the mother. */
class ThroughTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, Person> */
    private array $p = [];

    /** An invented family: Audu is the forefather, Ladi his daughter. Garba and Talle are of other families. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $family = [
            'Audu' => ['m'], 'Garba' => ['m'], 'Talle' => ['f'],
            'Nasir' => ['m', 'Audu'], 'Ladi' => ['f', 'Audu'], 'Rukayya' => ['f', 'Audu'],
            'Sani' => ['m', 'Nasir'],
            'Kabir' => ['m', 'Ladi', 'Garba'], 'Zainab' => ['f', 'Ladi', 'Garba'],
            'Bala' => ['m', 'Kabir', 'Talle'], 'Delu' => ['f', 'Zainab', 'Garba'],
            'Idi' => ['m', 'Ladi', 'Sani'],
            'Hauwa' => ['f', 'Rukayya'], 'Tanko' => ['m', 'Hauwa', 'Garba'], 'Musa' => ['m', 'Rukayya'], 'Yusha' => ['m', 'Musa'],
            'Jamila' => [null, 'Nasir'], 'Lami' => ['f', 'Jamila'],
        ];
        foreach ($family as $name => $row) {
            $this->p[$name] = Person::create(['record_no' => 501 + count($this->p), 'name' => $name, 'sex' => array_shift($row), 'position' => count($this->p)]);
            foreach ($row as $parent) {
                ParentLink::create(['child_id' => $this->p[$name]->id, 'parent_id' => $this->p[$parent]->id]);
            }
        }
    }

    private function of(string $name): ?string
    {
        $found = app(Kinship::class)->through($this->p[$name]->id);

        return $found ? $found['by'].' '.Person::find($found['who'])->name : null;
    }

    private function member(string $role = 'member'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'approved_at' => now(), 'person_id' => User::whereNotNull('person_id')->exists() ? null : $this->p['Sani']->id])->save();

        return $user;
    }

    public function test_the_record_says_through_whom_someone_belongs(): void
    {
        foreach ([
            'Audu' => 'father Audu', 'Ladi' => 'father Audu', 'Sani' => 'father Audu',
            // Husbands and wives of other families get no label.
            'Garba' => null, 'Talle' => null,
            'Kabir' => 'mother Ladi',
            // It goes down through sons and daughters alike, with the name of the first daughter.
            'Bala' => 'mother Ladi', 'Delu' => 'mother Ladi',
            // Both parents are of the family, so it is the father who counts.
            'Idi' => 'father Audu',
            'Hauwa' => 'no-father Hauwa', 'Yusha' => 'no-father Musa', 'Tanko' => 'mother Hauwa',
            'Jamila' => 'father Audu', 'Lami' => 'no-sex Jamila',
        ] as $name => $expected) {
            $this->assertSame($expected, $this->of($name), $name);
        }
        $this->assertCount(count($this->p) - 2, app(Kinship::class)->throughAll());
        $this->assertSame($this->p['Garba']->id, app(Kinship::class)->fatherOutside($this->p['Kabir']->id));
        // His father is of the family, and his mother is no father.
        $this->assertNull(app(Kinship::class)->fatherOutside($this->p['Bala']->id));
    }

    public function test_it_follows_the_record_and_a_circle_does_not_hang(): void
    {
        $this->assertSame('no-father Hauwa', $this->of('Hauwa'));
        ParentLink::create(['child_id' => $this->p['Hauwa']->id, 'parent_id' => $this->p['Garba']->id]);
        // Of two parents one is the father, so the one who is not marked is known by the other.
        $this->p['Garba']->update(['sex' => null]);
        app(Kinship::class)->forget();
        $this->assertSame('mother Rukayya', $this->of('Hauwa'));
        $this->assertSame('mother Rukayya', $this->of('Tanko'));

        ParentLink::create(['child_id' => $this->p['Ladi']->id, 'parent_id' => $this->p['Delu']->id]);
        app(Kinship::class)->forget();
        $this->assertNotEmpty(app(Kinship::class)->throughAll());
    }

    public function test_the_page_of_a_person_says_it_with_respect(): void
    {
        config(['family.name' => 'The Audus']);
        $this->actingAs($this->member());
        $page = fn (string $name) => $this->get('/people/'.$this->p[$name]->record_no)->assertOk();
        $page('Kabir')->assertSee('The Audus through his mother, Ladi.')->assertSee('Father: Garba, from another family.');
        $page('Zainab')->assertSee('through her mother, Ladi.');
        $page('Bala')->assertSee('The Audus through Ladi.')->assertDontSee('from another family');
        $page('Hauwa')->assertSee('Father not recorded.')->assertSee('add=father')->assertDontSee('through her mother');
        $page('Yusha')->assertSee('The father of Musa is not recorded.');
        $page('Lami')->assertSee('The record does not say whether Jamila is a man or a woman.');
        foreach (['Sani', 'Idi', 'Garba'] as $name) {
            $page($name)->assertDontSee('The Audus through')->assertDontSee('Father not recorded')->assertDontSee('Not known yet');
        }

        // A hidden mother stays hidden, and a hidden person has no label.
        $this->p['Ladi']->forceFill(['name_hidden' => true])->save();
        $page('Kabir')->assertSee('through his mother, Name hidden.')->assertDontSee('Ladi');
        $this->p['Kabir']->forceFill(['name_hidden' => true])->save();
        $page('Kabir')->assertDontSee('The Audus through')->assertDontSee('Garba, from');

        Livewire::withQueryParams(['add' => 'father'])->test(SuggestChange::class, ['person' => $this->p['Hauwa']])->assertSet('kind', 'parent')->assertSet('role', 'father');
        Livewire::withQueryParams([])->test(SuggestChange::class, ['person' => $this->p['Hauwa']])->assertSet('kind', 'name');
    }

    public function test_the_tree_marks_and_the_names_can_be_filtered(): void
    {
        $this->actingAs($this->member());
        $names = fn (string $through) => Livewire::test(People::class)->set('through', $through)->viewData('people')->pluck('name')->all();
        $this->assertSame(['Bala', 'Delu', 'Kabir', 'Tanko', 'Zainab'], $names('mother'));
        $this->assertSame(['Audu', 'Idi', 'Jamila', 'Ladi', 'Nasir', 'Rukayya', 'Sani'], $names('father'));
        $this->assertSame(['Hauwa', 'Lami', 'Musa', 'Yusha'], $names('unknown'));
        $this->assertCount(count($this->p), $names(''));
        $this->assertCount(count($this->p), $names('nonsense'));
        Livewire::test(People::class)->set('search', 'Bala')->assertSee('Through Ladi')->set('search', 'Sani')->assertDontSee('Through Ladi');

        Livewire::test(FamilyTree::class)->assertDontSee('node mothers"', false)
            ->call('toggle', $this->p['Ladi']->id)->assertSee('Kabir')->assertSee('node mothers"', false)
            ->assertSee('With this mark');
    }

    public function test_an_administrator_can_switch_it_off(): void
    {
        $admin = $this->member('admin');
        Livewire::actingAs($admin)->test(Parts::class)->assertSet('through', true)->set('through', false)->call('save')->assertHasNoErrors();
        $this->assertFalse(config('family.through'));
        $this->get('/people/'.$this->p['Kabir']->record_no)->assertOk()->assertDontSee('through his mother');
        Livewire::test(People::class)->assertDontSee('Belongs to the family')->set('through', 'mother')->assertSee('Sani');
        Livewire::test(FamilyTree::class)->call('toggle', $this->p['Ladi']->id)->assertSee('Kabir')->assertDontSee('With this mark')->assertDontSee('node mothers"', false);
    }

    public function test_a_custodian_fills_in_a_father_for_all_the_children_at_once(): void
    {
        $this->actingAs($this->member())->get('/fathers')->assertForbidden();
        $this->actingAs($this->member('elder'))->get('/requests')->assertSee('Children whose father is not recorded: 2.');
        $page = Livewire::test(Fathers::class)->assertSee('Rukayya')->assertSee('Hauwa, Musa')->assertDontSee('Ladi')
            ->call('choose', $this->p['Rukayya']->id)->assertSet('children', [$this->p['Hauwa']->id, $this->p['Musa']->id])
            ->call('save')->assertHasErrors('name')
            ->set('children', [])->set('name', 'Garba')->call('save')->assertHasErrors('children')
            ->set('father', $this->p['Talle']->id)->set('children', [$this->p['Hauwa']->id])->call('save')->assertHasErrors('name')
            // A name that is in the record is shown before anyone is added.
            ->set('father', null)->call('save')->assertHasNoErrors()->assertSee('Is he one of them?');
        $this->assertSame('no-father Hauwa', $this->of('Hauwa'));
        $people = Person::count();
        $page->set('father', $this->p['Garba']->id)->call('save')->assertHasNoErrors()->assertSet('mother', null);
        $this->assertSame(['mother Rukayya', 'no-father Musa', $people], [$this->of('Hauwa'), $this->of('Musa'), Person::count()]);
        $this->assertTrue(app(Kinship::class)->married($this->p['Garba']->id, $this->p['Rukayya']->id));

        // Someone else's child cannot be slipped in.
        $page->call('choose', $this->p['Rukayya']->id)->set('children', [$this->p['Musa']->id, $this->p['Sani']->id])->set('name', 'Bature Invented')->set('married', false)
            ->call('save')->assertHasNoErrors()->assertSee('No father is missing.');
        $new = Person::firstWhere('name', 'Bature Invented');
        $this->assertSame(['m', [$this->p['Musa']->id]], [$new->sex, $new->children()->pluck('people.id')->all()]);
        $this->assertFalse(app(Kinship::class)->married($new->id, $this->p['Rukayya']->id));
        $this->assertSame('mother Rukayya', $this->of('Yusha'));
        $this->assertTrue(Change::firstWhere(['reason' => 'Father of the children of record '.$this->p['Rukayya']->record_no]) !== null);
    }

    public function test_a_custodian_only_sees_the_mothers_of_their_own_house(): void
    {
        $user = $this->member('custodian');
        $user->custodianOf()->create(['head_person_id' => $this->p['Ladi']->id]);
        Livewire::actingAs($user)->test(Fathers::class)->assertDontSee('Rukayya')->assertSee('No father is missing.')
            ->call('choose', $this->p['Rukayya']->id)->set('children', [$this->p['Hauwa']->id])->set('name', 'Bature Invented')->call('save')->assertHasErrors('children');
        $this->assertDatabaseMissing('people', ['name' => 'Bature Invented']);
    }
}
