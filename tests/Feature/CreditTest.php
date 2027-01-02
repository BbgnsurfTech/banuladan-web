<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\CreditsEditor;
use App\Models\Credit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class CreditTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->member = User::factory()->create();
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['role' => Role::Admin])->save();
    }

    /** @return list<string> the names as the page shows them */
    private function names(): array
    {
        return Credit::byPart()->flatten()->pluck('name')->all();
    }

    public function test_everybody_reads_the_credits_and_the_link_waits_for_the_first_name(): void
    {
        $this->get('/credits')->assertOk()->assertSee('Nobody is written here yet.');
        $this->actingAs($this->member)->get('/credits')->assertOk()->assertSee('Nobody is written here yet.')->assertDontSee('/admin/credits');
        $this->get('/people')->assertDontSee(route('credits'));
        $this->get('/more')->assertDontSee(route('credits'));

        Credit::create(['part' => 'site', 'name' => 'Example Builder']);
        Credit::create(['part' => 'book', 'name' => '<b>Example</b> Writer', 'did' => ['en' => 'Wrote the book', 'ha' => 'Ya rubuta littafin']]);
        $this->get('/credits')->assertSeeInOrder(['The family book', '<b>Example</b> Writer', 'Wrote the book', 'This website', 'Example Builder', 'Others helped too'])->assertDontSee('Other help');
        $this->get('/people')->assertSee(route('credits'));
        $this->get('/more')->assertSee(route('credits'));
        auth()->logout();
        $this->get('/')->assertSee(route('credits'));
        $this->get('/credits')->assertOk()->assertSee('Example Builder')->assertSee('content="noindex"', false)->assertDontSee('/admin/credits');
        $this->get('/privacy')->assertSee('and the names on the page Credits');
    }

    public function test_an_administrator_can_keep_the_page_for_members(): void
    {
        Credit::create(['part' => 'site', 'name' => 'Example Builder']);
        Livewire::actingAs($this->admin)->test(CreditsEditor::class)->assertSet('open', true)->set('open', false);
        $this->assertFalse(config('family.credits_open'));

        $this->actingAs($this->member)->get('/credits')->assertOk()->assertSee('Example Builder');
        $this->actingAs(User::factory()->create(['approved_at' => null]))->get('/credits')->assertRedirect('/waiting');
        auth()->logout();
        $this->get('/')->assertDontSee(route('credits'));
        $this->get('/credits')->assertRedirect('/login');
        $this->get('/privacy')->assertDontSee('and the names on the page Credits');
    }

    public function test_a_reader_sees_their_own_language_or_else_another_one(): void
    {
        $credit = new Credit(['did' => ['ha' => 'Ya rubuta littafin', 'en' => 'Wrote the book']]);
        app()->setLocale('ha');
        $this->assertSame(['ha', 'Ya rubuta littafin'], $credit->work());
        app()->setLocale('ha-Arab');
        $this->assertSame(['en', 'Wrote the book'], $credit->work());
        $this->assertNull((new Credit)->work());
    }

    public function test_an_administrator_adds_changes_orders_and_removes_names(): void
    {
        $this->actingAs($this->member)->get('/admin/credits')->assertForbidden();
        $page = Livewire::actingAs($this->admin)->test(CreditsEditor::class)->call('save')->assertHasErrors('name')
            ->set('part', 'wrong')->set('name', 'A')->call('save')->assertHasErrors('part')->set('part', 'book');
        foreach (['First', 'Second', 'Third'] as $name) {
            $page->set('name', $name)->set('did.en', " Helped $name ")->call('save')->assertHasNoErrors()->assertSet('name', '')->assertSet('part', 'book');
        }
        $this->assertSame(['en' => 'Helped First'], Credit::first()->did);
        [$first, $second, $third] = Credit::orderBy('id')->pluck('id')->all();

        $page->call('move', $third, true)->call('move', $first, true);
        $this->assertSame(['First', 'Third', 'Second'], $this->names());
        $page->call('move', $first, false)->call('move', $second, false);
        $this->assertSame(['Third', 'First', 'Second'], $this->names());

        // Who goes to another part stands at its end.
        $page->call('edit', $third)->assertSet('did.en', 'Helped Third')->set('part', 'site')->set('name', 'Changed')->set('did.en', '')->call('save')->assertHasNoErrors();
        $this->assertSame(['First', 'Second', 'Changed'], $this->names());
        $this->assertNull(Credit::find($third)->did);

        $page->call('edit', $first)->call('remove', $first)->assertSet('editing', null);
        $this->assertSame(['Second', 'Changed'], $this->names());
    }

    public function test_many_come_from_a_file_and_coming_again_changes_only_the_words(): void
    {
        $file = fn (mixed $content) => UploadedFile::fake()->createWithContent('credits.json', is_string($content) ? $content : json_encode($content));
        $page = Livewire::actingAs($this->admin)->test(CreditsEditor::class);
        $good = ['part' => 'book', 'name' => 'Example Writer', 'did' => ['en' => 'Wrote it']];
        foreach (['no json', [], ['name' => 'A'], ['A'], [$good, ['part' => 'wrong', 'name' => 'A']], [$good, ['part' => 'book']], [['did' => ['fr' => 'Non']] + $good], [['name' => str_repeat('a', 201)] + $good]] as $bad) {
            $page->set('file', $file($bad))->call('bringIn')->assertSet('problem', 'This is not a file with credits.');
        }
        $this->assertSame(0, Credit::count());

        $page->set('file', $file([$good, ['part' => 'site', 'name' => 'Example Builder']]))->call('bringIn')->assertSet('problem', '');
        $page->set('file', $file([['did' => ['en' => 'Wrote and printed it']] + $good]))->call('bringIn');
        $this->assertSame(['Example Writer', 'Example Builder'], $this->names());
        $this->assertSame('Wrote and printed it', Credit::first()->did['en']);
    }
}
