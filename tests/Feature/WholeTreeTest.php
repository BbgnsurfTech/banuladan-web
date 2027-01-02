<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Parts;
use App\Livewire\FamilyTree;
use App\Livewire\ShowWholeTree;
use App\Models\ParentLink;
use App\Models\Person;
use App\Models\Profile;
use App\Models\User;
use App\Support\WholeTree;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WholeTreeTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, Person> */
    private array $p = [];

    /** An invented family: Musa with Bala and Hauwa. Garba is a child of both their children, Idi and Lami. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        foreach (['Musa' => ['m'], 'Bala' => ['m', 'Musa'], 'Hauwa' => ['f', 'Musa'], 'Idi' => ['m', 'Bala'], 'Lami' => ['f', 'Hauwa'], 'Garba' => ['m', 'Idi', 'Lami']] as $name => $one) {
            $this->p[$name] = Person::create(['record_no' => count($this->p) + 1, 'name' => $name, 'sex' => $one[0], 'position' => count($this->p)]);
            foreach (array_slice($one, 1) as $parent) {
                ParentLink::create(['child_id' => $this->p[$name]->id, 'parent_id' => $this->p[$parent]->id]);
            }
        }
    }

    private function user(string $name, Role $role = Role::Member): User
    {
        $user = User::factory()->create();
        $user->forceFill(['person_id' => $this->p[$name]->id, 'role' => $role])->save();

        return $user;
    }

    public function test_everyone_is_in_it_once_below_a_parent(): void
    {
        $this->assertSame([
            [1, -1, 'Musa', 'm', 2], [2, 0, 'Bala', 'm', 1], [3, 0, 'Hauwa', 'f', 1], [4, 1, 'Idi', 'm', 1], [5, 2, 'Lami', 'f', 1],
            // Lami has one child as well, but Garba stands below Idi.
            [6, 3, 'Garba', 'm', 0],
        ], app(WholeTree::class)->of($this->p['Musa']->id));
    }

    public function test_it_can_start_from_one_person(): void
    {
        $this->actingAs($this->user('Garba'));
        $page = fn (string $address) => $this->get($address)->assertOk();
        $page('/tree/whole')->assertSee('"Musa"', false)->assertSee('This is the whole family');
        $page('/tree/whole?from=3')->assertSee('This is the family of Hauwa.')->assertSee('[[3,-1,"Hauwa","f",1],[5,0,"Lami","f",1],[6,1,"Garba","m",0]]', false);
        $page('/tree/whole?from=999')->assertSee('This is the whole family');
        Livewire::test(ShowWholeTree::class)->set('find', $this->p['Idi']->id)->assertRedirect(route('tree.whole', ['from' => 4]));
    }

    public function test_a_hidden_name_and_a_picture_are_left_out_even_for_an_administrator(): void
    {
        $hauwa = $this->user('Hauwa');
        Profile::create(['user_id' => $hauwa->id, 'picture' => $picture = str_repeat('a', 40).'.jpg', 'audiences' => ['picture' => 'members']]);
        $this->p['Hauwa']->update(['name_hidden' => true]);
        $this->actingAs($this->user('Garba', Role::Admin));
        $this->get('/tree')->assertSee('Hauwa')->assertSee($picture);
        $this->get('/tree/whole')->assertDontSee('Hauwa')->assertDontSee($picture)->assertSee('[3,0,"Name hidden","",1]', false);
    }

    public function test_from_the_tree_it_shows_only_the_line_to_the_chosen_person(): void
    {
        $this->actingAs($this->user('Lami'));
        $link = fn (array $to) => 'href="'.e(route('tree.whole', $to)).'"';
        $tree = Livewire::test(FamilyTree::class)->assertSee($link([]), false);
        $tree->call('showMe')->assertSee($link(['line' => '1.3.5']), false);
        $tree->call('toggle', $this->p['Hauwa']->id)->assertSee($link([]), false);

        // Neither Bala nor those below him, but Musa still counts both his children.
        $this->get('/tree/whole?line=1.3.5')->assertSee('This is the line down to Lami')->assertSee($link([]), false)
            ->assertSee('[[1,-1,"Musa","m",2],[3,0,"Hauwa","f",1],[5,1,"Lami","f",1],[6,2,"Garba","m",0]]', false);
        // Hauwa is a sister of Bala, and stands there without her children.
        $this->get('/tree/whole?line=1.2')->assertSee('[[1,-1,"Musa","m",2],[2,0,"Bala","m",1],[3,0,"Hauwa","f",1],[4,1,"Idi","m",1],[6,3,"Garba","m",0]]', false);
        foreach (['1.5', '1.999', 'x', '1..3', '3.1'] as $wrong) {
            $this->get('/tree/whole?line='.$wrong)->assertOk()->assertSee('This is the whole family');
        }
    }

    public function test_it_is_for_members_only(): void
    {
        $this->get('/tree/whole')->assertRedirect('/login');
    }

    public function test_an_administrator_can_switch_saving_and_sharing_off(): void
    {
        $this->actingAs($this->user('Musa', Role::Admin));
        $this->get('/tree')->assertSee('See the whole tree');
        $this->get('/tree/whole')->assertSee('Make a PDF');
        $this->get('/how-to')->assertSee('See the whole family and share it');

        Livewire::test(Parts::class)->set('tree_export', false)->call('save')->assertHasNoErrors();
        $this->get('/tree')->assertSee('See the whole tree');
        $this->get('/tree/whole')->assertOk()->assertDontSee('Make a PDF');
        $this->get('/how-to')->assertDontSee('See the whole family and share it');
    }
}
