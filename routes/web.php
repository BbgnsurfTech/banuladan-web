<?php

use App\Http\Middleware\MembersOnly;
use App\Livewire\AcceptInvitation;
use App\Livewire\Access;
use App\Livewire\FamilyTree;
use App\Livewire\Join;
use App\Livewire\MyPage;
use App\Livewire\People;
use App\Livewire\Related;
use App\Livewire\Requests;
use App\Livewire\ShowPerson;
use App\Livewire\SuggestChange;
use App\Livewire\Waiting;
use App\Models\Person;
use App\Support\FrontPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $front = FrontPage::load();

    return view('home', ['front' => $front, 'branches' => $front->branches(), 'names' => Person::count(), 'member' => (bool) auth()->user()?->isMember()]);
})->name('home');

// The deployment asks which version is answering. It is the name of the release folder.
Route::get('/up/version', fn () => response(basename(base_path()))->header('Content-Type', 'text/plain')->header('Cache-Control', 'no-store'));

Route::post('/language/{locale}', function (Request $request, string $locale) {
    abort_unless(array_key_exists($locale, config('family.locales')), 404);
    $request->user()?->update(['locale' => $locale]);

    return back()->withCookie(cookie()->forever('locale', $locale));
})->name('language');

Route::middleware('guest')->group(function () {
    Route::livewire('/join', Join::class)->name('join');
    Route::livewire('/invitation/{token}', AcceptInvitation::class)->middleware('throttle:30,1')->name('invitation');
});

Route::livewire('/waiting', Waiting::class)->middleware('auth')->name('waiting');

// Names of relatives are for members only.
Route::middleware(['auth', MembersOnly::class])->group(function () {
    Route::livewire('/people', People::class)->name('people');
    Route::livewire('/people/{person:record_no}', ShowPerson::class)->name('people.show');
    Route::livewire('/people/{person:record_no}/suggest', SuggestChange::class)->name('people.suggest');
    Route::livewire('/tree', FamilyTree::class)->name('tree');
    Route::livewire('/related', Related::class)->name('related');
    Route::livewire('/me', MyPage::class)->name('me');
    Route::livewire('/requests', Requests::class)->name('requests');
    Route::livewire('/access', Access::class)->name('access');
});
