<?php

namespace Tests\Feature;

use App\Enums\Employment;
use App\Enums\Role;
use App\Livewire\AcceptInvitation;
use App\Livewire\MyPage;
use App\Livewire\Question;
use App\Livewire\WhoWorks;
use App\Models\Custodian;
use App\Models\Invitation;
use App\Models\ParentLink;
use App\Models\Person;
use App\Models\Profile;
use App\Models\Talent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class EmploymentTest extends TestCase
{
    use RefreshDatabase;

    private Person $house;

    private User $child;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->house = Person::create(['record_no' => 1, 'name' => 'Musa', 'sex' => 'm', 'position' => 1]);
        $bala = Person::create(['record_no' => 2, 'name' => 'Bala', 'sex' => 'm', 'position' => 1]);
        ParentLink::create(['child_id' => $bala->id, 'parent_id' => $this->house->id, 'role' => 'father']);
        $this->child = $this->member($bala);
        $this->other = $this->member(Person::create(['record_no' => 3, 'name' => 'Zuwa', 'sex' => 'f', 'position' => 2]));
    }

    private function member(?Person $person = null, Role $role = Role::Member): User
    {
        $user = User::factory()->create();
        $user->forceFill(['person_id' => $person?->id, 'role' => $role])->save();

        return $user->fresh();
    }

    public function test_everyone_says_whether_they_have_work_when_they_join(): void
    {
        $new = Person::create(['record_no' => 4, 'name' => 'Kande', 'sex' => 'f', 'position' => 3]);
        $form = fn (string $token) => Livewire::test(AcceptInvitation::class, ['token' => $token])->set(['email' => 'kande@example.com', 'password' => 'a long secret', 'password_confirmation' => 'a long secret', 'adult' => true]);
        $form($token = basename(Invitation::issue($new, null)))->call('accept')->assertHasErrors('employment')->set('employment', 'nonsense')->call('accept')->assertHasErrors('employment')
            ->set('employment', 'looking')->call('accept')->assertRedirect('/me');
        $this->assertSame(Employment::Looking, User::firstWhere('email', 'kande@example.com')->profile->employment);

        // Switched off, nobody is asked and the page is gone.
        config(['family.employment' => false]);
        User::firstWhere('email', 'kande@example.com')->delete();
        $form(basename(Invitation::issue($new, null)))->call('accept')->assertHasNoErrors();
        $this->actingAs($this->member(null, Role::Admin))->get('/employment')->assertForbidden();
    }

    public function test_older_members_are_asked_once_and_can_answer_later(): void
    {
        Talent::create(['user_id' => $this->child->id, 'kind' => 'work', 'name' => 'Nurse', 'field' => 'health', 'audience' => 'me', 'current' => true]);
        $this->actingAs($this->child)->get('/people')->assertSee('Do you have work at the moment?');
        Livewire::test(Question::class)->assertSet('employment', 'employed')->call('later')->assertDontSee('Do you have work');
        session()->forget('later');
        Livewire::test(Question::class)->set('employment', '')->call('saveEmployment')->assertHasErrors('employment')
            ->set('employment', 'own')->call('saveEmployment')->assertHasNoErrors()->assertDontSee('Do you have work');
        $this->assertSame(Employment::Own, $this->child->fresh()->profile->employment);
    }

    public function test_only_those_who_care_for_a_house_see_the_answers_unless_someone_shares_them(): void
    {
        Profile::answerEmployment($this->child, Employment::Looking);
        Profile::answerEmployment($this->other, Employment::Employed);
        $custodian = $this->member(null, Role::Custodian);
        Custodian::create(['user_id' => $custodian->id, 'head_person_id' => $this->house->id]);
        $elder = $this->member(null, Role::Elder);

        $this->actingAs($this->child)->get('/employment')->assertForbidden();
        $this->actingAs($this->other)->get('/people/2')->assertOk()->assertDontSee('Work at the moment');
        $this->actingAs($custodian)->get('/people/2')->assertSee('Without work, and looking for it');
        $this->actingAs($custodian)->get('/people/3')->assertDontSee('Work at the moment');

        Livewire::actingAs($custodian)->test(WhoWorks::class)->assertSee('Bala')->assertDontSee('Zuwa');
        Livewire::actingAs($elder)->test(WhoWorks::class)->assertSee('Bala')->assertSee('Zuwa')
            ->set('show', 'working')->assertSee('Zuwa')->assertDontSee('Bala')
            ->set('show', 'not')->assertSee('Bala')->assertDontSee('Zuwa')
            ->set('show', 'looking')->assertSee('Bala')->set('show', 'retired')->assertSee('Nobody fits this.')
            ->set('show', 'none')->assertSee('Nobody fits this.')->set('show', '')->set('search', 'zuwa')->assertSee('Zuwa')->assertDontSee('Bala');

        Livewire::actingAs($this->child)->test(MyPage::class)->assertSet('employment', 'looking')->assertSet('employment_for', 'me')->set('employment_for', 'members')->call('saveEmployment')->assertHasNoErrors();
        $this->actingAs($this->other->fresh())->get('/people/2')->assertSee('Without work, and looking for it');
        // A later answer to the question does not change who sees it, and "I would rather not say" is shown to nobody.
        Profile::answerEmployment($this->child->fresh(), Employment::Unsaid);
        $this->actingAs($this->other->fresh())->get('/people/2')->assertDontSee('Work at the moment');
    }
}
