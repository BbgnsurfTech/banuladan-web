<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\EditPost;
use App\Livewire\ShowBranch;
use App\Models\Custodian;
use App\Models\Person;
use App\Models\Post;
use App\Models\User;
use App\Support\FrontPage;
use App\Support\Kinship;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BranchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    private function member(Person $person, array $more = []): User
    {
        return User::factory()->create($more + ['person_id' => $person->id]);
    }

    /** Two branches with grandchildren, and one relative out of each. */
    private function two(): array
    {
        $branches = FrontPage::load()->branches()->filter(fn (Person $branch) => $branch->children()->exists())->take(2)->values();
        $this->assertCount(2, $branches);

        return [$branches[0], $branches[1], $this->member($branches[0]->children()->first()), $this->member($this->apart($branches[1], $branches[0]))];
    }

    /** A child of one branch who did not marry into the other. */
    private function apart(Person $branch, Person $other): Person
    {
        return $branch->children()->whereNotIn('people.id', app(Kinship::class)->house([$other->id]))->first();
    }

    private function news(User $writer, string $title, ?Person $house = null): Post
    {
        return Post::create(['user_id' => $writer->id, 'kind' => 'achievement', 'texts' => ['en' => ['title' => $title, 'text' => 'Words']], 'for_house' => (bool) $house, 'house_id' => $house?->id]);
    }

    public function test_every_branch_is_listed_by_name_and_has_the_same_page(): void
    {
        [, , $reader, $other] = $this->two();
        $this->get('/branches')->assertRedirect('/login');
        $names = FrontPage::load()->branches()->map->displayName()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
        $page = $this->actingAs($reader)->get('/branches')->assertOk()->assertSeeInOrder($names);
        // Nothing on the list depends on who is reading.
        $list = fn (string $html) => preg_match('#<ul class="grid.*?</ul>#s', $html, $found) ? $found[0] : null;
        $this->assertNotNull($list($page->getContent()));
        $this->assertSame($list($page->getContent()), $list($this->actingAs($other)->get('/branches')->getContent()));

        foreach (FrontPage::load()->branches() as $branch) {
            $this->get("/branches/$branch->record_no")->assertStatus($branch->children()->exists() ? 200 : 404);
        }
        $this->get('/')->assertOk()->assertSee('A page for each branch');
    }

    public function test_the_page_shows_the_house_and_only_the_news_that_the_reader_may_see(): void
    {
        [$first, $second, $insider, $outsider] = $this->two();
        $this->news($insider, 'For all of us');
        $this->news($insider, 'Only among ourselves', $first);
        $this->news($outsider, 'From the other side');

        $this->actingAs($insider)->get("/branches/$first->record_no")->assertOk()->assertSee($first->children()->first()->name)->assertSee('For all of us')->assertSee('Only among ourselves')
            ->assertDontSee('From the other side')->assertSee('Share news with this house')->assertDontSee('is not shown to others');
        $this->actingAs($outsider)->get("/branches/$first->record_no")->assertOk()->assertSee('For all of us')->assertDontSee('Only among ourselves')
            ->assertDontSee('Share news with this house')->assertSee('is not shown to others');

        $insider->person->update(['name_hidden' => true]);
        $this->get("/branches/$first->record_no")->assertOk()->assertDontSee('For all of us');
        config(['family.news' => false]);
        $this->get("/branches/$second->record_no")->assertOk()->assertDontSee('News from this house');
    }

    public function test_it_names_the_custodians_and_the_way_up(): void
    {
        [$first, , $insider, $outsider] = $this->two();
        $custodian = $this->member($first, ['role' => Role::Custodian]);
        $this->actingAs($outsider)->get("/branches/$first->record_no")->assertSee('Nobody looks after this house yet');
        Custodian::create(['user_id' => $custodian->id, 'head_person_id' => $first->id]);
        $smaller = $first->children()->has('children')->first();
        Livewire::test(ShowBranch::class, ['person' => $first])->assertViewHas('isBranch', true)->assertViewHas('custodians', fn ($all) => $all->pluck('id')->all() === [$custodian->id]);
        Livewire::test(ShowBranch::class, ['person' => $smaller])->assertViewHas('isBranch', false)->assertViewHas('above', fn ($above) => $above->pluck('id')->all() === [$first->id])
            ->assertViewHas('custodians', fn ($all) => $all->pluck('id')->all() === [$custodian->id]);

        $first->update(['name_hidden' => true]);
        $this->get("/branches/$first->record_no")->assertNotFound();
        $this->get('/branches')->assertOk()->assertDontSee($first->name);
    }

    public function test_news_can_be_written_for_the_house_from_its_page(): void
    {
        [$first, $second, $insider] = $this->two();
        $this->actingAs($insider);
        Livewire::withQueryParams(['house' => $first->id])->test(EditPost::class)->assertSet('house', (string) $first->id);
        Livewire::withQueryParams(['house' => $second->id])->test(EditPost::class)->assertSet('house', '');
    }
}
