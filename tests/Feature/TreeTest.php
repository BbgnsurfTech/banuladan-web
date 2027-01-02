<?php

namespace Tests\Feature;

use App\Livewire\FamilyTree;
use App\Models\ParentLink;
use App\Models\Person;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TreeTest extends TestCase
{
    use RefreshDatabase;

    private const MAN = 'M14.800 19.500';

    private const WOMAN = 'M24 6.500';

    /** @var array<string, Person> */
    private array $p = [];

    /** An invented family: Musa with five children, and Bala with one. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        foreach (['Musa' => ['m', null], 'Bala' => ['m', 'Musa'], 'Hauwa' => ['f', 'Musa'], 'Idi' => ['m', 'Musa'], 'Lami' => ['f', 'Musa'], 'Sani' => [null, 'Musa'], 'Garba' => ['m', 'Bala']] as $name => [$sex, $parent]) {
            $this->p[$name] = Person::create(['record_no' => count($this->p) + 1, 'name' => $name, 'sex' => $sex, 'position' => count($this->p)]);
            if ($parent) {
                ParentLink::create(['child_id' => $this->p[$name]->id, 'parent_id' => $this->p[$parent]->id, 'role' => 'father']);
            }
        }
    }

    private function member(string $name, ?string $audience = null): User
    {
        $user = User::factory()->create();
        $user->forceFill(['person_id' => $this->p[$name]->id])->save();
        if ($audience) {
            Profile::create(['user_id' => $user->id, 'picture' => str_pad(strtolower($name), 40, '0').'.jpg', 'audiences' => ['picture' => $audience]]);
        }

        return $user;
    }

    /** The tree as this reader sees it, in a new request. */
    private function treeOf(User $reader, ?string $show = null)
    {
        $this->app->forgetScopedInstances();

        return Livewire::actingAs($reader)->withQueryParams($show ? ['show' => $this->p[$show]->record_no] : [])->test(FamilyTree::class);
    }

    public function test_a_picture_is_on_the_tree_only_for_those_who_may_see_it(): void
    {
        $everyone = $this->member('Hauwa', 'members');
        $nobody = $this->member('Idi', 'me');
        $reader = $this->member('Garba');

        $this->treeOf($reader)->assertSee($everyone->profile->picture)->assertDontSee($nobody->profile->picture);
        $this->treeOf($nobody)->assertSee($nobody->profile->picture);

        $this->p['Hauwa']->update(['name_hidden' => true]);
        $this->treeOf($reader)->assertDontSee($everyone->profile->picture)->assertDontSee('Hauwa')->assertSee('Name hidden');
    }

    public function test_someone_without_a_picture_gets_a_figure_that_tells_nothing_about_a_hidden_person(): void
    {
        $reader = $this->member('Garba');
        $women = fn () => substr_count($this->treeOf($reader)->html(), self::WOMAN);
        $this->treeOf($reader)->assertSee(self::MAN, false);
        // Each person stands there twice: in the columns and in the rows.
        $this->assertSame(4, $women());
        $this->p['Hauwa']->update(['name_hidden' => true]);
        $this->assertSame(2, $women());
    }

    public function test_a_phone_gets_a_row_for_each_generation(): void
    {
        $reader = $this->member('Garba');
        $rows = fn ($page) => substr_count($page->html(), 'class="tree-row"');
        $tree = $this->treeOf($reader)->assertSee('Show all 5')->assertSee('Page of Musa');
        $this->assertSame(2, $rows($tree));
        $tree->call('toggle', $this->p['Bala']->id)->assertSee('Children: 1')->assertSee('Page of Bala');
        $this->assertSame(3, $rows($tree));
        // Garba has no children, so no empty row follows.
        $this->assertSame(3, $rows($this->treeOf($reader, 'Garba')->assertSee('tree-face marked', false)));
    }
}
