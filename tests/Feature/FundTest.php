<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Fund;
use App\Models\FundEntry;
use App\Models\Person;
use App\Models\User;
use App\Support\HowTo;
use App\Support\Removal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class FundTest extends TestCase
{
    use RefreshDatabase;

    private User $elder;

    private User $member;

    private Person $helped;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['family.fund' => true]);
        $this->travelTo('2027-03-10 12:00:00');
        [$elder, $giver, $this->helped] = array_map(fn ($no) => Person::create(['record_no' => $no, 'name' => ['Audu', 'Kande', 'Bala'][$no - 1], 'position' => $no]), [1, 2, 3]);
        $this->elder = User::factory()->create(['person_id' => $elder->id, 'approved_at' => now(), 'role' => Role::Elder]);
        $this->member = User::factory()->create(['person_id' => $giver->id, 'approved_at' => now()]);
    }

    private function given(int $amount = 50000, array $more = []): FundEntry
    {
        return FundEntry::create(['kind' => FundEntry::GIVEN, 'amount' => $amount, 'day' => '2027-02-01', 'user_id' => $this->elder->id, ...$more]);
    }

    public function test_it_is_off_until_an_administrator_switches_it_on(): void
    {
        $this->assertFalse((require config_path('family.php'))['fund']);
        config(['family.fund' => false]);
        $this->actingAs($this->elder)->get('/fund')->assertNotFound();
        $this->actingAs($this->elder)->get('/people')->assertDontSee('Support fund');
        config(['family.fund' => true]);
        $this->actingAs($this->elder)->get('/people')->assertSee('Support fund');
    }

    public function test_elders_write_the_book_and_it_never_gives_out_more_than_it_holds(): void
    {
        $page = Livewire::actingAs($this->elder)->test(Fund::class)
            ->set('amount', '50,000')->set('person', $this->member->person_id)->set('named', true)->call('record')->assertHasNoErrors()
            ->set('kind', 'help')->set('amount', '60000')->call('record')->assertHasErrors('purpose')
            ->set('purpose', 'health')->call('record')->assertHasErrors('name')
            ->set('person', $this->helped->id)->call('record')->assertHasErrors('amount')
            ->set('amount', '-5')->call('record')->assertHasErrors('amount')
            ->set('amount', '20000')->set('day', '2027-03-11')->call('record')->assertHasErrors('day')
            ->set('day', '2027-03-09')->set('person', $this->elder->person_id)->call('record')->assertHasErrors('person')
            ->set('person', $this->helped->id)->set('note', 'Paid to the hospital')->call('record')->assertHasNoErrors();
        $this->assertSame(30000, FundEntry::left());

        $line = FundEntry::where('kind', 'help')->sole();
        $page->call('cancel', $line->id)->assertHasErrors("because.$line->id")
            ->set("because.$line->id", 'Written twice')->call('cancel', $line->id)->assertHasNoErrors()->assertSee('Written twice');
        $this->assertSame(50000, FundEntry::left());
        $this->assertSame(2, FundEntry::count());
        $this->assertNotSame([], Removal::hindrances($this->helped));
    }

    public function test_a_line_can_only_be_cancelled(): void
    {
        $line = $this->given();
        foreach ([fn () => $line->update(['amount' => 1]), fn () => $line->fresh()->delete()] as $try) {
            try {
                $try();
                $this->fail('The line was changed.');
            } catch (LogicException) {
                $this->assertSame(50000, $line->fresh()->amount);
            }
        }
    }

    public function test_members_see_totals_and_never_who_was_helped(): void
    {
        $this->given(50000, ['person_id' => $this->member->person_id, 'named' => true]);
        $this->given(1000, ['name' => 'Quiet giver']);
        $this->given(30000, ['name' => 'Last year', 'named' => true, 'day' => '2026-05-01']);
        FundEntry::create(['kind' => FundEntry::HELP, 'amount' => 20000, 'day' => '2027-03-01', 'purpose' => 'school', 'person_id' => $this->helped->id, 'note' => 'Secret note', 'user_id' => $this->elder->id]);

        $this->actingAs($this->member)->get('/fund')->assertOk()->assertSee('School fees')->assertSee('₦20,000')->assertSee('₦61,000')->assertSee('Kande')->assertSee('Last year')->assertSee('Written down about you')
            ->assertDontSee('Bala')->assertDontSee('Secret note')->assertDontSee('Quiet giver')->assertDontSee('For those who keep the fund');
        $this->actingAs($this->member)->get('/fund?year=2027')->assertSee('₦51,000')->assertDontSee('Last year');
        foreach (['record', 'excel'] as $call) {
            Livewire::actingAs($this->member)->test(Fund::class)->call($call)->assertForbidden();
        }
        Livewire::actingAs($this->member)->test(Fund::class)->call('cancel', FundEntry::first()->id)->assertForbidden();

        // A custodian is no keeper either, and the one who was helped sees their own line.
        $custodian = User::factory()->create(['approved_at' => now(), 'role' => Role::Custodian]);
        $this->actingAs($custodian)->get('/fund')->assertDontSee('Bala')->assertDontSee('Secret note');
        $this->assertArrayNotHasKey('fund', HowTo::for($custodian)['custodians']['topics']);
        $this->assertArrayHasKey('fund', HowTo::for($this->elder)['custodians']['topics']);
        $helped = User::factory()->create(['person_id' => $this->helped->id, 'approved_at' => now()]);
        $this->actingAs($helped)->get('/fund')->assertSee('Help: School fees')->assertDontSee('Secret note');
        $this->actingAs($this->elder)->get('/fund')->assertSee('Bala')->assertSee('Secret note');

        $this->member->person->update(['name_hidden' => true]);
        $this->actingAs($helped)->get('/fund')->assertDontSee('Kande');
    }

    public function test_the_excel_file_adds_up_without_cancelled_lines(): void
    {
        $this->given(50000, ['name' => '=1+1']);
        $this->given(7000)->update(['cancelled_at' => now(), 'cancelled_because' => 'Twice']);
        $file = Livewire::actingAs($this->elder)->test(Fund::class)->call('excel')->assertFileDownloaded('support-fund-2027-03-10.xlsx')->effects['download']['content'];
        file_put_contents($path = tempnam(sys_get_temp_dir(), 'fund'), base64_decode($file));
        $sheet = IOFactory::createReader('Xlsx')->load($path)->getActiveSheet();
        unlink($path);
        $this->assertSame('=1+1', $sheet->getCell('D2')->getValue());
        $this->assertFalse($sheet->getCell('D2')->isFormula());
        $this->assertEquals(50000, $sheet->getCell('B4')->getCalculatedValue());
        $this->assertEquals(50000, $sheet->getCell('B5')->getCalculatedValue());
    }
}
