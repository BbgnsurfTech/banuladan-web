<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Parts;
use App\Livewire\EditVoice;
use App\Livewire\ShowVoice;
use App\Livewire\VoiceList;
use App\Models\Draft;
use App\Models\Person;
use App\Models\Recording;
use App\Models\User;
use App\Notifications\FamilyMail;
use App\Support\Backup;
use App\Support\FrontPage;
use App\Support\Kinship;
use App\Support\Removal;
use App\Support\Voices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class VoicesTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'abcdefabcdefabcdefabcdefabcdef01';

    private User $writer;

    private User $relative;

    private User $outsider;

    private Person $elder;

    private Person $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->app->useStoragePath($storage = sys_get_temp_dir().'/voices-'.bin2hex(random_bytes(5)));
        foreach (['app/private', 'framework/views', 'framework/cache/data', 'logs'] as $folder) {
            File::ensureDirectoryExists("$storage/$folder");
        }
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($storage));
        $this->seed();
        [$this->branch, $other] = FrontPage::load()->branches()->filter(fn (Person $branch) => $branch->children()->count() > 1)->take(2)->values()->all();
        $children = $this->branch->children()->take(2)->get();
        $this->elder = $this->branch;
        $this->writer = User::factory()->create(['person_id' => $children[0]->id]);
        $this->relative = User::factory()->create(['person_id' => $children[1]->id]);
        $this->outsider = User::factory()->create(['person_id' => $other->children()->whereNotIn('people.id', app(Kinship::class)->house([$this->branch->id]))->first()->id]);
    }

    private function sound(int $length = 3000): string
    {
        return "\x1A\x45\xDF\xA3".str_repeat('a', $length - 4);
    }

    private function send(string $piece, int $at = 0, string $token = self::TOKEN)
    {
        return $this->post("/voices/parts/$token", ['at' => $at, 'piece' => UploadedFile::fake()->createWithContent('piece', $piece)], ['Accept' => 'application/json']);
    }

    private function recording(array $more = []): Recording
    {
        $file = str_repeat('b', 39).Recording::count().'.webm';
        File::ensureDirectoryExists(dirname(Voices::path($file)));
        File::put(Voices::path($file), $this->sound());

        return Recording::create($more + ['person_id' => $this->elder->id, 'user_id' => $this->writer->id, 'title' => 'How we came here', 'language' => 'ha', 'audience' => 'family', 'consent' => 'self', 'consent_on' => '2026-01-02', 'file' => $file, 'type' => 'audio/webm', 'size' => 3000, 'seconds' => 245]);
    }

    public function test_a_recording_arrives_in_parts_and_goes_on_where_it_stopped(): void
    {
        $this->send($this->sound())->assertUnauthorized();
        $this->actingAs($this->writer);
        $this->send('not a sound')->assertStatus(422)->assertJsonStructure(['problem']);
        $this->send($this->sound(1000))->assertOk()->assertJson(['at' => 1000]);
        $this->send('later', 5000)->assertOk()->assertJson(['at' => 1000]);
        $this->send('again', 990)->assertOk()->assertJson(['at' => 995]);
        $this->send('x', 0, '../../etc')->assertNotFound();
        $this->get('/voices/parts/'.self::TOKEN)->assertOk()->assertHeader('Content-Type', 'audio/webm')->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($this->relative)->get('/voices/parts/'.self::TOKEN)->assertNotFound();

        $this->actingAs($this->writer);
        config(['family.voices_size' => 0]);
        $this->send('more', 995)->assertStatus(422)->assertSee('too large');
        config(['family.voices_size' => 30, 'family.voices_space' => 0]);
        $this->send('more', 995)->assertStatus(422)->assertSee('is full');
        config(['family.voices_space' => 100]);

        Voices::tidy();
        $this->assertTrue(Voices::has($this->writer->id, self::TOKEN));
        $this->travel(40)->days();
        Voices::tidy();
        $this->assertFalse(Voices::has($this->writer->id, self::TOKEN));
    }

    public function test_it_needs_the_agreement_of_the_elder(): void
    {
        Notification::fake();
        $account = User::factory()->create(['person_id' => $this->elder->id]);
        $this->actingAs($this->writer);
        $this->send($this->sound());
        $form = Livewire::test(EditVoice::class)->call('save')->assertHasErrors(['speaker', 'token', 'title', 'consent_on'])
            ->set('token', self::TOKEN)->set('seconds', 245)->set('title', 'How we came here')->call('keepDraft');
        $this->assertSame(1, Draft::where('form', 'voice-new')->count());
        $this->get('/me')->assertOk()->assertSee('New recording');

        $form = Livewire::test(EditVoice::class)->assertSet('token', self::TOKEN)->assertSet('title', 'How we came here')
            ->set('speaker', $this->elder->id)->set('consent', 'family')->set('consent_on', '2026-01-02')->call('save')->assertHasErrors(['consent_name'])
            ->set('consent', 'self')->set('audience', 'house')->call('save')->assertHasErrors(['house'])
            ->set('house', (string) $this->branch->id)->call('save')->assertHasErrors(['agreed']);
        $this->assertSame(0, Recording::count());
        $form->set('agreed', true)->call('save')->assertHasNoErrors();

        $recording = Recording::sole();
        $form->assertRedirect(route('voices.show', $recording));
        $this->assertSame([$this->elder->id, 'house', $this->branch->id, 'self', '4:05', 3000], [$recording->person_id, $recording->audience, $recording->house_id, $recording->consent, $recording->length(), $recording->size]);
        $this->assertFileExists(Voices::path($recording->file));
        $this->assertSame(0, Draft::count());
        $this->assertFalse(Voices::has($this->writer->id, self::TOKEN));
        Notification::assertSentTo($account, FamilyMail::class);

        // Other words need no new agreement, other listeners do.
        Livewire::test(EditVoice::class, ['recording' => $recording])->set('title', 'The road')->call('save')->assertHasNoErrors()
            ->set('audience', 'family')->call('save')->assertHasErrors(['agreed'])->set('agreed', true)->call('save')->assertHasNoErrors();
        $this->assertSame(['The road', 'family', null], [$recording->refresh()->title, $recording->audience, $recording->house_id]);

        // The elder takes it away.
        $this->actingAs($account);
        Livewire::test(ShowVoice::class, ['recording' => $recording])->call('delete');
        $this->assertSame(0, Recording::count());
        $this->assertFileDoesNotExist(Voices::path($recording->file));
    }

    public function test_only_those_who_may_listen_find_and_hear_it(): void
    {
        $all = $this->recording(['title' => 'For everyone', 'words' => 'We crossed the river']);
        $house = $this->recording(['title' => 'For the house', 'audience' => 'house', 'house_id' => $this->branch->id]);
        $kept = $this->recording(['title' => 'Not yet', 'audience' => 'keepers']);
        $sees = fn (User $user) => Livewire::actingAs($user)->test(VoiceList::class)->viewData('voices')->pluck('id')->sort()->values()->all();
        $this->assertSame([$all->id, $house->id, $kept->id], $sees($this->writer));
        $this->assertSame([$all->id, $house->id], $sees($this->relative));
        $this->assertSame([$all->id], $sees($this->outsider));
        $this->assertCount(3, $sees($elder = User::factory()->create(['role' => Role::Elder])));

        $this->actingAs($this->outsider);
        $this->get("/voices/$all->id")->assertOk()->assertSee('We crossed the river')->assertDontSee('Keep a copy');
        $this->get("/voices/$house->id")->assertNotFound();
        $this->get("/voices/$house->id/play")->assertNotFound();
        $this->get("/voices/$all->id/edit")->assertNotFound();
        $this->get("/voices/$all->id/play?download=1")->assertNotFound();
        $this->get("/voices/$all->id/play")->assertOk()->assertHeader('Content-Type', 'audio/webm')->assertHeader('Cache-Control', 'max-age=600, private');
        $this->get("/voices/$all->id/play", ['Range' => 'bytes=0-3'])->assertStatus(206)->assertHeader('Content-Range', 'bytes 0-3/3000')->assertHeader('Cache-Control', 'max-age=600, private');
        Livewire::test(ShowVoice::class, ['recording' => $all])->call('delete')->assertForbidden();
        $this->assertSame([$all->id], Livewire::test(VoiceList::class)->set('search', 'river')->viewData('voices')->pluck('id')->all());
        $this->assertSame([], Livewire::test(VoiceList::class)->set('search', 'camel')->viewData('voices')->pluck('id')->all());
        $this->get('/people/'.$this->elder->record_no)->assertSee('For everyone')->assertDontSee('For the house');
        $this->get('/branches/'.$this->branch->record_no)->assertSee('For everyone')->assertDontSee('For the house');
        $this->actingAs($elder)->get("/voices/$kept->id/play?download=1")->assertOk()->assertDownload('not-yet.webm')->assertHeader('Cache-Control', 'max-age=600, private');

        $this->elder->update(['name_hidden' => true]);
        $this->assertSame([], $sees($this->outsider));
    }

    public function test_it_stays_when_the_login_goes_and_keeps_the_speaker_in_the_record(): void
    {
        $recording = $this->recording();
        $this->assertContains('A voice recording belongs to this person. Delete it or change who speaks first.', Removal::hindrances($this->elder));
        $this->writer->delete();
        $this->actingAs($this->relative)->get("/voices/$recording->id")->assertOk()->assertSee('Someone who has no account any more');
    }

    public function test_only_a_backup_by_hand_holds_the_recordings(): void
    {
        $recording = $this->recording();
        $holds = function (string $name) use ($recording) {
            $zip = new ZipArchive;
            $zip->open(Backup::path($name));

            return $zip->locateName('files/private/voices/'.$recording->file) !== false;
        };
        $this->assertFalse($holds(Backup::make('auto')));
        $full = Backup::make('manual', true);
        $this->assertTrue($holds($full));
        File::delete(Voices::path($recording->file));
        $this->actingAs($this->writer)->get("/voices/$recording->id")->assertOk()->assertSee('is not on the site any more');
        Backup::restore(Backup::path($full));
        $this->assertFileExists(Voices::path($recording->file));
    }

    public function test_an_administrator_switches_it_off(): void
    {
        $recording = $this->recording();
        Livewire::actingAs(User::factory()->create(['role' => Role::Admin]))->test(Parts::class)->assertSet('voices_size', '30')->set('voices_size', '50')->set('voices', false)->call('save')->assertHasNoErrors();
        $this->assertSame([false, 50], [config('family.voices'), config('family.voices_size')]);
        $this->actingAs($this->writer);
        foreach (['/voices', '/voices/new', "/voices/$recording->id", "/voices/$recording->id/play"] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->send($this->sound())->assertNotFound();
        $this->get('/people/'.$this->elder->record_no)->assertOk()->assertDontSee('In their own voice');
        $this->get('/how-to')->assertOk()->assertDontSee('Record an elder');
    }
}
