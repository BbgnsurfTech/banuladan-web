<?php

use App\Livewire\People;
use App\Livewire\ShowPerson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// The deployment asks which version is answering. It is the name of the release folder.
Route::get('/up/version', fn () => response(basename(base_path()))->header('Content-Type', 'text/plain')->header('Cache-Control', 'no-store'));

Route::post('/language/{locale}', function (Request $request, string $locale) {
    abort_unless(array_key_exists($locale, config('family.locales')), 404);
    $request->user()?->update(['locale' => $locale]);

    return back()->withCookie(cookie()->forever('locale', $locale));
})->name('language');

// Names of relatives are for members only.
Route::middleware('auth')->group(function () {
    Route::livewire('/people', People::class)->name('people');
    Route::livewire('/people/{person:record_no}', ShowPerson::class)->name('people.show');
});
