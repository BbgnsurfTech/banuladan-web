<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Removed;
use App\Livewire\Privacy;
use App\Livewire\Requests;
use App\Models\Change;
use App\Models\ChangeRequest;
use App\Models\Custodian;
use App\Models\ParentLink;
use App\Models\Person;
use App\Models\PrivacyRequest;
use App\Models\User;
use App\Notifications\FamilyMail;
use App\Support\Removal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class PrivacyTest extends TestCase
{
    use RefreshDatabase;

    private Person $head;

    private Person $child;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->head = Person::create(['record_no' => 1, 'name' => 'Musa', 'sex' => 'm', 'position' => 1]);
        $this->child = Person::create(['record_no' => 2, 'name' => 'Balarabe', 'sex' => 'm', 'position' => 2]);
        ParentLink::create(['child_id' => $this->child->id, 'parent_id' => $this->head->id, 'role' => 'father']);
    }

    private function user(Role $role, ?Person $person = null): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'person_id' => $person?->id])->save();

        return $user->fresh();
    }

    public function test_everybody_can_read_the_page_and_ask(): void
    {
        $admin = $this->user(Role::Admin);
        $custodian = $this->user(Role::Custodian);
        $this->get('/privacy')->assertOk()->assertSee('What is kept')->assertDontSee('Musa')->assertDontSee('Balarabe');

        Livewire::test(Privacy::class)->set('wish', 'hide')->call('send')->assertHasErrors(['about', 'name', 'email']);
        Livewire::test(Privacy::class)->set('wish', 'hide')->set('about', 'Balarabe, son of Musa')->set('name', 'A relative')->set('email', 'R@example.com')
            ->set('record', $this->child->id)->call('send')->assertHasNoErrors();
        $request = PrivacyRequest::sole();
        $this->assertNull($request->person_id, 'a visitor cannot point at a record');
        $this->assertSame('r@example.com', $request->email);
        Notification::assertSentTo($admin, FamilyMail::class);
        Notification::assertNotSentTo($custodian, FamilyMail::class);

        // Without a name from the record it waits for an elder or administrator, who finds the name.
        Livewire::actingAs($custodian)->test(Requests::class)->assertDontSee('Balarabe, son of Musa');
        $this->assertSame(0, $custodian->requestsWaiting());
        $this->assertSame(1, $admin->requestsWaiting());
        $page = Livewire::actingAs($admin)->test(Requests::class)->assertSee('Balarabe, son of Musa')->assertSee('Without an account');
        $page->call('about', $request->id)->assertHasErrors('privacy-'.$request->id);
        $page->set('who.'.$request->id, $this->child->id)->call('about', $request->id)->call('hide', $request->id);
        $this->assertTrue($this->child->fresh()->name_hidden);
        $page->call('settle', $request->id)->assertHasErrors('privacy-'.$request->id);
        $page->set('answer.privacy-'.$request->id, 'It is hidden now.')->call('settle', $request->id)->assertHasNoErrors()->assertDontSee('Balarabe, son of Musa');
        Notification::assertSentTo($request, FamilyMail::class);
        $this->assertSame(0, $admin->requestsWaiting());
    }

    public function test_a_member_asks_about_a_name_and_their_custodian_answers(): void
    {
        $custodian = $this->user(Role::Custodian);
        Custodian::create(['user_id' => $custodian->id, 'head_person_id' => $this->head->id]);
        $other = $this->user(Role::Custodian);
        $member = $this->user(Role::Member, $this->child);
        Livewire::actingAs($member)->test(Privacy::class)->assertSet('record', $this->child->id)->set('wish', 'copy')->call('send')->assertHasNoErrors()->assertSee('Not answered yet');
        $request = PrivacyRequest::sole();
        $this->assertSame($member->email, $request->email);
        Livewire::actingAs($member)->test(Requests::class)->assertForbidden();
        Livewire::actingAs($other)->test(Requests::class)->assertDontSee('Tell me what is kept');
        Livewire::actingAs($custodian)->test(Requests::class)->assertSee('Tell me what is kept')->set('answer.privacy-'.$request->id, 'Your name and your father.')->call('settle', $request->id);
        $this->actingAs($member)->get('/privacy')->assertSee('Your name and your father.');
        auth()->logout();
        $this->get('/privacy')->assertDontSee('Your name and your father.');
    }

    public function test_a_removed_name_can_be_erased_for_good(): void
    {
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin);
        ChangeRequest::create(['person_id' => $this->head->id, 'kind' => 'child', 'details' => ['people' => [['name' => 'Balarabe', 'sex' => 'm'], ['name' => 'Kande', 'sex' => 'f']]], 'status' => 'approved']);
        $this->child->names()->create(['kind' => 'other_spelling', 'name' => 'Balarabé']);
        Removal::remove($this->child);
        $row = Removal::removed()->first()->id;
        $page = Livewire::test(Removed::class)->set('password', 'wrong')->call('erase', $row)->assertHasErrors('password')->assertSee('Balarabe');
        $page->set('password', 'password')->call('erase', $row)->assertHasNoErrors()->assertDontSee('Balarabe');

        $this->assertStringNotContainsString('Balarab', json_encode([DB::table('change_log')->get(), DB::table('change_requests')->get(), DB::table('people')->get(), DB::table('person_names')->get()], JSON_UNESCAPED_UNICODE));
        $this->assertStringContainsString('Kande', DB::table('change_requests')->value('details'));
        $this->assertSame(2, Removal::highestNumber(), 'the number is not given to someone else');
        $this->assertSame('', Removal::nameOf($this->child->id));
        $this->assertSame(1, Change::where('action', 'erased')->where('user_id', $admin->id)->count());
        $page->call('putBack', $row)->assertStatus(404);
        $this->get('/admin')->assertOk()->assertSee('Erased for good');
    }
}
