<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Parts;
use App\Livewire\EditJointBuy;
use App\Livewire\EditWant;
use App\Livewire\JointBuys;
use App\Livewire\Market;
use App\Livewire\ShowJointBuy;
use App\Livewire\ShowShop;
use App\Livewire\ShowWant;
use App\Livewire\Wanted;
use App\Models\Custodian;
use App\Models\JointBuy;
use App\Models\ParentLink;
use App\Models\Person;
use App\Models\Praise;
use App\Models\Shop;
use App\Models\User;
use App\Models\Want;
use App\Models\WantOffer;
use App\Notifications\FamilyMail;
use App\Support\Matches;
use App\Support\Weekly;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/** Asking the family, buying together and recommending a seller. */
class FamilyMarketTest extends TestCase
{
    use RefreshDatabase;

    private User $asker;

    private User $helper;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->asker = $this->user('Kande');
        $this->helper = $this->user('Bala');
        $this->other = $this->user('Zuwa');
    }

    private function user(string $name, Role $role = Role::Member): User
    {
        $person = Person::create(['record_no' => Person::count() + 1, 'name' => $name, 'position' => 1, 'sex' => 'm']);
        $user = User::factory()->create(['name' => "$name account"]);
        $user->forceFill(['role' => $role, 'person_id' => $person->id])->save();

        return $user;
    }

    private function want(array $values = []): Want
    {
        return Want::create(['user_id' => $this->asker->id, 'title' => 'A tailor for a wedding', 'trade' => 'clothes', ...$values]);
    }

    private function shop(array $values = []): Shop
    {
        return Shop::create(['user_id' => $this->helper->id, 'name' => 'Example Tailoring', 'trade' => 'clothes', 'about' => 'We sew kaftans', 'whatsapp' => '0800 000 0000', ...$values]);
    }

    private function buy(array $values = []): JointBuy
    {
        return JointBuy::create(['user_id' => $this->asker->id, 'title' => 'Rice from the mill', 'trade' => 'food', 'about' => 'Pay on the day', 'unit' => 'bag', 'target' => 5, 'price' => 60000, 'price_alone' => 75000,
            'ends_on' => now()->addWeek()->format('Y-m-d'), 'whatsapp' => '+234 800 000 0000', ...$values]);
    }

    public function test_a_member_asks_the_family_and_sees_who_may_have_it(): void
    {
        $this->shop();
        $this->shop(['name' => 'Example Rice', 'trade' => 'food', 'about' => 'By the bag']);
        $page = Livewire::actingAs($this->asker)->withQueryParams(['what' => 'tailors'])->test(EditWant::class);
        $page->assertSet('about.title', 'tailors')->assertSee('Example Tailoring')->assertDontSee('Example Rice');
        $page->call('save')->assertHasErrors('about.trade');
        $page->set('about.trade', 'clothes')->set('about.ends_on', '2020-01-01')->call('save')->assertHasErrors('about.ends_on');
        $page->set('about.ends_on', '')->call('save')->assertHasNoErrors()->assertRedirect(route('market.wanted.show', Want::sole()));

        $this->actingAs($this->helper)->get('/market')->assertOk()->assertSee('tailors');
        $this->get('/market/wanted')->assertOk()->assertSee('tailors');
        Livewire::test(Wanted::class)->set('search', 'rice')->assertDontSee('tailors')->set('search', 'tailor')->assertSee('tailors');
        Livewire::test(EditWant::class, ['want' => Want::sole()])->assertNotFound();
    }

    public function test_matches_need_a_word_that_says_something(): void
    {
        $this->shop();
        $this->assertSame([], Matches::words('I need some one with'));
        $this->assertCount(0, Matches::shops('I need some', null, $this->asker));
        $this->assertCount(1, Matches::shops('kaftan', null, $this->asker));
        $this->assertCount(0, Matches::shops('kaftan', null, $this->helper));
        $this->helper->forceFill(['approved_at' => null])->save();
        $this->assertCount(0, Matches::shops('kaftan', null, $this->asker));
    }

    public function test_an_offer_is_read_only_by_the_two_of_them(): void
    {
        $want = $this->want();
        $shop = $this->shop();
        $shop->praises()->create(['user_id' => $this->other->id, 'words' => 'Fine work']);
        $theirs = $this->shop(['user_id' => $this->other->id]);
        Livewire::actingAs($this->asker)->test(ShowWant::class, ['want' => $want])->set('offer', 'Mine')->call('help')->assertForbidden();
        $page = Livewire::actingAs($this->helper)->test(ShowWant::class, ['want' => $want])->assertSet('shop', (string) $shop->id);
        $page->set('offer', 'Ready in three days')->set('shop', (string) $theirs->id)->call('help')->assertNotFound();
        Livewire::test(ShowWant::class, ['want' => $want])->set('offer', 'Ready in three days')->call('help')->assertHasNoErrors();
        Notification::assertSentTo($this->asker, FamilyMail::class);
        $offer = WantOffer::sole();

        $this->actingAs($this->other)->get(route('market.wanted.show', $want))->assertOk()->assertDontSee('Ready in three days')->assertSee('Offers: 1');
        $admin = $this->user('Musa', Role::Admin);
        $this->actingAs($admin)->get(route('market.wanted.show', $want))->assertOk()->assertDontSee('Ready in three days');
        foreach ([['reply', $offer->id], ['choose', $offer->id], ['found'], ['searchAgain'], ['delete']] as $call) {
            Livewire::actingAs($this->other)->test(ShowWant::class, ['want' => $want])->set("answer.$offer->id", 'No')->call(...$call)->assertForbidden();
        }

        $page = Livewire::actingAs($this->asker)->test(ShowWant::class, ['want' => $want])->assertSee('Ready in three days')->assertSee('Example Tailoring')->assertSee('Recommended by 1');
        $page->set("answer.$offer->id", 'How much?')->call('reply', $offer->id)->assertHasNoErrors();
        $this->actingAs($this->helper)->get(route('market.wanted.show', $want))->assertSee('How much?');
        $page = Livewire::actingAs($this->asker)->test(ShowWant::class, ['want' => $want->fresh()])->call('choose', $offer->id)->assertHasNoErrors();
        $this->assertNotNull($offer->fresh()->chosen_at);
        $this->assertSame(0, Want::shown()->count());
        Notification::assertSentToTimes($this->helper, FamilyMail::class, 2);
        $this->actingAs($this->helper)->get(route('market.wanted.show', $want))->assertSee('Your offer was chosen');
        Livewire::test(ShowWant::class, ['want' => $want->fresh()])->set('offer', 'Cheaper')->call('help')->assertForbidden();

        $this->actingAs($this->asker);
        $page->call('searchAgain')->assertHasNoErrors();
        $this->assertSame([1, null], [Want::shown()->count(), $offer->fresh()->chosen_at]);
    }

    public function test_what_is_over_leaves_the_list(): void
    {
        $old = $this->want();
        $old->forceFill(['created_at' => now()->subDays(Want::DAYS + 1)])->save();
        $this->want(['ends_on' => now()->subDays(2)->format('Y-m-d')]);
        $this->assertSame(0, Want::shown()->count());
        Livewire::actingAs($this->asker)->test(ShowWant::class, ['want' => $old])->call('searchAgain');
        $this->assertSame(1, Want::shown()->count());
        $this->asker->forceFill(['approved_at' => null])->save();
        $this->assertSame(0, Want::shown()->count());
        $this->actingAs($this->helper)->get(route('market.wanted.show', $old))->assertNotFound();
    }

    public function test_relatives_buy_together(): void
    {
        $page = Livewire::actingAs($this->asker)->test(EditJointBuy::class);
        foreach (['title' => 'Rice from the mill', 'trade' => 'food', 'about' => 'Pay on the day', 'unit' => 'bag', 'target' => '5', 'price' => '60,000', 'price_alone' => '50 000', 'ends_on' => now()->addWeek()->format('Y-m-d'), 'whatsapp' => '0800 000 0000'] as $key => $value) {
            $page->set("about.$key", $value);
        }
        $page->set('own', '2')->call('save')->assertHasErrors('about.price_alone');
        $page->set('about.price_alone', '75,000')->call('save')->assertHasNoErrors();
        $buy = JointBuy::sole();
        $this->assertSame([60000, 15000, 2, 3], [$buy->price, $buy->cheaper(), $buy->taken(), $buy->missing()]);

        $this->actingAs($this->helper)->get('/market')->assertOk()->assertSee('Rice from the mill');
        $this->get('/market/together')->assertOk()->assertSee('2 of 5 taken');
        $page = Livewire::test(ShowJointBuy::class, ['buy' => $buy])->assertSee('wa.me/2348000000000', false);
        $page->set('amount', '0')->call('join')->assertHasErrors('amount');
        $page->set('amount', '2')->call('join')->assertHasNoErrors();
        $this->assertNull($buy->fresh()->reached_at);
        $page->set('amount', '3')->call('join')->assertHasNoErrors()->assertSee('Enough relatives have joined');
        $this->assertSame([2, 5], [$buy->shares()->count(), $buy->fresh()->taken()]);
        $this->assertNotNull($buy->fresh()->reached_at);
        Notification::assertSentToTimes($this->asker, FamilyMail::class, 2);

        // The price stays once somebody has joined.
        Livewire::actingAs($this->asker)->test(EditJointBuy::class, ['buy' => $buy->fresh()])->set('about.price', '70000')->set('about.about', 'Pay on Friday')->call('save')->assertHasNoErrors();
        $this->assertSame([60000, 'Pay on Friday'], [$buy->fresh()->price, $buy->fresh()->about]);

        Livewire::actingAs($this->helper)->test(ShowJointBuy::class, ['buy' => $buy->fresh()])->call('leave');
        $this->assertSame([2, null], [$buy->fresh()->taken(), $buy->fresh()->reached_at]);
    }

    public function test_only_the_one_who_started_it_closes_it(): void
    {
        $buy = $this->buy();
        $share = $buy->shares()->create(['user_id' => $this->helper->id, 'amount' => 1]);
        foreach ([['close'], ['open'], ['delete'], ['remove', $share->id]] as $call) {
            Livewire::actingAs($this->helper)->test(ShowJointBuy::class, ['buy' => $buy])->call(...$call)->assertForbidden();
        }
        $this->actingAs($this->helper)->get(route('market.together.edit', $buy))->assertNotFound();
        Livewire::actingAs($this->asker)->test(ShowJointBuy::class, ['buy' => $buy])->call('close')->assertHasNoErrors();
        Livewire::actingAs($this->other)->test(ShowJointBuy::class, ['buy' => $buy->fresh()])->call('join')->assertForbidden();
        Livewire::test(JointBuys::class)->assertDontSee('Rice from the mill');
        Livewire::actingAs($this->helper)->test(JointBuys::class)->assertSee('Rice from the mill');
        Livewire::actingAs($this->asker)->test(ShowJointBuy::class, ['buy' => $buy->fresh()])->call('remove', $share->id);
        $this->assertModelMissing($share);
    }

    public function test_relatives_recommend_a_seller_and_the_reader_sees_who_is_close(): void
    {
        $shop = $this->shop();
        $father = Person::create(['record_no' => 80, 'name' => 'Musa', 'position' => 1, 'sex' => 'm']);
        foreach ([$this->asker, $this->other] as $child) {
            ParentLink::create(['child_id' => $child->person_id, 'parent_id' => $father->id, 'role' => 'father']);
        }
        Livewire::actingAs($this->helper)->test(ShowShop::class, ['shop' => $shop])->set('praise', 'I am good')->call('recommend')->assertForbidden();
        $page = Livewire::actingAs($this->other)->test(ShowShop::class, ['shop' => $shop])->call('recommend')->assertHasErrors('praise');
        $page->set('praise', 'Fine work')->call('recommend')->assertHasNoErrors();
        $page->set('praise', 'Fine and quick work')->call('recommend')->assertHasNoErrors();
        $this->assertSame('Fine and quick work', Praise::sole()->words);
        Notification::assertSentToTimes($this->helper, FamilyMail::class, 1);

        $this->actingAs($this->asker)->get('/market')->assertSee('Recommended by 1, close to you: 1');
        $this->get(route('market.show', $shop))->assertSee('Fine and quick work')->assertSee('Your brother');
        Livewire::test(Market::class)->set('praised', true)->assertSee('Example Tailoring');
        Livewire::test(ShowShop::class, ['shop' => $shop])->call('removePraise', Praise::sole()->id)->assertForbidden();

        // A hidden name tells nobody how they are related.
        $this->other->person->update(['name_hidden' => true]);
        $this->get('/market')->assertSee('Recommended by 1')->assertDontSee('close to you');
        $this->get(route('market.show', $shop))->assertSee('Fine and quick work')->assertDontSee('Your brother')->assertDontSee('Zuwa');

        $this->other->forceFill(['approved_at' => null])->save();
        $this->get('/market')->assertDontSee('Recommended by 1');
    }

    public function test_a_custodian_of_the_house_takes_things_down(): void
    {
        $head = Person::create(['record_no' => 90, 'name' => 'Musa', 'position' => 1]);
        ParentLink::create(['child_id' => $this->asker->person_id, 'parent_id' => $head->id, 'role' => 'father']);
        $custodian = $this->user('Ladi', Role::Custodian);
        Custodian::create(['user_id' => $custodian->id, 'head_person_id' => $head->id]);

        foreach ([[ShowWant::class, 'want', $this->want(), '/market/wanted', 'market.wanted.show'], [ShowJointBuy::class, 'buy', $this->buy(), '/market/together', 'market.together.show']] as [$page, $key, $item, $list, $route]) {
            Livewire::actingAs($this->helper)->test($page, [$key => $item])->set('reason', 'No')->call('takeDown')->assertForbidden();
            Livewire::actingAs($custodian)->test($page, [$key => $item])->call('takeDown')->assertHasErrors('reason')->set('reason', 'Not lawful')->call('takeDown')->assertHasNoErrors();
            $this->actingAs($this->helper)->get(route($route, $item))->assertNotFound();
            $this->get($list)->assertDontSee($item->title);
            $this->actingAs($custodian)->get($list)->assertSee('Not lawful');
            $this->actingAs($this->asker)->get(route($route, $item))->assertSee('Not lawful');
            Livewire::actingAs($custodian)->test($page, [$key => $item->fresh()])->call('putBack')->assertHasNoErrors();
            $this->actingAs($this->helper)->get(route($route, $item))->assertOk();
        }
    }

    public function test_an_administrator_switches_the_parts_off(): void
    {
        [$want, $buy] = [$this->want(), $this->buy()];
        $admin = $this->user('Musa', Role::Admin);
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->get('/how-to')->assertSee('id="wanted"', false)->assertSee('id="together"', false);
        Livewire::test(Parts::class)->set('wants', false)->set('joint_buys', false)->call('save')->assertHasNoErrors();
        foreach (['/market/wanted', '/market/wanted/new', route('market.wanted.show', $want), '/market/together', '/market/together/new', route('market.together.show', $buy)] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->get('/market')->assertOk()->assertDontSee($want->title)->assertDontSee($buy->title)->assertDontSee('/market/wanted', false);
        $this->get('/how-to')->assertDontSee('id="wanted"', false)->assertDontSee('id="together"', false);
    }

    public function test_visitors_and_people_still_waiting_see_nothing(): void
    {
        [$want, $buy] = [$this->want(), $this->buy()];
        $urls = ['/market/wanted', route('market.wanted.show', $want), '/market/together', route('market.together.show', $buy)];
        foreach ($urls as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->helper->forceFill(['approved_at' => null])->save();
        foreach ($urls as $url) {
            $this->actingAs($this->helper)->get($url)->assertRedirect('/waiting');
        }
    }

    public function test_the_weekly_email_tells_of_them_and_they_go_with_the_account(): void
    {
        $this->want();
        $this->buy()->shares()->create(['user_id' => $this->helper->id, 'amount' => 1]);
        $sections = collect((Weekly::for($this->helper, now()->subDay()))()['sections']);
        $this->assertTrue($sections->contains('title', 'Relatives are looking for'));
        $this->assertTrue($sections->contains('title', 'Buy together'));
        $this->asker->delete();
        $this->assertSame([0, 0], [Want::count(), JointBuy::count()]);
    }
}
