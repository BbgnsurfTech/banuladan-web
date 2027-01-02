<?php

namespace Tests\Feature;

use Anthropic\Client;
use App\Enums\LivingStatus;
use App\Enums\Role;
use App\Livewire\AcceptInvitation;
use App\Livewire\Admin\Access;
use App\Livewire\Admin\Ai;
use App\Livewire\Admin\Backups;
use App\Livewire\Admin\Email;
use App\Livewire\Admin\FamilyList;
use App\Livewire\Admin\FrontPageEditor;
use App\Livewire\Admin\Joining;
use App\Livewire\Admin\MenAndWomen;
use App\Livewire\Admin\Notifications;
use App\Livewire\Admin\Parts;
use App\Livewire\Admin\Questions;
use App\Livewire\Admin\Removed;
use App\Livewire\Admin\Site;
use App\Livewire\Admin\UpdateSite;
use App\Livewire\Admin\Words;
use App\Livewire\Join;
use App\Livewire\ShowPerson;
use App\Models\ChangeRequest;
use App\Models\Citation;
use App\Models\Claim;
use App\Models\Invitation;
use App\Models\Marriage;
use App\Models\ParentLink;
use App\Models\Person;
use App\Models\Source;
use App\Models\User;
use App\Notifications\FamilyMail;
use App\Support\AdminPages;
use App\Support\Assistant;
use App\Support\Backup;
use App\Support\Pictures;
use App\Support\Removal;
use App\Support\Settings;
use App\Support\Swap;
use App\Support\Updates;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['', '/analytics', '/access', '/site', '/joining', '/parts', '/words', '/front-page', '/credits', '/list', '/questions', '/men-and-women', '/removed', '/email', '/notifications', '/ai', '/backups', '/updates'];

    private User $admin;

    private Person $head;

    private Person $child;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        Http::preventStrayRequests();
        // Backups and updates of the tests stay out of the real storage folder.
        $this->folder = sys_get_temp_dir().'/family-test-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->folder.'/app/private', 0755, true);
        File::makeDirectory($this->folder.'/framework/views', 0755, true);
        $this->app->useStoragePath($this->folder);
        config(['filesystems.disks.local.root' => $this->folder.'/app/private']);
        Storage::forgetDisk('local');
        $this->head = Person::create(['record_no' => 1, 'name' => 'Musa', 'sex' => 'm', 'position' => 1]);
        $this->child = Person::create(['record_no' => 2, 'name' => 'Bala', 'sex' => 'm', 'position' => 2]);
        $this->admin = $this->user(Role::Admin);
        $this->actingAs($this->admin);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    private function user(Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    public function test_only_administrators_open_the_administration(): void
    {
        foreach (self::PAGES as $page) {
            $this->get('/admin'.$page)->assertOk()->assertSee('Administration');
        }
        $this->get('/access')->assertRedirect('/admin/access');

        foreach ([Role::Member, Role::Custodian, Role::Elder] as $role) {
            $this->actingAs($this->user($role));
            foreach (self::PAGES as $page) {
                $this->get('/admin'.$page)->assertForbidden();
            }
            $this->get('/people')->assertDontSee('/admin');
            foreach ([Access::class, Ai::class, Backups::class, Email::class, FamilyList::class, FrontPageEditor::class, MenAndWomen::class, Notifications::class, Questions::class, Removed::class, Site::class, Joining::class, Parts::class, Words::class, UpdateSite::class] as $part) {
                Livewire::test($part)->assertForbidden();
            }
            $this->post('/admin/updates')->assertForbidden();
            $this->post('/admin/backups/'.Backup::make('manual'), ['password' => 'password'])->assertForbidden();
        }
        auth()->logout();
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_every_page_stands_once_in_the_menu_with_its_own_group_open(): void
    {
        foreach (AdminPages::groups() as $group => [, $pages]) {
            foreach ($pages as $page => $text) {
                $html = $this->get(route($page))->assertOk()->getContent();
                $menu = substr($html, strpos($html, 'id="admin-pages"'), strpos($html, '</nav>', strpos($html, 'id="admin-pages"')) - strpos($html, 'id="admin-pages"'));
                $this->assertSame(1, substr_count($menu, 'aria-current="page"'), $page);
                $this->assertSame(1, preg_match('~href="'.preg_quote(route($page), '~').'" class="menu-row"\s+aria-current="page"~', $menu), $page);
                $this->assertSame(1, substr_count($menu, ' aria-expanded="true"'), $page);
            }
        }
        $listed = array_merge(...array_column(AdminPages::groups(), 1));
        $routes = collect(Route::getRoutes())->filter(fn ($route) => in_array('GET', $route->methods(), true) && str_starts_with((string) $route->getName(), 'admin.'))->map->getName();
        $this->assertSame($routes->sort()->values()->all(), collect(['admin.overview', 'admin.analytics', ...array_keys($listed)])->sort()->values()->all());
    }

    public function test_someone_loses_the_pages_at_once_when_they_are_no_longer_administrator(): void
    {
        $page = Livewire::test(Site::class);
        $this->admin->forceFill(['role' => Role::Member])->save();
        $this->actingAs($this->admin->fresh());
        $page->set('name', 'Other')->assertForbidden();
    }

    public function test_a_custodian_is_invited_and_starts_with_their_house(): void
    {
        Livewire::test(Access::class)->set('guest', $this->child->id)->call('invite')->assertHasErrors('house');
        $page = Livewire::test(Access::class)->set('guest', $this->child->id)->set('house', $this->head->id)->set('email', 'bala@example.com')->call('invite')->assertHasNoErrors();
        $link = $page->get('link');
        $page->assertSee($link)->assertSee('Musa');
        foreach (['en', 'ha', 'ha-Arab'] as $language) {
            $this->assertStringContainsString($link, $page->get('messages')[$language]);
        }
        $this->assertStringContainsString('Hello Bala,', $page->get('messages')['en']);
        $this->assertStringContainsString('the house of Musa', $page->get('messages')['en']);
        Notification::assertSentOnDemand(FamilyMail::class);

        auth()->logout();
        Livewire::test(AcceptInvitation::class, ['token' => basename($link)])
            ->set('email', 'bala@example.com')->set('password', 'a long password 77')->set('password_confirmation', 'a long password 77')->set('adult', true)->set('employment', 'employed')
            ->call('accept')->assertHasNoErrors();
        $user = User::where('person_id', $this->child->id)->firstOrFail();
        $this->assertSame(Role::Custodian, $user->role);
        $this->assertTrue($user->caresFor($this->head));

        $this->actingAs($this->admin);
        Livewire::test(Access::class)->set('guest', $this->child->id)->set('task', 'member')->call('invite')->assertHasErrors('guest');
        Livewire::test(Access::class)->set('guest', $this->head->id)->set('task', 'admin')->call('invite')->assertHasErrors('task');
    }

    public function test_settings_are_used_at_once_and_passwords_are_stored_encrypted(): void
    {
        Livewire::test(Site::class)->set('name', 'Another family')->set('locale', 'ha')->call('save')->assertHasNoErrors();
        Livewire::test(Joining::class)->set('joining', false)->call('save')->assertHasNoErrors();
        $this->assertFalse(config('family.joining'));
        $this->assertSame('Another family', config('family.name'));

        Livewire::test(Email::class)->set('host', 'mail.example.com')->set('username', 'site@example.com')->set('password', 'very-secret-1')
            ->set('address', 'site@example.com')->set('sender', 'The family')->call('save')->assertHasNoErrors()->assertDontSee('very-secret-1')->assertSet('password', '');
        $this->assertStringNotContainsString('very-secret-1', DB::table('settings')->pluck('value')->implode(' '));

        // As the next visit would see it.
        config(['family.name' => 'x', 'mail.default' => 'log', 'mail.mailers.smtp.password' => null]);
        (new Settings)->apply();
        $this->assertSame(['Another family', 'smtp', 'very-secret-1', 'smtps'], [config('family.name'), config('mail.default'), config('mail.mailers.smtp.password'), config('mail.mailers.smtp.scheme')]);

        // An administrator who reads in English does not change the language of the site by saving another setting.
        config(['family.locale' => 'ha']);
        app()->setLocale('en');
        Livewire::test(Site::class)->assertSet('locale', 'ha');

        // The saved password is never sent to another server.
        Livewire::test(Email::class)->set('sender', 'Family')->call('save')->assertHasNoErrors()->set('host', 'mail.other.example')->call('save')->assertHasErrors('password');

        auth()->logout();
        $this->get('/')->assertDontSee(route('join'));
        Livewire::test(Join::class)->assertSee('closed for now');
    }

    public function test_notifications_can_be_switched_off(): void
    {
        Livewire::test(Notifications::class)->set('roles', [])->call('save')->assertHasErrors('roles')
            ->set('events.join', false)->set('events.update', false)->call('save')->assertHasNoErrors();
        $this->assertFalse(config('family.notify.join'));
        $this->assertTrue(config('family.notify.suggestion'));
    }

    public function test_a_backup_is_made_downloaded_and_put_back(): void
    {
        File::put($this->folder.'/app/private/front-page.json', '{"a":1}');
        Livewire::test(Backups::class)->call('make')->assertSet('problem', '')->assertSee('Made by hand');
        $name = Backup::all()[0]['name'];

        $this->post("/admin/backups/$name", ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post("/admin/backups/$name", ['password' => 'password'])->assertOk()->assertDownload($name);
        $this->get("/storage/backups/$name")->assertNotFound();
        $this->post('/admin/backups/..%2Fsecret.zip', ['password' => 'password'])->assertNotFound();

        $this->child->update(['name' => 'Changed']);
        Person::create(['record_no' => 3, 'name' => 'Later', 'sex' => 'f', 'position' => 3]);
        File::put($this->folder.'/app/private/front-page.json', '{"a":2}');
        Livewire::test(Backups::class)->call('choose', $name)->set('password', 'wrong')->call('restore')->assertHasErrors('password');
        $this->assertSame(3, Person::count());
        Livewire::test(Backups::class)->call('choose', $name)->set('password', 'password')->call('restore')->assertRedirect('/login');

        $this->assertSame(['Musa', 'Bala'], Person::orderBy('record_no')->pluck('name')->all());
        $this->assertSame('{"a":1}', File::get($this->folder.'/app/private/front-page.json'));
        $this->assertNotNull(collect(Backup::all())->firstWhere('why', 'restore'), 'What was there is copied first.');
        $this->assertGuest();
    }

    public function test_pictures_are_in_the_backup(): void
    {
        Pictures::keep($this->admin, UploadedFile::fake()->image('me.jpg', 300, 300));
        $file = Pictures::path($this->admin->profile()->value('picture'));
        $name = Backup::make('manual');
        File::delete($file);
        Backup::restore(Backup::path($name));

        $this->assertFileExists($file);
    }

    public function test_an_administrator_joins_an_account_to_a_name(): void
    {
        $this->get('/me')->assertSee(route('admin.access', ['join' => $this->admin->id]));
        $page = Livewire::withQueryParams(['join' => $this->admin->id])->test(Access::class)->assertSet('joining', $this->admin->id);
        $page->call('joinName')->assertHasErrors('name');
        $page->set('name', $this->head->id)->call('joinName')->assertHasNoErrors()->assertSet('joining', null);
        $this->assertSame($this->head->id, $this->admin->refresh()->person_id);

        $other = $this->user(Role::Member);
        $page->call('startJoining', $other->id)->set('name', $this->head->id)->call('joinName')->assertHasErrors('name');
        $this->child->update(['living_status' => LivingStatus::Late]);
        $page->set('name', $this->child->id)->call('joinName')->assertHasErrors('name');
        $this->child->update(['living_status' => LivingStatus::Unknown]);
        Invitation::issue($this->child, $this->admin, null);
        $page->call('joinName')->assertHasNoErrors();
        $this->assertSame($this->child->id, $other->refresh()->person_id);
        $this->assertSame(0, Invitation::count());

        $page->call('removeName', $other->id);
        $this->assertNull($other->refresh()->person_id);

        $waiting = $this->user(Role::Member);
        $waiting->forceFill(['approved_at' => null])->save();
        $page->call('startJoining', $waiting->id)->set('name', $this->child->id)->call('joinName')->assertNotFound();
        $this->assertNull($waiting->refresh()->person_id);
    }

    public function test_accounts_are_filtered_sorted_and_edited_in_a_table(): void
    {
        foreach (range(1, 24) as $i) {
            User::factory()->create(['name' => sprintf('Example %02d', $i), 'email' => "example$i@example.com"])->forceFill(['approved_at' => now()])->save();
        }
        $asks = User::factory()->unverified()->create(['name' => 'Zz Asks', 'email' => 'asks@example.com']);
        $asks->forceFill(['approved_at' => null])->save();
        $claim = Claim::create(['user_id' => $asks->id, 'full_name' => 'Asks Bala', 'parents' => 'Bala and Kande']);
        $page = Livewire::test(Access::class)->assertSee('Example 01')->assertDontSee('Zz Asks')->assertSee('Waiting to be let in: 1');
        $page->call('gotoPage', 2)->assertSee('Zz Asks')->set('look', 'table')->assertSeeHtml('<table')->assertSee('Open their request');
        $page->set('many', 10)->assertSee('Example 01')->assertDontSee('Example 20');
        $page->call('sortBy', 'name')->assertSee('Zz Asks')->call('sortBy', 'password')->assertOk();
        $page->set('duty', 'admin')->assertDontSee('Example 01')->assertSee($this->admin->email)->set('duty', '');

        // Someone who asks to join comes in with a name, and only with a confirmed address.
        $page->call('setAccess', $asks->id, true)->assertStatus(422);
        $page = Livewire::test(Access::class)->set('look', 'table')->call('showWaiting')->assertSee('Zz Asks')->assertDontSee('Example 01');
        $page->call('startJoining', $asks->id)->assertSee('Bala and Kande')->set('name', $this->child->id)->call('joinName')->assertHasErrors('name');
        $asks->markEmailAsVerified();
        $page->call('joinName')->assertHasNoErrors()->assertSee('can come in now')->assertSee('No account fits this');
        $this->assertTrue($asks->refresh()->isMember());
        $this->assertSame($this->child->id, $asks->person_id);
        $this->assertSame('approved', $claim->refresh()->status);

        $page->set('show', 'nameless')->assertSee('Example 01')->assertDontSee('Zz Asks')->set('show', '')->set('search', 'asks@');
        $page->call('edit', $asks->id, 'name')->set('called', ' ')->call('rename')->assertHasErrors('called')->set('called', 'Asks')->call('rename')->assertHasNoErrors();
        $this->assertSame('Asks', $asks->refresh()->name);
        $page->call('setRole', $asks->id, 'custodian')->assertSee('No house yet')->call('edit', $asks->id, 'houses')->set('head.'.$asks->id, $this->head->id)->call('addHouse', $asks->id)->assertDontSee('No house yet');
        $page->call('setAccess', $asks->id, false)->set('search', '')->set('show', 'off')->assertSee('asks@example.com');
        $this->assertSame('table', Livewire::test(Access::class)->get('look'));
    }

    public function test_a_damaged_backup_changes_nothing(): void
    {
        $path = Backup::path(Backup::make('manual'));
        $zip = new ZipArchive;
        $zip->open($path);
        $lines = explode("\n", $zip->getFromName('tables/people.jsonl'));
        $zip->addFromString('tables/people.jsonl', $lines[0]."\n");
        $zip->close();
        try {
            Backup::restore($path);
            $this->fail('It was accepted.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Nothing was changed', $e->getMessage());
        }
        $this->assertSame(2, Person::count());
        $this->assertSame(1, User::count());
    }

    public function test_automatic_backups_come_when_due_and_old_ones_go(): void
    {
        app(Settings::class)->put(['family.backups.every' => 'day', 'family.backups.keep' => 2]);
        Backup::make('manual');
        foreach ([1, 2, 3, 4] as $day) {
            $this->travel(1)->days();
            $this->assertTrue(Backup::whenDue());
            $this->assertFalse(Backup::whenDue());
        }
        $this->assertSame(['auto' => 2, 'manual' => 1], collect(Backup::all())->countBy('why')->all());
        app(Settings::class)->put(['family.backups.every' => 'never']);
        $this->travel(9)->days();
        $this->assertFalse(Backup::whenDue());
    }

    public function test_a_list_is_checked_copied_and_imported(): void
    {
        $file = UploadedFile::fake()->createWithContent('list.csv', File::get(database_path('demo/family.csv')));
        Person::query()->delete();
        Livewire::test(FamilyList::class)->set('file', $file)->call('check')->assertSee('The file is right')->call('import')->assertSee('Done');
        $this->assertGreaterThan(50, Person::count());
        $this->assertCount(1, Backup::all());
        Livewire::test(FamilyList::class)->set('file', UploadedFile::fake()->createWithContent('list.csv', "a,b\n1,2\n"))->call('check')->assertDontSee('The file is right');
    }

    public function test_a_form_with_a_file_shows_how_much_is_sent_and_keeps_its_button_on(): void
    {
        foreach (['admin.list' => 'check', 'admin.men-and-women' => 'check', 'admin.questions' => 'check', 'admin.history' => 'bringIn', 'admin.credits' => 'bringIn'] as $route => $action) {
            $page = $this->get(route($route))->assertOk()->assertSee('role="progressbar"', false)->getContent();
            // Without a target, Livewire switches the button off for as long as the file is being sent.
            $this->assertMatchesRegularExpression('/<form wire:submit="'.$action.'" x-data="upload\(\'file\'\)".*?<button wire:loading.attr="disabled" wire:target="'.$action.'"/s', $page, $route);
        }
    }

    public function test_a_list_marks_men_and_women_without_overwriting_and_can_be_taken_back(): void
    {
        $make = fn (int $no, string $name, ?string $sex = null) => Person::create(['record_no' => $no, 'name' => $name, 'sex' => $sex, 'position' => $no]);
        [$talle, $ladi, $wrong, $byHand, $renamed, $wife, $child] = [$make(11, "Talle Sa'ad"), $make(12, 'Ladi'), $make(13, 'Garba', 'f'), $make(14, 'Delu', 'm'), $make(15, 'Asabe'), $make(16, 'Hansatu'), $make(17, 'Yaro')];
        $byHand->update(['sex' => 'f']);
        Marriage::between($this->head, $wife, ['confidence' => 'likely']);
        $link = ParentLink::create(['child_id' => $child->id, 'parent_id' => $wrong->id, 'role' => 'mother', 'confidence' => 'likely']);
        $file = fn (string $rows) => UploadedFile::fake()->createWithContent('list.csv', "record_no,name,sex,sex_was\n".$rows);
        $rows = "11,Talle Sa’ad,m,\n12,Ladi,f,\n13,Garba,m,f\n14,Delu,m,f\n15,Another Name,f,\n16,Hansatu,m,\n17,Yaro,m,\n1,Musa,m,\n2,Bala,f,\n999,Nobody,m,\n";

        $page = Livewire::test(MenAndWomen::class)->set('file', $file($rows))->call('check')->assertSet('result.men', 2)->assertSet('result.women', 1)->assertSet('result.same', 1);
        $this->assertSame([13], array_keys($page->get('result.correct')));
        $this->assertSame([14, 15, 16, 2, 999], array_column($page->get('result.left'), 'no'));
        $this->assertNull($talle->fresh()->sex);

        $page->call('apply')->assertSee('Done: 4 people marked.')->assertSee('Take it back');
        $this->assertCount(1, Backup::all());
        $sexes = fn () => Person::orderBy('record_no')->pluck('sex', 'record_no')->all();
        $this->assertSame([1 => 'm', 2 => 'm', 11 => 'm', 12 => 'f', 13 => 'm', 14 => 'f', 15 => null, 16 => null, 17 => 'm'], $sexes());
        $this->assertSame('father', $link->fresh()->role);

        // What is changed by hand afterwards stays, also when the list is taken back.
        $talle->fresh()->update(['sex' => 'f']);
        $talle->fresh()->update(['sex' => 'm']);
        $key = $page->viewData('used')->keys()->first();
        $page->call('takeBack', $key)->assertSee('Taken back for 3 people.')->assertDontSee('Take it back');
        $this->assertSame([1 => 'm', 2 => 'm', 11 => 'm', 12 => null, 13 => 'f', 14 => 'f', 15 => null, 16 => null, 17 => null], $sexes());
        $this->assertSame('mother', $link->fresh()->role);
        $page->call('takeBack', $key)->assertSee('Taken back for 0 people.');

        // The same list can be used again.
        $page->set('file', $file($rows))->call('apply')->assertSee('Done: 3 people marked.');
        $this->assertSame(['m', 'f', 'm'], [$wrong->fresh()->sex, $ladi->fresh()->sex, $child->fresh()->sex]);
        $page->call('takeBack', 'Something else')->assertNotFound();
        Livewire::test(MenAndWomen::class)->set('file', $file("11,Talle,x,\n12,Ladi,f,\n12,Ladi,f,\n"))->call('check')->assertSee('Please correct these first')->assertSee('Line 2')->assertSee('Line 4')->assertDontSee('Mark them');
    }

    public function test_someone_added_by_mistake_is_removed_and_put_back(): void
    {
        $person = Person::create(['record_no' => 100001, 'name' => 'Extra Sani', 'sex' => 'm', 'position' => 3]);
        $twin = Person::create(['record_no' => 4, 'name' => 'Sani', 'position' => 4, 'possible_duplicate_of_id' => $person->id]);
        ParentLink::create(['child_id' => $person->id, 'parent_id' => $this->head->id, 'role' => 'father', 'confidence' => 'confirmed']);
        $person->names()->create(['kind' => 'nickname', 'name' => 'Dogo']);
        $person->refreshSearchText();
        $source = Source::create(['title' => 'Example']);
        $person->citations()->create(['source_id' => $source->id, 'about' => 'record']);
        $old = ChangeRequest::create(['person_id' => $person->id, 'kind' => 'sex', 'details' => ['sex' => 'm'], 'status' => 'approved', 'decided_by_id' => $this->admin->id]);
        $about = ChangeRequest::create(['person_id' => $this->head->id, 'kind' => 'unlink', 'details' => ['person_id' => $person->id], 'status' => 'approved']);
        $before = Person::find($person->id)->getAttributes();

        $this->actingAs($this->user(Role::Custodian));
        Livewire::test(ShowPerson::class, ['person' => $person])->assertDontSee('Remove this person')->call('remove')->assertForbidden();
        $this->actingAs($this->admin);

        $this->get(route('people.show', $person))->assertOk();
        Livewire::test(ShowPerson::class, ['person' => $person])->assertSee('Remove this person')->call('remove')->assertRedirect(route('admin.removed'));
        $this->assertNull(Person::find($person->id));
        $this->assertSame([0, 0, 0], [ParentLink::count(), Citation::count(), ChangeRequest::where('person_id', $person->id)->count()]);
        $this->assertNull($twin->fresh()->possible_duplicate_of_id);
        $this->assertSame('Remove the link to Extra Sani', $about->fresh()->summary());
        $this->get(route('people.show', $person))->assertNotFound();

        // The number is not given to anyone else in the meantime.
        ChangeRequest::create(['person_id' => $this->child->id, 'kind' => 'child', 'details' => ['name' => 'New One'], 'status' => 'waiting'])->approve($this->admin);
        $this->assertSame(100002, Person::where('name', 'New One')->sole()->record_no);

        $row = Removal::removed()->sole()->id;
        Livewire::test(Removed::class)->assertSee('Extra Sani')->call('putBack', $row)->assertSee('Extra Sani is in the record again.')->assertSee('Nobody has been removed');
        $after = Person::find($person->id);
        $keep = fn (array $values) => array_diff_key($values, ['created_at' => 1, 'updated_at' => 1]);
        $this->assertEquals($keep($before), $keep($after->getAttributes()));
        $this->assertSame([$this->head->id], $after->parents->pluck('id')->all());
        $this->assertSame(['Dogo'], $after->names->pluck('name')->all());
        $this->assertSame(1, $after->citations()->count());
        $this->assertEquals($old->fresh()->details, ['sex' => 'm']);
        $this->assertSame($person->id, $twin->fresh()->possible_duplicate_of_id);
        Livewire::test(Removed::class)->call('putBack', $row)->assertNotFound();

        // It works a second time, also when the parent has gone since.
        Removal::remove($after);
        ParentLink::where('parent_id', $this->head->id)->delete();
        Person::whereKey($this->head->id)->delete();
        $this->assertSame([], Removal::putBack(Removal::removed()->sole()->id)->parents->all());
    }

    public function test_someone_with_children_a_marriage_or_an_account_is_not_removed(): void
    {
        $person = fn (int $no) => Person::create(['record_no' => $no, 'name' => "Person $no", 'position' => $no]);
        [$parent, $wife, $member, $asked, $waiting, $free] = array_map($person, range(20, 25));
        ParentLink::create(['child_id' => $this->child->id, 'parent_id' => $parent->id, 'confidence' => 'likely']);
        Marriage::between($this->head, $wife, ['confidence' => 'likely']);
        $this->user(Role::Member)->forceFill(['person_id' => $member->id])->save();
        Claim::create(['user_id' => $this->user(Role::Member)->id, 'full_name' => 'A', 'parents' => 'B', 'person_id' => $asked->id]);
        ChangeRequest::create(['person_id' => $this->head->id, 'kind' => 'child', 'details' => ['people' => [['name' => 'X'], ['person_id' => $waiting->id]]], 'status' => 'waiting']);

        foreach ([$parent, $wife, $member, $asked, $waiting] as $one) {
            Livewire::test(ShowPerson::class, ['person' => $one])->assertSee('Why can this person not be removed?')->assertDontSee('Remove this person')->call('remove')->assertHasErrors('removal');
            $this->assertCount(1, Removal::hindrances($one));
            $this->assertNotNull($one->fresh());
        }
        $this->assertSame([], Removal::hindrances($free));
    }

    public function test_the_front_page_is_edited_and_translated(): void
    {
        $sent = [];
        $answer = ['id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-6', 'content' => [['type' => 'text', 'text' => '{"t0":"Barka"}']],
            'stop_reason' => 'end_turn', 'stop_sequence' => null, 'usage' => ['input_tokens' => 1, 'output_tokens' => 1]];
        $stack = HandlerStack::create(new MockHandler([new Response(200, ['Content-Type' => 'application/json'], json_encode($answer))]));
        $stack->push(function ($next) use (&$sent) {
            return function ($request, $options) use ($next, &$sent) {
                $sent[] = (string) $request->getBody();

                return $next($request, $options);
            };
        });
        $this->app->instance('assistant.client', new Client(apiKey: 'k', requestOptions: ['transporter' => new Guzzle(['handler' => $stack]), 'maxRetries' => 0]));
        config(['family.ai.key' => 'k']);

        Livewire::test(FrontPageEditor::class)->set('texts.title.en', 'Welcome')->set('lang', 'ha')->call('translate')
            ->assertSet('problem', '')->assertSet('texts.title.ha', 'Barka')
            ->call('addStep')->call('save')->assertSee('at least an English version')
            ->set('story.0.title.en', 'Start')->set('story.0.text.en', 'Long ago')->call('save')->assertSee('Saved.')->assertDispatched('told', text: 'Saved.', good: true);
        $this->assertStringContainsString('Welcome', $sent[0]);
        $this->assertStringNotContainsString('Musa', $sent[0]);
        $this->get('/')->assertSee('Welcome')->assertSee('Long ago');
        $this->withCookie('locale', 'ha')->actingAs($this->admin->forceFill(['locale' => 'ha']))->get('/')->assertSee('Barka');
    }

    public function test_a_key_is_only_kept_when_it_works(): void
    {
        $mock = new MockHandler([
            new Response(401, ['Content-Type' => 'application/json'], '{"type":"error","error":{"type":"authentication_error","message":"no"}}'),
            new Response(200, ['Content-Type' => 'application/json'], '{"type":"model","id":"claude-opus-5-6","display_name":"Claude Opus 5.6","created_at":"2026-01-01T00:00:00Z"}'),
        ]);
        $this->app->instance('assistant.client', new Client(apiKey: 'k', requestOptions: ['transporter' => new Guzzle(['handler' => HandlerStack::create($mock)]), 'maxRetries' => 0]));
        Livewire::test(Ai::class)->set('provider', 'anthropic')->set('key', 'sk-ant-wrong')->call('save')->assertSee('did not accept');
        $this->assertDatabaseCount('settings', 0);
        Livewire::test(Ai::class)->set('provider', 'anthropic')->set('key', 'sk-ant-example-wxyz')->call('save')->assertSee('wxyz')->assertDontSee('sk-ant-example');
        $this->assertStringNotContainsString('sk-ant', DB::table('settings')->pluck('value')->implode(' '));
    }

    public function test_any_ai_service_is_connected_and_its_key_stays_with_it(): void
    {
        $says = fn (string $text) => ['choices' => [['finish_reason' => 'stop', 'message' => ['role' => 'assistant', 'content' => $text]]]];
        Http::fake([
            'openrouter.ai/*' => Http::sequence()->push(['error' => ['code' => 402, 'message' => 'Buy more']], 402)->push(['error' => ['code' => 401, 'message' => 'no']])
                ->push(['data' => [['id' => 'example/small'], ['id' => 'models/example-large']]])->push($says('OK'))
                ->push(['error' => ['message' => 'no schemas here']], 400)->push($says("Here it is:\n```json\n{\"t0\":\"Barka\"}\n```")),
            'ai.example.com/*' => Http::sequence()->push([['error' => ['message' => 'Unknown model for or-example-wxyz']]], 400)->push($says('OK')),
        ]);
        $page = Livewire::test(Ai::class)->assertSet('provider', 'openrouter')->assertSet('model', 'openrouter/auto');
        $page->call('save')->assertHasErrors('key');
        $page->set('key', 'or-example-wxyz')->call('save')->assertSee('no credit left')->assertSee('Buy more');
        $page->call('save')->assertSee('did not accept');
        $this->assertDatabaseCount('settings', 0);
        $page->call('findModels')->assertSet('models', ['example-large', 'example/small']);
        $page->call('save')->assertSee('wxyz')->assertDontSee('or-example')->assertSet('key', '');
        $this->assertStringNotContainsString('or-example', DB::table('settings')->pluck('value')->implode(' '));
        $this->assertDatabaseMissing('settings', ['key' => 'family.ai.key']);

        $this->assertSame(['t0' => 'Barka'], Assistant::translate(['t0' => 'Welcome'], 'en', 'ha'));
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer or-example-wxyz') && str_contains($request->body(), 'Welcome') && ! isset($request['response_format']));

        // The saved key goes nowhere else, neither to another service nor to another address.
        $page->set('provider', 'openai')->call('save')->assertHasErrors('key')->call('findModels')->assertHasErrors('key');
        $page->set('provider', 'other')->set('model', 'example')->set('key', 'other-example-1234')->set('url', 'http://ai.example.com/v1')->call('save')->assertHasErrors('url');
        $page->set('url', 'https://ai.example.com/v1/')->call('save')->assertSee('Unknown model')->call('save')->assertHasNoErrors()->assertSee('1234');
        $page->set('url', 'https://elsewhere.example.com/v1')->call('save')->assertHasErrors('key');
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'openai.com') || str_contains($request->url(), 'elsewhere'));

        $page->call('forget')->assertSee('Not connected');
        $this->assertFalse(Assistant::ready());
    }

    /** A release as GitHub publishes it, very small. */
    private function release(string $version = 'v2099.1.1.900', ?string $sum = null, array $extra = []): void
    {
        $zip = new ZipArchive;
        $zip->open($this->folder.'/release.zip', ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($extra + ['app/a.php' => 'new', 'bootstrap/app.php' => 'new', 'config/a.php' => 'new', 'database/migrations/a.php' => 'new', 'lang/a' => 'new', 'public/build/manifest.json' => 'new',
            'public/build/new.css' => 'new', 'public/index.php' => 'new', 'resources/a' => 'new', 'routes/a' => 'new', 'vendor/autoload.php' => 'new', 'artisan' => 'new', 'version.json' => json_encode(['version' => $version])] as $name => $text) {
            $zip->addFromString($name, $text);
        }
        $zip->close();
        $about = ['version' => 'v2099.1.1.900', 'build' => 900, 'date' => '2099-01-01', 'php' => '8.3.0', 'changes' => ['Something new'], 'sha256' => $sum ?? hash_file('sha256', $this->folder.'/release.zip')];
        Http::swap(new Factory);
        Http::fake([
            '*/releases/latest/download/version.json' => Http::response($about),
            '*/releases/download/v2099.1.1.900/site.zip' => Http::response(File::get($this->folder.'/release.zip')),
        ]);
    }

    public function test_a_new_version_is_found_fetched_and_checked(): void
    {
        $this->release();
        Livewire::test(UpdateSite::class)->call('check')->assertSee('v2099.1.1.900')->assertSee('Something new');
        $this->assertSame('v2099.1.1.900', Updates::fetch());
        $this->assertFileExists(Updates::folder().'/ready/app/a.php');

        foreach ([fn () => $this->release(sum: str_repeat('a', 64)), fn () => $this->release('v1.0'), fn () => $this->release(extra: ['../outside.php' => 'x'])] as $bad) {
            $bad();
            Livewire::test(UpdateSite::class)->call('fetch')->assertReturned(false)->assertSee('Nothing was changed');
            $this->assertDirectoryDoesNotExist(Updates::folder().'/ready');
        }
        $this->assertFileDoesNotExist(Updates::folder().'/outside.php');

        Http::swap(new Factory);
        Http::fake(['*' => Http::response('', 404)]);
        Cache::forget('updates.latest');
        Livewire::test(UpdateSite::class)->call('check')->assertSee('no finished version');
    }

    public function test_the_new_version_only_finishes_with_the_token_of_this_update(): void
    {
        File::put(Updates::folder().'/state.json', json_encode(['result' => 'started', 'version' => 'v1', 'token' => hash('sha256', 'right')]));
        auth()->logout();
        $this->post('/up/update')->assertForbidden();
        $this->post('/up/update', [], ['X-Update-Token' => 'wrong'])->assertForbidden();
        $this->assertSame('development', $this->post('/up/update', [], ['X-Update-Token' => 'right'])->assertOk()->getContent());
        File::put(Updates::folder().'/state.json', json_encode(['result' => 'done', 'token' => null]));
        $this->post('/up/update', [], ['X-Update-Token' => 'right'])->assertForbidden();
        $this->post('/up/update', [], ['X-Update-Token' => ''])->assertForbidden();
    }

    public function test_a_version_that_does_not_start_is_undone(): void
    {
        $this->release();
        Updates::fetch();
        $site = $this->folder.'/site';
        foreach (['app/a.php', 'app/old.php', 'bootstrap/app.php', 'config/a.php', 'database/migrations/a.php', 'public/build/manifest.json', 'public/build/old.css', 'public/index.php', 'vendor/autoload.php', '.env'] as $file) {
            File::ensureDirectoryExists(dirname("$site/$file"));
            File::put("$site/$file", 'old');
        }
        File::put(Updates::folder().'/state.json', '{"version":"v2099.1.1.900","result":"started"}');

        // Nothing answers on this address.
        $swap = new Swap($site, "$site/public", Updates::folder().'/ready', Updates::folder().'/previous', $this->folder, Updates::folder().'/state.json');
        $this->assertFalse($swap->run('http://127.0.0.1:9/up/update', 'token', 'v2099.1.1.900'));
        foreach (['app/a.php', 'app/old.php', 'bootstrap/app.php', 'public/build/manifest.json', 'public/build/old.css', 'public/index.php', 'vendor/autoload.php', '.env'] as $file) {
            $this->assertSame('old', File::get("$site/$file"), $file);
        }
        $this->assertFileDoesNotExist("$site/artisan");
        $this->assertSame('undone', Updates::last()['result']);
        $this->get('/admin/updates')->assertSee('could not be installed');
    }
}
