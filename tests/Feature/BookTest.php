<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Books;
use App\Livewire\Admin\HistoryEditor;
use App\Livewire\Admin\Sales;
use App\Livewire\MyPage;
use App\Livewire\Question;
use App\Models\BookOrder;
use App\Models\Marriage;
use App\Models\ParentLink;
use App\Models\Person;
use App\Models\User;
use App\Notifications\FamilyMail;
use App\Support\History;
use App\Support\Kinship;
use App\Support\Pictures;
use App\Support\Report\Book;
use App\Support\Report\BookArt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    private function person(int $no, string $name, string $sex, ?Person ...$parents): Person
    {
        $person = Person::create(['record_no' => $no, 'name' => $name, 'sex' => $sex, 'position' => $no]);
        foreach (array_filter($parents) as $parent) {
            ParentLink::create(['child_id' => $person->id, 'parent_id' => $parent->id, 'role' => $parent->sex === 'm' ? 'father' : 'mother']);
        }

        return $person;
    }

    public function test_the_book_numbers_a_house_once_and_keeps_hidden_names_hidden(): void
    {
        $this->withoutVite();
        $old = $this->person(1, 'Audu', 'm');
        $head = $this->person(2, 'Musa', 'm', $old);
        $bala = $this->person(3, 'Bala', 'm', $head);
        $ladi = $this->person(4, 'Ladi', 'f', $head);
        $asabe = $this->person(5, 'Asabe', 'f');
        Marriage::between($bala, $ladi);
        Marriage::between($head, $asabe);
        $kande = $this->person(6, 'Kande', 'f', $bala, $ladi);
        $secret = $this->person(7, 'Sirri', 'm', $bala);
        $secret->update(['name_hidden' => true]);

        $user = User::factory()->create();
        $user->forceFill(['role' => Role::Admin])->save();
        $this->actingAs($user);
        $book = (new Book(app(Kinship::class), $head))->contents();
        $this->assertSame(['Audu'], $book['intro']['line']);
        $this->assertSame([5, 3], [$book['intro']['names'], $book['intro']['generations']]);
        $families = array_merge(...array_column($book['chapters'], 'families'));
        $this->assertSame(['', '1', '2'], array_column($families, 'number'));
        $this->assertSame(['Asabe'], $families[0]['spouses']);
        $this->assertSame(['Ladi (2)'], $families[1]['spouses']);
        $this->assertSame(['1.1', '1.2'], array_column($families[1]['children'], 'number'));
        $this->assertSame('Mother: Ladi', $families[1]['children'][0]['other']);
        $this->assertSame(['1.1'], array_column($families[2]['children'], 'number'), 'a child of cousins has one number');
        $this->assertSame([['Bala', '1', 'B'], ['Kande', '1.1', 'K'], ['Ladi', '2', 'L']], $book['index']);
        // Even for an administrator, who sees the name on the site.
        $this->assertStringNotContainsString('Sirri', json_encode($book));

        config(['family.book.house' => 0, 'family.book.branch' => 0, 'family.book.whole' => 0]);
        foreach (['en', 'ha-Arab'] as $locale) {
            $user->update(['locale' => $locale]);
            $file = $this->get('/branches/2/book?large=1')->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
            $this->assertStringStartsWith('%PDF', $file);
        }
        $this->get('/branches/2')->assertOk()->assertSee('/branches/2/book');
        $this->get('/branches/6/book')->assertNotFound();
        auth()->logout();
        $this->get('/branches/2/book')->assertRedirect('/login');
    }

    /** @return array{User, Person, Person, Person} a member, the forefather, a branch and a house inside it */
    private function family(): array
    {
        $this->withoutVite();
        Storage::fake('local');
        $old = $this->person(1, 'Audu', 'm');
        $wife = $this->person(2, 'Asabe', 'f');
        $branch = $this->person(3, 'Musa', 'm', $old, $wife);
        $this->person(4, 'Bala', 'm', $old, $wife);
        $house = $this->person(5, 'Ladi', 'f', $branch);
        $this->person(6, 'Kande', 'f', $house);
        Storage::disk('local')->put('front-page.json', json_encode(['founder' => 1]));
        config(['family.book.whole' => 1000, 'family.book.branch' => 700, 'family.book.house' => 500, 'family.paystack.key' => 'sk_live_abc']);

        return [User::factory()->create(['email' => 'reader@example.com']), $old, $branch, $house];
    }

    /** What the pretend Paystack says about every payment it is asked about. */
    private array $payment = [];

    private function paystack(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/abc']]),
            'api.paystack.co/transaction/verify/*' => fn ($request) => Http::response(['status' => true, 'data' => $this->payment + ['status' => 'success', 'domain' => 'live', 'currency' => 'NGN', 'amount' => 50000, 'reference' => basename($request->url())]]),
        ]);
    }

    public function test_a_book_costs_by_how_much_of_the_family_is_in_it(): void
    {
        [, $old, $branch, $house] = $this->family();
        $this->assertSame([1000, 1000, 700, 500], array_map(BookOrder::price(...), [$old, Person::where('record_no', 2)->first(), $branch, $house]));
        // The same book through the spouse is not cheaper.
        $wife = $this->person(7, 'Zulai', 'f');
        Marriage::between($branch, $wife);
        app(Kinship::class)->forget();
        $this->assertSame(700, BookOrder::price($wife));
    }

    public function test_a_book_opens_for_the_payer_only_once_paystack_says_it_is_paid(): void
    {
        Notification::fake();
        [$user, , $branch, $house] = $this->family();
        $this->paystack();
        $this->actingAs($user)->get('/branches/5')->assertSee('₦500')->assertSee('Pay and download')->assertDontSee('Download the PDF');
        $this->get('/branches/5/book')->assertRedirect()->assertSessionHas('trouble');

        $this->post('/branches/5/book')->assertRedirect('https://checkout.paystack.com/abc');
        $order = BookOrder::sole();
        Http::assertSent(fn ($request) => str_ends_with($request->url(), 'initialize') && $request['amount'] === '50000' && $request['currency'] === 'NGN' && $request['email'] === $user->email && $request->hasHeader('Authorization', 'Bearer sk_live_abc'));

        // Too little, another currency, not finished: it stays closed, whatever the address of the page says.
        foreach ([['amount' => 49900], ['currency' => 'USD'], ['status' => 'abandoned'], ['reference' => 'another']] as $this->payment) {
            $this->get('/books/paid?reference='.$order->reference)->assertRedirect('/books')->assertSessionHas('trouble');
            $this->assertNull($order->fresh()->paid_at);
        }
        $this->payment = [];
        $this->get('/books/paid?reference='.$order->reference)->assertRedirect('/books')->assertSessionHas('told');
        $this->postJson('/paystack', ['event' => 'charge.success', 'data' => ['reference' => $order->reference]])->assertOk();
        Notification::assertSentToTimes($user, FamilyMail::class, 1);
        $this->assertFalse($order->fresh()->test);

        $book = $this->get('/branches/5/book')->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame((string) strlen($book->getContent()), $book->headers->get('Content-Length'));
        $this->get('/books')->assertOk()->assertSee($order->reference)->assertSee('Download the PDF')->assertSee('Your book is being made');
        $this->post('/branches/5/book')->assertRedirect('/books');
        $this->assertSame(1, BookOrder::count(), 'nobody pays twice');
        $this->get('/branches/3/book')->assertRedirect();
        // It is easy to find again.
        foreach (['/home', '/me', '/branches'] as $page) {
            $this->get($page)->assertOk()->assertSee('You can download it until');
        }
        $this->get('/more')->assertSee('My family books');
        // Not for another member, and not for ever.
        $this->actingAs($other = User::factory()->create())->get('/branches/5/book')->assertRedirect();
        $this->get('/home')->assertDontSee('You can download it until');
        $this->get('/books/paid?reference='.$order->reference)->assertNotFound();
        $this->actingAs($user)->travel(31)->days();
        $this->get('/branches/5/book')->assertRedirect();
        $this->get('/home')->assertDontSee('The time to download it is over.');
        $this->get('/me')->assertSee('The time to download it is over.');
        $this->get('/books')->assertSee('Get this book again')->assertDontSee('Download the PDF');
    }

    public function test_paystack_can_report_a_payment_when_the_payer_does_not_come_back(): void
    {
        [$user, , , $house] = $this->family();
        $this->paystack();
        $order = BookOrder::begin($user, $house);
        $this->postJson('/paystack', ['data' => ['reference' => 'made-up']])->assertOk();
        $this->postJson('/paystack', ['data' => ['reference' => ['x']]])->assertOk();
        $this->postJson('/paystack', ['data' => ['reference' => $order->reference]])->assertOk();
        $this->assertNotNull($order->fresh()->paid_at);

        $second = BookOrder::begin($user, $house);
        $this->actingAs($user)->get('/books')->assertOk();
        $this->assertNotNull($second->fresh()->paid_at, 'the page asks, too');
    }

    public function test_an_administrator_sets_the_prices_and_the_key_and_opens_a_book_by_hand(): void
    {
        [$user, , , $house] = $this->family();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => Role::Admin])->save();
        $this->actingAs($user)->get('/admin/books')->assertForbidden();
        config(['family.paystack.key' => null]);
        $this->get('/branches/5')->assertSee('Paying on the site is not open yet.')->assertDontSee('Pay and download');
        $this->post('/branches/5/book')->assertSessionHas('trouble');

        Http::preventStrayRequests();
        Http::fake(['api.paystack.co/*' => Http::sequence()->push(['status' => false], 401)->push(['status' => false], 400)]);
        Livewire::actingAs($admin)->test(Books::class)
            ->set('prices.whole', '2,000')->set('prices.house', '-1')->call('savePrices')->assertHasErrors('prices.house')
            ->set('prices.house', '600')->call('savePrices')->assertHasNoErrors()
            ->set('key', 'pk_live_abc')->call('saveKey')->assertHasErrors('key')
            ->set('key', 'sk_test_abc')->call('saveKey')->assertSet('key', 'sk_test_abc')
            ->call('saveKey')->assertHasNoErrors()->assertSet('key', '');
        $this->assertSame([2000, 600, 'sk_test_abc'], [config('family.book.whole'), config('family.book.house'), config('family.paystack.key')]);
        $this->assertStringNotContainsString('sk_test', (string) DB::table('settings')->where('key', 'family.paystack.key')->value('value'));
        // With the test key only administrators can pay.
        $this->actingAs($user)->get('/branches/5')->assertDontSee('Pay and download');
        $this->post('/branches/5/book')->assertSessionHas('trouble');
        $this->actingAs($admin)->get('/branches/5')->assertSee('Pay and download');

        Livewire::actingAs($admin)->test(Sales::class)->set('email', 'nobody@example.com')->set('person', $house->id)->set('amount', '600')->call('give')->assertHasErrors('email')
            ->set('email', 'Reader@example.com')->call('give')->assertHasNoErrors()->assertSee($user->name);
        $this->actingAs($user)->get('/branches/5/book')->assertOk();
        Livewire::actingAs($admin)->test(Sales::class)->call('cancel', BookOrder::sole()->id)->assertHasNoErrors();
        $this->actingAs($user)->get('/branches/5/book')->assertRedirect();
        Livewire::actingAs($admin)->test(Sales::class)->call('restore', BookOrder::sole()->id)->assertHasNoErrors();
        $this->actingAs($user)->get('/branches/5/book')->assertOk();
    }

    public function test_administrators_see_what_was_sold_and_only_real_money_counts(): void
    {
        Notification::fake();
        [$user, $old, $branch, $house] = $this->family();
        config(['family.timezone' => 'Africa/Lagos']);
        $admin = User::factory()->create();
        $admin->forceFill(['role' => Role::Admin])->save();
        $this->actingAs($user)->get('/admin/sales')->assertForbidden();
        $sell = function (string $when, Person $person, array $how = []) use ($user) {
            $this->travelTo($when);
            $order = BookOrder::begin($user, $person);
            $order->pay($how + ['by' => BookOrder::PAYSTACK, 'test' => false]);

            return $order;
        };
        // Half past eleven at night on the server is already the new year, and the new month, in Lagos.
        $sell('2026-12-31 23:30:00', $old);
        $sell('2026-11-10 12:00:00', $branch);
        $sell('2027-02-01 12:00:00', $house, ['test' => true]);
        $sell('2027-02-02 12:00:00', $house, ['by' => BookOrder::HAND, 'given_by_id' => $admin->id, 'note' => '=1+1']);
        $back = $sell('2027-02-03 12:00:00', $house);
        $this->paystack();
        $this->payment = ['status' => 'abandoned'];
        $lost = BookOrder::begin($user, $house);

        $page = Livewire::actingAs($admin)->test(Sales::class)
            ->assertViewHas('total', ['count' => 4, 'amount' => 2700])->assertViewHas('month', ['count' => 2, 'amount' => 1000])
            ->assertViewHas('months', fn ($months) => $months->map(fn ($one) => $one['amount'])->all() === ['02/2027' => 1000, '01/2027' => 1000, '11/2026' => 700])
            ->call('cancel', $back->id)->assertViewHas('total', ['count' => 3, 'amount' => 2200])
            ->set('year', '2026')->assertViewHas('total', ['count' => 1, 'amount' => 700])->assertViewHas('orders', fn ($orders) => $orders->total() === 1)
            ->set('year', '2027')->assertViewHas('total', ['count' => 2, 'amount' => 1500])->assertViewHas('orders', fn ($orders) => $orders->total() === 4)
            ->call('ask', $lost->id)->assertViewHas('total', ['count' => 2, 'amount' => 1500]);
        $this->assertNull($lost->fresh()->paid_at);
        $this->payment = [];
        $page->call('ask', $lost->id)->assertViewHas('total', ['count' => 3, 'amount' => 2000])->assertViewHas('unfinished', fn ($orders) => $orders->isEmpty());
        $this->actingAs($admin)->get('/admin')->assertSee('₦2,700');

        $file = tempnam(sys_get_temp_dir(), 'sales');
        file_put_contents($file, base64_decode(Livewire::actingAs($admin)->test(Sales::class)->call('excel')->assertFileDownloaded('book-sales-2027-02-03.xlsx')->effects['download']['content']));
        $sheet = IOFactory::load($file)->getActiveSheet();
        unlink($file);
        $this->assertSame([2700, '=1+1'], [(int) $sheet->getCell('B8')->getCalculatedValue(), $sheet->getCell('G5')->getValue()]);

        // The sale stays when the account of the buyer is gone.
        $user->delete();
        Livewire::actingAs($admin)->test(Sales::class)->assertViewHas('total', ['count' => 4, 'amount' => 2700])->assertSee('Someone who left');
    }

    public function test_every_book_opens_with_the_history_in_each_language_that_has_one(): void
    {
        [, $old] = $this->family();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => Role::Admin])->save();
        $this->assertSame([], History::pages());
        $file = fn (array $content) => UploadedFile::fake()->createWithContent('history.json', json_encode($content));
        Livewire::actingAs($admin)->test(HistoryEditor::class)
            ->set('file', $file(['fr' => ['text' => 'Non']]))->call('bringIn')->assertSet('problem', 'This is not a file with the history of a family.')
            ->set('file', $file(['en' => ['title' => 'Our story', 'note' => 'From a book', 'text' => "## How it began\n\nAudu came\nfrom far.\n\n> AUDU\n> SON OF\n> ISA"], 'ha-Arab' => ['text' => 'أَوْدُ']]))->call('bringIn')->assertSet('problem', '')
            ->set('texts.ha.text', 'Audu ya zo.')->call('save')->assertHasNoErrors();

        $pages = History::pages();
        $this->assertSame([false, false, true], array_column($pages, 'rtl'));
        $this->assertSame([['heading', ['How it began']], ['text', ['Audu came', 'from far.']], ['middle', ['AUDU', 'SON OF', 'ISA']]], $pages[0]['blocks']);
        $html = view('report.book', (new Book(app(Kinship::class), $old))->contents() + ['history' => $pages, 'title' => 'x', 'rtl' => false, 'size' => 10])->render();
        foreach (['Our story', 'How it began', 'Audu ya zo.', 'أَوْدُ'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertLessThan(strrpos($html, 'The house in numbers'), strpos($html, 'أَوْدُ'));
    }

    public function test_a_face_is_printed_unless_its_owner_says_no(): void
    {
        [$user, $old, $branch, $house] = $this->family();
        $user->forceFill(['person_id' => $house->id])->save();
        $file = Pictures::path('test-'.Str::random(12).'.jpg');
        File::ensureDirectoryExists(dirname($file), 0700);
        imagejpeg(imagecreatetruecolor(20, 20), $file);
        $user->profile()->create(['picture' => basename($file), 'audiences' => ['picture' => 'members'], 'employment' => 'own']);
        $faces = fn () => (new Book(app(Kinship::class), $old))->contents()['portraits'];

        try {
            $this->assertNotNull($faces()[0]['face'], 'printed without being asked');
            Livewire::actingAs($user->fresh())->test(Question::class)->assertSee('your picture will be printed')->call('book', false)->assertDontSee('your picture will be printed');
            $this->assertSame([], $faces(), 'a no counts');
            Livewire::actingAs($user->fresh())->test(MyPage::class)->assertSet('in_book', false)->set('brief', str_repeat('a', 161))->call('saveBook')->assertHasErrors('brief')
                ->set('brief', 'Teacher')->call('saveBook')->assertHasNoErrors();
            $this->assertSame([], $faces());
            Livewire::actingAs($user->fresh())->test(MyPage::class)->set('in_book', true)->call('saveBook');
            $this->assertSame('Teacher', $faces()[0]['brief']);
            $this->assertStringStartsWith('data:image/jpeg', $faces()[0]['face']);

            // Who may see it on the site changes nothing, but the member is told so. A hidden name takes everything out.
            $user->profile()->update(['audiences' => json_encode(['picture' => 'close']), 'in_book' => null]);
            $this->assertNotNull($faces()[0]['face']);
            Livewire::actingAs($user->fresh())->test(Question::class)->assertSee('not every member may see it');
            Livewire::actingAs($user->fresh())->test(MyPage::class, ['part' => 'picture'])->assertSee('whoever you choose here')->call('printMe', false)->assertSee('is not printed in the family book');
            $this->assertSame([], $faces());
            Livewire::actingAs($user->fresh())->test(MyPage::class)->call('printMe', true);
            $this->assertNotNull($faces()[0]['face']);
            $house->update(['name_hidden' => true]);
            $this->assertSame([], $faces());
        } finally {
            unlink($file);
        }
    }

    public function test_the_summary_counts_the_house_and_shows_what_deserves_a_second_look(): void
    {
        [, $old, $branch] = $this->family();
        foreach (range(20, 25) as $n) {
            $this->person($n, $n < 22 ? 'Sani' : 'Son '.$n, 'm', $branch);
        }
        app(Kinship::class)->forget();
        $book = (new Book(app(Kinship::class), $old))->contents();
        $this->assertSame([11, 4], [$book['summary']['tiles'][0][1], $book['summary']['tiles'][1][1]]);
        $this->assertSame([9, 1], array_column($book['limbs'], 'count'));
        $checks = array_column($book['summary']['checks'], null, 'title');
        $this->assertSame([['Sani', '1.2'], ['Sani', '1.3']], $checks['The same name twice among the children of one person']['people']);
        $this->assertArrayHasKey('The mother is not recorded', $checks);
        $this->assertArrayNotHasKey('Very many children for one person', $checks);
    }

    public function test_the_tree_has_one_leaf_for_each_person_however_big_the_house_is(): void
    {
        foreach ([[[1 => 1]], array_fill(0, 24, [1 => 1, 2 => 6, 3 => 90]), [[1 => 1, 2 => 17, 3 => 1800], [1 => 1]]] as $limbs) {
            $tree = BookArt::tree($limbs, false);
            $leaves = preg_match_all('/<path d="(M[^"]+)" fill="(?:'.implode('|', BookArt::GENERATIONS).')"/', $tree['shapes'], $found) ? substr_count(implode('', $found[1]), 'M') : 0;
            $this->assertSame(array_sum(array_map(array_sum(...), $limbs)), $leaves);
            $this->assertCount(count($limbs), $tree['places']);
        }
    }
}
