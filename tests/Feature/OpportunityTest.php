<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\EditOpening;
use App\Livewire\Guides;
use App\Livewire\Opportunities;
use App\Livewire\ShowOpening;
use App\Models\Draft;
use App\Models\Guidance;
use App\Models\Opening;
use App\Models\Person;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\FamilyMail;
use App\Support\Upkeep;
use App\Support\Weekly;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class OpportunityTest extends TestCase
{
    use RefreshDatabase;

    private User $guide;

    private User $learner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->travelTo('2027-01-13 12:00:00');
        [$this->guide, $this->learner] = array_map(fn ($no) => $this->member($no), [1, 2]);
        Profile::create(['user_id' => $this->guide->id, 'advises' => true, 'advice' => 'Choosing a university']);
    }

    private function member(int $no): User
    {
        $person = Person::create(['record_no' => $no, 'name' => ['Audu', 'Kande', 'Bala', 'Ladi'][$no - 1], 'sex' => $no % 2 ? 'm' : 'f', 'position' => $no]);

        return User::factory()->create(['person_id' => $person->id, 'approved_at' => '2027-01-01 10:00:00']);
    }

    public function test_an_opportunity_is_shared_found_and_leaves_the_list_after_its_last_day(): void
    {
        $about = ['kind' => 'scholarship', 'title' => 'Nursing scholarship', 'host' => 'Example College', 'town' => 'Katsina', 'field' => 'health', 'about' => 'For those who finished school', 'link' => 'example.org/apply', 'closes_on' => '2027-01-12'];
        $page = Livewire::actingAs($this->learner)->test(EditOpening::class)->set('about', $about)->call('save')->assertHasErrors('about.closes_on');
        $this->assertSame('opening-new', Draft::sole()->form);
        $page->set('about.closes_on', '2027-01-20')->set('about.link', 'javascript:alert(1)')->call('save')->assertHasErrors('about.link')
            ->set('about.link', 'example.org/apply')->call('save')->assertHasNoErrors();
        $at = '/opportunities/'.Opening::sole()->id;
        $page->assertRedirect($at);
        $this->assertSame(0, Draft::count());
        $this->assertSame('https://example.org/apply', Opening::sole()->link);

        $this->actingAs($this->guide)->get($at)->assertOk()->assertSee('https://example.org/apply')->assertSee('Last day: 20/01/2027');
        Livewire::actingAs($this->guide)->test(Opportunities::class)->assertSee('Nursing scholarship')->set('search', 'katsina nurs')->assertSee('Nursing scholarship')
            ->set('kind', 'job')->assertDontSee('Nursing scholarship');
        $this->actingAs($this->guide)->get($at.'/edit')->assertNotFound();
        $this->assertSame('New opportunities', Weekly::for($this->guide, now()->subDay())()['sections'][1]['title']);

        $this->travelTo('2027-01-20 22:30:00'); // the last half hour of that day in Lagos
        $this->assertSame(1, Opening::shown()->count());
        $this->travelTo('2027-01-20 23:30:00');
        $this->assertSame(0, Opening::shown()->count());
        $this->actingAs($this->guide)->get($at)->assertOk()->assertSee('It is too late for this one');
        config(['family.opportunities' => false]);
        $this->actingAs($this->guide)->get('/opportunities')->assertNotFound();
    }

    public function test_someone_who_looks_after_the_writer_can_take_it_down(): void
    {
        $opening = Opening::create(['user_id' => $this->learner->id, 'kind' => 'job', 'title' => 'Pay first', 'about' => 'Send money']);
        Livewire::actingAs($this->guide)->test(ShowOpening::class, ['opening' => $opening])->set('reason', 'x')->call('takeDown')->assertForbidden();
        $elder = $this->member(3);
        $elder->forceFill(['role' => Role::Elder])->save();
        Livewire::actingAs($elder)->test(ShowOpening::class, ['opening' => $opening])->call('takeDown')->assertHasErrors('reason')->set('reason', 'It asks for money')->call('takeDown');
        Notification::assertSentTo($this->learner, FamilyMail::class);
        $this->actingAs($this->guide)->get('/opportunities/'.$opening->id)->assertNotFound();
        $this->actingAs($this->learner)->get('/opportunities/'.$opening->id)->assertOk()->assertSee('It asks for money');
        Livewire::actingAs($elder)->test(ShowOpening::class, ['opening' => $opening])->call('putBack');
        $this->actingAs($this->guide)->get('/opportunities/'.$opening->id)->assertOk();
    }

    public function test_a_relative_guides_another_and_only_they_read_it(): void
    {
        $admin = $this->member(4);
        $admin->forceFill(['role' => Role::Admin])->save();
        $this->actingAs($this->guide)->get('/opportunities/guides')->assertOk()->assertSee('Nobody offers to guide yet');

        $page = Livewire::actingAs($this->learner)->test(Guides::class)->set('search', 'university')->assertSee('Audu')->call('choose', '1')->call('ask')->assertHasErrors('wish')
            ->set('wish', 'Help me choose a school')->call('ask')->assertHasNoErrors()->assertSee('Waiting for an answer.');
        $page->call('choose', '1')->set('wish', 'Again')->call('ask')->assertHasErrors('wish');
        $id = Guidance::sole()->id;
        Notification::assertSentToTimes($this->guide, FamilyMail::class, 1);
        // Someone who does not offer it cannot be asked.
        $page->call('choose', '4')->set('wish', 'You')->call('ask')->assertNotFound();
        $this->actingAs($admin)->get('/opportunities/guides')->assertOk()->assertDontSee('Help me choose a school');
        Livewire::actingAs($this->learner)->test(Guides::class)->call('decide', $id, true)->assertNotFound();

        Livewire::actingAs($this->guide)->test(Guides::class)->assertSee('Help me choose a school')->call('decide', $id, true)->assertHasErrors("answer.$id")
            ->set("answer.$id", 'Call me on Sunday')->call('decide', $id, true)->assertHasNoErrors()->set("step.$id", 'List three schools')->call('addStep', $id)->assertSee('List three schools');
        Notification::assertSentToTimes($this->learner, FamilyMail::class, 1);
        Livewire::actingAs($this->learner)->test(Guides::class)->assertSee('Call me on Sunday')->call('tick', $id, Guidance::sole()->steps()->value('id'));
        $this->assertNotNull(Guidance::sole()->steps->first()->done_at);
        Livewire::actingAs($admin)->test(Guides::class)->call('tick', $id, Guidance::sole()->steps()->value('id'))->assertNotFound();
        Livewire::actingAs($this->guide)->test(Guides::class)->call('finish', $id);
        $this->assertSame('ended', Guidance::sole()->status);
        $this->travel(13)->months();
        Upkeep::run();
        $this->assertSame(0, Guidance::count());
    }
}
