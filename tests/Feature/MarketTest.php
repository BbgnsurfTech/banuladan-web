<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Parts;
use App\Livewire\Admin\Site;
use App\Livewire\EditShop;
use App\Livewire\Market;
use App\Livewire\ShowShop;
use App\Models\Custodian;
use App\Models\ParentLink;
use App\Models\Person;
use App\Models\Shop;
use App\Models\ShopQuestion;
use App\Models\User;
use App\Models\Ware;
use App\Notifications\FamilyMail;
use App\Support\Phone;
use App\Support\Pictures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MarketTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    private User $seller;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->folder = sys_get_temp_dir().'/family-test-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->folder.'/framework/views', 0755, true);
        $this->app->useStoragePath($this->folder);
        Storage::fake('local');
        $this->seller = $this->user('Bala');
        $this->buyer = $this->user('Kande');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    private function user(string $name, Role $role = Role::Member): User
    {
        $person = Person::create(['record_no' => Person::count() + 1, 'name' => $name, 'position' => 1]);
        $user = User::factory()->create(['name' => "$name account"]);
        $user->forceFill(['role' => $role, 'person_id' => $person->id])->save();

        return $user;
    }

    private function shop(array $values = []): Shop
    {
        return Shop::create(['user_id' => $this->seller->id, 'name' => 'Example Tailoring', 'trade' => 'clothes', 'about' => 'We sew kaftans', 'whatsapp' => '0800 000 0000', ...$values]);
    }

    public function test_a_member_places_an_advert_with_what_they_sell(): void
    {
        $page = Livewire::actingAs($this->seller)->test(EditShop::class);
        $page->call('save')->assertHasErrors(['about.name', 'about.trade', 'about.about']);
        $page->set('about.name', 'Example Foods')->set('about.trade', 'food')->set('about.about', 'Spices from home')->set('about.whatsapp', 'call me')->call('save')->assertHasErrors('about.whatsapp');
        $page->set('about.whatsapp', '0800 000 0000')->set('picture', UploadedFile::fake()->image('shop.png', 3000, 1500))->call('save')->assertHasNoErrors();
        $shop = Shop::sole();
        $page->assertRedirect(route('market.edit', $shop).'#wares');
        $this->assertSame([1200, 600], array_slice(getimagesize(Pictures::path($shop->picture)), 0, 2));

        $page = Livewire::actingAs($this->seller)->test(EditShop::class, ['shop' => $shop]);
        $page->set('ware.name', 'Yaji')->set('ware.price', '2,000 a jar')->set('ware_picture', UploadedFile::fake()->image('jar.jpg', 200, 300))->call('saveWare')->assertHasNoErrors()->assertSee('Yaji');
        $ware = Ware::sole();
        $page->call('change', $ware->id)->set('ware.price', '2,500 a jar')->call('saveWare')->assertHasNoErrors();
        $this->assertSame('2,500 a jar', $ware->refresh()->price);

        $this->actingAs($this->buyer)->get('/market')->assertOk()->assertSee('Example Foods')->assertSee('Yaji');
        $this->get(route('market.show', $shop))->assertOk()->assertSee('2,500 a jar')->assertSee('https://wa.me/2348000000000?text=', false)->assertSee('Bala');
        $this->get(route('people.show', $this->seller->person))->assertOk()->assertSee('Example Foods');
        $this->get(route('picture', $ware->picture))->assertOk();

        $file = Pictures::path($ware->picture);
        $page->call('removeWare', $ware->id);
        $this->assertFileDoesNotExist($file);
        $file = Pictures::path($shop->picture);
        $page->call('delete')->assertRedirect(route('market'));
        $this->assertFileDoesNotExist($file);
        $this->assertSame(0, Shop::count());
    }

    public function test_only_the_seller_changes_an_advert(): void
    {
        $shop = $this->shop();
        $this->actingAs($this->buyer)->get(route('market.edit', $shop))->assertNotFound();
        $other = Ware::create(['shop_id' => $this->shop(['user_id' => $this->buyer->id])->id, 'kind' => 'product', 'name' => 'Theirs']);
        Livewire::actingAs($this->seller)->test(EditShop::class, ['shop' => $shop])->call('removeWare', $other->id)->assertNotFound();
        $this->assertModelExists($other);

        foreach (range(2, Shop::PER_MEMBER) as $i) {
            $this->shop();
        }
        Livewire::actingAs($this->seller)->test(EditShop::class)->set('about.name', 'More')->set('about.trade', 'food')->set('about.about', 'More')->call('save')->assertHasErrors('about.name');
    }

    public function test_the_market_is_searched(): void
    {
        $tailor = $this->shop(['town' => 'Ƙofa']);
        Ware::create(['shop_id' => $tailor->id, 'kind' => 'service', 'name' => 'Embroidery']);
        $rice = $this->shop(['name' => 'Example Rice', 'trade' => 'food', 'about' => 'By the bag']);
        Ware::create(['shop_id' => $rice->id, 'kind' => 'product', 'name' => 'Long grain']);
        $page = Livewire::actingAs($this->buyer)->test(Market::class);

        $page->set('search', 'embroid')->assertSee('Example Tailoring')->assertDontSee('Example Rice');
        $page->set('search', 'kofa')->assertSee('Example Tailoring');
        $page->set('search', 'abinci')->assertSee('Example Rice')->assertDontSee('Example Tailoring');
        $page->set('search', '')->set('trade', 'food')->assertSee('Example Rice')->assertDontSee('Example Tailoring');
        $page->set('trade', '')->set('kind', 'service')->assertSee('Example Tailoring')->assertDontSee('Example Rice');
    }

    public function test_visitors_and_people_still_waiting_see_nothing(): void
    {
        $shop = $this->shop(['picture' => str_repeat('a', 40).'.jpg']);
        foreach (['/market', route('market.show', $shop), route('picture', $shop->picture)] as $page) {
            $this->get($page)->assertRedirect('/login');
        }
        $this->buyer->forceFill(['approved_at' => null])->save();
        $this->actingAs($this->buyer)->get('/market')->assertRedirect('/waiting');
    }

    public function test_a_hidden_advert_and_one_without_an_owner_with_access_are_gone(): void
    {
        $shop = $this->shop();
        Livewire::actingAs($this->seller)->test(EditShop::class, ['shop' => $shop])->call('setOpen', false);
        $this->get(route('market.show', $shop))->assertOk();
        $this->actingAs($this->buyer)->get(route('market.show', $shop))->assertNotFound();
        $this->get('/market')->assertDontSee('Example Tailoring');

        $shop->refresh()->update(['open' => true]);
        $this->get(route('market.show', $shop))->assertOk();
        $this->seller->forceFill(['approved_at' => null])->save();
        $this->get(route('market.show', $shop))->assertNotFound();
        $this->get('/market')->assertDontSee('Example Tailoring');
    }

    public function test_questions_are_asked_answered_and_removed(): void
    {
        $shop = $this->shop();
        Livewire::actingAs($this->seller)->test(ShowShop::class, ['shop' => $shop])->set('question', 'Mine')->call('ask')->assertForbidden();
        Livewire::actingAs($this->buyer)->test(ShowShop::class, ['shop' => $shop])->set('question', 'Do you sew for children?')->call('ask')->assertHasNoErrors();
        Notification::assertSentTo($this->seller, FamilyMail::class);
        $question = ShopQuestion::sole();

        Livewire::actingAs($this->buyer)->test(ShowShop::class, ['shop' => $shop])->set("answer.$question->id", 'Yes')->call('reply', $question->id)->assertForbidden();
        Livewire::actingAs($this->seller)->test(ShowShop::class, ['shop' => $shop])->set("answer.$question->id", 'Yes, we do')->call('reply', $question->id)->assertHasNoErrors()->assertSee('Yes, we do');
        Notification::assertSentTo($this->buyer, FamilyMail::class);

        Livewire::actingAs($this->user('Zuwa'))->test(ShowShop::class, ['shop' => $shop])->call('removeQuestion', $question->id)->assertForbidden();
        Livewire::actingAs($this->buyer)->test(ShowShop::class, ['shop' => $shop])->call('removeQuestion', $question->id)->assertOk();
        $this->assertModelMissing($question);
    }

    public function test_a_custodian_of_the_house_takes_an_advert_down_and_puts_it_back(): void
    {
        $head = Person::create(['record_no' => 90, 'name' => 'Musa', 'position' => 1]);
        ParentLink::create(['child_id' => $this->seller->person_id, 'parent_id' => $head->id, 'role' => 'father']);
        $custodian = $this->user('Ladi', Role::Custodian);
        Custodian::create(['user_id' => $custodian->id, 'head_person_id' => $head->id]);
        $shop = $this->shop();

        Livewire::actingAs($this->user('Zuwa', Role::Custodian))->test(ShowShop::class, ['shop' => $shop])->set('reason', 'No')->call('takeDown')->assertForbidden();
        $page = Livewire::actingAs($custodian)->test(ShowShop::class, ['shop' => $shop]);
        $page->call('takeDown')->assertHasErrors('reason');
        $page->set('reason', 'Wrong picture')->call('takeDown')->assertHasNoErrors();
        Notification::assertSentTo($this->seller, FamilyMail::class);
        $this->actingAs($this->buyer)->get(route('market.show', $shop))->assertNotFound();
        $this->actingAs($custodian)->get('/market')->assertSee('Wrong picture');

        // The seller can put it right, but not back.
        $this->actingAs($this->seller)->get(route('market.show', $shop))->assertOk()->assertSee('Wrong picture');
        Livewire::actingAs($this->seller)->test(ShowShop::class, ['shop' => $shop])->call('putBack')->assertForbidden();
        Livewire::actingAs($custodian)->test(ShowShop::class, ['shop' => $shop->fresh()])->call('putBack')->assertOk();
        $this->actingAs($this->buyer)->get(route('market.show', $shop))->assertOk();
    }

    public function test_an_administrator_switches_the_market_off(): void
    {
        $shop = $this->shop();
        $admin = $this->user('Musa', Role::Admin);
        $this->actingAs($admin)->get('/how-to')->assertSee('id="sell"', false);
        Livewire::actingAs($admin)->test(Parts::class)->set('market', false)->call('save')->assertHasNoErrors();
        Livewire::test(Site::class)->set('calling_code', '999')->call('save')->assertHasErrors('calling_code')->set('calling_code', '+44')->call('save')->assertHasNoErrors();
        $this->assertSame('44', config('family.calling_code'));

        $this->get('/market')->assertNotFound();
        $this->get(route('market.show', $shop))->assertNotFound();
        $this->get('/tree')->assertDontSee(route('market'), false);
        $this->get('/how-to')->assertDontSee('id="sell"', false)->assertDontSee('id="take-down"', false);
    }

    public function test_numbers_are_written_for_any_country(): void
    {
        foreach (['0800 000 0000' => '2348000000000', '800 000 0000' => '2348000000000', '+44 20 0000 0000' => '442000000000', '00966500000000' => '966500000000', '234-800-000-0000' => '2348000000000'] as $written => $dialled) {
            $this->assertSame($dialled, Phone::dial((string) $written));
        }
    }

    public function test_numbers_are_checked_for_their_country(): void
    {
        // Saved before countries were asked for: the form opens it in two parts, and saves it with the code.
        $shop = $this->shop();
        $page = Livewire::actingAs($this->seller)->test(EditShop::class, ['shop' => $shop])
            ->assertSet('country.whatsapp', 'NG')->assertSet('about.whatsapp', '0800 000 0000')->call('save')->assertHasNoErrors();
        $this->assertSame('+234 800 000 0000', $shop->fresh()->whatsapp);

        foreach ([['07400 123456', 'NG'], ['0800 000 00', 'NG'], ['0803 000 0000 0', 'NG'], ['call me', 'NG'], ['+999 123456', 'NG'], ['0800 000 0000', 'XX;']] as $i => [$number, $country]) {
            $page->set('about.phone', $number)->set('country.phone', $country)->call('save');
            $i === 5 ? $page->assertHasNoErrors() : $page->assertHasErrors('about.phone');
        }
        // A number that starts with a code brings its own country.
        foreach (['+44 7400 123456', '0044 7400 123456'] as $number) {
            $page->set('about.phone', $number)->set('country.phone', 'NG')->call('save')->assertHasNoErrors()
                ->assertSet('country.phone', 'GB')->assertSet('about.phone', '07400 123456');
            $this->assertSame('+44 7400 123456', $shop->fresh()->phone);
        }
        $page->set('about.phone', '')->call('save')->assertHasNoErrors();
        $this->assertNull($shop->fresh()->phone);

        $this->assertSame(['NG', 'GB', '0800'], [Phone::home(), Phone::region('44'), Phone::show('0800')]);
        foreach (['en', 'ha', 'ha-Arab'] as $locale) {
            app()->setLocale($locale);
            $this->assertSame('NG', array_key_first(Phone::countries()));
            $this->assertStringNotContainsString('countries.', implode(' ', Phone::countries()));
        }
    }

    public function test_adverts_and_their_pictures_go_with_the_account(): void
    {
        $shop = $this->shop(['picture' => Pictures::store(UploadedFile::fake()->image('a.jpg', 50, 50), 1200)]);
        $file = Pictures::path($shop->picture);
        $this->assertFileExists($file);
        $this->seller->delete();
        $this->assertFileDoesNotExist($file);
        $this->assertSame(0, Shop::count());
    }
}
