<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\EditShop;
use App\Livewire\Join;
use App\Livewire\MyPage;
use App\Livewire\MyWork;
use App\Livewire\ShowPerson;
use App\Livewire\SuggestChange;
use App\Models\ChangeRequest;
use App\Models\Draft;
use App\Models\Person;
use App\Models\Shop;
use App\Models\User;
use App\Support\Upkeep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DraftTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private Person $person;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->person = Person::where('record_no', 20)->sole();
        $this->member = User::factory()->create(['person_id' => Person::where('record_no', 54)->sole()->id]);
        $this->actingAs($this->member);
    }

    private function six(): array
    {
        return collect(range(1, 6))->mapWithKeys(fn ($i) => ["p$i" => ['name' => "Child $i", 'sex' => 'f', 'other' => null, 'known' => false]])->all();
    }

    public function test_a_half_written_suggestion_comes_back_and_is_sent_later(): void
    {
        Livewire::test(SuggestChange::class, ['person' => $this->person])->call('keepDraft')->assertSet('draftFrom', '');
        $this->assertSame(0, Draft::count());

        Livewire::test(SuggestChange::class, ['person' => $this->person])->set('kind', 'child')->set('people', $this->six())->set('note', 'From my aunt')->call('keepDraft')->assertDispatched('draft', kept: true);
        $this->assertSame(0, ChangeRequest::count());

        // Another member does not see it, and the page of the person offers to go on.
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        Livewire::test(SuggestChange::class, ['person' => $this->person])->assertSet('note', '')->assertDontSee('Child 6');
        Livewire::test(MyPage::class)->assertDontSee('Child 6');
        $this->actingAs($this->member);
        Livewire::test(ShowPerson::class, ['person' => $this->person])->assertSee('Go on with my draft');
        Livewire::test(MyPage::class)->assertSee('My drafts')->assertSee('Child 1, Child 2')->assertSee(route('people.suggest', $this->person));

        $page = Livewire::test(SuggestChange::class, ['person' => $this->person])->assertSet('kind', 'child')->assertSet('note', 'From my aunt')->assertSee('This is your draft from');
        $this->assertSame('Child 6', $page->get('people.p6.name'));
        // Choosing another kind and coming back loses nothing.
        $page->set('kind', 'name')->set('kind', 'child')->call('send')->assertHasNoErrors()->assertSet('sent', true)->assertSet('draftFrom', '');
        $this->assertSame([1, 0], [ChangeRequest::count(), Draft::count()]);
        $this->assertCount(6, ChangeRequest::sole()->details['people']);
    }

    public function test_a_suggestion_is_kept_for_later_or_discarded(): void
    {
        $page = Livewire::test(SuggestChange::class, ['person' => $this->person])->call('finishLater')->assertNoRedirect()->assertDispatched('told', good: false);
        $page->set('kind', 'child')->set('people', $this->six())->call('finishLater')->assertRedirect(route('people.show', $this->person));
        Livewire::test(SuggestChange::class, ['person' => $this->person])->call('discardDraft')->assertSet('draftFrom', '')->assertDontSee('Child 3');
        $this->assertSame(0, Draft::count());

        // A form that is not right is kept too, and an empty form leaves no draft.
        Livewire::test(SuggestChange::class, ['person' => $this->person])->set('kind', 'child')->set('people', ['p1' => ['name' => str_repeat('x', 300), 'sex' => '', 'other' => null, 'known' => false]])->call('send')->assertHasErrors();
        $this->assertSame(1, Draft::count());
        $id = Draft::sole()->id;
        $this->actingAs(User::factory()->create());
        Livewire::test(MyPage::class)->call('removeDraft', $id)->assertNotFound();
        $this->actingAs($this->member);
        Livewire::test(MyPage::class)->call('removeDraft', $id)->assertDontSee('My drafts');
        $this->assertSame(0, Draft::count());
    }

    public function test_adverts_keep_a_draft(): void
    {
        Livewire::test(EditShop::class)->set('about.name', 'Example Tailor')->set('about.about', 'Caps')->call('keepDraft');
        Livewire::test(MyPage::class)->assertSee('New advert')->assertSee('Example Tailor');
        config(['family.market' => false]);
        Livewire::test(MyPage::class)->assertDontSee('Example Tailor');
        config(['family.market' => true]);
        Livewire::test(EditShop::class)->assertSet('about.name', 'Example Tailor')->set('about.trade', 'clothes')->call('save')->assertHasNoErrors();
        $this->assertSame(0, Draft::count());

        $shop = Shop::sole();
        Livewire::test(EditShop::class, ['shop' => $shop])->call('keepDraft');
        $this->assertSame(0, Draft::count());
        Livewire::test(EditShop::class, ['shop' => $shop])->set('ware.name', 'Blue cap')->set('about.town', 'Kano')->call('keepDraft');
        // Saving the advert does not lose the product that is not saved yet.
        Livewire::test(EditShop::class, ['shop' => $shop])->assertSet('about.town', 'Kano')->assertSet('ware.name', 'Blue cap')->call('save')->assertHasNoErrors();
        Livewire::test(EditShop::class, ['shop' => $shop->fresh()])->assertSet('ware.name', 'Blue cap')->call('saveWare')->assertHasNoErrors();
        $this->assertSame([0, 1], [Draft::count(), $shop->wares()->count()]);

        $ware = $shop->wares()->sole();
        $page = Livewire::test(EditShop::class, ['shop' => $shop->fresh()])->set('ware.name', 'Red cap')->call('change', $ware->id)->assertSet('ware.name', 'Blue cap')->set('ware.price', '500')->call('saveWare')->assertHasNoErrors()->assertSet('ware.name', 'Red cap');
        $this->assertSame('500', $ware->fresh()->price);
        $page->call('discardDraft')->assertSet('ware.name', '');
        $this->assertSame(0, Draft::count());
    }

    public function test_my_page_and_my_work_keep_a_draft(): void
    {
        Livewire::test(MyPage::class)->call('keepDraft');
        $this->assertSame(0, Draft::count());
        Livewire::test(MyPage::class)->set('profile.town', 'Kano')->call('keepDraft');
        Livewire::test(MyPage::class)->assertSet('profile.town', 'Kano')->call('save')->assertHasNoErrors();
        $this->assertSame(0, Draft::count());

        // Each kind has its own draft, and opening another one keeps the first.
        $page = Livewire::test(MyWork::class)->call('write', 'work')->set('entry.name', 'Bus driver')->call('write', 'skill');
        $line = array_key_first($page->get('names'));
        $page->set("names.$line", 'Drawing')->call('finishLater')->assertSet('kind', '')->assertSee('Go on with the draft');
        $this->assertSame(['work-skill', 'work-work'], Draft::orderBy('form')->pluck('form')->all());
        $page = Livewire::test(MyWork::class)->call('write', 'work')->assertSet('entry.name', 'Bus driver')->set('entry.field', 'transport')->call('save')->assertHasNoErrors();
        $this->assertSame(['work-skill'], Draft::pluck('form')->all());
        $work = $this->member->talents()->sole();
        $page->call('edit', $work->id)->call('keepDraft')->assertSet('entry.name', 'Bus driver')->set('entry.name', 'Pilot')->call('keepDraft')->call('leave');
        $page->call('edit', $work->id)->assertSet('entry.name', 'Pilot')->call('remove', $work->id);
        $this->assertSame(['work-skill'], Draft::pluck('form')->all());
    }

    public function test_a_visitor_who_asks_to_join_keeps_a_draft_without_the_password(): void
    {
        auth()->logout();
        config(['family.requests' => true]);
        Livewire::test(Join::class)->set('full_name', 'Example Visitor')->set('password', 'very-secret-word')->call('keepDraft');
        $this->assertStringNotContainsString('very-secret-word', json_encode(session()->all()));
        Livewire::test(Join::class)->assertSet('full_name', 'Example Visitor')->assertSet('password', '')->call('discardDraft')->assertSet('full_name', '');
        $this->assertSame([], session('drafts'));
        $this->assertSame(0, Draft::count());
    }

    public function test_old_drafts_are_deleted(): void
    {
        foreach (['suggest-1' => 91, 'suggest-2' => 89] as $form => $days) {
            Draft::create(['user_id' => $this->member->id, 'form' => $form, 'data' => []])->forceFill(['updated_at' => now()->subDays($days)])->saveQuietly();
        }
        Upkeep::run();
        $this->assertSame(['suggest-2'], Draft::pluck('form')->all());
    }
}
