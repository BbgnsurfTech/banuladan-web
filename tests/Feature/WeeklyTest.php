<?php

namespace Tests\Feature;

use App\Enums\Occasion;
use App\Enums\Role;
use App\Livewire\Admin\Notifications;
use App\Livewire\MyPage;
use App\Models\Change;
use App\Models\Person;
use App\Models\Post;
use App\Models\Shop;
use App\Models\User;
use App\Notifications\FamilyMail;
use App\Support\Weekly;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class WeeklyTest extends TestCase
{
    use RefreshDatabase;

    private User $reader;

    private User $writer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2027-01-13 12:00:00'); // a Wednesday
        Change::because('Import of family.csv', fn () => Person::create(['record_no' => 1, 'name' => 'Audu', 'sex' => 'm', 'position' => 1]));
        [$this->reader, $this->writer] = User::factory()->count(2)->create(['approved_at' => '2027-01-01 10:00:00']);
    }

    private function news(User $user): array
    {
        return array_map(fn ($section) => array_column($section['rows'], 0), array_column((Weekly::for($user, now()->subWeek()) ?? fn () => ['sections' => []])()['sections'], null, 'title'));
    }

    public function test_the_email_holds_only_what_this_member_may_read(): void
    {
        $this->assertNull(Weekly::for($this->reader, now()->subWeek()), 'an imported list is not news');

        Person::create(['record_no' => 2, 'name' => 'Kande', 'sex' => 'f', 'position' => 2]);
        Person::create(['record_no' => 3, 'name' => 'Sirri', 'sex' => 'm', 'position' => 3, 'name_hidden' => true]);
        $post = ['user_id' => $this->writer->id, 'kind' => Occasion::Wedding, 'texts' => ['en' => ['title' => 'Kande and Bala marry', 'text' => 'Come']]];
        Post::create($post);
        Post::create(['for_house' => true, 'house_id' => Person::where('record_no', 1)->value('id'), 'texts' => ['en' => ['title' => 'For one house', 'text' => 'x']]] + $post);
        Shop::create(['user_id' => $this->writer->id, 'name' => 'Bala Tailoring', 'trade' => 'food', 'about' => 'Clothes']);

        $this->assertSame(['Family life' => ['Kande and Bala marry'], 'New names in the record' => ['Kande'], 'New in the family market' => ['Bala Tailoring']], $this->news($this->reader));
        $this->assertSame(['New names in the record' => ['Kande']], $this->news($this->writer), 'not what they wrote themselves');
        config(['family.news' => false, 'family.market' => false]);
        $this->assertSame(['New names in the record' => ['Kande']], $this->news($this->reader));
    }

    public function test_it_goes_out_once_on_the_chosen_day_within_the_limit_of_the_server(): void
    {
        Notification::fake();
        config(['family.weekly_hourly' => 4]);
        User::factory()->create(['approved_at' => null]);
        Person::create(['record_no' => 2, 'name' => 'Kande', 'sex' => 'f', 'position' => 2]);

        // Thursday, more than three days after the last Friday.
        $this->travelTo('2027-01-14 12:00:00');
        $this->assertSame(0, Weekly::send());
        $this->travelTo('2027-01-15 06:50:00'); // 07:50 in Lagos
        $this->assertSame(0, Weekly::send());
        $this->travelTo('2027-01-15 07:05:00');
        $this->assertSame([1, 1, 0], [Weekly::send(), Weekly::send(), Weekly::send()]);
        Notification::assertSentToTimes($this->reader, FamilyMail::class, 1);
        Notification::assertSentToTimes($this->writer, FamilyMail::class, 1);

        // A week without news brings no email, and a member who switched it off gets none.
        $this->travelTo('2027-01-22 08:00:00');
        $this->assertSame(0, Weekly::send());
        Person::create(['record_no' => 3, 'name' => 'Bala', 'sex' => 'm', 'position' => 3]);
        Livewire::actingAs($this->reader)->test(MyPage::class, ['part' => 'weekly'])->assertSee('Stop the weekly email')->call('switchWeekly')->assertSee('Send me the weekly email');
        $this->travelTo('2027-01-29 08:00:00');
        $this->assertSame([1, 0], [Weekly::send(), Weekly::send()]);
        Notification::assertSentToTimes($this->reader, FamilyMail::class, 1);
        config(['family.weekly' => false]);
        $this->travelTo('2027-02-05 08:00:00');
        $this->assertSame(0, Weekly::send());
    }

    public function test_the_link_in_the_email_stops_it_without_signing_in(): void
    {
        Person::create(['record_no' => 2, 'name' => 'Kande', 'sex' => 'f', 'position' => 2]);
        $this->assertTrue(FamilyMail::deliver($this->reader, Weekly::for($this->reader, now()->subWeek())));
        $mail = Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertStringContainsString('Kande', $mail->getHtmlBody());
        $this->assertStringContainsString('/people/2', $mail->getTextBody());
        $this->assertSame('List-Unsubscribe=One-Click', $mail->getHeaders()->get('List-Unsubscribe-Post')->getBody());
        $link = trim($mail->getHeaders()->get('List-Unsubscribe')->getBody(), '<>');

        $this->get($link)->assertOk()->assertSee('Stop the weekly email');
        $this->assertTrue($this->reader->fresh()->weekly_email, 'opening the link changes nothing yet');
        $this->post($link)->assertOk()->assertSee('no weekly email any more');
        $this->assertFalse($this->reader->fresh()->weekly_email);
        $this->post(str_replace('/weekly/'.$this->reader->id, '/weekly/'.$this->writer->id, $link))->assertForbidden();
    }

    public function test_an_administrator_chooses_the_day_and_tries_it(): void
    {
        Notification::fake();
        $this->writer->forceFill(['role' => Role::Admin])->save();
        $page = Livewire::actingAs($this->writer)->test(Notifications::class)->call('tryWeekly')->assertDispatched('told', good: true);
        Notification::assertNothingSent();
        Person::create(['record_no' => 2, 'name' => 'Kande', 'sex' => 'f', 'position' => 2]);
        $page->call('tryWeekly');
        Notification::assertSentTo($this->writer, FamilyMail::class);
        $page->set('weekly_day', '1')->set('weekly_hourly', '2')->call('save')->assertHasErrors('weekly_hourly')
            ->set('weekly_hourly', '20')->call('save')->assertHasNoErrors();
        $this->assertSame([1, 20], [config('family.weekly_day'), config('family.weekly_hourly')]);
        $this->assertSame('2027-01-11 07:00', Weekly::moment()->format('Y-m-d H:i'));
    }
}
