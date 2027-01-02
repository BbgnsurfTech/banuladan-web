<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\PhoneController;
use App\Http\Controllers\PhoneNotesController;
use App\Http\Controllers\PictureController;
use App\Http\Controllers\StartController;
use App\Http\Controllers\VoiceController;
use App\Http\Controllers\WeeklyController;
use App\Http\Middleware\AdminsOnly;
use App\Http\Middleware\MembersOnly;
use App\Livewire\AcceptInvitation;
use App\Livewire\Admin;
use App\Livewire\Ask;
use App\Livewire\Books;
use App\Livewire\Branches;
use App\Livewire\Credits;
use App\Livewire\EditJointBuy;
use App\Livewire\EditOpening;
use App\Livewire\EditPost;
use App\Livewire\EditShop;
use App\Livewire\EditVoice;
use App\Livewire\EditWant;
use App\Livewire\FamilyTree;
use App\Livewire\Fathers;
use App\Livewire\Fund;
use App\Livewire\Guides;
use App\Livewire\Ideas;
use App\Livewire\Join;
use App\Livewire\JointBuys;
use App\Livewire\Market;
use App\Livewire\MyPage;
use App\Livewire\News;
use App\Livewire\Opportunities;
use App\Livewire\Passkeys;
use App\Livewire\People;
use App\Livewire\Privacy;
use App\Livewire\ReadList;
use App\Livewire\RecordsOffice;
use App\Livewire\Related;
use App\Livewire\Requests;
use App\Livewire\ShowBranch;
use App\Livewire\ShowJointBuy;
use App\Livewire\ShowOpening;
use App\Livewire\ShowPerson;
use App\Livewire\ShowPost;
use App\Livewire\ShowShop;
use App\Livewire\ShowVoice;
use App\Livewire\ShowWant;
use App\Livewire\ShowWholeTree;
use App\Livewire\Skills;
use App\Livewire\SuggestChange;
use App\Livewire\TwoStep;
use App\Livewire\VoiceList;
use App\Livewire\Waiting;
use App\Livewire\Wanted;
use App\Livewire\WhoWorks;
use App\Models\Person;
use App\Models\Post;
use App\Support\FrontPage;
use App\Support\HowTo;
use App\Support\Pictures;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // The installed app starts here. Someone who is not signed in yet is asked to do that first.
    if (request()->has('app')) {
        return redirect()->route('start');
    }
    $front = FrontPage::load();
    $member = (bool) auth()->user()?->isMember();
    $news = $member && config('family.news') ? Post::query()->seenBy(auth()->user())->whereNull('stopped_at')->with(['user.person', 'house'])->withCount('comments')->latest('id')->limit(3)->get() : collect();

    return view('home', ['news' => $news, 'front' => $front, 'branches' => $front->branches(), 'names' => Person::count(), 'member' => $member]);
})->name('home');

// Lets a phone install the site like an app. No session, so nothing about the reader is in them.
Route::withoutMiddleware('web')->group(function () {
    Route::get('/phone/manifest', [PhoneController::class, 'manifest'])->name('phone.manifest');
    Route::get('/phone/offline', [PhoneController::class, 'offline'])->name('phone.offline');
    // At the top of the site, because a worker only looks after the addresses below its own.
    Route::get('/phone-worker', [PhoneController::class, 'worker'])->name('phone.worker');
});

// The deployment asks which version is answering. It is the name of the release folder.
Route::get('/up/version', fn () => response(basename(base_path()))->header('Content-Type', 'text/plain')->header('Cache-Control', 'no-store'));

// Asked by the updater, from the site itself, once the new files are in place. The token works for one update.
Route::post('/up/update', [AdminController::class, 'finish'])->withoutMiddleware('web');

// Paystack says here that something was paid.
Route::post('/paystack', [BookController::class, 'told'])->withoutMiddleware('web')->middleware('throttle:120,1,paystack')->name('paystack');

Route::post('/language/{locale}', function (Request $request, string $locale) {
    abort_unless(array_key_exists($locale, config('family.locales')), 404);
    $request->user()?->update(['locale' => $locale]);

    return back()->withCookie(cookie()->forever('locale', $locale));
})->name('language');

Route::middleware('guest')->group(function () {
    Route::livewire('/join', Join::class)->name('join');
    Route::livewire('/invitation/{token}', AcceptInvitation::class)->middleware('throttle:30,1')->name('invitation');
});

Route::livewire('/privacy', Privacy::class)->name('privacy');
// For visitors too, unless an administrator keeps it for members. The page checks that itself.
Route::livewire('/credits', Credits::class)->name('credits');
Route::middleware(['signed', 'throttle:30,1'])->group(function () {
    Route::get('/weekly/{user}/stop', [WeeklyController::class, 'ask'])->name('weekly.stop');
    Route::post('/weekly/{user}/stop', [WeeklyController::class, 'stop']);
});
Route::livewire('/waiting', Waiting::class)->middleware('auth')->name('waiting');
// Outside the pages for members, because someone who has to switch it on is sent here from them.
Route::livewire('/two-step', TwoStep::class)->middleware('auth')->name('two-step');

// Names of relatives are for members only.
Route::middleware(['auth', MembersOnly::class])->group(function () {
    Route::get('/home', [StartController::class, 'start'])->name('start');
    Route::get('/more', [StartController::class, 'more'])->name('more');
    Route::livewire('/passkeys', Passkeys::class)->name('passkeys');
    Route::livewire('/people', People::class)->name('people');
    Route::livewire('/people/{person:record_no}', ShowPerson::class)->name('people.show');
    Route::livewire('/list', ReadList::class)->name('list');
    Route::livewire('/people/{person:record_no}/list', ReadList::class)->name('people.list');
    Route::livewire('/people/{person:record_no}/suggest', SuggestChange::class)->name('people.suggest');
    Route::livewire('/tree', FamilyTree::class)->name('tree');
    Route::livewire('/tree/whole', ShowWholeTree::class)->name('tree.whole');
    Route::livewire('/branches', Branches::class)->name('branches');
    Route::livewire('/branches/{person:record_no}', ShowBranch::class)->name('branches.show');
    Route::get('/branches/{person:record_no}/book', [BookController::class, 'download'])->middleware('throttle:20,60,book')->name('branches.book');
    Route::post('/branches/{person:record_no}/book', [BookController::class, 'pay'])->middleware('throttle:10,10,pay')->name('branches.pay');
    Route::livewire('/books', Books::class)->name('books');
    Route::get('/books/paid', [BookController::class, 'paid'])->middleware('throttle:30,1,paid')->name('books.paid');
    Route::livewire('/related', Related::class)->name('related');
    Route::livewire('/ask', Ask::class)->name('ask');
    Route::livewire('/records', RecordsOffice::class)->name('records');
    Route::livewire('/skills', Skills::class)->name('skills');
    Route::get('/how-to', fn () => view('how-to', ['parts' => HowTo::for(auth()->user())]))->name('how-to');
    Route::get('/pictures/{name}/{size?}', PictureController::class)->where('name', '[a-z0-9]{40}\.jpg')->whereIn('size', Pictures::SIZES)->name('picture');
    Route::livewire('/news', News::class)->name('news');
    Route::livewire('/news/new', EditPost::class)->name('news.new');
    Route::livewire('/news/{post}', ShowPost::class)->whereNumber('post')->name('news.show');
    Route::livewire('/news/{post}/edit', EditPost::class)->whereNumber('post')->name('news.edit');
    Route::livewire('/voices', VoiceList::class)->name('voices');
    Route::livewire('/voices/new', EditVoice::class)->name('voices.new');
    Route::post('/voices/parts/{token}', [VoiceController::class, 'part'])->middleware('throttle:300,1')->name('voices.part');
    Route::get('/voices/parts/{token}', [VoiceController::class, 'unfinished'])->name('voices.unfinished');
    Route::livewire('/voices/{recording}', ShowVoice::class)->whereNumber('recording')->name('voices.show');
    Route::get('/voices/{recording}/play', [VoiceController::class, 'play'])->whereNumber('recording')->name('voices.play');
    Route::livewire('/voices/{recording}/edit', EditVoice::class)->whereNumber('recording')->name('voices.edit');
    Route::livewire('/market', Market::class)->name('market');
    Route::livewire('/market/new', EditShop::class)->name('market.new');
    Route::livewire('/market/wanted', Wanted::class)->name('market.wanted');
    Route::livewire('/market/wanted/new', EditWant::class)->name('market.wanted.new');
    Route::livewire('/market/wanted/{want}', ShowWant::class)->whereNumber('want')->name('market.wanted.show');
    Route::livewire('/market/wanted/{want}/edit', EditWant::class)->whereNumber('want')->name('market.wanted.edit');
    Route::livewire('/market/together', JointBuys::class)->name('market.together');
    Route::livewire('/market/together/new', EditJointBuy::class)->name('market.together.new');
    Route::livewire('/market/together/{buy}', ShowJointBuy::class)->whereNumber('buy')->name('market.together.show');
    Route::livewire('/market/together/{buy}/edit', EditJointBuy::class)->whereNumber('buy')->name('market.together.edit');
    Route::livewire('/market/{shop}', ShowShop::class)->whereNumber('shop')->name('market.show');
    Route::livewire('/market/{shop}/edit', EditShop::class)->whereNumber('shop')->name('market.edit');
    Route::livewire('/employment', WhoWorks::class)->name('employment');
    Route::livewire('/suggestions', Ideas::class)->name('ideas');
    Route::livewire('/opportunities', Opportunities::class)->name('opportunities');
    Route::livewire('/opportunities/new', EditOpening::class)->name('opportunities.new');
    Route::livewire('/opportunities/guides', Guides::class)->name('guides');
    Route::livewire('/opportunities/{opening}', ShowOpening::class)->whereNumber('opening')->name('opportunities.show');
    Route::livewire('/opportunities/{opening}/edit', EditOpening::class)->whereNumber('opening')->name('opportunities.edit');
    Route::livewire('/fund', Fund::class)->name('fund');
    Route::livewire('/me/{part?}', MyPage::class)->where('part', '[a-z]+')->name('me');
    Route::post('/phone/notes', PhoneNotesController::class)->middleware('throttle:20,1,phone-notes')->name('phone.notes');
    Route::livewire('/requests', Requests::class)->name('requests');
    Route::livewire('/fathers', Fathers::class)->name('fathers');

    Route::middleware(AdminsOnly::class)->group(function () {
        Route::redirect('/access', '/admin/access');
        Route::prefix('/admin')->name('admin.')->group(function () {
            Route::livewire('/', Admin\Overview::class)->name('overview');
            Route::livewire('/analytics', Admin\AnalyticsPage::class)->name('analytics');
            Route::livewire('/access', Admin\Access::class)->name('access');
            Route::livewire('/site', Admin\Site::class)->name('site');
            Route::livewire('/joining', Admin\Joining::class)->name('joining');
            Route::livewire('/parts', Admin\Parts::class)->name('parts');
            Route::livewire('/words', Admin\Words::class)->name('words');
            Route::livewire('/front-page', Admin\FrontPageEditor::class)->name('front-page');
            Route::livewire('/books', Admin\Books::class)->name('books');
            Route::livewire('/sales', Admin\Sales::class)->name('sales');
            Route::livewire('/history', Admin\HistoryEditor::class)->name('history');
            Route::livewire('/credits', Admin\CreditsEditor::class)->name('credits');
            Route::livewire('/list', Admin\FamilyList::class)->name('list');
            Route::livewire('/questions', Admin\Questions::class)->name('questions');
            Route::livewire('/men-and-women', Admin\MenAndWomen::class)->name('men-and-women');
            Route::livewire('/removed', Admin\Removed::class)->name('removed');
            Route::livewire('/email', Admin\Email::class)->name('email');
            Route::livewire('/notifications', Admin\Notifications::class)->name('notifications');
            Route::livewire('/ai', Admin\Ai::class)->name('ai');
            Route::livewire('/backups', Admin\Backups::class)->name('backups');
            Route::post('/backups/{name}', [AdminController::class, 'download'])->name('backups.download')->middleware('throttle:10,1');
            Route::livewire('/updates', Admin\UpdateSite::class)->name('updates');
            Route::post('/updates', [AdminController::class, 'install'])->name('updates.install')->middleware('throttle:5,1');
        });
    });
});
