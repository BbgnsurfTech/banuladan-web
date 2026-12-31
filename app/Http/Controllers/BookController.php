<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Support\Report\Book;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** The family book of one house, to print or to send to an elder. */
class BookController
{
    public function __invoke(Request $request, Person $person): Response
    {
        abort_if($person->concealed() || ! $person->children()->exists(), 404);
        $name = Str::slug(config('family.name').' '.($person->name_hidden ? $person->record_no : $person->name)) ?: 'family';

        return response(Book::pdf($person, $request->boolean('large')))->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="'.$name.'.pdf"')->header('Cache-Control', 'no-store, private');
    }
}
