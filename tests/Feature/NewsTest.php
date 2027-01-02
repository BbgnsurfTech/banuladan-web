<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Parts;
use App\Livewire\EditPost;
use App\Livewire\News;
use App\Livewire\ShowPost;
use App\Models\Custodian;
use App\Models\Draft;
use App\Models\Person;
use App\Models\Post;
use App\Models\User;
use App\Notifications\FamilyMail;
use App\Support\Kinship;
use App\Support\Pictures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class NewsTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    private User $writer;

    private User $reader;

    private int $branch;

    private int $house;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->folder = sys_get_temp_dir().'/family-test-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->folder.'/framework/views', 0755, true);
        $this->app->useStoragePath($this->folder);
        Storage::fake('local');
        $this->seed();

        // The writer belongs to one branch, the reader to another branch, and is not married into the first.
        $kinship = app(Kinship::class);
        [$this->branch, $other] = Person::findOrFail($kinship->founder())->children()->has('children')->pluck('people.id')->all();
        $person = Person::findOrFail($this->branch)->children()->first();
        $this->house = $this->branch;
        $this->writer = User::factory()->create(['person_id' => $person->id]);
        $this->reader = User::factory()->create(['person_id' => Person::findOrFail($other)->children()->whereNotIn('people.id', $kinship->house([$this->branch]))->first()->id, 'approved_at' => now()->subDay()]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    private function share(array $with = []): Post
    {
        return Post::create($with + ['user_id' => $this->writer->id, 'kind' => 'wedding', 'texts' => ['en' => ['title' => 'A wedding', 'text' => 'Come and pray with us.']]]);
    }

    public function test_a_member_shares_a_gathering_and_relatives_answer(): void
    {
        $form = Livewire::actingAs($this->writer)->test(EditPost::class)->call('save')->assertHasErrors(['kind', 'texts.en.title', 'texts.en.text'])
            ->set('kind', 'gathering')->assertSet('replies', true)
            ->set('texts.en', ['title' => 'Sallah lunch', 'text' => 'Everyone is welcome.'])->set('texts.ha', ['title' => 'Abincin Sallah', 'text' => 'Kowa ya zo.'])
            ->call('save')->assertHasErrors('day');
        $day = now(config('family.timezone'))->addDays(3);
        $form->set('day', $day->format('Y-m-d'))->set('time', '10:30')->set('place', 'The old house')->call('save')->assertHasNoErrors();
        $post = Post::sole();
        $form->assertRedirect(route('news.show', $post));
        $this->assertSame('10:30', $post->when()->format('H:i'));
        $this->assertSame(['en', 'ha'], array_keys($post->texts));

        // The reader sees a count in the menu until they open the page.
        $this->assertSame(1, Post::newFor($this->reader));
        $this->assertSame(0, Post::newFor($this->writer));
        $this->actingAs($this->reader)->get('/')->assertOk()->assertSee('Sallah lunch')->assertSee('New:');
        $this->get('/news')->assertOk()->assertSee('Sallah lunch');
        $this->assertSame(0, Post::newFor($this->reader->fresh()));

        $page = Livewire::actingAs($this->reader)->test(ShowPost::class, ['post' => $post])->assertSee('The old house')->assertSee('10:30')
            ->set('guests', '2')->call('answer', 'yes')->assertHasNoErrors()->assertSee('People expected: 3')->assertDontSee('+2');
        $page->call('answer', 'no')->assertSet('guests', '0')->assertSee('People expected: 0');
        $page->set('guests', '99')->call('answer', 'yes')->assertHasErrors('guests');
        $this->assertSame(1, $post->answers()->count());
        Livewire::actingAs($this->writer)->test(ShowPost::class, ['post' => $post])->assertSee($this->reader->shownName());

        $post->update(['starts_at' => now()->subDays(2)]);
        Livewire::actingAs($this->reader)->test(ShowPost::class, ['post' => $post])->assertSee('no more replies')->call('answer', 'yes')->assertForbidden();
        Livewire::actingAs($this->reader)->test(News::class)->assertSee('Sallah lunch')->call('show', 'coming')->assertDontSee('Sallah lunch');
        $this->actingAs($this->reader)->post('/language/ha');
        $this->get('/news')->assertOk()->assertSee('Abincin Sallah');
    }

    public function test_news_for_one_house_stays_in_that_house(): void
    {
        $houses = Post::housesFor($this->writer);
        $this->assertArrayHasKey($this->house, $houses);
        $this->assertArrayNotHasKey($this->house, Post::housesFor($this->reader));
        $fill = fn (User $user) => Livewire::actingAs($user)->test(EditPost::class)->set('kind', 'other')->set('texts.en', ['title' => 'Only for us', 'text' => 'Words'])->set('house', (string) $this->house);
        $fill($this->reader)->call('save')->assertHasErrors('house');
        $fill($this->writer)->call('save')->assertHasNoErrors();
        $post = Post::sole();

        $this->actingAs($this->reader)->get('/news')->assertDontSee('Only for us');
        $this->get("/news/$post->id")->assertNotFound();
        $this->assertSame(0, Post::newFor($this->reader));
        // Someone below the head of the house reads it, and so does an elder.
        $cousin = User::factory()->create(['person_id' => Person::findOrFail($this->house)->children()->where('people.id', '!=', $this->writer->person_id)->first()->id]);
        $this->actingAs($cousin)->get("/news/$post->id")->assertOk();
        $this->actingAs(User::factory()->create(['role' => Role::Elder]))->get("/news/$post->id")->assertOk();
        $this->actingAs($this->writer)->get('/news?list=houses')->assertSee('Only for us');
    }

    public function test_relatives_name_the_people_in_an_old_photograph(): void
    {
        $form = Livewire::actingAs($this->writer)->test(EditPost::class)->set('kind', 'photograph')->set('texts.en', ['title' => 'Around 1960', 'text' => 'Who are they?'])
            ->call('save')->assertHasErrors('picture')
            ->set('picture', UploadedFile::fake()->image('old.jpg', 900, 600))->call('save')->assertHasNoErrors();
        $post = Post::sole();
        $form->assertRedirect(route('news.show', $post));
        $this->assertFileExists(Pictures::path($post->picture));
        $this->actingAs($this->reader)->get(route('picture', $post->picture))->assertOk();

        $late = Person::whereNotNull('sex')->whereNotIn('id', [$this->reader->person_id])->first();
        $page = Livewire::actingAs($this->reader)->test(ShowPost::class, ['post' => $post])->set('who', $late->id)->set('who', $late->id)->assertSee($late->displayName())
            ->set('comment', 'That is the old market.')->call('speak')->assertSee('That is the old market.');
        $this->assertSame([$late->id], $post->people()->pluck('people.id')->all());
        // Another member can not take the name away, the one who gave it can.
        $third = User::factory()->create();
        Livewire::actingAs($third)->test(ShowPost::class, ['post' => $post])->call('removePerson', $late->id)->assertForbidden();
        Livewire::actingAs($third)->test(ShowPost::class, ['post' => $post])->call('removeComment', $post->comments()->sole()->id)->assertForbidden();
        $this->actingAs($this->reader);
        $page->call('removePerson', $late->id);
        $this->assertSame(0, $post->people()->count());

        // In other news only the writer names people.
        $news = $this->share();
        Livewire::actingAs($this->reader)->test(ShowPost::class, ['post' => $news])->set('who', $late->id)->assertForbidden();
        Livewire::actingAs($this->writer)->test(ShowPost::class, ['post' => $post])->call('delete');
        $this->assertFileDoesNotExist(Pictures::path($post->picture));
    }

    public function test_a_custodian_takes_an_announcement_down_and_puts_it_back(): void
    {
        $post = $this->share();
        $custodian = User::factory()->create(['role' => Role::Custodian]);
        Custodian::create(['user_id' => $custodian->id, 'head_person_id' => $this->house]);
        Livewire::actingAs($this->reader)->test(ShowPost::class, ['post' => $post])->set('reason', 'x')->call('takeDown')->assertForbidden();
        $page = Livewire::actingAs($custodian)->test(ShowPost::class, ['post' => $post])->call('takeDown')->assertHasErrors('reason')->set('reason', 'The date is wrong')->call('takeDown');
        Notification::assertSentTo($this->writer, FamilyMail::class);
        $this->actingAs($this->reader)->get("/news/$post->id")->assertNotFound();
        $this->actingAs($this->writer)->get("/news/$post->id")->assertSee('The date is wrong');
        $this->actingAs($custodian)->get('/news?list=stopped')->assertSee('A wedding');
        $page->call('putBack');
        $this->actingAs($this->reader)->get("/news/$post->id")->assertOk();
        // Only the writer changes the words.
        $this->get("/news/$post->id/edit")->assertNotFound();
        $this->actingAs($this->writer)->get("/news/$post->id/edit")->assertOk();
    }

    public function test_the_ai_writes_a_first_version_and_the_member_keeps_a_draft(): void
    {
        Livewire::actingAs($this->writer)->test(EditPost::class)->assertDontSee('Write it for me')->call('compose')->assertNotFound();
        config(['family.ai.service' => ['provider' => 'openrouter', 'url' => 'https://openrouter.ai/api/v1', 'key' => 'or-example', 'model' => 'openrouter/auto']]);
        $words = fn (string $title) => ['title' => $title, 'text' => 'Words'];
        Http::fake(['openrouter.ai/*' => Http::response(['choices' => [['finish_reason' => 'stop', 'message' => ['role' => 'assistant', 'content' => json_encode([
            'english' => $words('A naming'), 'hausa' => $words('Bikin suna'), 'ajami' => $words('بِكِنْ سُونَا'), 'missing' => 'At what time?'])]]]])]);
        Livewire::actingAs($this->writer)->test(EditPost::class)->assertSee('OpenRouter')->call('compose')->assertHasErrors(['kind', 'facts'])
            ->set('kind', 'naming')->set('facts', 'Baby boy, Friday')->call('compose')->assertHasNoErrors()
            ->assertSet('texts.en.title', 'A naming')->assertSet('texts.ha-Arab.title', 'بِكِنْ سُونَا')->assertSee('At what time?');
        $this->assertSame(0, Post::count());
        Http::assertSent(fn ($request) => str_contains($request->body(), 'Baby boy, Friday') && ! str_contains($request->body(), $this->writer->email));

        // What it wrote is a draft now, and comes back.
        $this->assertSame(1, Draft::where('user_id', $this->writer->id)->count());
        $form = Livewire::actingAs($this->writer)->test(EditPost::class)->assertSet('texts.ha.title', 'Bikin suna')->assertSet('kind', 'naming');
        $form->call('save')->assertHasNoErrors();
        $this->assertSame(0, Draft::count());
        $this->assertCount(3, Post::sole()->texts);
    }

    public function test_an_administrator_switches_family_life_off(): void
    {
        $post = $this->share();
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($this->reader)->get('/')->assertOk()->assertSee('A wedding');
        Livewire::actingAs($admin)->test(Parts::class)->assertSet('news', true)->set('news', false)->call('save')->assertHasNoErrors();
        config(['family.news' => false]);
        foreach (['/news', '/news/new', "/news/$post->id"] as $url) {
            $this->actingAs($this->reader)->get($url)->assertNotFound();
        }
        $this->get('/')->assertDontSee('A wedding');
        $this->assertSame(1, Post::count());
    }

    public function test_visitors_see_no_news(): void
    {
        $post = $this->share();
        $this->get('/')->assertOk()->assertDontSee('A wedding');
        $this->get("/news/$post->id")->assertRedirect('/login');
        $this->writer->forceFill(['approved_at' => null])->save();
        $this->actingAs($this->reader)->get("/news/$post->id")->assertNotFound();
    }
}
