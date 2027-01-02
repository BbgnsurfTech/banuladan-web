<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\AcceptInvitation;
use App\Livewire\Admin\Access;
use App\Livewire\ChooseName;
use App\Livewire\Join;
use App\Livewire\MyPage;
use App\Livewire\People;
use App\Livewire\PersonPicker;
use App\Livewire\Requests;
use App\Livewire\ShowPerson;
use App\Livewire\SuggestChange;
use App\Livewire\Waiting;
use App\Models\Change;
use App\Models\ChangeRequest;
use App\Models\Claim;
use App\Models\Custodian;
use App\Models\Invitation;
use App\Models\Marriage;
use App\Models\ParentLink;
use App\Models\Person;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\FamilyMail;
use App\Support\HowTo;
use App\Support\Pictures;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private Person $head;

    private Person $child;

    private Person $grandchild;

    private Person $outsider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->head = $this->person(1, 'Musa', 'm');
        $this->child = $this->person(2, 'Bala', 'm', $this->head);
        $this->grandchild = $this->person(3, 'Kande', 'f', $this->child);
        $this->outsider = $this->person(4, 'Zuwa', 'm');
    }

    private function person(int $no, string $name, ?string $sex, ?Person $parent = null): Person
    {
        $person = Person::create(['record_no' => $no, 'name' => $name, 'sex' => $sex, 'position' => $no]);
        if ($parent) {
            ParentLink::create(['child_id' => $person->id, 'parent_id' => $parent->id, 'role' => 'father']);
        }

        return $person;
    }

    private function user(Role $role = Role::Member, ?Person $person = null, ?Person $house = null): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'person_id' => $person?->id])->save();
        if ($house) {
            Custodian::create(['user_id' => $user->id, 'head_person_id' => $house->id]);
        }

        return $user->fresh();
    }

    public function test_an_invitation_opens_one_account_once(): void
    {
        $custodian = $this->user(Role::Custodian, null, $this->head);
        $this->actingAs($custodian);
        Livewire::test(ShowPerson::class, ['person' => $this->outsider])->call('invite')->assertForbidden();
        $link = Livewire::test(ShowPerson::class, ['person' => $this->grandchild])->set('email', 'Kande@example.com')->call('invite')->assertHasNoErrors()->get('link');
        Notification::assertSentOnDemand(FamilyMail::class);
        $token = basename($link);
        $this->assertDatabaseMissing('invitations', ['token' => $token]);
        auth()->logout();

        $this->get($link)->assertOk()->assertSee('Kande');
        $page = Livewire::test(AcceptInvitation::class, ['token' => $token])->assertSet('email', 'kande@example.com')
            ->set('password', 'a long secret')->set('password_confirmation', 'a long secret')->call('accept')->assertHasErrors(['adult', 'employment']);
        $page->set('adult', true)->set('employment', 'student')->call('accept')->assertRedirect('/me');
        $user = User::where('email', 'kande@example.com')->first();
        $this->assertTrue($user->isMember());
        $this->assertSame([$this->grandchild->id, Role::Member], [$user->person_id, $user->fresh()->role]);
        auth()->logout();
        $this->get($link)->assertOk()->assertDontSee('Kande')->assertSee('no longer works');
        Livewire::test(AcceptInvitation::class, ['token' => $token])->set('email', 'x@example.com')->set('password', 'a long secret')->set('password_confirmation', 'a long secret')->set('adult', true)->set('employment', 'own')->call('accept')->assertNoRedirect();
        $this->assertGuest();
    }

    public function test_an_old_invitation_does_not_work(): void
    {
        $token = basename(Invitation::issue($this->child, null));
        $second = basename(Invitation::issue($this->child, null));
        $this->assertNull(Invitation::open($token));
        $this->assertNotNull(Invitation::open($second));
        $this->travel(15)->days();
        $this->assertNull(Invitation::open($second));
    }

    public function test_someone_without_an_invitation_sees_no_names_until_a_custodian_agrees(): void
    {
        $custodian = $this->user(Role::Custodian, null, $this->head);
        $stranger = $this->user(Role::Custodian, null, $this->outsider);
        Livewire::test(Join::class)->set(['full_name' => 'Kande Bala', 'parents' => 'Bala, Ladi', 'email' => 'new@example.com', 'password' => 'a long secret', 'password_confirmation' => 'a long secret', 'adult' => true, 'employment' => 'looking'])
            ->assertSet('country.phone', 'NG')->set('phone', '0800 000')->call('send')->assertHasErrors('phone')->assertDispatched('told', good: false)->assertSee('not a valid phone number for Nigeria')
            ->set('phone', '07400 123456')->set('country.phone', 'GB')->call('send')->assertHasNoErrors()->assertRedirect('/waiting');
        $user = User::where('email', 'new@example.com')->first();
        $this->assertSame('+44 7400 123456', $user->claim->phone);
        Notification::assertSentTo($user, VerifyEmail::class);
        Notification::assertSentTo($custodian, FamilyMail::class);

        $this->actingAs($user);
        foreach (['/people', '/people/1', '/tree', '/related', '/me', '/requests', '/access', '/people/1/suggest'] as $url) {
            $this->get($url)->assertRedirect('/waiting');
        }
        $this->get('/waiting')->assertOk()->assertDontSee('Musa');

        $claim = Claim::first();
        $this->actingAs($custodian);
        $this->get('/people')->assertSee('waiting: 1 }', false);
        $this->assertSame(0, $user->requestsWaiting());
        // Corrections count only for the houses someone looks after.
        $change = ChangeRequest::create(['person_id' => $this->grandchild->id, 'user_id' => $custodian->id, 'kind' => 'note', 'details' => [], 'note' => 'x']);
        $this->assertSame([2, 1], [$custodian->requestsWaiting(), $stranger->requestsWaiting()]);
        $change->delete();
        $page = Livewire::test(Requests::class)->assertSee('Kande Bala')->call('admit', $claim->id)->assertHasErrors('claim-'.$claim->id);
        $page->set('record.'.$claim->id, $this->grandchild->id)->call('admit', $claim->id)->assertSee('not confirmed yet');
        $this->assertFalse($user->fresh()->isMember());
        $page->set('email', 'confirmed')->assertDontSee('Kande Bala')->assertSee('No request fits this')->set('email', 'unconfirmed')->assertSee('Kande Bala');

        $verify = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->actingAs($user->fresh())->get($verify)->assertRedirect();

        // The choice is remembered, but a link to one request shows it.
        $this->actingAs($custodian)->get('/requests')->assertDontSee('Kande Bala');
        $this->get('/requests?all=1')->assertSee('Kande Bala');
        Livewire::test(Requests::class)->set('email', 'confirmed')->assertSee('Kande Bala')->set('email', '');

        $this->actingAs($stranger);
        Livewire::test(Requests::class)->set('record.'.$claim->id, $this->grandchild->id)->call('admit', $claim->id)->assertHasErrors('claim-'.$claim->id);
        $this->actingAs($custodian);
        Livewire::test(Requests::class)->set('record.'.$claim->id, $this->grandchild->id)->call('admit', $claim->id)->assertHasNoErrors()->assertDispatched('requests-counted', count: 0)->assertDispatched('told', text: 'Kande can come in now.', good: true);
        $this->assertSame($this->grandchild->id, $user->fresh()->person_id);
        $this->actingAs($user->fresh())->get('/people')->assertOk()->assertSee('Musa');
    }

    private function asking(string $name, bool $confirmed = true): User
    {
        $user = User::factory()->create(['email_verified_at' => $confirmed ? now() : null]);
        $user->forceFill(['approved_at' => null])->save();
        Claim::create(['user_id' => $user->id, 'full_name' => $name, 'parents' => 'x']);

        return $user->fresh();
    }

    public function test_someone_who_waits_can_choose_their_name_when_the_family_allows_it(): void
    {
        $custodian = $this->user(Role::Custodian, null, $this->head);
        $user = $this->asking('Kande Bala Musa');
        $this->actingAs($user);
        $this->get('/waiting')->assertOk()->assertDontSee('Look for your name');
        Livewire::test(ChooseName::class)->assertForbidden();

        config(['family.choosing' => true]);
        $this->outsider->update(['name_hidden' => true]);
        $this->actingAs($this->asking('Other', false))->get('/waiting')->assertDontSee('Bala')->assertSee('After that you can look for your name');
        Livewire::test(ChooseName::class)->assertForbidden();
        $this->actingAs($user)->get('/waiting')->assertSee('Look for your name');

        $page = Livewire::test(ChooseName::class)->assertSee('Bala')
            ->set('search', 'Zuwa')->assertDontSee('Zuwa</span>', false)->call('choose', $this->outsider->id)->assertNotFound();
        $page = Livewire::test(ChooseName::class)->set('search', 'Kandee Bala Moosa')->assertSee('These names are close')->assertSee('Kande')
            ->call('choose', $this->grandchild->id)->call('save')->assertHasErrors('link')->set('link', 'me')->call('save')->assertHasNoErrors()->assertSee('You said that this is you');
        $claim = $user->claim()->first();
        $this->assertSame($this->grandchild->id, $claim->person_id);
        $this->assertFalse($user->fresh()->isMember());

        // A changed mind is noticed before anyone says yes.
        $old = $claim->choice();
        $page->call('change')->call('open', $this->child->id)->assertSee('Kande')->call('choose', $this->child->id)->set('link', 'parent')
            ->set('missing.me', ['name' => 'kande', 'sex' => 'f'])->call('save')->assertHasErrors('missing.me.name')
            ->call('keep')->call('change')->call('choose', $this->child->id)->set('link', 'grandparent')
            ->set('missing.parent', ['name' => 'Ladi', 'sex' => 'f'])->set('missing.me', ['name' => 'Binta', 'sex' => 'f'])->call('save')->assertHasNoErrors()->assertSee('Binta');

        $this->actingAs($this->user(Role::Custodian, null, $this->outsider));
        Livewire::test(Requests::class)->call('admitChosen', $claim->id, $claim->fresh()->choice())->assertHasErrors('claim-'.$claim->id);
        $this->actingAs($custodian);
        Livewire::test(Requests::class)->set('email', 'chosen')->assertSee('not in the record yet')->assertSee('Kande')
            ->call('admitChosen', $claim->id, $old)->assertHasErrors('claim-'.$claim->id)
            ->call('admitChosen', $claim->id, $claim->fresh()->choice())->assertHasNoErrors()->assertDispatched('told', text: 'Binta can come in now.', good: true);
        $binta = $user->fresh()->person;
        $this->assertSame(['Binta', 'f', 'Ladi', 'Bala'], [$binta->name, $binta->sex, $binta->parents[0]->name, $binta->parents[0]->parents[0]->name]);
        $this->assertSame('mother', $binta->parents[0]->pivot->role);
        $this->assertSame(2, ChangeRequest::where('user_id', $user->id)->where('status', 'approved')->count());
        Notification::assertSentTo($user, FamilyMail::class);
    }

    public function test_an_administrator_tells_those_who_were_already_waiting(): void
    {
        $asked = $this->asking('Kande');
        $late = $this->asking('Other', false);
        $this->actingAs($this->user(Role::Admin));
        Livewire::test(Requests::class)->assertDontSee('Send them an email')->call('askToChoose')->assertForbidden();
        config(['family.choosing' => true]);
        Livewire::test(Requests::class)->assertSee('Send them an email')->call('askToChoose')->assertDispatched('told', text: 'Emails sent: 1.', good: true)->assertDontSee('Send them an email');
        Notification::assertSentTo($asked, FamilyMail::class);
        Notification::assertNotSentTo($late, FamilyMail::class);
    }

    public function test_a_refused_person_can_explain_and_ask_again(): void
    {
        $user = User::factory()->create(['approved_at' => null]);
        $claim = Claim::create(['user_id' => $user->id, 'full_name' => 'X', 'parents' => 'Y']);
        $this->actingAs($this->user(Role::Elder));
        Livewire::test(Requests::class)->call('refuse', $claim->id)->assertHasErrors()->set('answer.claim-'.$claim->id, 'Who is your grandfather?')->call('refuse', $claim->id)->assertHasNoErrors();
        $this->actingAs($user->fresh());
        Livewire::test(Waiting::class)->assertSee('Who is your grandfather?')->set('grandparents', 'Musa')->call('again')->assertSee('Waiting for a custodian');
        $this->assertSame('waiting', $claim->fresh()->status);
    }

    public function test_only_the_right_people_open_the_requests_and_access_pages(): void
    {
        $this->actingAs($this->user())->get('/requests')->assertForbidden();
        $this->actingAs($this->user(Role::Elder))->get('/requests')->assertOk();
        $this->actingAs($this->user(Role::Elder))->get('/admin/access')->assertForbidden();
        $admin = $this->user(Role::Admin);
        $member = $this->user();
        $this->actingAs($admin);
        Livewire::test(Access::class)->call('setRole', $member->id, 'custodian')->set('head.'.$member->id, $this->child->id)->call('addHouse', $member->id)->assertHasNoErrors();
        $this->assertTrue($member->fresh()->caresFor($this->grandchild));
        $this->assertFalse($member->fresh()->caresFor($this->head));
        Livewire::test(Access::class)->call('setRole', $admin->id, 'member')->assertForbidden();
        Livewire::test(Access::class)->call('setAccess', $member->id, false);
        $this->assertFalse($member->fresh()->caresFor($this->grandchild));
        $this->actingAs($member->fresh())->get('/people')->assertRedirect('/waiting');
        $this->get('/waiting')->assertSee('switched off');
    }

    public function test_every_picture_of_the_guide_belongs_to_a_step_and_exists_in_each_language(): void
    {
        config(['family.ai.service' => ['provider' => 'other', 'url' => 'https://ai.example.com/v1', 'key' => 'k', 'model' => 'm']]); // Some topics only show with an AI service.
        config(['family.fund' => true]);
        $steps = collect(HowTo::for($this->user(Role::Admin)))->flatMap(fn ($part) => $part['topics'])->map(fn ($topic) => count($topic['steps']));
        $pictures = fn (string $locale) => array_map('basename', glob(public_path("guide/$locale/*.webp")));
        $this->assertNotEmpty($pictures('en'));

        foreach (array_keys(config('family.locales')) as $locale) {
            $this->assertSame($pictures('en'), $pictures($locale));
        }
        foreach ($pictures('en') as $name) {
            $this->assertMatchesRegularExpression('/^[a-z-]+-\d\.webp$/', $name);
            $this->assertGreaterThanOrEqual((int) substr($name, -6, 1), $steps[substr($name, 0, -7)] ?? 0, $name);
        }
        $this->get('/how-to')->assertRedirect('/login');
        $this->actingAs($this->user(Role::Custodian, null, $this->child))->get('/how-to')->assertSee('guide/en/invite-2.webp')->assertDontSee('guide/en/backup-1.webp');
    }

    public function test_the_guide_shows_each_person_the_steps_for_their_task(): void
    {
        $this->get('/how-to')->assertRedirect('/login');
        $this->actingAs($this->user())->get('/how-to')->assertOk()->assertSee('For every member')->assertDontSee('For custodians and elders')->assertDontSee('For administrators');
        $this->actingAs($this->user(Role::Custodian, null, $this->child))->get('/how-to')->assertSee('For custodians and elders')->assertSee('<strong>Make an invitation</strong>', false)->assertDontSee('For administrators')->assertDontSee('{Requests}');
        $this->actingAs($this->user(Role::Admin))->get('/how-to')->assertSee('For custodians and elders')->assertSee('For administrators')->assertSee('id="custodian"', false);
    }

    public function test_a_member_decides_who_sees_each_detail(): void
    {
        $cousin = $this->person(5, 'Tanko', 'm', $this->person(6, 'Sani', 'm', $this->head));
        $me = $this->user(Role::Member, $this->grandchild);
        $close = $this->user(Role::Member, $cousin);
        $other = $this->user(Role::Member, $this->outsider);
        $admin = $this->user(Role::Admin);

        $this->actingAs($me);
        Livewire::test(MyPage::class)
            ->set('profile.phone', '0800 000 0000')->set('profile.town', 'Kano city')->set('profile.about', 'I like maps')
            ->set('visible.phone', 'close')->set('visible.town', 'members')->call('save')->assertHasNoErrors()
            ->set('profile.birth_date', now()->subYears(10)->format('Y-m-d'))->call('save')->assertHasErrors('profile.birth_date');

        $sees = fn (User $user) => $this->actingAs($user)->get('/people/3')->assertOk()->getContent();
        foreach ([[$me, 1, 1, 1], [$close, 1, 1, 0], [$other, 0, 1, 0], [$admin, 0, 1, 0]] as [$user, $phone, $town, $about]) {
            $page = $sees($user);
            $this->assertSame([$phone, $town, $about], [(int) str_contains($page, '+234 800 000 0000'), (int) str_contains($page, 'Kano city'), (int) str_contains($page, 'I like maps')]);
        }
        $this->assertStringNotContainsString('800 000', Change::all()->toJson());
    }

    public function test_a_hidden_name_is_only_seen_by_its_owner_and_custodians(): void
    {
        $me = $this->user(Role::Member, $this->grandchild);
        $other = $this->user(Role::Member, $this->outsider);
        $this->actingAs($me);
        Livewire::test(MyPage::class)->set('hidden', true)->call('save');

        $this->actingAs($other);
        foreach (['/people', '/people/2', '/people/3', '/tree?show=3', '/related?second='.$this->grandchild->id] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Kande');
        }
        $this->get('/people/3/suggest')->assertNotFound();
        Livewire::test(People::class)->set('search', 'Kande')->assertSee('No one by that name');
        Livewire::test(PersonPicker::class)->set('search', 'kan')->assertDontSee('Kande')->set('value', $this->grandchild->id)->assertDontSee('Kande');
        foreach ([$me, $this->user(Role::Custodian, null, $this->head), $this->user(Role::Admin)] as $user) {
            $this->actingAs($user->fresh())->get('/people/3')->assertSee('Kande');
            Livewire::test(People::class)->set('search', 'Kande')->assertSee('Kande');
        }
        $this->actingAs($this->user(Role::Custodian, null, $this->outsider));
        $this->get('/people/3')->assertDontSee('Kande');
    }

    public function test_deleting_an_account_removes_the_details_but_not_the_name(): void
    {
        $me = $this->user(Role::Member, $this->grandchild);
        Profile::create(['user_id' => $me->id, 'phone' => '0800']);
        $this->actingAs($me);
        Livewire::test(MyPage::class)->set('delete_password', 'wrong')->call('deleteAccount')->assertHasErrors('delete_password')
            ->set('delete_password', 'password')->call('deleteAccount')->assertRedirect('/');
        $this->assertGuest();
        $this->assertNull(User::find($me->id));
        $this->assertSame(0, Profile::count());
        $this->assertNotNull($this->grandchild->fresh());

        $admin = $this->user(Role::Admin);
        $this->actingAs($admin);
        Livewire::test(MyPage::class)->set('delete_password', 'password')->call('deleteAccount')->assertHasErrors('delete_password');
    }

    public function test_a_member_changes_their_password(): void
    {
        $this->actingAs($this->user())->from('/me/password')->put('/user/password', ['current_password' => 'no', 'password' => 'another secret', 'password_confirmation' => 'another secret'])->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->from('/me/password')->followingRedirects()->put('/user/password', ['current_password' => 'password', 'password' => 'another secret', 'password_confirmation' => 'another secret'])->assertSee('Your password was changed.');
    }

    public function test_my_page_lists_its_parts_and_opens_one_at_a_time(): void
    {
        $this->actingAs($this->user());
        $this->get('/me')->assertOk()->assertSeeInOrder(['My details', 'About me', 'Signing in and account', 'Passkeys', 'Messages to me'])->assertDontSee('name="current_password"', false);
        foreach (['picture', 'about', 'password', 'delete', 'weekly'] as $part) {
            $this->get('/me')->assertSee(route('me', $part));
            $this->get(route('me', $part))->assertOk();
        }
        // Passkeys have a page of their own, and a part that does not exist has none.
        $this->get('/me/passkeys')->assertNotFound();
        $this->get('/me/nothing')->assertNotFound();
    }

    private function line(array $one): array
    {
        return ['name' => $one['name'] ?? '', 'sex' => $one['sex'] ?? '', 'other' => $one['other'] ?? null, 'known' => isset($one['other'])];
    }

    private function suggest(Person $person, array $fields): ChangeRequest
    {
        $form = Livewire::test(SuggestChange::class, ['person' => $person])->set('kind', $fields['kind']);
        if (in_array($fields['kind'], ['child', 'spouse'], true)) {
            $fields = ['people' => array_map($this->line(...), $fields['people'] ?? [$fields])];
        }
        $form->set($fields)->call('send')->assertHasNoErrors()->assertSee('Your suggestion was sent');

        return ChangeRequest::latest('id')->first();
    }

    public function test_nothing_changes_until_a_custodian_of_the_house_agrees(): void
    {
        $custodian = $this->user(Role::Custodian, null, $this->head);
        $stranger = $this->user(Role::Custodian, null, $this->outsider);
        $member = $this->user();

        $this->actingAs($member);
        $change = $this->suggest($this->child, ['kind' => 'name', 'name' => 'Bala Musa']);
        Notification::assertSentTo($custodian, FamilyMail::class);
        Notification::assertNotSentTo($stranger, FamilyMail::class);
        $this->assertSame('Bala', $this->child->fresh()->name);

        $this->actingAs($stranger);
        Livewire::test(Requests::class)->assertDontSee('Bala Musa')->call('approve', $change->id)->assertNotFound();
        $this->actingAs($custodian);
        Livewire::test(Requests::class)->assertSee('Bala Musa')->call('approve', $change->id)->assertHasNoErrors()->assertDontSee('Bala Musa');
        $this->assertSame('Bala Musa', $this->child->fresh()->name);
        $log = Change::latest('id')->first();
        $this->assertSame([$custodian->id, 'Suggestion '.$change->id, ['name' => 'Bala']], [$log->user_id, $log->reason, $log->before]);
        Notification::assertSentTo($member, FamilyMail::class);
    }

    public function test_each_kind_of_correction_changes_the_record(): void
    {
        $this->actingAs($this->user(Role::Admin));
        $do = function (Person $person, array $fields) {
            $change = $this->suggest($person, $fields);

            return Livewire::test(Requests::class)->call('approve', $change->id);
        };

        $do($this->child, ['kind' => 'child', 'name' => 'Asabe', 'sex' => 'f'])->assertHasNoErrors();
        $new = Person::where('name', 'Asabe')->first();
        $this->assertSame([ChangeRequest::FIRST_NEW_RECORD, 'f', 'father'], [$new->record_no, $new->sex, $new->parents()->first()->pivot->role]);
        $do($this->child, ['kind' => 'parent', 'role' => 'mother', 'name' => 'Ladi'])->assertHasNoErrors();
        $this->assertSame(['f', 100002], array_values(Person::where('name', 'Ladi')->first()->only('sex', 'record_no')));
        $do($this->child, ['kind' => 'parent', 'role' => 'father', 'other' => $this->outsider->id])->assertHasErrors();
        $do($this->head, ['kind' => 'parent', 'role' => 'father', 'other' => $this->grandchild->id])->assertHasErrors();
        $this->assertSame(2, ParentLink::where('child_id', $this->child->id)->count());

        $do($this->grandchild, ['kind' => 'spouse', 'other' => $this->outsider->id])->assertHasNoErrors();
        $this->assertSame('confirmed', Marriage::first()->confidence->value);
        $do($this->grandchild, ['kind' => 'unlink', 'wrong' => $this->outsider->id])->assertHasNoErrors();
        $this->assertSame(0, Marriage::count());
        $do($this->grandchild, ['kind' => 'other_name', 'name' => 'Kandala'])->assertHasNoErrors();
        $this->assertTrue(Person::search('kandala')->exists());
        $do($this->outsider, ['kind' => 'late'])->assertHasNoErrors();
        $do($this->outsider, ['kind' => 'sex', 'sex' => 'f'])->assertHasNoErrors();
        $this->assertSame(['late', 'f'], [$this->outsider->fresh()->living_status->value, $this->outsider->fresh()->sex]);
        $do($this->outsider, ['kind' => 'other', 'note' => 'Two people are mixed up'])->assertHasNoErrors();

        Livewire::test(SuggestChange::class, ['person' => $this->child])->set('kind', 'child')->call('send')->assertHasErrors()->assertDontSee('Your suggestion was sent');
        Livewire::test(SuggestChange::class, ['person' => $this->child])->set(['kind' => 'other'])->call('send')->assertHasErrors('note');
    }

    public function test_several_missing_children_go_as_one_suggestion(): void
    {
        $custodian = $this->user(Role::Custodian, null, $this->head);
        $member = $this->user();
        $this->actingAs($member);

        // Plus adds a line, and what was written stays.
        $form = Livewire::test(SuggestChange::class, ['person' => $this->child])->set('kind', 'child')->assertSee('Child 1')->assertDontSee('Child 2');
        $first = array_key_first($form->get('people'));
        $form->set("people.$first.name", 'Asabe')->call('addLine')->call('addLine')->assertSee('Child 3')->assertSet("people.$first.name", 'Asabe');
        [, $second, $third] = array_keys($form->get('people'));
        $form->call('removeLine', $third)->assertDontSee('Child 3')
            // A line with only a sex is not finished. An empty one does not count.
            ->set("people.$second.sex", 'f')->call('send')->assertHasErrors("people.$second.name")
            ->set("people.$second.sex", '')->call('send')->assertHasNoErrors()->assertSee('Your suggestion was sent');
        $this->assertSame(['name' => 'Asabe'], ChangeRequest::sole()->details);
        ChangeRequest::sole()->delete();
        foreach (range(1, 30) as $ignored) {
            $form->call('addLine');
        }
        $this->assertCount(SuggestChange::LINES, $form->get('people'));

        $change = $this->suggest($this->child, ['kind' => 'child', 'people' => [['name' => 'Asabe', 'sex' => 'f'], ['name' => $this->grandchild->name], ['name' => 'Tanko', 'sex' => 'm'], ['other' => $this->outsider->id]]]);
        $this->assertSame(1, ChangeRequest::count());
        $this->assertSame(1, $custodian->requestsWaiting());

        // The custodian leaves out the one who is there already.
        $this->actingAs($custodian);
        $page = Livewire::test(Requests::class)->assertSeeInOrder(['Add these children (4)', 'Asabe', 'Much like a child already recorded', 'Tanko', 'already in the record'])
            ->assertSet('take', [$change->id => ['0', '1', '2', '3']]);
        $page->set("take.$change->id", [])->call('approve', $change->id)->assertHasErrors('change-'.$change->id);
        $this->assertSame('waiting', $change->fresh()->status);
        $page->set("take.$change->id", ['0', '2', '3'])->call('approve', $change->id)->assertHasNoErrors();
        $this->assertEqualsCanonicalizing([$this->grandchild->name, 'Asabe', 'Tanko', $this->outsider->name], $this->child->children()->pluck('name')->all());
        $this->assertSame(['approved', [1]], [$change->fresh()->status, $change->fresh()->details['left']]);

        $this->actingAs($member);
        Livewire::test(MyPage::class, ['part' => 'corrections'])->assertSee('Not added: '.$this->grandchild->name);
    }

    public function test_one_name_that_does_not_fit_keeps_all_of_them_out(): void
    {
        $this->actingAs($this->user(Role::Admin));
        $change = $this->suggest($this->child, ['kind' => 'child', 'people' => [['name' => 'Asabe'], ['other' => $this->head->id]]]);
        Livewire::test(Requests::class)->call('approve', $change->id)->assertHasErrors('change-'.$change->id)->assertSee($this->head->name.': ');
        $this->assertFalse(Person::where('name', 'Asabe')->exists());
        Livewire::test(Requests::class)->set("take.$change->id", ['0'])->call('approve', $change->id)->assertHasNoErrors();
        $this->assertTrue(Person::where('name', 'Asabe')->exists());
    }

    public function test_a_custodian_can_refuse_or_pass_to_an_elder(): void
    {
        $member = $this->user();
        $custodian = $this->user(Role::Custodian, null, $this->head);
        $this->actingAs($member);
        $first = $this->suggest($this->child, ['kind' => 'late']);
        $second = $this->suggest($this->child, ['kind' => 'name', 'name' => 'Balarabe']);

        $this->actingAs($custodian);
        Livewire::test(Requests::class)->set('answer.change-'.$first->id, 'Alhamdulillah, he is well')->call('decline', $first->id)->call('passOn', $second->id)->assertDontSee('Balarabe')
            ->call('approve', $second->id)->assertNotFound();
        $this->actingAs($this->user(Role::Elder));
        Livewire::test(Requests::class)->assertSee('Balarabe')->call('approve', $second->id);
        $this->assertSame(['refused', 'approved'], [$first->fresh()->status, $second->fresh()->status]);
        $this->actingAs($member)->get('/me/corrections')->assertSee('Alhamdulillah, he is well');
        $this->assertSame('unknown', $this->child->fresh()->living_status->value);
    }

    public function test_emails_are_written_in_the_language_of_the_reader(): void
    {
        $user = User::factory()->create(['locale' => 'ha-Arab']);
        app()->setLocale('ha-Arab');
        foreach ([new VerifyEmail, new FamilyMail(fn () => ['subject' => __('Your invitation'), 'lines' => [__('Your invitation')], 'button' => 'x', 'url' => 'https://example.test'])] as $mail) {
            $html = (string) $mail->toMail($user)->render();
            $this->assertStringContainsString('dir="rtl"', $html);
            $this->assertStringContainsString('https://', str_replace('http://', 'https://', $html));
        }
        $this->assertStringContainsString(__('Your invitation'), $html);
        $this->assertStringContainsString(e($user->name), $html);
        $this->assertStringContainsString('src="data:image/png', $html);
        $this->assertStringNotContainsString('Your invitation', $html);
    }

    public function test_an_email_carries_the_logo_and_the_words_of_the_custodian(): void
    {
        $user = User::factory()->create(['name' => 'Example <b>name']);
        (new ChannelManager(app()))->sendNow($user, new FamilyMail(fn () => ['subject' => 'About you', 'lines' => ['They wrote:'], 'quote' => 'Call <i>me', 'button' => 'Open', 'url' => 'https://example.test/?a=1&b=2']));
        $email = app('mailer')->getSymfonyTransport()->messages()->last()->getOriginalMessage();

        $this->assertStringContainsString('Call &lt;i&gt;me', $email->getHtmlBody());
        $this->assertStringContainsString('Example &lt;b&gt;name', $email->getHtmlBody());
        $this->assertStringContainsString('cid:', $email->getHtmlBody());
        $this->assertStringContainsString("Call <i>me\n", $email->getTextBody());
        $this->assertStringContainsString('https://example.test/?a=1&b=2', $email->getTextBody());
        $this->assertCount(1, $email->getAttachments());
    }

    public function test_a_picture_is_only_shown_to_those_the_member_chose(): void
    {
        $this->app->useStoragePath($folder = sys_get_temp_dir().'/family-test-'.bin2hex(random_bytes(6)));
        File::makeDirectory($folder.'/framework/views', 0755, true);
        Storage::fake('local');
        $owner = $this->user(person: $this->child);
        $close = $this->user(person: $this->grandchild);
        $far = $this->user(person: $this->outsider);
        $sees = function (User $viewer, bool $yes) use (&$url) {
            $this->app->forgetScopedInstances();
            $answer = $this->actingAs($viewer)->get($url);
            $yes ? $answer->assertOk()->assertHeader('Content-Type', 'image/jpeg') : $answer->assertNotFound();
            $page = $this->get(route('people.show', $this->child))->assertOk();
            $yes ? $page->assertSee($url, false) : $page->assertDontSee($url, false);
        };

        $page = Livewire::actingAs($owner)->test(MyPage::class);
        $page->set('picture', UploadedFile::fake()->image('me.png', 600, 900))->call('savePicture')->assertHasErrors('picture_for');
        $page->set('picture', UploadedFile::fake()->create('me.jpg', 10, 'text/html'))->set('picture_for', 'me')->call('savePicture')->assertHasErrors('picture');
        $page->set('picture', UploadedFile::fake()->image('me.png', 600, 900))->call('savePicture')->assertHasNoErrors();
        $first = $owner->profile()->value('picture');
        $this->assertSame([Pictures::SIZE, Pictures::SIZE], array_slice(getimagesize(Pictures::path($first)), 0, 2));
        $url = route('picture', $first);
        $sees($owner, true);
        $sees($close, false);

        Livewire::actingAs($owner)->test(MyPage::class)->set('picture_for', 'close')->call('savePicture')->assertHasNoErrors();
        $sees($close, true);
        $sees($far, false);

        Livewire::actingAs($owner)->test(MyPage::class)->set('picture_for', 'members')->call('savePicture');
        // Saving the rest of the page leaves the choice for the picture alone.
        Livewire::actingAs($owner)->test(MyPage::class)->set('profile.town', 'Example')->call('save')->assertHasNoErrors();
        $sees($far, true);
        $this->child->update(['name_hidden' => true]);
        $this->app->forgetScopedInstances();
        $this->actingAs($far)->get($url)->assertNotFound();
        $this->child->update(['name_hidden' => false]);
        $far->forceFill(['approved_at' => null])->save();
        $this->actingAs($far)->get($url)->assertRedirect();
        auth()->logout();
        $this->get($url)->assertRedirect('/login');

        // Another picture replaces the file, and a custodian of the house can take it away.
        Livewire::actingAs($owner)->test(MyPage::class)->set('picture', UploadedFile::fake()->image('new.jpg', 300, 200))->call('savePicture');
        $second = $owner->profile()->value('picture');
        $this->assertFileDoesNotExist(Pictures::path($first));
        $this->app->forgetScopedInstances();
        Livewire::actingAs($close)->test(ShowPerson::class, ['person' => $this->child])->call('removePicture')->assertForbidden();
        $this->app->forgetScopedInstances();
        Livewire::actingAs($this->user(Role::Custodian, house: $this->head))->test(ShowPerson::class, ['person' => $this->child])->call('removePicture')->assertOk();
        $this->assertFileDoesNotExist(Pictures::path($second));

        Livewire::actingAs($owner->fresh())->test(MyPage::class)->set('picture_for', 'me')->set('picture', UploadedFile::fake()->image('last.jpg', 300, 200))->call('savePicture');
        $last = Pictures::path($owner->profile()->value('picture'));
        $this->assertFileExists($last);
        Livewire::actingAs($owner->fresh())->test(MyPage::class)->set('delete_password', 'password')->call('deleteAccount');
        $this->assertFileDoesNotExist($last);
        File::deleteDirectory($folder);
    }

    public function test_small_copies_of_pictures_are_kept_by_the_browser_and_follow_the_same_rules(): void
    {
        $this->app->useStoragePath($folder = sys_get_temp_dir().'/family-test-'.bin2hex(random_bytes(6)));
        File::makeDirectory($folder.'/framework/views', 0755, true);
        $owner = $this->user(person: $this->child);
        $close = $this->user(person: $this->grandchild);
        $far = $this->user(person: $this->outsider);
        Pictures::keep($owner, UploadedFile::fake()->image('me.jpg', 600, 600));
        $name = $owner->profile()->value('picture');
        $allow = function (string $audience) use ($owner) {
            $owner->profile()->first()->update(['audiences' => ['picture' => $audience]]);
            $this->app->forgetScopedInstances();
        };
        $small = fn () => File::glob($folder.'/framework/pictures/*');

        $allow('close');
        $this->actingAs($far)->get(route('picture', [$name, Pictures::FACE]))->assertNotFound();
        $this->assertSame([], $small(), 'Nothing is drawn for someone who may not see it.');
        $this->app->forgetScopedInstances();
        $this->actingAs($close);
        $url = app(Pictures::class)->of($this->child);
        $this->assertSame(route('picture', [$name, Pictures::FACE]), $url);
        $answer = $this->get($url)->assertOk();
        $this->assertSame([Pictures::FACE, Pictures::FACE], array_slice(getimagesize($answer->baseResponse->getFile()->getPathname()), 0, 2));
        $this->assertStringContainsString('private', $answer->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=604800', $answer->headers->get('Cache-Control'));
        $tag = ['If-None-Match' => $answer->headers->get('ETag')];
        $this->get($url, $tag)->assertStatus(304);
        $this->assertStringContainsString('private', $this->get(route('picture', $name))->headers->get('Cache-Control'));
        $this->get(route('picture', $name).'/33')->assertNotFound();
        $this->assertSame([Pictures::SIZE, Pictures::SIZE], Pictures::shape($name));
        $this->assertNull(Pictures::shape('gone.jpg'));
        $this->get(route('people.show', $this->child))->assertOk()->assertSee('shimmer', false);
        $this->get(route('picture', [$name, Pictures::LARGE]))->assertOk();
        $this->assertCount(2, $small());

        // Someone who loses the right to see it gets no address on a page, and no "still the same" from the server either.
        $allow('me');
        $this->assertNull(app(Pictures::class)->of($this->child));
        $this->get($url, $tag)->assertNotFound();

        Pictures::remove($owner->fresh());
        $this->assertSame([], $small());
        File::put($folder.'/framework/pictures/'.$name.'-192.webp', 'left behind');
        touch($folder.'/framework/pictures/'.$name.'-192.webp', time() - 7200);
        Pictures::tidy();
        $this->assertSame([], $small());

        $this->post('/logout')->assertRedirect('/login')->assertHeader('Clear-Site-Data', '"cache"');
        $this->get('/login')->assertOk()->assertSee('You are signed out.');
        File::deleteDirectory($folder);
    }

    public function test_the_first_administrator_is_made_from_the_command_line(): void
    {
        $this->artisan('family:user')
            ->expectsQuestion('Name', 'Example')->expectsQuestion('Email', 'First@Example.com')
            ->expectsQuestion('Role', 'admin')->expectsQuestion('Password', 'a-long-password')
            ->assertSuccessful();

        $user = User::where('email', 'first@example.com')->sole();
        $this->assertTrue($user->isAdmin());
        $this->assertTrue($user->hasVerifiedEmail());
    }
}
